<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/** Autentica um administrador via Sanctum e devolve o usuário. */
function actingAsAdmin(): User
{
    $user = User::factory()->admin()->create();
    Sanctum::actingAs($user);

    return $user;
}

/** Autentica um operador via Sanctum e devolve o usuário. */
function actingAsOperador(): User
{
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    return $user;
}
