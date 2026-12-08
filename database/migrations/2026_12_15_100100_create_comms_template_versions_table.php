<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Şablon sürümleri: salt-ekleme; her kayıt, şablonun o sürümdeki tam içeriğidir. */
    public function up(): void
    {
        Schema::create('comms_template_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('comms_templates')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('subject')->nullable();
            $table->json('body');
            $table->json('action_label')->nullable();
            $table->json('preheader')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('change_note', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['template_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comms_template_versions');
    }
};
