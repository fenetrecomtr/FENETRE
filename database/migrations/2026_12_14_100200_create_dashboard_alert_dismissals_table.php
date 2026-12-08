<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Güvenlik uyarısını bir kullanıcı için belirli süreliğine erteleme kaydı (uyarının kendisi hesaplanır, saklanmaz). */
    public function up(): void
    {
        Schema::create('dashboard_alert_dismissals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('alert_key', 80);
            $table->timestamp('snoozed_until');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['user_id', 'alert_key']);
            $table->index('snoozed_until');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_alert_dismissals');
    }
};
