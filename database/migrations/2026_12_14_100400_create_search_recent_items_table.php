<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kullanıcının son açtığı kayıtlar (komut paleti "Son Kayıtlar"); ziyaret anındaki başlık gösterim hızı için kopyalanır. */
    public function up(): void
    {
        Schema::create('search_recent_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('entity_type', 20);
            $table->char('entity_public_id', 26);
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->timestamp('visited_at');

            $table->unique(['user_id', 'entity_type', 'entity_public_id'], 'search_recent_items_user_entity_unique');
            $table->index(['user_id', 'visited_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_recent_items');
    }
};
