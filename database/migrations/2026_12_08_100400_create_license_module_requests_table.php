<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** ERP kurulumundan gelen modül satın alma talepleri; bir lisans+modül için en çok bir açık talep tutulur. */
    public function up(): void
    {
        Schema::create('license_module_requests', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('license_id')->constrained()->restrictOnDelete();
            $table->foreignId('module_id')->constrained()->restrictOnDelete();
            $table->string('status', 12)->index();
            $table->unsignedInteger('request_count')->default(1);
            $table->timestamp('first_requested_at');
            $table->timestamp('last_requested_at');
            $table->string('last_ip', 45)->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->text('handling_note')->nullable();
            // Açık (`open`/`in_progress`) talepler 1 üretir; kapanmışlar NULL olduğundan unique'e girmez.
            $table->unsignedTinyInteger('open_key')->nullable()->virtualAs("IF(status IN ('open', 'in_progress'), 1, NULL)");
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->unique(['license_id', 'module_id', 'open_key'], 'license_module_requests_open_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_module_requests');
    }
};
