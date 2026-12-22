<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SecurityEventLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\PersonalAccessToken;
use Throwable;

/**
 * Minimalni MCP server nad JSON-RPC 2.0 (Streamable HTTP, odgovor je običan JSON, bez SSE).
 * Metode: initialize, notifications/*, ping, tools/list, tools/call.
 */
final class McpServer
{
    public const PARSE_ERROR = -32700;
    public const INVALID_REQUEST = -32600;
    public const METHOD_NOT_FOUND = -32601;
    public const INVALID_PARAMS = -32602;
    public const INTERNAL_ERROR = -32603;

    public function __construct(
        private readonly ToolRegistry $registry,
        private readonly WriteGuard $writeGuard,
        private readonly AuditLogger $audit,
        private readonly SecurityEventLogger $security,
    ) {
    }

    /**
     * @param mixed $message dekodirana JSON-RPC poruka
     * @return array<string,mixed>|null null za notifikaciju (HTTP 202 bez tijela)
     */
    public function handle(mixed $message, User $user, PersonalAccessToken $token, Request $request): ?array
    {
        if (!is_array($message) || array_is_list($message) || ($message['jsonrpc'] ?? null) !== '2.0' || !is_string($message['method'] ?? null)) {
            // Batch (niz poruka) nije dio verzije 2025-06-18 pa se odbija kao neispravan zahtjev.
            return $this->error(is_array($message) && isset($message['id']) && (is_int($message['id']) || is_string($message['id'])) ? $message['id'] : null, self::INVALID_REQUEST, 'Neispravan JSON-RPC zahtjev.');
        }

        $hasId = array_key_exists('id', $message);
        $id = $message['id'] ?? null;
        if ($hasId && !is_int($id) && !is_string($id)) {
            return $this->error(null, self::INVALID_REQUEST, 'Neispravan id.');
        }
        $params = is_array($message['params'] ?? null) ? $message['params'] : [];
        $method = $message['method'];

        if (!$hasId) {
            return null; // notifikacije (npr. notifications/initialized) se samo potvrđuju
        }

        try {
            return match ($method) {
                'initialize' => $this->result($id, $this->initialize($params)),
                'ping' => $this->result($id, new \stdClass()),
                'tools/list' => $this->result($id, ['tools' => $this->listTools($token)]),
                'tools/call' => $this->callTool($id, $params, $user, $token, $request),
                default => $this->error($id, self::METHOD_NOT_FOUND, 'Metoda nije podržana.'),
            };
        } catch (Throwable $e) {
            report($e);

            return $this->error($id, self::INTERNAL_ERROR, 'Interna greška.');
        }
    }

    /** @param array<string,mixed> $params @return array<string,mixed> */
    private function initialize(array $params): array
    {
        $supported = (array) config('mcp.protocol_versions', ['2025-06-18']);
        $requested = $params['protocolVersion'] ?? null;
        $version = is_string($requested) && in_array($requested, $supported, true) ? $requested : $supported[0];

        return [
            'protocolVersion' => $version,
            'capabilities' => ['tools' => ['listChanged' => false]],
            'serverInfo' => ['name' => (string) config('mcp.server_name'), 'version' => (string) config('mcp.server_version')],
            'instructions' => 'Alati za čitanje vraćaju najviše '.(int) config('mcp.max_page_size').' redova po stranici (argumenti page i limit). '
                .'Reklamacije i servis: after_sales_list (status, open_only). Garancije: warranties_list (expiring_in_days). Prodaja po subagentima: subagent_sales (period ili date_from i date_to, scope). '
                .'Alati za pisanje (cijena i zaliha, status artikla) rade u dva koraka: prvi poziv vraća pregled i confirm_token bez izmjene, drugi poziv sa istim argumentima i confirm_token izvršava. Dnevna kapa je '.(int) config('mcp.write_daily_cap', 200).' izmjena. '
                .'Novi artikal: prvo catalog_search (naziv, model, SKU) da nema duplikata, pa product_create (brend, serija i tip se biraju među postojećim ili kreiraju; pregled to navodi). '
                .'Slike (base64 ili javni https URL, JPEG/PNG/WebP, najviše 10 po artiklu) server sam smanji na 1600 px ako su prevelike; zbir base64 u jednom pozivu je ograničen, pa ostale dodajte kroz product_images_add. '
                .'Artikal je aktivan samo uz lager i bar jednu sliku, inače nastaje kao nacrt; status draft/active i notify (obavještenja kupcima, default false) zadaju se u product_create i set_product_status. '
                .'Izmjena postojećeg artikla: catalog_get (vraća version, specification_fields sa dozvoljenim vrijednostima i images[].id), pa product_update (osnovni podaci), product_specifications_set (samo poslata polja, uključujući diskove), '
                .'product_images_manage (glavna slika, redoslijed, brisanje, ime), product_archive (arhiviranje; trajno brisanje samo bez istorije i uz confirm sa SKU). Svaki traži version iz catalog_get, a zastarjeli daje 409.',
        ];
    }

