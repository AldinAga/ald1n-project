<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Admin\PendingPaymentsController as WebPendingPaymentsController;
use App\Http\Controllers\Controller;
use App\Models\OrderPayment;
use App\Services\OrderAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Red uplata na čekanju za mobilnu aplikaciju. Upit i doseg su isti kao na webu;
 * potvrda i odbijanje idu kroz postojeće rute detalja porudžbine.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class PendingPaymentsController extends Controller
{
    public function __invoke(Request $request, OrderAccessService $access): JsonResponse
    {
        $payments = WebPendingPaymentsController::pendingQuery($request->user(), $access)
            ->with('order.user')
            ->orderBy('paid_at')
            ->orderBy('id')
            ->paginate(25);

        return response()->json([
            'data' => $payments->getCollection()->map(static fn (OrderPayment $payment): array => [
                'id' => (int) $payment->id,
                'payment_number' => (string) $payment->payment_number,
                'amount_rsd' => (float) $payment->amount_rsd,
                'payment_method' => (string) $payment->payment_method,
                'paid_at' => optional($payment->paid_at)->toIso8601String(),
                'order' => [
                    'id' => (int) $payment->order_id,
                    'order_number' => (string) $payment->order?->order_number,
                    'customer_name' => (string) ($payment->order?->user?->displayName() ?: $payment->order?->shipping_full_name),
                ],
            ])->values(),
            'meta' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'total' => $payments->total(),
            ],
        ]);
    }
}
