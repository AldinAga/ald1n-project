<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\MobileDevice;
use App\Models\MobilePushOutbox;
use App\Models\Order;
use App\Models\ProductWarranty;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

final class MobilePushDispatcher
{
    public function __construct(private readonly ExpoPushTransport $transport, private readonly WarrantyExpiryRecipientPolicy $expiryPolicy) {}

    /** @return array{processed:int,sent:int,retried:int,failed:int} */
    public function dispatch(int $limit = 100): array
    {
        $result = ['processed' => 0, 'sent' => 0, 'retried' => 0, 'failed' => 0];
        if (!(bool) config('mobile.push.enabled', false)) {
            return $result;
        }

        $this->failStaleProcessingRows();

        $rows = MobilePushOutbox::query()
            ->where('status', 'pending')
            ->where(static function ($query): void {
                $query->whereNull('scheduled_for')->orWhere('scheduled_for', '<=', now());
            })
            ->orderBy('id')
            ->limit(max(1, min(500, $limit)))
            ->get();

        foreach ($rows as $row) {
            $claimed = MobilePushOutbox::query()
                ->whereKey($row->id)
                ->where('status', 'pending')
                ->update(['status' => 'processing', 'updated_at' => now()]);
            if ($claimed !== 1) {
                continue;
            }

            $row->refresh();
            $result['processed']++;
            try {
                // B910: re-authorize the live recipient and global push consent
                // for ALL queued events, not only warranty expiry notifications.
                $user = User::query()->find($row->user_id);
                if (!$user instanceof User || $user->status !== 'active' || $user->retired_at !== null) {
                    $this->fail($row, 'Push primalac vise nema aktivan nalog.');
                    $result['failed']++;
                    continue;
                }
                $preference = $user->notificationPreference()->first();
                $mandatory = $row->event === PushEventCategory::SHIPMENT_OVERDUE;
                $order = $mandatory ? Order::query()->find((int) ($row->data_json['order_id'] ?? 0)) : null;
                if ($mandatory && (!$order instanceof Order || !(new OrderAccessService())->canManage($order, $user))) {
                    $this->fail($row, 'Primalac vise nema pristup porudzbini.');
                    $result['failed']++;
                    continue;
                }
                if (!$mandatory && $preference?->push_enabled !== true) {
                    $this->fail($row, 'Push je iskljucen pre slanja.');
                    $result['failed']++;
                    continue;
                }
                // The expiry-specific opt-in remains independent from normal
                // warranty updates. For all OTHER events, a category opt-out
                // must cancel an already queued message as well.
                $event = (string) ($row->event ?? '');
                $isWarrantyExpiry = str_contains($event, 'warranty')
                    && (str_contains($event, 'expiry') || str_contains($event, 'expir'));
                if ($isWarrantyExpiry) {
                    $warrantyId = filter_var($row->data_json['warranty_id'] ?? null, FILTER_VALIDATE_INT);
                    $warranty = $warrantyId ? ProductWarranty::query()->find($warrantyId) : null;
                    if (!$warranty instanceof ProductWarranty
                        || !$this->expiryPolicy->allows($warranty, $user)) {
                        $this->fail($row, 'Opozvana saglasnost ili pristup garanciji pre push slanja.');
                        $result['failed']++;
                        continue;
                    }
                } elseif (!$mandatory) {
                    $category = PushEventCategory::fromEvent($event);
                    if ($preference->{$category} !== true) {
                        $this->fail($row, 'Kategorija obavestenja je iskljucena pre push slanja.');
                        $result['failed']++;
                        continue;
                    }
                    if ($event === 'order.shipment_tracking'
                        && $preference->shipment_tracking_channel === 'email') {
                        $this->fail($row, 'Push pracenje posiljke je iskljuceno pre slanja.');
                        $result['failed']++;
                        continue;
                    }
                }
                $outcome = $this->transport->send($row);
                if ($outcome['status'] === 'ok') {
                    $row->forceFill([
                        'status' => 'sent',
                        'attempt_count' => $row->attempt_count + 1,
                        'provider_ticket_id' => $outcome['ticket_id'],
                        'sent_at' => now(),
                        'receipt_due_at' => now()->addMinutes(max(1, (int) config('mobile.push.expo.receipt_delay_minutes', 15))),
                        'last_error' => null,
                    ])->save();
                    $result['sent']++;
                    continue;
                }

                if (($outcome['error_code'] ?? null) === 'DeviceNotRegistered') {
                    $this->disableDevice($row->mobile_device_id, $row->user_id, $this->deviceSnapshot($row));
                }

                if ($outcome['status'] === 'retry') {
                    if ($this->retry($row, (string) ($outcome['error'] ?? 'Privremena Expo Push greška.'))) {
                        $result['retried']++;
                    } else {
                        $result['failed']++;
                    }
                    continue;
                }

                $this->fail($row, (string) ($outcome['error'] ?? 'Expo Push poruka je odbijena.'));
                $result['failed']++;
            } catch (Throwable $exception) {
                if ($this->retry($row, $exception->getMessage())) {
                    $result['retried']++;
                } else {
                    $result['failed']++;
                }
                Log::warning('Mobile push dispatch exception.', [
                    'outbox_id' => $row->id,
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        return $result;
    }

    /** @return array{checked:int,delivered:int,retried:int,failed:int,missing:int} */
    public function checkReceipts(int $limit = 500): array
    {
        $result = ['checked' => 0, 'delivered' => 0, 'retried' => 0, 'failed' => 0, 'missing' => 0];
        if (!(bool) config('mobile.push.enabled', false)) {
            return $result;
        }

        $rows = MobilePushOutbox::query()
            ->where('status', 'sent')
            ->whereNotNull('provider_ticket_id')
            ->whereNotNull('receipt_due_at')
            ->where('receipt_due_at', '<=', now())
            ->orderBy('id')
            ->limit(max(1, min(1000, $limit)))
            ->get();

        if ($rows->isEmpty()) {
            return $result;
        }

        $outcome = $this->transport->receipts($rows->pluck('provider_ticket_id')->filter()->values()->all());
        if ($outcome['status'] !== 'ok') {
            $message = (string) ($outcome['error'] ?? 'Expo receipt servis trenutno nije dostupan.');
            foreach ($rows as $row) {
                $row->forceFill([
                    'receipt_due_at' => now()->addMinutes(5),
                    'last_error' => $message,
                ])->save();
            }
            return $result;
        }

        $receipts = $outcome['receipts'] ?? [];
        foreach ($rows as $row) {
            $result['checked']++;
            $ticketId = (string) $row->provider_ticket_id;
            $receipt = $receipts[$ticketId] ?? null;
            if (!is_array($receipt)) {
                $this->missingReceipt($row);
                $result['missing']++;
                continue;
            }

            $row->receipt_check_count++;
            $row->receipt_checked_at = now();
            if (($receipt['status'] ?? null) === 'ok') {
                $row->forceFill([
                    'status' => 'delivered',
                    'delivered_at' => now(),
                    'receipt_due_at' => null,
                    'last_error' => null,
                ])->save();
                $result['delivered']++;
                continue;
            }

            $code = trim((string) ($receipt['details']['error'] ?? ''));
            $message = trim((string) ($receipt['message'] ?? ($code !== '' ? $code : 'Expo Push receipt je vratio grešku.')));
            if ($code === 'DeviceNotRegistered') {
                $this->disableDevice($row->mobile_device_id, $row->user_id, $this->deviceSnapshot($row));
            }
            if ($code === 'MessageRateExceeded' && $this->retryFromReceipt($row, $message)) {
                $result['retried']++;
                continue;
            }

            $this->fail($row, $message);
            $result['failed']++;
        }

        return $result;
    }

    private function failStaleProcessingRows(): void
    {
        MobilePushOutbox::query()
            ->where('status', 'processing')
            ->where('updated_at', '<', now()->subMinutes(15))
            ->update([
                'status' => 'failed',
                'failed_at' => now(),
                'last_error' => 'Push dispatch je prekinut nakon slanja/claim koraka; red nije automatski ponovljen da se izbegne mogući duplikat.',
                'updated_at' => now(),
            ]);
    }

    private function retry(MobilePushOutbox $row, string $message): bool
    {
        $attempts = $row->attempt_count + 1;
        if ($attempts >= max(1, (int) config('mobile.push.expo.max_attempts', 5))) {
            $row->attempt_count = $attempts;
            $this->fail($row, $message);
            return false;
        }

        $seconds = min(3600, 15 * (2 ** min(7, $attempts)));
        $row->forceFill([
            'status' => 'pending',
            'attempt_count' => $attempts,
            'scheduled_for' => now()->addSeconds($seconds),
            'last_error' => $this->limitError($message),
        ])->save();
        return true;
    }

    private function retryFromReceipt(MobilePushOutbox $row, string $message): bool
    {
        if ($row->attempt_count >= max(1, (int) config('mobile.push.expo.max_attempts', 5))) {
            return false;
        }

        $row->forceFill([
            'status' => 'pending',
            'provider_ticket_id' => null,
            'sent_at' => null,
            'receipt_due_at' => null,
            'scheduled_for' => now()->addMinutes(2),
            'last_error' => $this->limitError($message),
        ])->save();
        return true;
    }

    private function missingReceipt(MobilePushOutbox $row): void
    {
        $row->receipt_check_count++;
        $row->receipt_checked_at = now();
        $sentAt = $row->sent_at instanceof Carbon ? $row->sent_at : null;
        if ($sentAt !== null && $sentAt->lt(now()->subHours(23))) {
            $this->fail($row, 'Expo Push receipt nije pronađen pre isteka 24h prozora.');
            return;
        }

        $row->receipt_due_at = now()->addMinutes(5);
        $row->last_error = 'Expo Push receipt još nije dostupan.';
        $row->save();
    }

    private function fail(MobilePushOutbox $row, string $message): void
    {
        $row->forceFill([
            'status' => 'failed',
            'failed_at' => now(),
            'receipt_due_at' => null,
            'last_error' => $this->limitError($message),
        ])->save();
    }

    // Receipt may arrive after a token changes on the same device/user.
    // Legacy rows without a snapshot retain the previously accepted behavior.
    private function deviceSnapshot(MobilePushOutbox $row): ?string
    {
        $data = $row->data_json;
        if (!is_array($data) || !array_key_exists(ExpoPushTransport::DEVICE_TOKEN_HASH_KEY, $data)) {
            return null;
        }

        return is_string($data[ExpoPushTransport::DEVICE_TOKEN_HASH_KEY])
            ? $data[ExpoPushTransport::DEVICE_TOKEN_HASH_KEY]
            : ''; // Invalid metadata: never disable a potentially refreshed token.
    }

    private function disableDevice(?int $deviceId, ?int $recipientId, ?string $tokenHash = null): void
    {
        if (!$deviceId || !$recipientId) {
            return;
        }
        // A stale receipt must never clear the token of a reassigned device.
        $query = MobileDevice::query()->whereKey($deviceId)->where('user_id', $recipientId);
        if ($tokenHash !== null) {
            if (!preg_match('/^[a-f0-9]{64}$/D', $tokenHash)) return;
            $query->where('push_token_hash', $tokenHash);
        }
        $query->update([
            'push_provider' => null,
            'push_token' => null,
            'push_token_hash' => null,
            'notifications_enabled' => false,
            'updated_at' => now(),
        ]);
    }

    private function limitError(string $message): string
    {
        return mb_substr(trim($message), 0, 2000);
    }
}
