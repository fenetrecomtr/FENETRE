<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** ERP güncelleme paketi sürümleri (dosya özel diskte; bu tablo yalnız kaydı ve bütünlük özetini tutar). */
    public function up(): void
    {
        Schema::create('license_releases', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('version', 32)->unique();
            $table->string('status', 12)->index();
            $table->string('min_from_version', 32)->nullable();
            $table->text('release_notes')->nullable();
            $table->string('package_path')->nullable();
            $table->unsignedBigInteger('package_size')->nullable();
            $table->char('sha256', 64)->nullable();
            $table->json('inspection')->nullable();
            $table->string('failure_reason')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->string('withdrawn_reason')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_releases');
    }
};
