<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

#[Group('Categorias', null, weight: 3)]
class CategoryController extends Controller
{
    /**
     * Listar categorias
     */
    public function index(): AnonymousResourceCollection
    {
        return CategoryResource::collection(Category::withCount('products')->orderBy('name')->get());
    }

    /**
     * Criar categoria
     */
    public function store(CategoryRequest $request): CategoryResource
    {
        Gate::authorize('create', Category::class);

        /** @status 201 */
        return new CategoryResource(Category::create($request->validated()));
    }

    /**
     * Ver categoria
     */
    public function show(Category $category): CategoryResource
    {
        return new CategoryResource($category->loadCount('products'));
    }

    /**
     * Atualizar categoria
     */
    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        Gate::authorize('update', $category);
        $category->update($request->validated());

        return new CategoryResource($category);
    }

    /**
     * Excluir categoria
     *
     * Retorna 409 se ainda houver produtos na categoria.
     */
    public function destroy(Category $category): Response
    {
        Gate::authorize('delete', $category);

        abort_if(
            $category->products()->withTrashed()->exists(),
            409,
            'A categoria tem produtos. Mova os produtos para outra categoria antes de excluir.'
        );

        $category->delete();

        return response()->noContent();
    }
}
