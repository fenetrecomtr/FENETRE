<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sürüm yayın hattı: yayın kanalı (stable/beta), çok dilli değişiklik günlüğü ve paketin ayrık imzası.
     * İmza, yayımlama anında üretilir; hangi anahtarla atıldığı `signature_kid` ile izlenir.
     */
    public function up(): void
    {
        Schema::table('license_releases', function (Blueprint $table) {
            $table->string('channel', 10)->default('stable')->after('status')->index();
            $table->json('changelog')->nullable()->after('release_notes');
            $table->text('signature')->nullable()->after('sha256');
            $table->string('signature_kid', 32)->nullable()->after('signature');
        });
    }

    public function down(): void
    {
        Schema::table('license_releases', function (Blueprint $table) {
            $table->dropIndex(['channel']);
            $table->dropColumn(['channel', 'changelog', 'signature', 'signature_kid']);
        });
    }
};
