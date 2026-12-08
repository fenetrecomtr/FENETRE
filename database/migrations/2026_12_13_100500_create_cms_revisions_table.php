<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** İçerik sürüm geçmişi: her kayıt/yayın olayının anlık görüntüsü. */
    public function up(): void
    {
        Schema::create('cms_revisions', function (Blueprint $table) {
            $table->id();
            $table->string('revisionable_type', 40);
            $table->unsignedBigInteger('revisionable_id');
            $table->char('locale', 2)->nullable();
            $table->unsignedInteger('number');
            $table->string('event', 20);
            $table->json('snapshot');
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['revisionable_type', 'revisionable_id', 'locale', 'number'], 'cms_revisions_number_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_revisions');
    }
};
