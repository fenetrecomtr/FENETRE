<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Sık sorulan sorular (grup + öğe) ve ürün ekran görüntüleri. */
    public function up(): void
    {
        Schema::create('cms_faq_groups', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('key', 60)->unique();
            $table->json('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cms_faq_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('cms_faq_groups')->cascadeOnDelete();
            $table->json('question');
            // Kısıtlı zengin metin (temizlenmiş HTML).
            $table->json('answer');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cms_screenshots', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('key', 60)->unique();
            $table->string('area', 10)->default('general');
            $table->foreignId('module_id')->nullable()->constrained('modules')->nullOnDelete();
            $table->json('caption')->nullable();
            $table->json('alt')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['area', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_screenshots');
        Schema::dropIfExists('cms_faq_items');
        Schema::dropIfExists('cms_faq_groups');
    }
};
