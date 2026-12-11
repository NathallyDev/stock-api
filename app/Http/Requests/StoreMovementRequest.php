<?php

namespace App\Http\Requests;

use App\Enums\MovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMovementRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $type = MovementType::tryFrom((string) $this->input('type'));

        return [
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'type' => ['required', Rule::enum(MovementType::class)],
            /** Em entrada e saída, quanto entra ou sai. No ajuste, o saldo contado no inventário. */
            'quantity' => ['required', 'integer', $type === MovementType::Ajuste ? 'min:0' : 'min:1', 'max:1000000'],
            /** Custo unitário da compra. Só vale para entradas e atualiza o custo médio. */
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'prohibited_unless:type,entrada'],
            /** Número da nota fiscal, requisição ou pedido. */
            'document' => ['nullable', 'string', 'max:60'],
            'note' => [$type === MovementType::Ajuste ? 'required' : 'nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'note.required' => 'Informe o motivo do ajuste de inventário.',
            'unit_cost.prohibited_unless' => 'O custo unitário só pode ser informado em entradas.',
        ];
    }

    public function movementType(): MovementType
    {
        return MovementType::from($this->validated('type'));
    }
}
