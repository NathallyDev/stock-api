<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Supplier> */
class SupplierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->company(),
            'cnpj' => self::cnpj(),
            'email' => $this->faker->companyEmail(),
            'phone' => $this->faker->numerify('(62) 9####-####'),
        ];
    }

    /** Gera um CNPJ com dígitos verificadores válidos. */
    public static function cnpj(): string
    {
        $base = '';
        for ($i = 0; $i < 8; $i++) {
            $base .= random_int(0, 9);
        }
        $base .= '0001';
        foreach ([[5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2], [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]] as $weights) {
            $sum = 0;
            foreach ($weights as $i => $w) {
                $sum += (int) $base[$i] * $w;
            }
            $base .= $sum % 11 < 2 ? 0 : 11 - $sum % 11;
        }

        return $base;
    }
}
