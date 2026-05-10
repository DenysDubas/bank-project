<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'      => $this->id,
            'slug'    => $this->slug,
            'name'    => $this->name,
            'logo'    => $this->logo_url,
            'website' => $this->website,
            'phone'   => $this->phone,
            'email'   => $this->email,
            'rating'  => $this->rating,
        ];
    }
}
