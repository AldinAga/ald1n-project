<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class StockMovementController extends Controller
{
    public function __invoke(Request $request): View
    {
        $query = StockMovement::query()->with(['product', 'order', 'user'])->latest('id');
        if ($search = trim((string) $request->query('q'))) {
            $query->whereHas('product', static fn ($q) => $q->where('sku', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%'));
        }
        if ($type = trim((string) $request->query('type'))) {
            $query->where('movement_type', $type);
        }

        $sort = in_array($request->query('sort'), ['name', 'sku', 'stock'], true) ? (string) $request->query('sort') : 'stock';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $productsQuery = Product::query()
            ->when(trim((string) $request->query('q')) !== '', function ($q) use ($request): void {
                $search = trim((string) $request->query('q'));
                $q->where(fn ($nested) => $nested->where('sku', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%'));
            })
            ->when($request->query('level') === 'low', static fn ($q) => $q->whereColumn('stock_quantity', '<=', 'low_stock_threshold'))
            ->whereNull('deleted_at');
        if ($sort === 'stock') {
            // Zadano: nisko stanje prvo, zatim najmanja količina.
            $productsQuery->orderByRaw('CASE WHEN stock_quantity <= low_stock_threshold THEN 0 ELSE 1 END')->orderBy('stock_quantity', $dir);
        } else {
            $productsQuery->orderBy($sort, $dir);
        }
        $products = $productsQuery->orderBy('id')->paginate(30, ['*'], 'stanje_page')->withQueryString();

        return view('admin.stock.index', [
            'movements' => $query->paginate(50)->withQueryString(),
            'products' => $products,
            'idempotencyKeys' => $products->getCollection()->mapWithKeys(fn (Product $product) => [$product->id => (string) Str::uuid()]),
        ]);
    }
}
