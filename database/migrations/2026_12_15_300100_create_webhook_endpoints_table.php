<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Giden webhook uçları. Gizli anahtar modelde `encrypted` cast ile saklanır; bir önceki anahtar,
| anahtar döndürmeden sonra 24 saat boyunca çift imza için tutulur.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_endpoints', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('name', 120);
            $table->string('url', 2000);
            $table->string('description')->nullable();
            $table->text('secret');
            $table->text('secret_previous')->nullable();
            $table->timestamp('secret_previous_expires_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->string('disabled_reason', 40)->nullable();
            $table->timestamp('disabled_at')->nullable();
            $table->unsignedSmallInteger('consecutive_failures')->default(0);
            $table->timestamp('last_success_at')->nullable();
            $table->timestamp('last_failure_at')->nullable();
            $table->string('api_version', 10)->default('v1');
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_endpoints');
    }
};
