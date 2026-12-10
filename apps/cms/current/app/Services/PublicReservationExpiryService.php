<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Odluka vlasnika 10.12.2026: rezervacija lagera javne (retail) porudžbine ističe posle 24 h bez uplate i potvrde.
 * Istek je običan otkaz kroz OrderWorkflowService::cancel (razlog je obavezan, lager se vraća jednom, statusi i obaveštenja
 * ostaju isti); ovde se samo bira ko je istekao. Interne porudžbine, plaćene, potvrđene i poslate se ne diraju.
 */
final class PublicReservationExpiryService
{
    public const REASON = 'Rezervacija je istekla: porudžbina nije plaćena ni potvrđena u roku od %d h.';

    public function __construct(private readonly OrderWorkflowService $workflow) {}

    public static function ttlHours(): int
    {
        return max(1, (int) config('public_storefront.reservation_ttl_hours', 24));
    }

    /** @return int broj otkazanih porudžbina */
    public function expireDue(): int
    {
        $hours = self::ttlHours();
        $cutoff = now()->subHours($hours);
        $expired = 0;

        $this->eligible($cutoff)->orderBy('id')->pluck('id')->each(function (int $id) use ($cutoff, $hours, &$expired): void {
            try {
                $expired += DB::transaction(function () use ($id, $cutoff, $hours): int {
                    // Ponovna provera pod ključem: uplata ili potvrda koja je stigla posle prvog čitanja pobeđuje.
                    $order = $this->eligible($cutoff)->lockForUpdate()->find($id);
                    $actor = $order?->supplier_user_id ? User::query()->find($order->supplier_user_id) : null;
                    if (!$order instanceof Order || !$actor instanceof User) {
                        return 0;
                    }
                    $this->workflow->cancel($order, $actor, sprintf(self::REASON, $hours));

                    return 1;
                }, 5);
            } catch (Throwable $exception) {
                // Jedna loša porudžbina ne sme da zaustavi ostale; sledeći prolaz je ponovo pokušava.
                Log::warning('Public reservation expiry failed.', ['order_id' => $id, 'exception' => $exception]);
            }
        });

        return $expired;
    }

    /** @return \Illuminate\Database\Eloquent\Builder<Order> */
    private function eligible(\DateTimeInterface $cutoff): \Illuminate\Database\Eloquent\Builder
    {
        return Order::query()
            ->where('source_system', 'laravel')
            ->where('sales_channel', 'public_retail')
            ->where('status', 'new')
            ->where('payment_state', 'unpaid')
            ->where('paid_total_rsd', 0)
            ->where('inventory_state', 'reserved')
            ->where('inventory_reserved_at', '<=', $cutoff)
            ->whereNull('completed_at')
            ->whereNull('purged_at')
            ->whereDoesntHave('payments')
            ->whereDoesntHave('shipment');
    }
}
