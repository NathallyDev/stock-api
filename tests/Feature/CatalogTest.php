<?php

use App\Enums\MovementType;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\StockService;

it('cria categoria com slug automático', function () {
    actingAsAdmin();

    $this->postJson('/api/v1/categories', ['name' => 'Cabos e fios'])
        ->assertCreated()
        ->assertJsonPath('data.slug', 'cabos-e-fios');
});

it('operador consulta mas não altera o cadastro', function () {
    actingAsOperador();
    $product = Product::factory()->create();

    $this->getJson("/api/v1/products/{$product->id}")->assertOk();
    $this->patchJson("/api/v1/products/{$product->id}", ['name' => 'Outro'])->assertForbidden();
    $this->deleteJson("/api/v1/products/{$product->id}")->assertForbidden();
});

it('não exclui categoria que tem produtos', function () {
    actingAsAdmin();
    $product = Product::factory()->create();

    $this->deleteJson("/api/v1/categories/{$product->category_id}")
        ->assertConflict()
        ->assertJsonPath('message', 'A categoria tem produtos. Mova os produtos para outra categoria antes de excluir.');

    $this->deleteJson('/api/v1/categories/'.Category::factory()->create()->id)->assertNoContent();
});

it('valida e normaliza o CNPJ do fornecedor', function () {
    actingAsAdmin();

    $this->postJson('/api/v1/suppliers', ['name' => 'Fornecedor', 'cnpj' => '11.222.333/0001-82'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.cnpj.0', 'O CNPJ informado não é válido.');

    $this->postJson('/api/v1/suppliers', ['name' => 'Fornecedor', 'cnpj' => '11.222.333/0001-81'])
        ->assertCreated()
        ->assertJsonPath('data.cnpj', '11222333000181')
        ->assertJsonPath('data.cnpj_formatted', '11.222.333/0001-81');
});

it('cria produto com estoque zerado e SKU em maiúsculas', function () {
    actingAsAdmin();
    $category = Category::factory()->create();

    $this->postJson('/api/v1/products', [
        'category_id' => $category->id,
        'sku' => 'dj-2p-32c',
        'name' => 'Disjuntor bipolar 32 A',
        'unit' => 'un',
        'cost_price' => 39,
        'sale_price' => 69.9,
        'min_stock' => 10,
        'stock' => 500, // ignorado: saldo só muda por movimentação
    ])
        ->assertCreated()
        ->assertJsonPath('data.sku', 'DJ-2P-32C')
        ->assertJsonPath('data.stock', 0)
        ->assertJsonPath('data.low_stock', true)
        ->assertJsonPath('data.margin_percent', 44.2)
        ->assertJsonPath('data.category.id', $category->id);
});

it('recusa SKU repetido com mensagem em português', function () {
    actingAsAdmin();
    $existing = Product::factory()->create(['sku' => 'CB-2.5']);

    $this->postJson('/api/v1/products', [
        'category_id' => $existing->category_id, 'sku' => 'cb-2.5', 'name' => 'Cabo',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.sku.0', 'Já existe um registro com este SKU.');
});

it('filtra, busca, ordena e pagina produtos', function () {
    actingAsOperador();
    $cabos = Category::factory()->create();
    Product::factory()->for($cabos)->withStock(2)->create(['name' => 'Cabo flexível 2,5', 'min_stock' => 10]);
    Product::factory()->for($cabos)->withStock(50)->create(['name' => 'Cabo flexível 4,0', 'min_stock' => 10]);
    Product::factory()->withStock(1)->create(['name' => 'Disjuntor 16 A', 'min_stock' => 5]);
    Product::factory()->withStock(0)->create(['name' => 'Inativo', 'active' => false]);

    $this->getJson('/api/v1/products?search=cabo')->assertJsonCount(2, 'data');
    $this->getJson("/api/v1/products?category_id={$cabos->id}&low_stock=1")
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Cabo flexível 2,5');
    $this->getJson('/api/v1/products?sort=-stock')->assertJsonPath('data.0.name', 'Cabo flexível 4,0');
    $this->getJson('/api/v1/products?active=0')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/products?per_page=2')
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 4)
        ->assertJsonPath('meta.last_page', 2);
    $this->getJson('/api/v1/products?sort=senha')->assertUnprocessable();
});

it('exclusão de produto é lógica e preserva o histórico', function () {
    $admin = actingAsAdmin();
    $product = Product::factory()->create();
    app(StockService::class)->register($product, MovementType::Entrada, 5, $admin);

    $this->deleteJson("/api/v1/products/{$product->id}")->assertNoContent();

    $this->getJson("/api/v1/products/{$product->id}")->assertNotFound()->assertJsonPath('message', 'Registro não encontrado.');
    expect(Product::withTrashed()->find($product->id))->not->toBeNull();
    $this->getJson('/api/v1/stock-movements')->assertJsonPath('data.0.product.id', $product->id);
});

it('não exclui fornecedor com produtos ativos', function () {
    actingAsAdmin();
    $supplier = Supplier::factory()->create();
    Product::factory()->for($supplier)->create();

    $this->deleteJson("/api/v1/suppliers/{$supplier->id}")->assertConflict();
});
