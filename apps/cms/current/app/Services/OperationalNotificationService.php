<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\NotificationPreference;
use App\Models\Order;
use App\Models\OrderCommission;
use App\Models\ProductWarranty;
use App\Models\User;
use App\Notifications\OperationalNotification;
use Illuminate\Support\Facades\Log;
use Throwable;

final class OperationalNotificationService
{
    public function __construct(private readonly MobilePushOutboxService $push, private readonly WarrantyExpiryRecipientPolicy $expiryPolicy) {}
    public function shipmentTracking(User $recipient, Order $order, string $trackingNumber, ?string $courierName, ?string $trackingUrl, ?string $shippedAt): void
    {
        $preference = $this->preference($recipient);
        $channel = (string) ($preference->shipment_tracking_channel ?? 'both');
        if (!in_array($channel, ['push', 'email', 'both'], true)) {
            $channel = 'both';
        }

        $parts = ['Porudžbina '.$order->order_number.' je poslata.'];
        if (filled($courierName)) $parts[] = 'Kurir: '.$courierName.'.';
        $parts[] = 'Broj pošiljke: '.$trackingNumber.'.';

        $this->send($recipient, [
            'event' => 'order.shipment_tracking',
            'title' => 'Pošiljka je poslata',
            'message' => implode(' ', $parts),
            ...$this->orderTarget($recipient, $order),
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'action_label' => 'Otvori porudžbinu',
            'severity' => 'success',
            'icon' => 'truck',
            'tracking_number' => $trackingNumber,
            'courier' => $courierName,
            'tracking_url' => $trackingUrl,
            'shipped_at' => $shippedAt,
            '_in_app' => true,
            '_email' => in_array($channel, ['email', 'both'], true),
            '_push' => in_array($channel, ['push', 'both'], true),
        ]);
    }

    /** Admin stranica samo za onoga ko tom narudžbom upravlja; ostali (i admin kao kupac) idu na svoju. @return array{url:string,route:string} */
    private function orderTarget(User $recipient, Order $order): array
    {
        return (new OrderAccessService())->canManage($order, $recipient)
            ? ['url' => route('admin.orders.show', $order), 'route' => '/admin/orders/'.$order->id]
            : ['url' => route('orders.show', $order), 'route' => '/orders/'.$order->id];
    }

    /** @param array<string,mixed> $extra */
    public function order(User $recipient, string $event, string $title, string $message, Order $order, array $extra = []): void
    {
        $this->send($recipient, array_replace([
            'event' => $event,
            'title' => $title,
            'message' => $message,
            ...$this->orderTarget($recipient, $order),
            'action_label' => 'Otvori porudžbinu',
            'icon' => 'orders',
            'severity' => 'info',
            'order_id' => $order->id,
            'order_number' => $order->order_number,
        ], $extra));
    }

    /** @param array<string,mixed> $extra */
    public function commission(User $recipient, string $event, string $title, string $message, OrderCommission $commission, array $extra = []): void
    {
        $this->send($recipient, array_replace([
            'event' => $event,
            'title' => $title,
            'message' => $message,
            'url' => route('commissions.index'),
            'action_label' => 'Otvori moje provizije',
            'icon' => 'wallet',
            'severity' => $commission->status === 'paid' ? 'success' : 'info',
            'commission_id' => $commission->id,
            'order_id' => $commission->order_id,
        ], $extra));
    }

    /** Novi Google nalog na čekanju: SuperAdmin i Admini koji smeju da upravljaju korisnicima. Poziva se samo kad je nalog upravo kreiran. */
    public function googleRegistrationPending(User $pending): void
    {
        try {
            $recipients = User::query()
                ->where('status', 'active')
                ->whereNull('retired_at')
                ->whereHas('role', static fn ($query) => $query->whereIn('slug', ['admin', 'superadmin']))
                ->with('role')
                ->get()
                ->filter(static fn (User $user): bool => $user->hasPermission('system.manage_users'));
        } catch (Throwable $exception) {
            Log::warning('Google registration admin notification recipients could not be resolved.', [
                'user_id' => $pending->id,
                'exception' => $exception::class,
            ]);
            return;
        }

        foreach ($recipients as $recipient) {
            $this->send($recipient, [
                'event' => 'user.google_registration_pending',
                'title' => 'Novi Google nalog čeka odobrenje',
                'message' => $pending->displayName().' ('.$pending->email.') je poslao zahtev za nalog preko Google prijave.',
                'url' => route('admin.users.index', ['status' => 'pending']),
                'route' => '/admin/users',
                'action_label' => 'Otvori naloge na čekanju',
                'icon' => 'users',
                'severity' => 'info',
                'user_id' => $pending->id,
                '_in_app' => true,
                '_push' => false,
            ]);
        }
    }

    /**
     * Obavezna poruka svim aktivnim SuperAdministratorima (izmena žiro računa, neuobičajen kurs).
     * Ne zavisi od kategorije u podešavanjima obaveštenja; e-mail ide ako je taj kanal uključen na serveru.
     */
    public function securityNoticeToSuperadmins(string $event, string $title, string $message, string $url, string $actionLabel): void
    {
        try {
            $owners = User::query()->where('status', 'active')->whereNull('retired_at')
                ->whereHas('role', static fn ($role) => $role->where('slug', 'superadmin'))->get();
        } catch (Throwable $exception) {
            Log::warning('Security notice recipients could not be resolved.', ['event' => $event, 'exception' => $exception::class]);

            return;
        }
        foreach ($owners as $owner) {
            try {
                $this->send($owner, [
                    'event' => $event, 'title' => $title, 'message' => $message, 'url' => $url, 'action_label' => $actionLabel,
                    'icon' => 'alert', 'severity' => 'warning', '_mandatory' => true, '_in_app' => true, '_email' => true,
                ]);
            } catch (Throwable $exception) {
                // Jedan primalac ne sme da zaustavi ostale ni poslovnu izmenu.
                Log::warning('Security notice failed.', ['event' => $event, 'recipient_id' => $owner->id, 'exception' => $exception::class]);
            }
        }
    }

