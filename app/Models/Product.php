<?php

namespace App\Models;

use App\Enums\Unit;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * O campo "stock" nunca é editado direto: ele só muda pelas movimentações
 * (App\Services\StockService), que registram cada alteração no histórico.
 */
#[Fillable(['category_id', 'supplier_id', 'sku', 'name', 'description', 'unit', 'cost_price', 'sale_price', 'min_stock', 'active'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    /** Valores padrão iguais aos da tabela, para o modelo recém-criado já tê-los. */
    protected $attributes = [
        'unit' => 'un',
        'cost_price' => 0,
        'sale_price' => 0,
        'stock' => 0,
        'min_stock' => 0,
        'active' => true,
    ];

    protected function casts(): array
    {
        return [
            'unit' => Unit::class,
            'cost_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isLowStock(): bool
    {
        return $this->stock <= $this->min_stock;
    }

    /** Produtos ativos com saldo igual ou abaixo do estoque mínimo. */
    public function scopeLowStock(Builder $query): void
    {
        $query->where('active', true)->whereColumn('stock', '<=', 'min_stock');
    }
}
