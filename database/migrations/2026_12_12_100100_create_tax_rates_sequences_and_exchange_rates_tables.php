<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Vergi oranları, ardışık numara sayaçları ve raporlama kurları. */
    public function up(): void
    {
        Schema::create('tax_rates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->char('country_code', 2)->index();
            $table->json('name');
            $table->decimal('rate', 7, 4);
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['country_code', 'is_default', 'valid_from']);
        });

        // Aralıksız numara sayacı: yalnızca `BillingNumberGenerator` kilitli (FOR UPDATE) olarak yazar.
        Schema::create('billing_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 30);
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['scope', 'year']);
        });

        // Salt-ekleme: yalnız raporlama içindir, fiyat çevirisinde kullanılmaz.
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->char('base_currency', 3);
            $table->char('quote_currency', 3);
            $table->decimal('rate', 19, 8);
            $table->date('rate_date');
            $table->string('source', 20);
            $table->timestamps();
            $table->unique(['base_currency', 'quote_currency', 'rate_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
        Schema::dropIfExists('billing_sequences');
        Schema::dropIfExists('tax_rates');
    }
};
