<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOwnOrderRequest;
use App\Models\BankAccount;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CatalogAccessService;
use App\Services\IpsPaymentPayloadService;
use App\Services\OrderAmendmentService;
use App\Services\OrderDetailPresenter;
use App\Services\OrderDetailService;
use App\Services\OrderService;
use App\Services\OrderCartService;
use App\Services\OrderTimelineService;
use App\Services\OrderWorkflowService;
use App\Support\ViewValue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

final class OrderController extends Controller
{
    private ?Throwable $lastDetailRenderException = null;

    public function index(Request $request): View
    {
        $query = Order::query()->operational()
            ->where('user_id', $request->user()->id)
            ->with(['commission', 'supplier'])
            ->latest('id');
        // Kartice dashboarda vode ovamo sa ?status=; isti uslov kojim su izbrojane (ADM-01).
        $status = (string) $request->query('status', '');
        if (in_array($status, ['new', 'confirmed', 'shipped'], true)) {
            \App\Services\OrderIndexService::applyStatusFilter($query, $status);
        } else {
            $status = '';
        }

        return view('orders.index', [
            'orders' => $query->paginate(30)->withQueryString(),
            'statusFilter' => $status,
        ]);
    }

    public function create(
        Request $request,
        CatalogAccessService $access,
        OrderCartService $cart,
    ): View {
        $query = Product::query()
            ->publiclyVisible()
            ->where('stock_quantity', '>', 0)
            ->orderBy('name');
        $access->apply($query, $request->user());

        $products = $query->get([
            'id',
            'sku',
            'name',
            'price_amount',
            'price_currency',
            'stock_quantity',
        ]);

        $selectedProductId = (int) $request->integer('product');
        $checkoutFromCart = $request->boolean('from_cart');
        $prefilledItems = [];

        if ($checkoutFromCart) {
            $available = $products->keyBy('id');
            foreach ($cart->quantities($request) as $productId => $quantity) {
                if (!$available->has($productId)) {
                    continue;
                }
                $prefilledItems[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                ];
            }
            $checkoutFromCart = $prefilledItems !== [];
        } elseif ($selectedProductId > 0) {
            $prefilledItems[] = [
                'product_id' => $selectedProductId,
                'quantity' => 1,
            ];
        }

        $orderRowCount = max(5, min(50, count($prefilledItems)));

        return view('orders.create', [
            'products' => $products,
            'bankAccounts' => BankAccount::query()->where('is_active', true)->orderBy('label')->get(),
            'selectedProductId' => $selectedProductId,
            'prefilledItems' => $prefilledItems,
            'orderRowCount' => $orderRowCount,
            'checkoutFromCart' => $checkoutFromCart,
            'idempotencyKey' => (string) Str::uuid(),
            'suppliers' => User::query()
                ->where('status', 'active')
                ->whereHas('role', static fn ($role) => $role->whereIn('slug', ['superadmin', 'admin']))
                ->with('role')
                ->get()
                ->sortBy(static fn (User $supplier): int => $supplier->hasRole('superadmin') ? 0 : 1)
                ->values(),
        ]);
    }

    public function store(
        StoreOrderRequest $request,
        OrderService $orders,
        OrderCartService $cart,
    ): RedirectResponse {
        $data = $request->validated();
        $order = $orders->create($request->user(), $data, (string) $data['idempotency_key']);

        if ((bool) ($data['cart_checkout'] ?? false)) {
            $cart->clear($request);
        }

        return redirect()->route('orders.show', $order)->with('status', 'Porudžbina '.$order->order_number.' je uspešno kreirana i lager je rezervisan.');
    }

