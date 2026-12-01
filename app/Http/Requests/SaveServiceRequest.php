<?php

namespace App\Http\Requests;

class SaveServiceRequest extends SaveCatalogRequest
{
    public function rules(): array
    {
        return $this->catalogRules('current_price', 'required');
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama layanan',
            'current_price' => 'harga',
        ];
    }
}
