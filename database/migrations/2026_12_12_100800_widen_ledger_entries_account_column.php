<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Hesap anahtarı `customer_credit` 12 karaktere sığmaz; sütun, hesap enum'unun en uzun değerine göre genişletilir. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ledger_entries', function (Blueprint $table): void {
            $table->string('account', 20)->change();
        });
    }

    public function down(): void
    {
        Schema::table('ledger_entries', function (Blueprint $table): void {
            $table->string('account', 12)->change();
        });
    }
};
