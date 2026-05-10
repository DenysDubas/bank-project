<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExchangeRateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'currency_code' => $this->currency_code,
            'buy'           => $this->buy,
            'sell'          => $this->sell,
            'fetched_at'    => $this->fetched_at?->toIso8601String(),
            'bank'          => $this->whenLoaded('bank', fn() => [
                'id'   => $this->bank->id,
                'slug' => $this->bank->slug,
                'name' => $this->bank->name,
                'logo' => $this->bank->logo_url,
            ]),
        ];
    }
}
