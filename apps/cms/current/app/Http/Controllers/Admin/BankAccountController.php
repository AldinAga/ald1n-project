<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\BankAccountNumberService;
use App\Services\OperationalNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

final class BankAccountController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.bank-accounts', [
            'accounts' => BankAccount::query()->latest('updated_at')->get(),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeOwner($request);
        $data = $this->validated($request);
        $data['created_by'] = (int) $request->user()->getAuthIdentifier();
        $data['updated_by'] = $data['created_by'];
        $account = BankAccount::query()->create($data);
        $audit->log('bank_account.created', 'Žiro račun', $account, null, $account->toArray());
        $this->notifyOwners($request, 'created', 'Dodat je žiro račun', sprintf('Žiro račun „%s“ (%s) je dodat.', $account->label, $this->masked($account->account_number)));
        return back()->with('status', 'Žiro račun je dodat.');
    }

    public function update(Request $request, BankAccount $bankAccount, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeOwner($request);
        $before = $bankAccount->toArray();
        $data = $this->validated($request, $bankAccount);
        $data['updated_by'] = (int) $request->user()->getAuthIdentifier();
        $bankAccount->update($data);
        $audit->log('bank_account.updated', 'Žiro račun', $bankAccount, $before, $bankAccount->fresh()->toArray());
        $old = $this->masked((string) $before['account_number']);
        $new = $this->masked($bankAccount->account_number);
        $this->notifyOwners($request, 'updated', 'Izmenjen je žiro račun', sprintf('Žiro račun „%s“ (%s) je izmenjen.', $bankAccount->label, $before['account_number'] === $bankAccount->account_number ? $new : 'broj '.$old.' → '.$new));
        return back()->with('status', 'Žiro račun je izmenjen.');
    }

    public function destroy(Request $request, BankAccount $bankAccount, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeOwner($request);
        if ($bankAccount->orders()->exists()) {
            throw ValidationException::withMessages([
                'bank_account' => 'Račun se ne može obrisati jer ga koriste porudžbine. Deaktiviraj ga.',
            ]);
        }
        $before = $bankAccount->toArray();
        $bankAccount->delete();
        $audit->log('bank_account.deleted', 'Žiro račun', null, $before, null);
        $this->notifyOwners($request, 'deleted', 'Obrisan je žiro račun', sprintf('Žiro račun „%s“ (%s) je obrisan.', $before['label'], $this->masked((string) $before['account_number'])));
        return back()->with('status', 'Žiro račun je obrisan.');
    }

    /** Žiro račun određuje kuda ide uplata: menja ga samo SuperAdministrator (odluka vlasnika 01.12.2026). */
    private function authorizeOwner(Request $request): void
    {
        abort_unless($request->user()?->hasRole('superadmin') === true, 403);
    }

    /** Svaki aktivni SuperAdministrator saznaje za izmenu računa; broj je maskiran. Obaveštenje ne sme da obori izmenu. */
    private function notifyOwners(Request $request, string $change, string $title, string $message): void
    {
        try {
            $notifications = app(OperationalNotificationService::class);
            $owners = User::query()->where('status', 'active')->whereNull('retired_at')
                ->whereHas('role', static fn ($role) => $role->where('slug', 'superadmin'))->get();
            foreach ($owners as $owner) {
                $notifications->send($owner, [
                    'event' => 'payment.bank_account_'.$change,
                    'title' => $title,
                    'message' => $message.' Izmenu je uneo nalog: '.$request->user()->displayName().'.',
                    'url' => route('admin.settings.bank-accounts.index'),
                    'action_label' => 'Otvori žiro račune',
                    'icon' => 'wallet',
                    'severity' => 'warning',
                    '_in_app' => true,
                ]);
            }
        } catch (Throwable $exception) {
            Log::warning('Bank account change notification failed.', ['exception' => $exception::class]);
        }
    }

    private function masked(string $accountNumber): string
    {
        return substr($accountNumber, 0, 3).'-…-'.substr($accountNumber, -4);
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?BankAccount $account = null): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'recipient_name' => ['required', 'string', 'max:70'],
            'recipient_address' => ['nullable', 'string', 'max:70'],
            'account_number' => ['required', 'string', 'max:40'],
            'payment_code' => ['required', 'digits:3'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $numbers = app(BankAccountNumberService::class);
        $digits = $numbers->normalize((string) $data['account_number']);
        if ($digits === null) {
            throw ValidationException::withMessages([
                'account_number' => 'Broj žiro računa nije ispravan. Unesi format npr. 160-1234567890123-45.',
            ]);
        }
        if (!$numbers->passesMod97($digits)) {
            throw ValidationException::withMessages([
                'account_number' => 'Kontrolne cifre žiro računa nisu ispravne (MOD 97 provera nije prošla).',
            ]);
        }
        if (BankAccount::query()->where('account_number', $digits)->when($account, static fn ($query) => $query->whereKeyNot($account->id))->exists()) {
            throw ValidationException::withMessages([
                'account_number' => 'Ovaj žiro račun je već dodat.',
            ]);
        }
        $data['account_number'] = $digits;
        $data['account_number_display'] = $numbers->format($digits);
        $data['is_active'] = $request->boolean('is_active');
        $data['label'] = trim($data['label']);
        $data['recipient_name'] = trim($data['recipient_name']);
        $data['recipient_address'] = trim((string) ($data['recipient_address'] ?? '')) ?: null;
        return $data;
    }
}
