<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Lisansın izlediği güncelleme kanalı: `stable` yalnız kararlı, `beta` ön sürümleri de görür. */
    public function up(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->string('update_channel', 10)->default('stable')->after('max_activations');
        });
    }

    public function down(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->dropColumn('update_channel');
        });
    }
};
