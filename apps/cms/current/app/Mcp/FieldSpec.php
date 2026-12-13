<?php

declare(strict_types=1);

namespace App\Mcp;

use LogicException;

/**
 * Allowlist polja jednog alata (default-deny): kroz odgovor prolazi samo ono što je ovdje navedeno.
 *
 *  - safe:   poslovna polja, vraćaju se uvijek;
 *  - pii:    lični podaci kupaca/korisnika, vraćaju se samo kad je mcp.redact_pii=false;
 *  - text:   slobodan tekst (napomene, komentari): vraća se samo dužina, kao "<polje>_length";
 *  - nested: podliste (npr. stavke narudžbe) sa sopstvenom allowlistom.
 *
 * Tajne (lozinke, tokeni, hashevi, bankovni računi...) ne mogu ući u allowlistu: konstruktor baca izuzetak.
 */
final class FieldSpec
{
    /** Podniz u nazivu polja koji ga čini tajnim. */
    private const SECRET_SUBSTRINGS = [
        'password', 'passwd', 'secret', 'token', 'authorization', 'cookie', 'api_key', 'apikey',
        'private_key', 'app_key', 'passkey', 'credential', 'smtp', 'iban', 'account_number',
        'bank_account', 'proof_path', 'remember', 'recovery', 'hash', 'ip_address', 'user_agent',
    ];

    /** Cijeli segment (odvojen sa _) koji ga čini tajnim. */
    private const SECRET_SEGMENTS = ['otp', 'card', 'session', '2fa', 'pin', 'cvv'];

    /**
     * @param list<string> $safe
     * @param list<string> $pii
     * @param list<string> $text
     * @param array<string,FieldSpec> $nested
     */
    public function __construct(
        public readonly array $safe = [],
        public readonly array $pii = [],
        public readonly array $text = [],
        public readonly array $nested = [],
    ) {
        foreach ([...$safe, ...$pii, ...$text, ...array_keys($nested)] as $key) {
            if (self::isSecretKey((string) $key)) {
                throw new LogicException('Polje "'.$key.'" izgleda kao tajna i ne smije u MCP allowlistu.');
            }
        }
    }

    public static function isSecretKey(string $key): bool
    {
        $key = mb_strtolower($key);
        foreach (self::SECRET_SUBSTRINGS as $fragment) {
            if (str_contains($key, $fragment)) {
                return true;
            }
        }
        foreach (explode('_', $key) as $segment) {
            if (in_array($segment, self::SECRET_SEGMENTS, true)) {
                return true;
            }
        }

        return false;
    }

    /** Svi izlazni ključevi koje ova allowlista smije da proizvede (za testove). @return list<string> */
    public function outputKeys(bool $withPii = true): array
    {
        $keys = $this->safe;
        if ($withPii) {
            $keys = [...$keys, ...$this->pii];
        }
        foreach ($this->text as $key) {
            $keys[] = $key.'_length';
        }
        foreach (array_keys($this->nested) as $key) {
            $keys[] = (string) $key;
        }

        return array_values(array_unique($keys));
    }
}
