<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'address'       => $this->address,
            'city'          => $this->city,
            'latitude'      => $this->latitude,
            'longitude'     => $this->longitude,
            'phone'         => $this->phone,
            'working_hours' => $this->working_hours,
            'distance_km'   => $this->when(isset($this->distance), fn() => round((float) $this->distance, 2)),
            'bank'          => $this->whenLoaded('bank', fn() => [
                'id'   => $this->bank->id,
                'slug' => $this->bank->slug,
                'name' => $this->bank->name,
                'logo' => $this->bank->logo_url,
            ]),
        ];
    }
}