    public function show(
        Request $request,
        Order $order,
        OrderDetailService $details,
        OrderDetailPresenter $presenter,
        OrderTimelineService $timeline,
        IpsPaymentPayloadService $ips,
    ): Response {
        $this->lastDetailRenderException = null;

        /** @var User $actor */
        $actor = $request->user();
        abort_unless((int) $order->user_id === (int) $actor->id, 404);

        try {
            $warnings = $details->prepare($order, false);
        } catch (Throwable $exception) {
            $this->safeLog('User order relation preparation nije uspeo.', $exception, $actor, $order);
            $this->ensureDetailRelations($order);
            $warnings = ['Pojedini podaci porudžbine trenutno nisu dostupni.'];
        }

        try {
            $timelineEvents = $timeline->build($order, false);
        } catch (Throwable $exception) {
            $this->safeLog('User order timeline nije uspeo.', $exception, $actor, $order);
            $timelineEvents = collect();
            $warnings[] = 'Praćenje porudžbine trenutno nije dostupno.';
        }

        try {
            $ipsPayload = $ips->forDisplay($order);
        } catch (Throwable $exception) {
            $this->safeLog('User order IPS payload nije uspeo.', $exception, $actor, $order);
            $ipsPayload = null;
            $warnings[] = 'IPS podaci trenutno nisu dostupni.';
        }

        try {
            $detail = $presenter->user(
                $order,
                $actor,
                $timelineEvents,
                $ipsPayload,
                array_values(array_unique($warnings)),
            );
            $html = view('orders.show', ['detail' => $detail])->render();

            return response($html, 200);
        } catch (Throwable $exception) {
            $this->lastDetailRenderException = $exception;
            $incident = (string) Str::uuid();
            $this->safeLog('User order detail render nije uspeo. Incident '.$incident.'.', $exception, $actor, $order);

            try {
                return response(
                    $this->fallbackDetailHtml($order, $incident),
                    200,
                    [
                        'Content-Type' => 'text/html; charset=UTF-8',
                        'X-Ald1n-Detail-Fallback' => '1',
                        'X-Ald1n-Incident' => $incident,
                    ],
                );
            } catch (Throwable $fallbackException) {
                $this->safeLog('User order emergency fallback nije uspeo. Incident '.$incident.'.', $fallbackException, $actor, $order);

                return response(
                    '<!doctype html><html lang="sr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Porudžbina u bezbednom režimu</title></head><body style="margin:0;background:#20262d;color:#eef2f7;font-family:Arial,sans-serif"><main style="max-width:760px;margin:8vh auto;padding:32px;border:1px solid #46515e;border-radius:18px;background:#2b323a"><h1>Porudžbina je otvorena u bezbednom režimu</h1><p>Administrator može proveriti detalj komandom <code>php artisan app:orders-doctor --render --order-id='.(int) $order->getKey().'</code>.</p><p>Incident: <strong>'.e($incident).'</strong></p></main></body></html>',
                    200,
                    [
                        'Content-Type' => 'text/html; charset=UTF-8',
                        'X-Ald1n-Detail-Fallback' => '1',
                        'X-Ald1n-Incident' => $incident,
                    ],
                );
            }
        }
    }


    public function edit(
        Request $request,
        Order $order,
        OrderAmendmentService $amendments,
    ): View {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless((int) $order->user_id === (int) $actor->id, 404);
        if (!$amendments->canAmend($order, $actor)) {
            abort(409, 'Porudžbina više ne može da se menja jer je poslata, završena ili otkazana.');
        }
        $order->loadMissing('items');

        return view('orders.edit', [
            'order' => $order,
            'items' => $order->items,
            'editToken' => app(\App\Services\OrderVersionService::class)->token($order),
            'idempotencyKey' => (string) Str::uuid(),
            'searchUrl' => route('catalog.quick-search'),
        ]);
    }

    public function update(
        UpdateOwnOrderRequest $request,
        Order $order,
        OrderAmendmentService $amendments,
    ): RedirectResponse {
        $data = $request->validated();
        $idempotencyKey = trim((string) ($data['idempotency_key'] ?? ''));
        if ($idempotencyKey === '') {
            throw \Illuminate\Validation\ValidationException::withMessages(['idempotency_key' => 'Idempotency ključ je obavezan.']);
        }
        unset($data['idempotency_key']);
        try {
            $updated = $amendments->amend($order, $request->user(), $data, $idempotencyKey);
        } catch (\Symfony\Component\HttpKernel\Exception\ConflictHttpException $exception) {
            return redirect()->route('orders.edit', $order)
                ->withErrors(['order' => $exception->getMessage()])
                ->withInput($request->except(['expected_edit_token', 'idempotency_key']));
        }

        return redirect()->route('orders.show', $updated)->with('status', 'Izmene porudžbine su sačuvane. Administrator će proveriti poslednju verziju pre slanja.');
    }

