<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_id')->nullable()->constrained()->nullOnDelete();
            $table->string('currency_code', 10);
            $table->decimal('buy', 10, 4)->nullable();
            $table->decimal('sell', 10, 4)->nullable();
            $table->decimal('nbu_rate', 10, 4)->nullable();
            $table->string('source')->default('minfin'); // minfin | nbu
            $table->timestamp('fetched_at');
            $table->timestamps();

            $table->index(['currency_code', 'fetched_at']);
            $table->index(['bank_id', 'currency_code']);
            $table->index('source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
