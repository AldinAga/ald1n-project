<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderShipment;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\OrderAccessService;
use App\Services\OperationalNotificationService;
use App\Services\OrderIndexService;
use App\Services\PushEventCategory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** @author Ald1n <https://ald1n.com> */
final class ShipmentOverdueRemindersCommand extends Command
{
    private const MARKER = 'order.shipment_overdue_reminder';

    protected $signature = 'app:shipment-overdue-reminders';

    protected $description = 'Jednom po pošiljci javi odgovornom administratoru i Super Administratorima da isporuka kasni duže od 2 dana';

    public function handle(OperationalNotificationService $notifications, AuditLogger $audit, OrderAccessService $access): int
    {
        $recipients = User::query()->where('status', 'active')->whereNull('retired_at')
            ->whereHas('role', static fn ($role) => $role->whereIn('slug', ['admin', 'superadmin']))
            ->with('role')->get();
        $sent = 0;
        foreach (OrderIndexService::applyShippingOverdue(Order::query()->operational())->pluck('id') as $orderId) {
            // Oznaka se upisuje prije slanja (najviše jednom), a red porudžbine ne ostaje zaključan dok radi SMTP.
            $order = DB::transaction(function () use ($orderId, $audit, $access, $recipients): ?Order {
                $order = OrderIndexService::applyShippingOverdue(Order::query()->operational())->whereKey($orderId)->lockForUpdate()->first();
                $shipment = $order?->shipment()->first();
                // Bez primaoca koji može otvoriti narudžbu oznaka se ne troši.
                if (!$shipment instanceof OrderShipment || $this->alreadyReminded($shipment)
                    || !$recipients->contains(static fn (User $user): bool => $access->canManage($order, $user))) {
                    return null;
                }
                $audit->log(self::MARKER, 'Podsjetnik za neisporučenu pošiljku '.$order->order_number, $shipment);

                return $order;
            }, 5);
            if (!$order instanceof Order) {
                continue;
            }

            $title = 'Isporuka kasni';
            $message = 'Porudžbina '.$order->order_number.' je poslata prije više od 2 dana, a isporuka nije potvrđena.';
            foreach ($recipients->filter(static fn (User $user): bool => $access->canManage($order, $user)) as $recipient) {
                $extra = ['severity' => 'warning', 'icon' => 'truck', '_mandatory' => true];
                // E-mail ide odvojeno: pad SMTP-a ne smije preskočiti push.
                $notifications->order($recipient, PushEventCategory::SHIPMENT_OVERDUE, $title, $message, $order, $extra + ['_in_app' => true, '_email' => false, '_push' => true]);
                $notifications->order($recipient, PushEventCategory::SHIPMENT_OVERDUE, $title, $message, $order, $extra + ['_in_app' => false, '_email' => true, '_push' => false]);
            }
            $sent++;
        }
        $this->info('Podsjetnici: '.$sent);

        return self::SUCCESS;
    }

    /** Ponovno slanje poslije povrata mijenja isti red, pa vrijedi samo oznaka novija od zadnje evidencije slanja. */
    private function alreadyReminded(OrderShipment $shipment): bool
    {
        $logs = AuditLog::query()->where('auditable_type', $shipment->getMorphClass())->where('auditable_id', $shipment->getKey());
        $recordedId = (int) (clone $logs)->where('action', 'order.shipment_recorded')->max('id');

        return $logs->where('action', self::MARKER)->where('id', '>', $recordedId)->exists();
    }
}
