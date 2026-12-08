<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Sanctum kişisel erişim jetonu tablosuna API yönetimi sütunları: açıklama, son kullanım IP'si, IP izin listesi,
| iptal izi ve oluşturan kullanıcı. `abilities` (kapsamlar) ve `expires_at` (bitiş) Sanctum'un kendi sütunlarıdır.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personal_access_tokens', function (Blueprint $table): void {
            $table->string('description')->nullable()->after('name');
            $table->string('last_used_ip', 45)->nullable()->after('last_used_at');
            $table->json('ip_allowlist')->nullable()->after('abilities');
            $table->timestamp('revoked_at')->nullable()->after('expires_at')->index();
            $table->foreignId('revoked_by')->nullable()->after('revoked_at')->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->after('revoked_by')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('personal_access_tokens', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('revoked_by');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['description', 'last_used_ip', 'ip_allowlist', 'revoked_at']);
        });
    }
};
