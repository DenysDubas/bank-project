<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $currencies = [
            ['code' => 'USD', 'name' => 'US Dollar',       'name_uk' => 'Долар США',          'symbol' => '$',  'flag' => '🇺🇸'],
            ['code' => 'EUR', 'name' => 'Euro',             'name_uk' => 'Євро',               'symbol' => '€',  'flag' => '🇪🇺'],
            ['code' => 'GBP', 'name' => 'British Pound',   'name_uk' => 'Фунт стерлінгів',    'symbol' => '£',  'flag' => '🇬🇧'],
            ['code' => 'CHF', 'name' => 'Swiss Franc',     'name_uk' => 'Швейцарський франк', 'symbol' => '₣',  'flag' => '🇨🇭'],
            ['code' => 'PLN', 'name' => 'Polish Zloty',    'name_uk' => 'Польський злотий',   'symbol' => 'zł', 'flag' => '🇵🇱'],
        ];

        foreach ($currencies as $currency) {
            Currency::updateOrCreate(['code' => $currency['code']], $currency);
        }
    }
}
