<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Karşılaştırma tablosunun özellik grupları, satırları ve plan hücreleri. */
    public function up(): void
    {
        Schema::create('cms_feature_groups', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cms_feature_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('cms_feature_groups')->cascadeOnDelete();
            // Doluysa hücre değerleri `module_plan` ilişkisinden türer; elle değer girilmez.
            $table->foreignId('module_id')->nullable()->constrained('modules')->nullOnDelete();
            $table->json('label');
            $table->json('hint')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cms_feature_row_plan', function (Blueprint $table) {
            $table->foreignId('row_id')->constrained('cms_feature_rows')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->string('value_kind', 10)->default('yes');
            $table->json('value_text')->nullable();
            $table->primary(['row_id', 'plan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_feature_row_plan');
        Schema::dropIfExists('cms_feature_rows');
        Schema::dropIfExists('cms_feature_groups');
    }
};
