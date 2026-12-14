<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductInlineUpdateRequest;
use App\Models\Product;
use App\Services\ProductAdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

final class ProductInlineUpdateController extends Controller
{
    public function __invoke(ProductInlineUpdateRequest $request, Product $product, ProductAdminService $service): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        $updated = $service->updatePriceStock($product, $data, $request->user(), (int) $data['version']);

        if (!$request->expectsJson()) {
            return back()->with('status', 'Izmene su sačuvane.');
        }

        return response()->json([
            'message' => 'Izmene su sačuvane.',
            'product_id' => (int) $updated->id,
            'price_amount' => number_format((float) $updated->price_amount, 2, '.', ''),
            'price_currency' => (string) $updated->price_currency,
            'stock_quantity' => (int) $updated->stock_quantity,
            'low_stock' => (int) $updated->stock_quantity <= (int) $updated->low_stock_threshold,
            'version' => (int) $updated->updated_at?->getTimestamp(),
        ]);
    }
}