    /** @return list<array<string,mixed>> */
    private function listTools(PersonalAccessToken $token): array
    {
        $out = [];
        $canWrite = config('mcp.write_enabled') && in_array(McpTokenService::ABILITY_WRITE, (array) $token->abilities, true);
        foreach ($this->registry->all() as $tool) {
            if ($tool->isWrite() && !$canWrite) {
                continue;
            }
            $out[] = [
                'name' => $tool->name(),
                'description' => $tool->description(),
                'inputSchema' => $tool->inputSchema(),
                'annotations' => ['readOnlyHint' => !$tool->isWrite(), 'destructiveHint' => false, 'openWorldHint' => false],
            ];
        }

        return $out;
    }

    /** @param array<string,mixed> $params @return array<string,mixed> */
    private function callTool(int|string $id, array $params, User $user, PersonalAccessToken $token, Request $request): array
    {
        $name = $params['name'] ?? null;
        $tool = is_string($name) ? $this->registry->find($name) : null;
        if ($tool === null) {
            return $this->error($id, self::INVALID_PARAMS, 'Nepoznat alat.');
        }
        $args = $params['arguments'] ?? [];
        if (!is_array($args) || (array_is_list($args) && $args !== [])) {
            return $this->error($id, self::INVALID_PARAMS, 'Argumenti moraju biti objekat.');
        }
        $unknown = array_diff(array_keys($args), array_keys($tool->properties()), $tool->isWrite() ? ['confirm_token'] : []);
        if ($unknown !== []) {
            return $this->error($id, self::INVALID_PARAMS, 'Nepoznat argument: '.(string) reset($unknown).'.');
        }

        $started = microtime(true);
        $ctx = new ToolContext($user, $token, Redactor::fromConfig());
        $outcome = 'ok';
        $payload = [];
        $isError = false;

        try {
            if (!Gate::forUser($user)->allows($tool->permission())) {
                if ($tool->isWrite()) {
                    $this->logWriteDenied($request, $tool, $ctx, 'permission');
                }
                throw new ToolException('Nemate potrebnu dozvolu ('.$tool->permission().').');
            }
            $payload = $tool->isWrite() ? $this->runWrite($tool, $args, $ctx, $request) : $tool->run($args, $ctx);
        } catch (ToolException $e) {
            $isError = true;
            $outcome = 'refused';
            $payload = ['error' => $e->getMessage()];
        } catch (Throwable $e) {
            // Neočekivana greška (npr. poslije potrošene potvrde i kape): poziv mora ostaviti trag, bez argumenata, slika i URL-ova.
            try {
                $this->audit->log('mcp.tool_call', 'MCP alat: '.$tool->name(), null, null, null, [
                    'source' => 'mcp', 'tool' => $tool->name(), 'write' => $tool->isWrite(), 'arguments' => [], 'outcome' => 'error',
                    'duration_ms' => (int) round((microtime(true) - $started) * 1000), 'token_name' => $token->name, 'token_id' => $token->id,
                ], $user, $request, 'error');
            } catch (Throwable $auditFailure) {
                report($auditFailure);
            }
            throw $e;
        }

        // Revizija je obavezna: ako se ne upiše, podaci se ne vraćaju.
        $this->audit->log(
            'mcp.tool_call',
            'MCP alat: '.$tool->name(),
            null,
            null,
            null,
            [
                'source' => 'mcp',
                'tool' => $tool->name(),
                'write' => $tool->isWrite(),
                'arguments' => $this->auditArguments($args),
                'outcome' => $outcome,
                'rows' => isset($payload['data']) && is_array($payload['data']) && array_is_list($payload['data']) ? count($payload['data']) : null,
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'token_name' => $token->name,
                'token_id' => $token->id,
            ],
            $user,
            $request,
            $isError ? 'warning' : 'info',
        );

        return $this->result($id, [
            'content' => [['type' => 'text', 'text' => (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR)]],
            'structuredContent' => $payload,
            'isError' => $isError,
        ]);
    }

