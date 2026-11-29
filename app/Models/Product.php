<?php

namespace App\Models;

use App\Services\CatalogPrice;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'sale_price', 'discount_percent'])]
class Product extends Model
{
    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return [
            'sale_price' => 'decimal:0',
            'discount_percent' => 'decimal:2',
            'archived_at' => 'datetime',
        ];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(IncomeProductSale::class);
    }

    public function historicalUsage(): HasMany
    {
        return $this->hasMany(IncomeEntry::class, 'used_product_id');
    }

    public function effectivePrice(): ?string
    {
        return $this->sale_price === null
            ? null
            : CatalogPrice::afterDiscount($this->sale_price, $this->discount_percent);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }
}
