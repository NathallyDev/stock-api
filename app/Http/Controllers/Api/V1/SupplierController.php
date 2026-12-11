<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

#[Group('Fornecedores', null, weight: 4)]
class SupplierController extends Controller
{
    /**
     * Listar fornecedores
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            /** Busca por nome ou CNPJ. */
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $suppliers = Supplier::withCount('products')
            ->when($request->query('search'), function ($q, $term) {
                $digits = preg_replace('/\D/', '', $term);
                $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                    ->when($digits !== '', fn ($w) => $w->orWhere('cnpj', 'like', "%{$digits}%")));
            })
            ->orderBy('name')
            ->paginate(20);

        return SupplierResource::collection($suppliers);
    }

    /**
     * Criar fornecedor
     */
    public function store(SupplierRequest $request): SupplierResource
    {
        Gate::authorize('create', Supplier::class);

        /** @status 201 */
        return new SupplierResource(Supplier::create($request->validated()));
    }

    /**
     * Ver fornecedor
     */
    public function show(Supplier $supplier): SupplierResource
    {
        return new SupplierResource($supplier->loadCount('products'));
    }

    /**
     * Atualizar fornecedor
     */
    public function update(SupplierRequest $request, Supplier $supplier): SupplierResource
    {
        Gate::authorize('update', $supplier);
        $supplier->update($request->validated());

        return new SupplierResource($supplier);
    }

    /**
     * Excluir fornecedor
     *
     * Retorna 409 se algum produto ativo ainda usar este fornecedor.
     */
    public function destroy(Supplier $supplier): Response
    {
        Gate::authorize('delete', $supplier);

        abort_if(
            $supplier->products()->where('active', true)->exists(),
            409,
            'Há produtos ativos deste fornecedor. Troque o fornecedor deles ou desative-os antes.'
        );

        $supplier->delete();

        return response()->noContent();
    }
}
