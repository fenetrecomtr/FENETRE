<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Dil başına SEO alanları: her içerik türü (sayfa, yazı, kategori, profil...) aynı tabloyu kullanır. */
    public function up(): void
    {
        Schema::create('seo_meta', function (Blueprint $table) {
            $table->id();
            $table->string('seoable_type', 100);
            $table->unsignedBigInteger('seoable_id');
            $table->char('locale', 2);
            $table->string('title')->nullable();
            $table->string('description', 500)->nullable();
            $table->string('canonical_url', 2048)->nullable();
            $table->string('focus_keyword', 120)->nullable();
            $table->json('secondary_keywords')->nullable();
            $table->boolean('robots_index')->default(true);
            $table->boolean('robots_follow')->default(true);
            $table->json('robots_extra')->nullable();
            $table->string('og_title')->nullable();
            $table->string('og_description')->nullable();
            $table->string('og_type', 30)->default('website');
            // Medya kaydı silinince alan boşalır; bilinçli olarak yabancı anahtar yoktur.
            $table->unsignedBigInteger('og_image_media_id')->nullable();
            $table->string('og_image_alt')->nullable();
            $table->string('twitter_card', 30)->default('summary_large_image');
            $table->string('twitter_title')->nullable();
            $table->string('twitter_description')->nullable();
            $table->string('breadcrumb_title', 120)->nullable();
            $table->boolean('sitemap_include')->default(true);
            $table->decimal('sitemap_priority', 2, 1)->nullable();
            $table->string('sitemap_changefreq', 10)->nullable();
            $table->string('schema_type', 40)->nullable();
            $table->json('schema_overrides')->nullable();
            $table->text('schema_custom_jsonld')->nullable();
            $table->boolean('hreflang_exclude')->default(false);
            $table->timestamp('index_now_pinged_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['seoable_type', 'seoable_id', 'locale']);
            $table->index(['robots_index', 'sitemap_include']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_meta');
    }
};
