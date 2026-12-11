<?php

use App\Models\Category;
use App\Models\Product;

it('lista estoque baixo do mais crítico para o menos', function () {
    actingAsOperador();
    Product::factory()->withStock(8)->create(['name' => 'Pouco abaixo', 'min_stock' => 10]);
    Product::factory()->withStock(0)->create(['name' => 'Zerado', 'min_stock' => 10]);
    Product::factory()->withStock(50)->create(['name' => 'Tranquilo', 'min_stock' => 10]);
    Product::factory()->withStock(0)->create(['name' => 'Inativo', 'min_stock' => 10, 'active' => false]);

    $this->getJson('/api/v1/reports/low-stock')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'Zerado')
        ->assertJsonPath('data.1.name', 'Pouco abaixo');
});

it('soma o valor do estoque a custo e a venda, por categoria', function () {
    actingAsOperador();
    $cabos = Category::factory()->create(['name' => 'Cabos']);
    $protecao = Category::factory()->create(['name' => 'Proteção']);
    Product::factory()->for($cabos)->withStock(100)->create(['cost_price' => 2, 'sale_price' => 4, 'min_stock' => 0]);
    Product::factory()->for($protecao)->withStock(10)->create(['cost_price' => 40, 'sale_price' => 70, 'min_stock' => 20]);

    $this->getJson('/api/v1/reports/stock-value')
        ->assertOk()
        ->assertJsonPath('data.products', 2)
        ->assertJsonPath('data.units', 110)
        ->assertJsonPath('data.cost_value', 600)
        ->assertJsonPath('data.sale_value', 1100)
        ->assertJsonPath('data.low_stock_products', 1)
        ->assertJsonPath('data.by_category.0.category', 'Proteção');
});