    /** @param array<string,mixed> $data */
    public function send(User $recipient, array $data): void
    {
        try {
            if ($recipient->status !== 'active') {
                return;
            }
            // Obavezne poruke ne gasi kategorija; oznaka ne ide u sačuvane podatke.
            $mandatory = ($data['_mandatory'] ?? false) === true;
            unset($data['_mandatory']);

            $preference = $this->preference($recipient);
            $event = (string) ($data['event'] ?? '');
            $isWarrantyExpiry = str_contains($event, 'warranty') && (str_contains($event, 'expiry') || str_contains($event, 'expir'));
            if ($isWarrantyExpiry) {
                // Fail closed even when a caller passes channel overrides or an arbitrary warranty ID.
                $warrantyId = filter_var($data['warranty_id'] ?? null, FILTER_VALIDATE_INT);
                $warranty = $warrantyId ? ProductWarranty::query()->find($warrantyId) : null;
                if (!$warranty instanceof ProductWarranty || !$this->expiryPolicy->allows($warranty, $recipient)) return;
            }
            // Expiry is a separate opt-in; ordinary warranty updates remain independently configurable.
            $category = $isWarrantyExpiry ? 'warranty_expiry_alerts' : $this->category($event);
            if (!$mandatory && !$this->categoryEnabled($preference, $category)) {
                return;
            }

            $data['_in_app'] = array_key_exists('_in_app', $data) ? (bool) $data['_in_app'] : (bool) $preference->in_app_enabled;
            $data['_email'] = array_key_exists('_email', $data) ? (bool) $data['_email'] : (bool) $preference->email_enabled;
            $data['_push'] = array_key_exists('_push', $data) ? (bool) $data['_push'] : (bool) ($preference->push_enabled ?? false);
            if ($isWarrantyExpiry) {
                // Per-channel preferences also apply when the scheduler explicitly supplies flags.
                $data['_in_app'] = $data['_in_app'] && (bool) $preference->in_app_enabled;
                $data['_email'] = $data['_email'] && (bool) $preference->email_enabled;
                $data['_push'] = $data['_push'] && (bool) ($preference->push_enabled ?? false);
            }
            if (!$data['_in_app'] && !$data['_email'] && !$data['_push']) {
                return;
            }

            if ($data['_in_app'] || $data['_email']) {
                $recipient->notify(new OperationalNotification($data));
            }
            if ($data['_push']) {
                $this->push->enqueue($recipient, $data);
            }
        } catch (Throwable $exception) {
            try {
                Log::warning('Operational notification failed.', [
                    'recipient_id' => $recipient->id,
                    'event' => $data['event'] ?? null,
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);
            } catch (Throwable) {
                // Notifications are non-blocking and must never rollback business operations.
            }
        }
    }

    private function preference(User $recipient): NotificationPreference
    {
        try {
            return $recipient->notificationPreference()->firstOrCreate([], [
                'in_app_enabled' => true,
                'email_enabled' => false,
                'push_enabled' => false,
                'order_updates' => true,
                'payment_alerts' => true,
                'document_updates' => true,
                'after_sales_updates' => true,
                'warranty_updates' => true,
                'warranty_expiry_alerts' => false,
                'service_updates' => true,
                'receivable_updates' => true,
                'commission_updates' => true,
                'stock_alerts' => $recipient->hasRole('admin', 'superadmin'),
                'daily_digest' => $recipient->hasRole('admin', 'superadmin'),
            ]);
        } catch (Throwable) {
            return new NotificationPreference([
                'in_app_enabled' => true,
                'email_enabled' => false,
                'push_enabled' => false,
                'order_updates' => true,
                'payment_alerts' => true,
                'document_updates' => true,
                'after_sales_updates' => true,
                'warranty_updates' => true,
                'warranty_expiry_alerts' => false,
                'service_updates' => true,
                'receivable_updates' => true,
                'commission_updates' => true,
                'stock_alerts' => true,
                'daily_digest' => true,
            ]);
        }
    }

    private function category(string $event): string
    {
        if (str_contains($event, 'daily_digest')) return 'daily_digest';
        if (str_contains($event, 'commission')) return 'commission_updates';
        if (str_contains($event, 'receivable') || str_contains($event, 'installment') || str_contains($event, 'collection')) return 'receivable_updates';
        if (str_contains($event, 'warranty') || str_contains($event, 'maintenance')) return 'warranty_updates';
        if (str_contains($event, 'field_work') || str_contains($event, 'service_visit')) return 'service_updates';
        if (str_contains($event, 'portal_message') || str_contains($event, 'after_sales') || str_contains($event, 'complaint') || str_contains($event, 'return')) return 'after_sales_updates';
        if (str_contains($event, 'invoice') || str_contains($event, 'document') || str_contains($event, 'proforma')) return 'document_updates';
        if (str_contains($event, 'payment') || str_contains($event, 'refund')) return 'payment_alerts';
        if (str_contains($event, 'stock') || str_contains($event, 'inventory') || str_contains($event, 'low_stock')) return 'stock_alerts';
        return 'order_updates';
    }

    private function categoryEnabled(NotificationPreference $preference, string $category): bool
    {
        return (bool) ($preference->{$category} ?? true);
    }
}
