<?php

namespace App\Http\Requests;

class SaveProductRequest extends SaveCatalogRequest
{
    public function rules(): array
    {
        return $this->catalogRules('sale_price', 'nullable');
    }

    public function attributes(): array
    {
        return ['name' => 'nama produk', 'sale_price' => 'harga jual'];
    }
}
