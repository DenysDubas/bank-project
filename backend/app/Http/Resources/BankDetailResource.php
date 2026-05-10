<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'slug'          => $this->slug,
            'name'          => $this->name,
            'description'   => $this->description,
            'logo'          => $this->logo_url,
            'website'       => $this->website,
            'phone'         => $this->phone,
            'email'         => $this->email,
            'legal_address' => $this->legal_address,
            'rating'        => $this->rating,
            'rates'         => ExchangeRateResource::collection($this->currentRates),
            'branches'      => BranchResource::collection($this->branches),
        ];
    }
}
