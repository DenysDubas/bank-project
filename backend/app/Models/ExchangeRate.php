<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExchangeRate extends Model
{
    protected $fillable = [
        'bank_id', 'currency_code', 'buy', 'sell', 'nbu_rate', 'source', 'fetched_at', 'is_simulated',
    ];

    protected $casts = [
        'buy'        => 'float',
        'sell'       => 'float',
        'nbu_rate'   => 'float',
        'fetched_at' => 'datetime',
        'is_simulated' => 'boolean',
    ];

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function scopeForCurrencies($query, array $codes)
    {
        return empty($codes) ? $query : $query->whereIn('currency_code', $codes);
    }

    public function scopeForBanks($query, array $bankIds)
    {
        return empty($bankIds) ? $query : $query->whereIn('bank_id', $bankIds);
    }

    public function scopeLatestPerBankCurrency($query)
    {
        return $query->whereIn('id', function ($sub) {
            $sub->selectRaw('MAX(id)')
                ->from('exchange_rates')
                ->groupBy('bank_id', 'currency_code', 'source');
        });
    }
}
