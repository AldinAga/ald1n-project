<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mcp\McpTokenService;
use App\Models\User;
use App\Services\AdFeedTokenService;
use App\Services\AuditLogger;
use App\Services\UserRetirementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * SuperAdministrator screen "Integracije": MCP tokens and the trazimnudim feed token.
 * A raw token exists only in the response of the request that created it (never in the session, a log or the audit trail).
 *
 * @author Ald1n <https://ald1n.com>
 */
final class IntegrationsController extends Controller
{
    public function index(Request $request, AdFeedTokenService $feed): Response
    {
        $this->authorizeSuperadmin($request);

        return $this->page($feed, null);
    }

    public function issueMcp(Request $request, McpTokenService $tokens, AdFeedTokenService $feed, UserRetirementService $reauth, AuditLogger $audit): Response
    {
        $actor = $this->authorizeSuperadmin($request);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9 ._-]+$/'],
            'days' => ['required', 'integer', 'in:7,30,90'],
            'write' => ['nullable', 'boolean'],
            'current_password' => ['required', 'string', 'max:4096'],
        ], [
            'label.regex' => 'Oznaka sme sadržati samo slova, brojeve, razmak, tačku, donju crtu i crticu.',
            'current_password.required' => 'Unesite svoju lozinku.',
        ]);
        $reauth->confirmActorPassword($actor, (string) $data['current_password']);

        try {
            $new = $tokens->issue($actor, trim((string) $data['label']), (int) $data['days'], $request->boolean('write'));
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['days' => $e->getMessage()]);
        }

        $audit->log('integrations.mcp_issued', 'MCP pristup', null, null, [
            'ref_id' => $new->accessToken->getKey(),
            'oznaka' => $new->accessToken->name,
            'sposobnosti' => (array) $new->accessToken->abilities,
            'istice' => $new->accessToken->expires_at?->toDateTimeString(),
        ], user: $actor, request: $request);

        return $this->page($feed, [
            'kind' => 'mcp',
            'title' => 'MCP token je izdat',
            'token' => $new->plainTextToken,
            'meta' => 'Važi do '.$new->accessToken->expires_at?->format('d.m.Y H:i').' · '.(in_array(McpTokenService::ABILITY_WRITE, (array) $new->accessToken->abilities, true) ? 'čitanje i pisanje' : 'samo čitanje'),
            'warning' => 'Sačuvajte token sada. Ne može se ponovo prikazati; ako ga izgubite, opozovite ga i izdajte novi.',
        ]);
    }

    public function revokeMcp(Request $request, McpTokenService $tokens, AuditLogger $audit, int $token): RedirectResponse
    {
        $actor = $this->authorizeSuperadmin($request);
        $row = PersonalAccessToken::query()->where('name', 'like', McpTokenService::NAME_PREFIX.'%')->whereKey($token)->first();
        abort_if($row === null, 404);

        $tokens->revoke(null, (int) $row->getKey());
        $audit->log('integrations.mcp_revoked', 'MCP pristup', null, [
            'ref_id' => $row->getKey(),
            'oznaka' => $row->name,
        ], null, user: $actor, request: $request);

        return redirect()->route('admin.settings.integrations.index')->with('status', 'MCP token je opozvan.');
    }

    public function generateFeed(Request $request, AdFeedTokenService $feed, UserRetirementService $reauth, AuditLogger $audit): Response
    {
        $actor = $this->authorizeSuperadmin($request);
        $data = $request->validate(['current_password' => ['required', 'string', 'max:4096']], ['current_password.required' => 'Unesite svoju lozinku.']);
        $reauth->confirmActorPassword($actor, (string) $data['current_password']);

        $before = $feed->resolve()['source'];
        $raw = $feed->generate((int) $actor->getKey());
        $audit->log('integrations.feed_generated', 'Feed trazimnudim', null, ['izvor' => $before], ['izvor' => 'settings'], user: $actor, request: $request);

        return $this->page($feed, [
            'kind' => 'feed',
            'title' => 'Novi token feeda je generisan',
            'token' => $raw,
            'meta' => 'Partner ga šalje u zaglavlju Authorization: Bearer.',
            'warning' => 'Stari token (uključujući onaj iz .env) prestaje da važi odmah. Sačuvajte novi sada; ne može se ponovo prikazati.',
        ]);
    }

    public function revokeFeed(Request $request, AdFeedTokenService $feed, AuditLogger $audit): RedirectResponse
    {
        $actor = $this->authorizeSuperadmin($request);
        $before = $feed->resolve()['source'];
        $feed->revoke((int) $actor->getKey());
        $audit->log('integrations.feed_revoked', 'Feed trazimnudim', null, ['izvor' => $before], ['izvor' => 'revoked'], user: $actor, request: $request);

        return redirect()->route('admin.settings.integrations.index')->with('status', 'Token feeda je opozvan. Feed odgovara 401 dok se ne generiše novi.');
    }

    private function authorizeSuperadmin(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasRole('superadmin') && $user->status === 'active' && $user->retired_at === null, 403);

        return $user;
    }

    /** @param array<string,string>|null $reveal */
    private function page(AdFeedTokenService $feed, ?array $reveal): Response
    {
        $mcp = PersonalAccessToken::query()
            ->with('tokenable')
            ->where('name', 'like', McpTokenService::NAME_PREFIX.'%')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('id')
            ->get();

        $response = response()->view('admin.settings.integrations', [
            'mcpTokens' => $mcp,
            'mcpEnabled' => (bool) config('mcp.enabled'),
            'mcpWriteEnabled' => (bool) config('mcp.write_enabled'),
            'feedSource' => $feed->resolve()['source'],
            'feedChangedAt' => $feed->changedAt(),
            'feedLastCallAt' => $feed->lastCallAt(),
            'reveal' => $reveal,
        ]);
        // The page can carry a raw token: never cacheable, never kept by the browser history cache.
        $response->headers->set('Cache-Control', 'no-store, private, max-age=0');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
