<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Yöneticilerin izleme uyarısı tercihleri: kanal başına en düşük durum ve olay türü seçenekleri. */
    public function up(): void
    {
        Schema::create('monitoring_alert_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 8);
            $table->string('min_state', 12)->default('degraded');
            $table->boolean('notify_flapping')->default(true);
            $table->boolean('notify_stale')->default(true);
            $table->boolean('notify_recovery')->default(true);
            $table->boolean('notify_tls')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitoring_alert_subscriptions');
    }
};
