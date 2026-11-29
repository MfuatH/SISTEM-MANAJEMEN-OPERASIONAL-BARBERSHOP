<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class CatalogPrice
{
    public static function afterDiscount(string $originalPrice, ?string $discountPercent): string
    {
        if ($discountPercent === null) {
            return $originalPrice;
        }

        $price = BigDecimal::of($originalPrice);
        $discount = $price->multipliedBy($discountPercent)->dividedBy(100, 0, RoundingMode::HalfUp);

        return (string) $price->minus($discount);
    }
}
