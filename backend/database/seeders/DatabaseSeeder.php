<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            BankSeeder::class,
            CurrencySeeder::class,
        ]);

        // Initial data fetch after seeding
        $this->command->info('Fetching initial exchange rates...');
        \Artisan::call('rates:fetch', [], $this->command->getOutput());

        $this->command->info('Fetching bank branches...');
        \Artisan::call('branches:fetch', [], $this->command->getOutput());
    }
}
