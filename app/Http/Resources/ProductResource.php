<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'unit' => $this->unit,
            'cost_price' => (float) $this->cost_price,
            'sale_price' => (float) $this->sale_price,
            /** Margem sobre o preço de venda, em %. */
            'margin_percent' => (float) $this->sale_price > 0
                ? round(((float) $this->sale_price - (float) $this->cost_price) / (float) $this->sale_price * 100, 1)
                : null,
            'stock' => $this->stock,
            'min_stock' => $this->min_stock,
            'low_stock' => $this->isLowStock(),
            'active' => $this->active,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'supplier' => new SupplierResource($this->whenLoaded('supplier')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
