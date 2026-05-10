<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RatesHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'currency' => ['required', 'string', 'in:USD,EUR,GBP,CHF,PLN'],
            'from'     => ['required', 'date', 'before_or_equal:today'],
            'to'       => ['required', 'date', 'after_or_equal:from', 'before_or_equal:today'],
        ];
    }
}
