<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kullanıcıların adla kaydettiği liste filtre setleri. */
    public function up(): void
    {
        Schema::create('saved_filters', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Filtrenin ait olduğu liste (örn. kaynak sınıfının kısa anahtarı).
            $table->string('scope', 100);
            $table->string('name', 100);
            $table->json('filters');
            $table->timestamps();
            $table->unique(['user_id', 'scope', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_filters');
    }
};
