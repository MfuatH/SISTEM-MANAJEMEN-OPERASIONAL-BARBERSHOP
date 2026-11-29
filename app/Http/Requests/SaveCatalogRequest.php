<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class SaveCatalogRequest extends FormRequest
{
    protected function catalogRules(string $priceField, string $presence): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            $priceField => ['bail', $presence, 'numeric', 'integer', 'min:1', 'max:999999999999999'],
            'discount_percent' => ['bail', 'nullable', 'regex:/\A[0-9]{1,2}(?:\.[0-9]{1,2})?\z/', 'numeric', 'between:0.01,99.99'],
        ];
    }

    public function messages(): array
    {
        $range = 'Diskon harus antara 0,01% dan 99,99% dengan maksimal dua angka desimal.';

        return [
            'discount_percent.regex' => $range,
            'discount_percent.between' => $range,
        ];
    }
}
