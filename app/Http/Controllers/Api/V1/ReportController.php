<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Relatórios', null, weight: 6)]
class ReportController extends Controller
{
    /**
     * Estoque baixo
     *
     * Produtos ativos com saldo igual ou abaixo do mínimo, dos mais críticos para os menos.
     */
    public function lowStock(): AnonymousResourceCollection
    {
        $products = Product::lowStock()
            ->with(['category', 'supplier'])
            ->orderByRaw('CAST(stock AS SIGNED) - CAST(min_stock AS SIGNED)')
            ->orderBy('name')
            ->get();

        return ProductResource::collection($products);
    }

    /**
     * Valor em estoque
     *
     * Quanto o estoque vale a preço de custo e a preço de venda, no total e por categoria.
     */
    public function stockValue(): JsonResponse
    {
        $rows = Product::query()
            ->where('active', true)
            ->groupBy('category_id')
            ->select('category_id')
            ->selectRaw('COUNT(*) as products')
            ->selectRaw('SUM(stock) as units')
            ->selectRaw('SUM(stock * cost_price) as cost_value')
            ->selectRaw('SUM(stock * sale_price) as sale_value')
            ->get();

        $names = Category::whereIn('id', $rows->pluck('category_id'))->pluck('name', 'id');

        $byCategory = $rows->map(fn ($r) => [
            'category_id' => (int) $r->category_id,
            'category' => $names[$r->category_id] ?? null,
            'products' => (int) $r->products,
            'units' => (int) $r->units,
            'cost_value' => round((float) $r->cost_value, 2),
            'sale_value' => round((float) $r->sale_value, 2),
        ])->sortByDesc('cost_value')->values();

        return response()->json([
            'data' => [
                'products' => (int) $byCategory->sum('products'),
                'units' => (int) $byCategory->sum('units'),
                'cost_value' => round($byCategory->sum('cost_value'), 2),
                'sale_value' => round($byCategory->sum('sale_value'), 2),
                'low_stock_products' => Product::lowStock()->count(),
                'by_category' => $byCategory,
                'generated_at' => now()->toIso8601String(),
            ],
        ]);
    }
}
