<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bilgi bankası bağlantıları. `cms_entry_id` içerik tablosu hazır olduğunda yabancı anahtara bağlanır;
     * o zamana dek yalnız indekslenmiş bir sayıdır.
     */
    public function up(): void
    {
        Schema::create('support_deflections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cms_entry_id')->index();
            $table->foreignId('ticket_id')->nullable()->constrained('support_tickets')->nullOnDelete();
            $table->string('event', 24);
            $table->char('locale', 2);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('support_ticket_articles', function (Blueprint $table) {
            $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $table->unsignedBigInteger('cms_entry_id');
            $table->foreignId('linked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['ticket_id', 'cms_entry_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_articles');
        Schema::dropIfExists('support_deflections');
    }
};
