<?php

/**
 * MCP server (/mcp), faza 1: samo čitanje.
 *
 * Autor: Ald1n <https://ald1n.com>
 *
 * Sve vrijednosti ispod su DEFAULTI koje vlasnik može promijeniti u .env.
 * Defaulti koje je vlasnik potvrdio ili ostavio otvorenim:
 *  - rok tokena: 30 dana (nije konačna odluka, vlasnik može promijeniti MCP_TOKEN_TTL_DAYS)
 *  - dnevna kapa pisanja: 200 po tokenu (potvrđeno); faza 1 nema alata za pisanje
 *  - lični podaci kupaca idu AI dobavljaču po odluci vlasnika (MCP_REDACT_PII=false);
 *    za brzo gašenje postaviti MCP_REDACT_PII=true. Tajne ne prolaze u oba režima.
 */
return [
    // Prekidač: bez MCP_ENABLED=true ruta /mcp odgovara 404.
    'enabled' => (bool) env('MCP_ENABLED', false),

    // U produkciji se zahtijeva HTTPS (zaglavlje X-Forwarded-Proto se uvažava).
    'require_https' => (bool) env('MCP_REQUIRE_HTTPS', env('APP_ENV') === 'production'),

    // Origin zaglavlje (protiv DNS rebinding napada): zahtjev sa Origin-om koji nije na spisku se odbija.
    // Klijenti koji nisu preglednici (Claude desktop, mobilna aplikacija, konektori) ne šalju Origin.
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('MCP_ALLOWED_ORIGINS', ''))))),

    // Rok tokena u danima (default 30; vlasnik može promijeniti).
    'token_ttl_days' => max(1, (int) env('MCP_TOKEN_TTL_DAYS', 30)),

    // Gornja granica roka tokena u danima (mcp:token --days; duzi rok se odbija).
    'token_max_days' => max(1, (int) env('MCP_TOKEN_MAX_DAYS', 90)),

    // Ograničenje zahtjeva po tokenu u minuti, i po IP-u za neuspjele prijave.
    'rate_limit_per_minute' => max(1, (int) env('MCP_RATE_LIMIT_PER_MINUTE', 60)),
    'auth_failures_per_minute' => max(1, (int) env('MCP_AUTH_FAILURES_PER_MINUTE', 20)),

    // Gornja granica stranice u alatima za listanje.
    'max_page_size' => max(1, (int) env('MCP_MAX_PAGE_SIZE', 50)),
    'default_page_size' => max(1, (int) env('MCP_DEFAULT_PAGE_SIZE', 25)),

    // Pseudonimizacija: false = lični podaci kupaca se vraćaju (odluka vlasnika 13.12.2026),
    // true = samo ID-evi i brojevi narudžbi. Tajne se nikad ne vraćaju.
    'redact_pii' => (bool) env('MCP_REDACT_PII', false),

    // Pisanje: faza 1 nema nijedan alat za pisanje; ovo je spremno za kasnije faze.
    'write_enabled' => (bool) env('MCP_WRITE_ENABLED', false),
    'write_daily_cap' => max(1, (int) env('MCP_WRITE_DAILY_CAP', 200)),
    'confirmation_ttl_seconds' => 300,

    // Slike (product_create, product_images_add): zbir base64 slika u jednom pozivu (u bajtovima nakon dekodiranja).
    // Tijelo zahtjeva ograničava PHP post_max_size na serveru (Laravel ga ne može podići), a poziv se šalje dvaput
    // (pregled i potvrda), pa je default 5 MB (oko 6,7 MB base64) da stane u uobičajenih 8 MB.
    'image_call_max_bytes' => max(1024, (int) env('MCP_IMAGE_CALL_MAX_BYTES', 5 * 1024 * 1024)),
    'image_fetch_timeout_seconds' => max(2, (int) env('MCP_IMAGE_FETCH_TIMEOUT', 8)),

    'protocol_versions' => ['2025-06-18', '2025-03-26', '2024-11-05'],
    'server_name' => 'ald1n-cms',
    'server_version' => '1.0.0-phase1',
];
