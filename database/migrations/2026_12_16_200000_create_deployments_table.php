<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dağıtım geçmişi: sunucu betiklerinin `ops:deploy:record` çağrılarıyla yazdığı sürüm kayıtları.
     * Kayıt eklenir; yalnız durum, bitiş zamanı ve hata bilgisi güncellenir. Silinmez.
     */
    public function up(): void
    {
        Schema::create('deployments', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('version', 32)->index();
            $table->char('git_sha', 40)->nullable();
            $table->string('status', 16)->index();
            // Yalnız sürüm dizininin adı: release-YYYYMMDDHHMMSS (tam yol saklanmaz).
            $table->string('release_directory', 120)->index();
            $table->char('package_sha256', 64)->nullable();
            $table->foreignId('previous_deployment_id')->nullable()->constrained('deployments')->nullOnDelete();
            $table->unsignedSmallInteger('migrations_ran')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->string('failure_stage', 32)->nullable();
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deployments');
    }
};
