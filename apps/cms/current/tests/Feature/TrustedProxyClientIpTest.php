<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Behind Cloudflare the TCP peer is an edge server. The client IP is taken from
 * X-Forwarded-For only when the peer is inside a configured Cloudflare range.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class TrustedProxyClientIpTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/__client-ip', static fn () => response()->json([
            'ip' => request()->ip(),
            'host' => request()->getHost(),
        ]));
    }

    public function test_cloudflare_ipv4_peer_exposes_forwarded_client_ip(): void
    {
        $this->assertSame('203.0.113.9', $this->probe('173.245.48.5', '203.0.113.9')['ip']);
    }

    public function test_cloudflare_ipv6_peer_exposes_forwarded_client_ip(): void
    {
        $this->assertSame('203.0.113.9', $this->probe('2606:4700::1111', '203.0.113.9')['ip']);
    }

    public function test_non_cloudflare_peer_cannot_forge_client_ip(): void
    {
        $this->assertSame('198.51.100.7', $this->probe('198.51.100.7', '203.0.113.9')['ip']);
    }

    public function test_forwarded_host_is_never_trusted(): void
    {
        $result = $this->probe('173.245.48.5', '203.0.113.9', ['X-Forwarded-Host' => 'evil.example']);

        $this->assertSame('203.0.113.9', $result['ip']);
        $this->assertNotSame('evil.example', $result['host']);
    }

    public function test_extra_proxy_range_from_environment_is_added_to_the_config(): void
    {
        $this->assertNotContains('192.0.2.0/24', config('trustedproxy.proxies'));
        $this->assertSame([], config('trustedproxy.extra'));

        $config = $this->configWithExtra(' 192.0.2.0/24 , 2001:db8::/32 ,,*, REMOTE_ADDR');

        $this->assertSame(['192.0.2.0/24', '2001:db8::/32'], $config['extra']);
        $this->assertSame(array_merge($config['cloudflare'], $config['extra']), $config['proxies']);
        $this->assertContains('173.245.48.0/20', $config['proxies']);
    }

    public function test_extra_proxy_range_makes_that_peer_trusted(): void
    {
        $this->assertSame('192.0.2.10', $this->probe('192.0.2.10', '203.0.113.9')['ip']);

        config()->set('trustedproxy.proxies', array_merge(config('trustedproxy.cloudflare'), ['192.0.2.0/24']));

        $this->assertSame('203.0.113.9', $this->probe('192.0.2.10', '203.0.113.9')['ip']);
    }

    /**
     * @param array<string, string> $headers
     * @return array{ip: string, host: string}
     */
    private function probe(string $peer, string $forwardedFor, array $headers = []): array
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $peer])
            ->withHeaders($headers + ['X-Forwarded-For' => $forwardedFor])
            ->get('/__client-ip')
            ->assertOk()
            ->json();
    }

    /** @return array{cloudflare: array<int, string>, extra: array<int, string>, proxies: array<int, string>} */
    private function configWithExtra(string $value): array
    {
        // The key is unset in the test environment (asserted by the caller), so cleanup is a plain unset.
        putenv('TRUSTED_PROXIES_EXTRA='.$value);
        $_ENV['TRUSTED_PROXIES_EXTRA'] = $_SERVER['TRUSTED_PROXIES_EXTRA'] = $value;

        try {
            return require base_path('config/trustedproxy.php');
        } finally {
            putenv('TRUSTED_PROXIES_EXTRA');
            unset($_ENV['TRUSTED_PROXIES_EXTRA'], $_SERVER['TRUSTED_PROXIES_EXTRA']);
        }
    }
}
