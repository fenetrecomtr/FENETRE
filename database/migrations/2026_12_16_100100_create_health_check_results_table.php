<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sağlık denetimi sonuçları (salt-ekleme, kısa ömürlü). Ham hata metni saklanmaz: yalnız çeviri anahtarına
     * dönüşen `message_code` ve küçük bir ölçü nesnesi yazılır. Süresi dolan satırlar `model:prune` ile silinir.
     */
    public function up(): void
    {
        Schema::create('health_check_results', function (Blueprint $table): void {
            $table->id();
            $table->string('check_key', 32);
            // ok | warning | critical | unknown
            $table->string('status', 10);
            $table->string('message_code', 48);
            $table->json('metrics')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamp('checked_at');

            $table->index(['check_key', 'checked_at']);
            $table->index('status');
            $table->index('checked_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_check_results');
    }
};
