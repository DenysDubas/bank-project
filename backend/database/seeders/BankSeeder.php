<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Bank;
use Illuminate\Database\Seeder;

class BankSeeder extends Seeder
{
    public function run(): void
    {
        $banks = [
            [
                'slug'          => 'privatbank',
                'name'          => 'ПриватБанк',
                'description'   => 'Найбільший комерційний банк України. Обслуговує понад 20 млн клієнтів.',
                'logo_url'      => 'https://product-manager-prod.fra1.cdn.digitaloceanspaces.com/media/cache/organization_logo_64/organization/logo/6530fb5318e28.png',
                'website'       => 'https://privatbank.ua',
                'phone'         => '3700',
                'email'         => 'office@privatbank.ua',
                'legal_address' => 'вул. Набережна Перемоги, 50, Дніпро, 49094',
                'rating'        => 4.5,
            ],
            [
                'slug'          => 'monobank',
                'name'          => 'Monobank',
                'description'   => 'Перший мобільний банк України без відділень. Продукт Universal Bank.',
                'logo_url'      => 'https://product-manager-prod.fra1.cdn.digitaloceanspaces.com/media/cache/organization_logo_64/organization/logo/6530ffc179637.png',
                'website'       => 'https://monobank.ua',
                'phone'         => '0800600080',
                'email'         => 'welcome@monobank.ua',
                'legal_address' => 'вул. Антоновича, 180, Київ, 03680',
                'rating'        => 4.8,
            ],
            [
                'slug'          => 'pumb',
                'name'          => 'ПУМБ',
                'description'   => 'Перший Український Міжнародний Банк. Входить до топ-10 банків України.',
                'logo_url'      => 'https://product-manager-prod.fra1.cdn.digitaloceanspaces.com/media/cache/organization_logo_64/organization/logo/672cbf6d2305a.png',
                'website'       => 'https://pumb.ua',
                'phone'         => '0800500321',
                'email'         => 'contact@pumb.ua',
                'legal_address' => 'вул. Мечникова, 2, Київ, 01601',
                'rating'        => 4.1,
            ],
            [
                'slug'          => 'otp-bank',
                'name'          => 'ОТП Банк',
                'description'   => 'Міжнародний фінансовий холдинг OTP Group в Україні. Надійний партнер для бізнесу та приватних клієнтів.',
                'logo_url'      => 'https://product-manager-prod.fra1.cdn.digitaloceanspaces.com/media/cache/organization_logo_64/organization/logo/69ea182167b75.png',
                'website'       => 'https://otpbank.com.ua',
                'phone'         => '0800300060',
                'email'         => 'info@otpbank.com.ua',
                'legal_address' => 'вул. Жилянська, 43, Київ, 01033',
                'rating'        => 4.2,
            ],
            [
                'slug'          => 'raiffeisen-bank-aval',
                'name'          => 'Райффайзен Банк',
                'description'   => 'Один з найбільших міжнародних банків в Україні. Частина Raiffeisen Bank International.',
                'logo_url'      => 'https://product-manager-prod.fra1.cdn.digitaloceanspaces.com/media/cache/organization_logo_64/organization/logo/6203d61b16c53.png',
                'website'       => 'https://raiffeisen.ua',
                'phone'         => '0800500500',
                'email'         => 'client@raiffeisen.ua',
                'legal_address' => 'вул. Лєскова, 9, Київ, 01011',
                'rating'        => 4.3,
            ],
        ];

        foreach ($banks as $bank) {
            Bank::updateOrCreate(['slug' => $bank['slug']], $bank);
        }
    }
}
