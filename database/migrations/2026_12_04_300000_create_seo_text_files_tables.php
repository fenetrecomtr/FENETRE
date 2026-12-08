<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** GEO metin dosyaları (robots.txt, llms.txt vb.) ve salt-ekleme sürüm geçmişi. */
    public function up(): void
    {
        Schema::create('seo_text_files', function (Blueprint $table) {
            $table->id();
            $table->string('key', 30);
            $table->string('path', 160)->unique();
            $table->string('title');
            $table->string('mode', 30)->default('generated_plus_manual');
            $table->longText('content_before')->nullable();
            $table->longText('content_after')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->string('content_type')->default('text/plain; charset=UTF-8');
            $table->char('locale', 2)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index('key');
        });

        Schema::create('seo_text_file_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seo_text_file_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('mode', 30);
            $table->longText('content_before')->nullable();
            $table->longText('content_after')->nullable();
            $table->char('content_checksum', 64)->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['seo_text_file_id', 'version']);
        });

        $this->seedFixedFiles();
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_text_file_versions');
        Schema::dropIfExists('seo_text_files');
    }

    /** Yedi sabit dosyayı oluşturur; `title` kolonu yolla doldurulur (panelde yol + dosya türü etiketi gösterilir), kodda marka yoktur. */
    private function seedFixedFiles(): void
    {
        $now = now();

        // path => [key, mode, enabled]
        $files = [
            'robots.txt' => ['robots', 'generated_plus_manual', true],
            'llms.txt' => ['llms', 'generated_plus_manual', true],
            'llms-full.txt' => ['llms_full', 'generated_plus_manual', true],
            'humans.txt' => ['humans', 'generated_plus_manual', true],
            '.well-known/security.txt' => ['security', 'generated', false],
            'ads.txt' => ['ads', 'manual', false],
            'app-ads.txt' => ['app_ads', 'manual', false],
        ];

        foreach ($files as $path => [$key, $mode, $enabled]) {
            $id = DB::table('seo_text_files')->insertGetId([
                'key' => $key,
                'path' => $path,
                'title' => $path,
                'mode' => $mode,
                'is_enabled' => $enabled,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            // Sürüm geçmişi ilk sürümden başlar; geri yükleme her zaman varsayılan duruma dönebilir.
            DB::table('seo_text_file_versions')->insert([
                'seo_text_file_id' => $id,
                'version' => 1,
                'mode' => $mode,
                'content_checksum' => hash('sha256', "\0"),
                'created_at' => $now,
            ]);
        }
    }
};
