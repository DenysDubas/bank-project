<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    protected $fillable = ['code', 'name', 'name_uk', 'symbol', 'flag'];

    public function getRouteKeyName(): string
    {
        return 'code';
    }
}
