<?php

use App\Models\User;

it('faz login e devolve um token Bearer', function () {
    User::factory()->create(['email' => 'ana@estoque.test', 'password' => 'senha123']);

    $this->postJson('/api/v1/auth/login', ['email' => 'ana@estoque.test', 'password' => 'senha123'])
        ->assertOk()
        ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'email', 'role']])
        ->assertJsonPath('token_type', 'Bearer');
});

it('recusa senha errada com mensagem em português', function () {
    User::factory()->create(['email' => 'ana@estoque.test', 'password' => 'senha123']);

    $this->postJson('/api/v1/auth/login', ['email' => 'ana@estoque.test', 'password' => 'errada'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.email.0', 'E-mail ou senha incorretos.');
});

it('limita tentativas de login', function () {
    User::factory()->create(['email' => 'ana@estoque.test']);

    foreach (range(1, 5) as $i) {
        $this->postJson('/api/v1/auth/login', ['email' => 'ana@estoque.test', 'password' => 'x'])->assertUnprocessable();
    }

    $this->postJson('/api/v1/auth/login', ['email' => 'ana@estoque.test', 'password' => 'x'])
        ->assertTooManyRequests();
});

it('usa o token para acessar e revoga no logout', function () {
    $user = User::factory()->create(['password' => 'senha123']);
    $token = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'senha123'])->json('token');

    $this->withToken($token)->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.email', $user->email);

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();
    expect($user->tokens()->count())->toBe(0);
});

it('bloqueia rotas sem token', function () {
    $this->getJson('/api/v1/products')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Não autenticado. Envie um token válido no cabeçalho Authorization.');
});

it('responde em JSON mesmo sem o cabeçalho Accept', function () {
    $this->get('/api/v1/products')
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/json');
});

it('só administradores criam usuários', function () {
    actingAsOperador();
    $this->postJson('/api/v1/users', [
        'name' => 'Novo', 'email' => 'novo@estoque.test', 'password' => 'senha123', 'role' => 'operador',
    ])->assertForbidden()->assertJsonPath('message', 'Seu perfil não tem permissão para esta ação.');

    actingAsAdmin();
    $this->postJson('/api/v1/users', [
        'name' => 'Novo', 'email' => 'novo@estoque.test', 'password' => 'senha123', 'role' => 'operador',
    ])->assertCreated()->assertJsonMissingPath('data.password');
});
