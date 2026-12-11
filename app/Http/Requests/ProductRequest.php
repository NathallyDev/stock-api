<?php

namespace App\Http\Requests;

use App\Enums\Unit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('sku')) {
            $this->merge(['sku' => strtoupper(trim((string) $this->input('sku')))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'category_id' => [$required, 'integer', 'exists:categories,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            /** Código interno do produto. Exemplo: DJ-2P-32C */
            'sku' => [$required, 'string', 'max:40', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/', Rule::unique('products')->ignore($this->route('product'))],
            'name' => [$required, 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'unit' => ['sometimes', Rule::enum(Unit::class)],
            'cost_price' => ['sometimes', 'numeric', 'min:0', 'max:9999999999'],
            'sale_price' => ['sometimes', 'numeric', 'min:0', 'max:9999999999'],
            'min_stock' => ['sometimes', 'integer', 'min:0'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'sku.regex' => 'O SKU aceita letras, números, ponto, hífen e sublinhado.',
        ];
    }
}
