<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NbuRateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'currency_code' => $this->resource['currency_code'],
            'nbu_rate'      => $this->resource['nbu_rate'],
            'avg_buy'       => $this->resource['avg_buy'],
            'avg_sell'      => $this->resource['avg_sell'],
        ];
    }
}
