<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Halka açık durum sayfasının bileşenleri ve günlük çalışma süresi sayaçları.
     *
     * Bileşenler müşteri kurulumları DEĞİL, ürünün kendi hizmetleridir (lisans API'si, güncelleme dağıtımı, web sitesi,
     * destek). Böylece halka açık yüzeyde hiçbir kurulum, müşteri ya da alan adı bilgisi bulunamaz.
     */
    public function up(): void
    {
        Schema::create('monitoring_components', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('key', 40)->unique();
            // Sayfada bileşenleri başlık altında toplayan grup anahtarı (başlık dil dosyasından çözülür).
            $table->string('group_key', 40)->default('platform')->index();
            // Çevrilebilir ad ve açıklama (dil => metin).
            $table->json('name');
            $table->json('description')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_public')->default(true);
            // Kendi iç kontrol sınıfı (beyaz listeden); boşsa durumu yalnız yönetici belirler.
            $table->string('check_class', 120)->nullable();
            $table->string('state', 12)->default('up');
            $table->timestamp('state_since')->nullable();
            // Yöneticinin elle belirlediği durum (bakım/olay); doluyken kontrol sonucunu geçersiz kılar.
            $table->string('status_override', 12)->nullable();
            $table->timestamp('last_evaluated_at')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['is_public', 'sort']);
        });

        // Salt-ekleme niteliğinde sayaç: her dakika geçen süre o günün satırına eklenir.
        Schema::create('monitoring_component_daily', function (Blueprint $table) {
            $table->id();
            $table->foreignId('component_id')->constrained('monitoring_components')->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('up_seconds')->default(0);
            $table->unsignedInteger('degraded_seconds')->default(0);
            $table->unsignedInteger('down_seconds')->default(0);
            $table->unsignedInteger('maintenance_seconds')->default(0);

            $table->unique(['component_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitoring_component_daily');
        Schema::dropIfExists('monitoring_components');
    }
};