    public function lastDetailRenderException(): ?Throwable
    {
        return $this->lastDetailRenderException;
    }

    public function cancel(Request $request, Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:1000']]);
        $workflow->cancelOwn($order, $request->user(), (string) $validated['reason']);
        return redirect()->route('orders.show', $order)->with('status', 'Porudžbina je otkazana, a rezervisani lager je vraćen. Novu porudžbinu možeš poslati u bilo kom trenutku.');
    }

    private function safeLog(string $message, Throwable $exception, User $actor, Order $order): void
    {
        try {
            Log::error($message, [
                'order_id' => $order->id,
                'user_id' => $actor->id,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);
        } catch (Throwable) {
            // Logging ne sme prikriti originalni problem detalja porudžbine.
        }
    }

    private function ensureDetailRelations(Order $order): void
    {
        foreach (['items', 'documents', 'statusHistory', 'assignments', 'payments', 'internalNotes'] as $relation) {
            if (!$order->relationLoaded($relation)) {
                $order->setRelation($relation, collect());
            }
        }

        foreach (['user', 'supplier', 'bankAccount', 'acceptedBy', 'assignedBy', 'completedBy', 'reopenedBy', 'commission', 'delivery'] as $relation) {
            if (!$order->relationLoaded($relation)) {
                $order->setRelation($relation, null);
            }
        }
    }

    private function fallbackDetailHtml(Order $order, string $incident): string
    {
        $items = $order->relationLoaded('items') && $order->items instanceof Collection
            ? $order->items
            : collect();

        $rows = '';
        foreach ($items as $item) {
            $rows .= '<tr><td>'.e((string) ($item->product_name ?? 'Artikal')).'</td>'
                .'<td>'.e((string) ($item->quantity ?? 0)).'</td>'
                .'<td>'.e(number_format((float) ($item->line_total_rsd ?? 0), 2, ',', '.')).' RSD</td></tr>';
        }
        if ($rows === '') {
            $rows = '<tr><td colspan="3">Stavke trenutno nisu dostupne.</td></tr>';
        }

        $back = ViewValue::route('orders.index') ?? '/orders';

        return '<!doctype html><html lang="sr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Porudžbina '.e((string) $order->order_number).'</title>'
            .'<style>body{margin:0;background:#20262d;color:#eef2f7;font-family:Arial,sans-serif}main{max-width:960px;margin:4vh auto;padding:28px}.card{border:1px solid #46515e;border-radius:18px;background:#2b323a;padding:24px;margin-bottom:18px}.warn{background:#4b351d;border-color:#8b642d}a{color:#8bc6ff}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:10px;border-bottom:1px solid #46515e}</style></head><body><main data-order-user-detail-fallback="1">'
            .'<p><a href="'.e($back).'">← Moje porudžbine</a></p>'
            .'<section class="card warn"><strong>Detaljni prikaz je privremeno prešao u bezbedni režim.</strong><p>Incident: <strong>'.e($incident).'</strong></p></section>'
            .'<section class="card"><h1>'.e((string) $order->order_number).'</h1><p>Status: '.e((string) $order->status).' · Ukupno: '.e(number_format((float) $order->subtotal_rsd, 2, ',', '.')).' RSD</p></section>'
            .'<section class="card"><h2>Stavke</h2><table><thead><tr><th>Artikal</th><th>Količina</th><th>Ukupno</th></tr></thead><tbody>'.$rows.'</tbody></table></section>'
            .'</main></body></html>';
    }
}
