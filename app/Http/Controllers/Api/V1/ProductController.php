<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

#[Group('Produtos', 'Cadastro de produtos e histórico de cada um.', weight: 2)]
class ProductController extends Controller
{
    /**
     * Listar produtos
     *
     * Aceita filtros combinados. Para ordenar ao contrário, use `-` antes do campo: `sort=-stock`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            /** Busca por nome ou SKU. */
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'supplier_id' => ['nullable', 'integer'],
            /** Só produtos com saldo igual ou abaixo do mínimo. */
            'low_stock' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
            /** Campo de ordenação. */
            'sort' => ['nullable', Rule::in([
                'name', 'sku', 'stock', 'sale_price', 'created_at',
                '-name', '-sku', '-stock', '-sale_price', '-created_at',
            ])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $sort = $filters['sort'] ?? 'name';
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';

        $products = Product::query()
            ->with(['category', 'supplier'])
            ->when($filters['search'] ?? null, fn ($q, $term) => $q->where(
                fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', '%'.strtoupper($term).'%')
            ))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['supplier_id'] ?? null, fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($request->boolean('low_stock'), fn ($q) => $q->lowStock())
            ->when($request->has('active'), fn ($q) => $q->where('active', $request->boolean('active')))
            ->orderBy(ltrim($sort, '-'), $direction)
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    /**
     * Criar produto
     *
     * O produto nasce com estoque zero. Para dar entrada, registre uma movimentação.
     */
    public function store(ProductRequest $request): ProductResource
    {
        Gate::authorize('create', Product::class);

        $product = Product::create($request->validated());

        /** @status 201 */
        return new ProductResource($product->load(['category', 'supplier']));
    }

    /**
     * Ver produto
     */
    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load(['category', 'supplier']));
    }

    /**
     * Atualizar produto
     *
     * O saldo (`stock`) não é editável aqui: ele só muda por movimentações.
     */
    public function update(ProductRequest $request, Product $product): ProductResource
    {
        Gate::authorize('update', $product);
        $product->update($request->validated());

        return new ProductResource($product->load(['category', 'supplier']));
    }

    /**
     * Excluir produto
     *
     * Exclusão lógica: o produto some das listas, mas o histórico de movimentações continua.
     */
    public function destroy(Product $product): Response
    {
        Gate::authorize('delete', $product);
        $product->delete();

        return response()->noContent();
    }

    /**
     * Histórico do produto
     *
     * Movimentações do produto, da mais recente para a mais antiga.
     */
    public function movements(Product $product): AnonymousResourceCollection
    {
        return StockMovementResource::collection(
            $product->movements()->with('user')->latest('id')->paginate(30)
        );
    }
}
