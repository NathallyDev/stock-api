<?php

namespace App\Services;

use App\Enums\MovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Registra uma movimentação e atualiza o saldo do produto na mesma transação.
     *
     * - entrada: soma ao saldo e recalcula o custo médio ponderado, se vier custo unitário;
     * - saida: subtrai do saldo e nunca deixa o estoque negativo;
     * - ajuste: a quantidade informada vira o novo saldo (contagem de inventário).
     *
     * A linha do produto é travada (SELECT ... FOR UPDATE) para que duas saídas
     * simultâneas não vendam a mesma peça duas vezes.
     *
     * @throws ValidationException
     */
    public function register(
        Product $product,
        MovementType $type,
        int $quantity,
        User $user,
        ?float $unitCost = null,
        ?string $document = null,
        ?string $note = null,
    ): StockMovement {
        return DB::transaction(function () use ($product, $type, $quantity, $user, $unitCost, $document, $note) {
            /** @var Product $locked */
            $locked = Product::query()->lockForUpdate()->findOrFail($product->getKey());

            if (! $locked->active && $type !== MovementType::Ajuste) {
                throw ValidationException::withMessages([
                    'product_id' => 'Este produto está inativo. Reative o cadastro antes de movimentar.',
                ]);
            }

            $before = $locked->stock;

            $after = match ($type) {
                MovementType::Entrada => $before + $quantity,
                MovementType::Saida => $before - $quantity,
                MovementType::Ajuste => $quantity,
            };

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Estoque insuficiente: há {$before} {$locked->unit->value} de {$locked->name} e a saída pede {$quantity}.",
                ]);
            }

            if ($type === MovementType::Entrada && $unitCost !== null && $after > 0) {
                $currentValue = $before * (float) $locked->cost_price;
                $locked->cost_price = round(($currentValue + $quantity * $unitCost) / $after, 2);
            }

            $locked->stock = $after;
            $locked->save();

            $movement = $locked->movements()->create([
                'user_id' => $user->getKey(),
                'type' => $type,
                'quantity' => $quantity,
                'delta' => $after - $before,
                'balance_after' => $after,
                'unit_cost' => $type === MovementType::Entrada ? $unitCost : null,
                'document' => $document,
                'note' => $note,
            ]);

            $product->setRawAttributes($locked->getAttributes(), true);

            return $movement;
        });
    }
}
