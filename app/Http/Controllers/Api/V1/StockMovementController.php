<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMovementRequest;
use App\Http\Resources\StockMovementResource;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

#[Group('Movimentações', 'Entradas, saídas e ajustes de inventário. O histórico é imutável.', weight: 5)]
class StockMovementController extends Controller
{
    /**
     * Listar movimentações
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'product_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'type' => ['nullable', Rule::enum(MovementType::class)],
            /** Data inicial (AAAA-MM-DD). */
            'from' => ['nullable', 'date_format:Y-m-d'],
            /** Data final (AAAA-MM-DD), inclusive. */
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $movements = StockMovement::query()
            ->with(['product', 'user'])
            ->when($filters['product_id'] ?? null, fn ($q, $v) => $q->where('product_id', $v))
            ->when($filters['user_id'] ?? null, fn ($q, $v) => $q->where('user_id', $v))
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', $v.' 23:59:59'))
            ->latest('id')
            ->paginate($filters['per_page'] ?? 30)
            ->withQueryString();

        return StockMovementResource::collection($movements);
    }

    /**
     * Registrar movimentação
     *
     * - `entrada`: soma ao saldo. Com `unit_cost`, atualiza o custo médio ponderado do produto.
     * - `saida`: subtrai do saldo. Se faltar estoque, responde 422 e nada é gravado.
     * - `ajuste`: a quantidade vira o novo saldo (contagem de inventário). Só administradores; exige `note`.
     */
    public function store(StoreMovementRequest $request, StockService $stock): StockMovementResource
    {
        $type = $request->movementType();
        Gate::authorize('create', [StockMovement::class, $type]);

        $movement = $stock->register(
            product: Product::findOrFail($request->validated('product_id')),
            type: $type,
            quantity: (int) $request->validated('quantity'),
            user: $request->user(),
            unitCost: $request->filled('unit_cost') ? (float) $request->validated('unit_cost') : null,
            document: $request->validated('document'),
            note: $request->validated('note'),
        );

        /** @status 201 */
        return new StockMovementResource($movement->load(['product', 'user']));
    }

    /**
     * Ver movimentação
     */
    public function show(StockMovement $stockMovement): StockMovementResource
    {
        return new StockMovementResource($stockMovement->load(['product', 'user']));
    }
}