    /** @param array<string,mixed> $args @return array<string,mixed> */
    private function runWrite(Tool $tool, array $args, ToolContext $ctx, Request $request): array
    {
        if (!config('mcp.write_enabled')) {
            $this->logWriteDenied($request, $tool, $ctx, 'write_disabled');
            throw new ToolException('Pisanje preko MCP-a je isključeno.');
        }
        if (!in_array(McpTokenService::ABILITY_WRITE, (array) $ctx->token->abilities, true)) {
            $this->logWriteDenied($request, $tool, $ctx, 'missing_ability');
            throw new ToolException('Token nema sposobnost mcp:write.');
        }
        $confirmation = $args['confirm_token'] ?? null;
        if (!is_string($confirmation) || $confirmation === '') {
            return [
                'requires_confirmation' => true,
                'preview' => $tool->preview($args, $ctx),
                'confirm_token' => $this->writeGuard->issueConfirmation((int) $ctx->token->id, $tool->name(), $args),
                'expires_in_seconds' => (int) config('mcp.confirmation_ttl_seconds', 300),
                'note' => 'Ništa nije izmijenjeno. Za izvršenje ponovite poziv sa istim argumentima i ovim confirm_token.',
            ];
        }
        if (!$this->writeGuard->verifyConfirmation($confirmation, (int) $ctx->token->id, $tool->name(), $args)) {
            $this->logWriteDenied($request, $tool, $ctx, 'confirmation_invalid');
            throw new ToolException('Potvrda nije ispravna ili je istekla.');
        }
        if (!$this->writeGuard->redeem($confirmation)) {
            $this->logWriteDenied($request, $tool, $ctx, 'confirmation_reused');
            throw new ToolException('Potvrda je već iskorištena.');
        }
        if (!$this->writeGuard->consume((int) $ctx->user->id)) {
            $this->logWriteDenied($request, $tool, $ctx, 'daily_cap');
            throw new ToolException('Dnevna kapa pisanja je potrošena; pokušajte sutra.');
        }
        unset($args['confirm_token']);

        return $tool->run($args, $ctx);
    }

    /** Odbijeno pisanje ide u sigurnosni dnevnik: alat, razlog i ID zapisa tokena, nikad sam token ni argumenti. */
    private function logWriteDenied(Request $request, Tool $tool, ToolContext $ctx, string $reason): void
    {
        $this->security->log('mcp.write_denied', 'warning', $request, [
            'tool' => $tool->name(),
            'reason' => $reason,
            'key_id' => $ctx->token->id,
            'user_id' => $ctx->user->id,
        ]);
    }

    /** @param array<string,mixed> $args @return array<string,mixed> */
    private function auditArguments(array $args): array
    {
        $clean = [];
        foreach ($args as $key => $value) {
            if (is_string($key) && ($key === 'confirm_token' || FieldSpec::isSecretKey($key))) {
                $clean[$key] = '[REDACTED]';
            } elseif (is_string($value)) {
                $clean[$key] = mb_substr($value, 0, 200);
            } elseif (is_scalar($value) || $value === null) {
                $clean[$key] = $value;
            } else {
                $clean[$key] = '[složena vrijednost]';
            }
        }

        return $clean;
    }

    /** @return array<string,mixed> */
    private function result(int|string|null $id, mixed $result): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
    }

    /** @return array<string,mixed> */
    public function error(int|string|null $id, int $code, string $message): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
    }
}
