<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveCatalogItem
{
    public function save(Service|Product $item, array $attributes): void
    {
        DB::transaction(function () use ($item, $attributes): void {
            if ($item->exists) {
                $item = $item->newQuery()->lockForUpdate()->findOrFail($item->getKey());
            }

            $item->fill($attributes);
            $price = $item->effectivePrice();
            if ($price === null && ! array_key_exists('discount_percent', $attributes)) {
                $item->discount_percent = null;
            }

            if ($item->discount_percent !== null) {
                if ($price === null) {
                    throw ValidationException::withMessages([
                        'discount_percent' => 'Isi harga jual produk atau kosongkan diskon.',
                    ]);
                }
                if ($price === '0') {
                    throw ValidationException::withMessages([
                        'discount_percent' => 'Harga setelah diskon harus minimal Rp1.',
                    ]);
                }
            }

            $item->save();
        }, 3);
    }
}
