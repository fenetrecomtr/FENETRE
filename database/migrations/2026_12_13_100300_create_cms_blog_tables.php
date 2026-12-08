<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Blog: yazarlar, kategoriler, etiketler, yazılar (dil başına satırlarla) ve etiket bağı. */
    public function up(): void
    {
        Schema::create('cms_authors', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            // Panel kullanıcısı kamuya açık kimlik olmak zorunda değildir; bağ isteğe bağlıdır.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->json('job_title')->nullable();
            $table->json('bio')->nullable();
            $table->json('same_as')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cms_post_categories', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('key', 60)->unique();
            $table->json('name');
            $table->json('slug');
            $table->json('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cms_tags', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->json('name');
            $table->json('slug');
            $table->timestamps();
        });

        Schema::create('cms_posts', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('category_id')->nullable()->constrained('cms_post_categories')->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('cms_authors')->nullOnDelete();
            $table->boolean('is_featured')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cms_post_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->char('locale', 2);
            $table->string('title', 180);
            $table->string('slug', 120);
            $table->string('excerpt', 500)->nullable();
            $table->json('blocks');
            // Bloklardan türetilmiş düz metin: arama dizini ve okuma süresi bunu kullanır.
            $table->mediumText('search_text')->nullable();
            $table->unsignedTinyInteger('reading_minutes')->default(1);
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('content_updated_at')->nullable();
            $table->unsignedInteger('lock_version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['post_id', 'locale']);
            $table->index(['locale', 'status', 'published_at']);
            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('cms_post_tag', function (Blueprint $table) {
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('cms_tags')->cascadeOnDelete();
            $table->primary(['post_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_post_tag');
        Schema::dropIfExists('cms_post_translations');
        Schema::dropIfExists('cms_posts');
        Schema::dropIfExists('cms_tags');
        Schema::dropIfExists('cms_post_categories');
        Schema::dropIfExists('cms_authors');
    }
};
