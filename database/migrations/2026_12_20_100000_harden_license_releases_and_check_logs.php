<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sürüm yayın sertleştirmesi:
     *  - `rollout_percent`: kademeli yayın (canary); lisans başına kararlı kovaya göre yalnız bu oranda lisansa sunulur;
     *  - `offline_signature` / `offline_signature_verified_at`: panelden bağımsız, çevrimdışı tutulan sürüm anahtarının
     *    ayrık imzası ve panelin bu imzayı genel anahtarla doğruladığı an.
     * İstek günlüğünde, bileşik indeksleri tarafından zaten karşılanan iki tek sütunlu indeks yazma yükü için kaldırılır.
     */
    public function up(): void
    {
        Schema::table('license_releases', function (Blueprint $table) {
            $table->unsignedTinyInteger('rollout_percent')->default(100)->after('channel');
            $table->text('offline_signature')->nullable()->after('signature_kid');
            $table->timestamp('offline_signature_verified_at')->nullable()->after('offline_signature');
        });

        Schema::table('license_check_logs', function (Blueprint $table) {
            $table->dropIndex(['endpoint']);
            $table->dropIndex(['outcome']);
        });
    }

    public function down(): void
    {
        Schema::table('license_check_logs', function (Blueprint $table) {
            $table->index('endpoint');
            $table->index('outcome');
        });

        Schema::table('license_releases', function (Blueprint $table) {
            $table->dropColumn(['rollout_percent', 'offline_signature', 'offline_signature_verified_at']);
        });
    }
};
