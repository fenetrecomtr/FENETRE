<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Plan/modül pazarlama profilleri: fiyat ve kapsam katalogdan, anlatım ve SEO profilden gelir. */
    public function up(): void
    {
        Schema::create('cms_catalog_profiles', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            // `plan` | `module` değeri `CatalogSubject` enum'undadır; kayıt kimliği katalog tablosuna işaret eder.
            $table->string('profilable_type', 20);
            $table->unsignedBigInteger('profilable_id');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['profilable_type', 'profilable_id']);
        });

        Schema::create('cms_catalog_profile_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('cms_catalog_profiles')->cascadeOnDelete();
            $table->char('locale', 2);
            $table->string('slug', 120);
            $table->string('headline', 180);
            $table->string('tagline')->nullable();
            $table->string('summary', 500)->nullable();
            $table->json('blocks');
            // Liste: başlık, metin, Heroicons adı.
            $table->json('features')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('content_updated_at')->nullable();
            $table->unsignedInteger('lock_version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['profile_id', 'locale']);
            $table->index(['locale', 'status']);
            $table->index(['status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_catalog_profile_translations');
        Schema::dropIfExists('cms_catalog_profiles');
    }
};
