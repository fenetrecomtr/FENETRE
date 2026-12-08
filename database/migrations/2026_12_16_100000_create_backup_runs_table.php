<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Yedek çalıştırma kayıtları. Kayıt eklenir ve silinmez: dosya saklama süresini aşınca satır `pruned` olur.
     * Çalışma bittikten sonra yalnız durum, doğrulama zamanı/özeti ve hata alanları değişebilir (model kuralı).
     */
    public function up(): void
    {
        Schema::create('backup_runs', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->unique();
            // database | files
            $table->string('type', 12);
            // schedule | manual | predeploy
            $table->string('trigger', 12);
            // running | succeeded | failed | verified | verify_failed | pruned
            $table->string('status', 16);
            // Yalnız dosya adı: dizin yapılandırmadan gelir, tam yol saklanmaz.
            $table->string('file_name', 190)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->char('sha256', 64)->nullable();
            $table->string('compression', 8)->nullable();
            $table->boolean('is_encrypted')->default(false);
            // Kaynak veritabanı adının özeti: ad kaydı ele vermez, yine de farklı kaynağı ayırt eder.
            $table->char('database_name_hash', 64)->nullable();
            $table->unsignedSmallInteger('tables_count')->nullable();
            $table->unsignedBigInteger('rows_estimate')->nullable();
            $table->unsignedInteger('migration_batch')->nullable();
            $table->string('app_version', 32)->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            // Doğrulama tanı özeti (karşılaştırma sonucu); ana veri değildir.
            $table->json('verify_summary')->nullable();
            $table->string('error_message', 500)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['type', 'started_at']);
            $table->index(['status', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_runs');
    }
};
