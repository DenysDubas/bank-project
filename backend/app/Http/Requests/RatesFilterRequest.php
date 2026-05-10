<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RatesFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'banks'         => ['nullable', 'array'],
            'banks.*'       => ['string'],
            'currencies'    => ['nullable', 'array'],
            'currencies.*'  => ['string', 'in:USD,EUR,GBP,CHF,PLN'],
        ];
    }
}
