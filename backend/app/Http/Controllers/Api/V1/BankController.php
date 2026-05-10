<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BankDetailResource;
use App\Http\Resources\BankResource;
use App\Models\Bank;
use App\Models\ExchangeRate;

class BankController extends Controller
{
    public function index()
    {
        $banks = Bank::active()
            ->orderByDesc('rating')
            ->get();

        return BankResource::collection($banks);
    }

    public function show(Bank $bank)
    {
        // Latest rates per currency for this bank
        $rates = ExchangeRate::query()
            ->where('bank_id', $bank->id)
            ->where('source', 'minfin')
            ->latestPerBankCurrency()
            ->orderBy('currency_code')
            ->get();

        $branches = $bank->branches()->where('is_active', true)->limit(100)->get();

        return new BankDetailResource($bank->setRelation('currentRates', $rates)
                                          ->setRelation('branches', $branches));
    }
}
