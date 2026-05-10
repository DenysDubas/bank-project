<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CurrencyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code'    => $this->code,
            'name'    => $this->name,
            'name_uk' => $this->name_uk,
            'symbol'  => $this->symbol,
            'flag'    => $this->flag,
        ];
    }
}
