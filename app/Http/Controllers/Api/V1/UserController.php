<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

#[Group('Usuários', 'Gestão de acessos (só administradores).', weight: 7)]
class UserController extends Controller
{
    /**
     * Listar usuários
     *
     * Só administradores.
     */
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        return UserResource::collection(User::orderBy('name')->paginate(20));
    }

    /**
     * Criar usuário
     *
     * Só administradores. A API não tem cadastro público: quem dá acesso ao estoque é o administrador.
     */
    public function store(StoreUserRequest $request): UserResource
    {
        Gate::authorize('create', User::class);

        /** @status 201 */
        return new UserResource(User::create($request->validated()));
    }
}
