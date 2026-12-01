<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service_id', 'service_name', 'amount', 'original_unit_price', 'discount_percent', 'used_product_id', 'used_product_name'])]
class IncomeEntry extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:0',
            'original_unit_price' => 'decimal:0',
            'discount_percent' => 'decimal:2',
        ];
    }

    public function incomeTransaction(): BelongsTo
    {
        return $this->belongsTo(IncomeTransaction::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function usedProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
