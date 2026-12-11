<?php

use App\Enums\MovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;

it('entrada soma ao saldo e recalcula o custo médio ponderado', function () {
    actingAsOperador();
    $product = Product::factory()->withStock(10)->create(['cost_price' => 10]);

    $this->postJson('/api/v1/stock-movements', [
        'product_id' => $product->id,
        'type' => 'entrada',
        'quantity' => 30,
        'unit_cost' => 14,
        'document' => 'NF 1234',
    ])
        ->assertCreated()
        ->assertJsonPath('data.delta', 30)
        ->assertJsonPath('data.balance_after', 40)
        ->assertJsonPath('data.product.id', $product->id);

    // (10 × 10 + 30 × 14) / 40 = 13
    expect($product->fresh())
        ->stock->toBe(40)
        ->cost_price->toBe('13.00');
});

it('saída subtrai do saldo', function () {
    actingAsOperador();
    $product = Product::factory()->withStock(10)->create();

    $this->postJson('/api/v1/stock-movements', ['product_id' => $product->id, 'type' => 'saida', 'quantity' => 4])
        ->assertCreated()
        ->assertJsonPath('data.delta', -4)
        ->assertJsonPath('data.balance_after', 6);
});

it('não deixa o estoque ficar negativo', function () {
    actingAsOperador();
    $product = Product::factory()->withStock(3)->create(['name' => 'Contator 12 A']);

    $this->postJson('/api/v1/stock-movements', ['product_id' => $product->id, 'type' => 'saida', 'quantity' => 5])
        ->assertUnprocessable()
        ->assertJsonPath('errors.quantity.0', 'Estoque insuficiente: há 3 un de Contator 12 A e a saída pede 5.');

    expect($product->fresh()->stock)->toBe(3)
        ->and(StockMovement::count())->toBe(0);
});

it('ajuste de inventário é só para administradores e exige motivo', function () {
    actingAsOperador();
    $product = Product::factory()->withStock(10)->create();

    $this->postJson('/api/v1/stock-movements', ['product_id' => $product->id, 'type' => 'ajuste', 'quantity' => 8, 'note' => 'Inventário'])
        ->assertForbidden();

    actingAsAdmin();
    $this->postJson('/api/v1/stock-movements', ['product_id' => $product->id, 'type' => 'ajuste', 'quantity' => 8])
        ->assertUnprocessable()
        ->assertJsonPath('errors.note.0', 'Informe o motivo do ajuste de inventário.');

    $this->postJson('/api/v1/stock-movements', ['product_id' => $product->id, 'type' => 'ajuste', 'quantity' => 8, 'note' => 'Inventário mensal'])
        ->assertCreated()
        ->assertJsonPath('data.delta', -2)
        ->assertJsonPath('data.balance_after', 8);
});

it('custo unitário só vale para entradas', function () {
    actingAsOperador();
    $product = Product::factory()->withStock(10)->create();

    $this->postJson('/api/v1/stock-movements', ['product_id' => $product->id, 'type' => 'saida', 'quantity' => 1, 'unit_cost' => 5])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('unit_cost');
});

it('não movimenta produto inativo', function () {
    actingAsOperador();
    $product = Product::factory()->withStock(10)->create(['active' => false]);

    $this->postJson('/api/v1/stock-movements', ['product_id' => $product->id, 'type' => 'saida', 'quantity' => 1])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('product_id');
});

it('movimentações são imutáveis', function () {
    $user = actingAsAdmin();
    $product = Product::factory()->create();
    $movement = app(StockService::class)->register($product, MovementType::Entrada, 5, $user);

    $this->putJson("/api/v1/stock-movements/{$movement->id}", ['quantity' => 50])->assertMethodNotAllowed();
    $this->deleteJson("/api/v1/stock-movements/{$movement->id}")->assertMethodNotAllowed();

    expect(fn () => $movement->update(['quantity' => 50]))->toThrow(LogicException::class);
});

it('lista o histórico com filtros', function () {
    $user = actingAsAdmin();
    $a = Product::factory()->create();
    $b = Product::factory()->create();
    $stock = app(StockService::class);
    $stock->register($a, MovementType::Entrada, 10, $user);
    $stock->register($a, MovementType::Saida, 3, $user);
    $stock->register($b, MovementType::Entrada, 7, $user);

    $this->getJson("/api/v1/products/{$a->id}/movements")
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.type', 'saida');
    $this->getJson('/api/v1/stock-movements?type=entrada')->assertJsonCount(2, 'data');
    $this->getJson('/api/v1/stock-movements?from='.now()->addDay()->toDateString())->assertJsonCount(0, 'data');
    $this->getJson('/api/v1/stock-movements?from=2026-02-10&to=2026-01-01')->assertJsonValidationErrors('to');
});
