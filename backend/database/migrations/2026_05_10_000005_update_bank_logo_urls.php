<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Clearbit (logo.clearbit.com) часто недоступний або не резолвиться — оновлюємо на CDN finance.ua.
 */
return new class extends Migration
{
    private const LOGOS = [
        'privatbank'            => 'https://product-manager-prod.fra1.cdn.digitaloceanspaces.com/media/cache/organization_logo_64/organization/logo/6530fb5318e28.png',
        'monobank'              => 'https://product-manager-prod.fra1.cdn.digitaloceanspaces.com/media/cache/organization_logo_64/organization/logo/6530ffc179637.png',
        'pumb'                  => 'https://product-manager-prod.fra1.cdn.digitaloceanspaces.com/media/cache/organization_logo_64/organization/logo/672cbf6d2305a.png',
        'otp-bank'              => 'https://product-manager-prod.fra1.cdn.digitaloceanspaces.com/media/cache/organization_logo_64/organization/logo/69ea182167b75.png',
        'raiffeisen-bank-aval' => 'https://product-manager-prod.fra1.cdn.digitaloceanspaces.com/media/cache/organization_logo_64/organization/logo/6203d61b16c53.png',
    ];

    public function up(): void
    {
        foreach (self::LOGOS as $slug => $url) {
            DB::table('banks')->where('slug', $slug)->update(['logo_url' => $url, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Не відкочуємо на clearbit — лише no-op
    }
};
