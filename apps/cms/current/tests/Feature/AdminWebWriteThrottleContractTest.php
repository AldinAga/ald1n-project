<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Svaka mutirajuća (POST/PUT/PATCH/DELETE) admin web ruta nosi throttle:admin-write,
 * osim ruta sa jasno navedenim razlogom u EXCEPTIONS. Lista se samo smanjuje:
 * ruta koja je dobila throttle mora da izađe iz liste.
 */
final class AdminWebWriteThrottleContractTest extends TestCase
{
    private const THROTTLE = 'throttle:admin-write';

    /**
     * Preostali dug, grupisan po razlogu. Slike, podešavanja, korisnici/grupe te provizije i uplate
     * vode drugi paketi izmena.
     *
     * @var list<string>
     */
    private const EXCEPTIONS = [
        // Slike artikla (paket za image servise)
        'admin.products.images.destroy', 'admin.products.images.primary', 'admin.products.images.reorder',
        'admin.products.images.rotate', 'admin.products.images.store',
        // Podešavanja (paket za settings kontrolere)
        'admin.settings.appearance.asset', 'admin.settings.appearance.update', 'admin.settings.automation.alerts.resolve',
        'admin.settings.automation.run', 'admin.settings.automation.update', 'admin.settings.bank-accounts.destroy',
        'admin.settings.bank-accounts.store', 'admin.settings.bank-accounts.update', 'admin.settings.documents.logo.destroy',
        'admin.settings.documents.update', 'admin.settings.exchange.automatic', 'admin.settings.exchange.manual',
        'admin.settings.exchange.refresh', 'admin.settings.smtp.test', 'admin.settings.system-health.backup',
        // Korisnici i grupe (paket za user servise)
        'admin.user-groups.destroy', 'admin.user-groups.store', 'admin.user-groups.update',
        'admin.users.store', 'admin.users.update',
        // Provizije i uplate (paket za payment/commission servise)
        'admin.commissions.bulk-pay', 'admin.commissions.transition',
        'admin.orders.payments.reject', 'admin.orders.payments.verify', 'admin.orders.payments.void',
    ];

    public function test_every_mutating_admin_web_route_is_throttled_or_listed(): void
    {
        $unthrottled = $this->unthrottledMutatingAdminRoutes();

        self::assertNotEmpty($this->mutatingAdminRoutes(), 'Nijedna mutirajuća admin ruta nije pronađena.');
        self::assertSame([], array_values(array_diff($unthrottled, self::EXCEPTIONS)), 'Mutirajuće admin rute bez throttle:admin-write.');
    }

    public function test_exception_list_has_no_stale_entries(): void
    {
        self::assertSame([], array_values(array_diff(self::EXCEPTIONS, $this->unthrottledMutatingAdminRoutes())),
            'Rute iz EXCEPTIONS koje više ne postoje ili već imaju throttle:admin-write treba izbaciti.');
    }

    public function test_procurement_and_service_part_writes_are_throttled(): void
    {
        $routes = app('router')->getRoutes();
        foreach ([
            'admin.service-part-purchases.order', 'admin.service-part-purchases.receive', 'admin.service-part-suppliers.store',
            'admin.service-parts.adjust', 'admin.field-operations.parts.reserve', 'admin.stock.adjust', 'admin.inventory.count',
        ] as $name) {
            $route = $routes->getByName($name);
            self::assertNotNull($route, $name);
            self::assertContains(self::THROTTLE, $route->gatherMiddleware(), $name);
        }
    }

    /** @return list<string> */
    private function mutatingAdminRoutes(): array
    {
        $names = [];
        foreach (app('router')->getRoutes() as $route) {
            $name = (string) $route->getName();
            if (str_starts_with($name, 'admin.') && array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']) !== []) {
                $names[] = $name;
            }
        }
        return $names;
    }

    /** @return list<string> */
    private function unthrottledMutatingAdminRoutes(): array
    {
        $names = [];
        foreach (app('router')->getRoutes() as $route) {
            $name = (string) $route->getName();
            if (str_starts_with($name, 'admin.')
                && array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']) !== []
                && !in_array(self::THROTTLE, $route->gatherMiddleware(), true)) {
                $names[] = $name;
            }
        }
        sort($names);
        return $names;
    }
}
