<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderPayment;
use App\Services\OrderAccessService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Centralni red uplata koje čekaju provjeru (status `submitted`).
 * Potvrda i odbijanje idu kroz postojeće rute admin.orders.payments.verify/reject,
 * pa poslovnu logiku i dalje vodi OrderPaymentService.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class PendingPaymentsController extends Controller
{
    public function __invoke(Request $request, OrderAccessService $access): View
    {
        $payments = OrderPayment::query()
            ->where('status', 'submitted')
            ->where('entry_type', 'payment')
            ->whereHas('order', fn ($orders) => $access->applyManagedScope($orders, $request->user()))
            ->with('order.user')
            ->orderBy('paid_at')
            ->orderBy('id')
            ->paginate(25);

        return view('admin.payments.pending', ['payments' => $payments]);
    }
}
