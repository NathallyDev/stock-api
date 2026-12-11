<?php

namespace Database\Factories;

use App\Enums\Unit;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $cost = $this->faker->randomFloat(2, 2, 400);

        return [
            'category_id' => Category::factory(),
            'supplier_id' => Supplier::factory(),
            'sku' => strtoupper($this->faker->unique()->bothify('??-###-??')),
            'name' => ucfirst($this->faker->words(3, true)),
            'unit' => Unit::Unidade,
            'cost_price' => $cost,
            'sale_price' => round($cost * 1.6, 2),
            'min_stock' => 5,
            'active' => true,
        ];
    }

    /** Define o saldo direto, só para montar cenários de teste. */
    public function withStock(int $stock): static
    {
        return $this->state(fn () => ['stock' => $stock]);
    }
}
