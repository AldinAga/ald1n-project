<?php

declare(strict_types=1);

/**
 * Proxies whose X-Forwarded-For and X-Forwarded-Proto headers are believed.
 *
 * The site is served through Cloudflare, so the TCP peer is a Cloudflare edge
 * server and the real visitor is in X-Forwarded-For. Only the Cloudflare ranges
 * are trusted: never "*" and never REMOTE_ADDR, because a direct request to the
 * origin could then forge any client IP.
 *
 * The framework TrustProxies middleware reads the "proxies" key at request time.
 * Source: https://www.cloudflare.com/ips-v4 and https://www.cloudflare.com/ips-v6
 *
 * @author Ald1n <https://ald1n.com>
 */

$cloudflare = [
    '173.245.48.0/20',
    '103.21.244.0/22',
    '103.22.200.0/22',
    '103.31.4.0/22',
    '141.101.64.0/18',
    '108.162.192.0/18',
    '190.93.240.0/20',
    '188.114.96.0/20',
    '197.234.240.0/22',
    '198.41.128.0/17',
    '162.158.0.0/15',
    '104.16.0.0/13',
    '104.24.0.0/14',
    '172.64.0.0/13',
    '131.0.72.0/22',
    '2400:cb00::/32',
    '2606:4700::/32',
    '2803:f800::/32',
    '2405:b500::/32',
    '2405:8100::/32',
    '2a06:98c0::/29',
    '2c0f:f248::/32',
];

// Optional extra proxy addresses or CIDR ranges, comma separated. Empty by default.
$extra = array_values(array_diff(
    array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES_EXTRA', '')))),
    ['*', '**', 'REMOTE_ADDR'],
));

return [
    'cloudflare' => $cloudflare,
    'extra' => $extra,
    'proxies' => array_merge($cloudflare, $extra),
];
