<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| API jetonu yenilendiğinde eski jeton 24 saat daha geçerli kalır; bu süre içinde aynı jetonun ikinci kez yenilenip
| bağımsız ikinci bir jeton üretmesini önlemek için yenilenme anı eski jetonun üzerinde işaretlenir.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personal_access_tokens', function (Blueprint $table): void {
            $table->timestamp('renewed_at')->nullable()->after('revoked_by');
        });
    }

    public function down(): void
    {
        Schema::table('personal_access_tokens', function (Blueprint $table): void {
            $table->dropColumn('renewed_at');
        });
    }
};
