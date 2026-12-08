<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Yol dizini (`site_routes`), elle yönlendirmeler ve 404 sayacı. */
    public function up(): void
    {
        // Yayımlanan içeriğin dil başına yolları. `is_current = false` satırları eski yolların tarihçesidir
        // (301 kaynağı); güncel satırlar `site:routes-rebuild` ile içerikten yeniden kurulabilir.
        Schema::create('site_routes', function (Blueprint $table) {
            $table->id();
            $table->char('locale', 2);
            // Dil köküne göre yol, başında/sonunda eğik çizgi olmadan; dil kökü ('') ana sayfadır.
            $table->string('path', 255);
            $table->string('routable_type', 40);
            $table->unsignedBigInteger('routable_id');
            $table->boolean('is_current')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['locale', 'path']);
            $table->index(['routable_type', 'routable_id', 'locale', 'is_current'], 'site_routes_routable_index');
        });

        Schema::create('cms_redirects', function (Blueprint $table) {
            $table->id();
            // '*' = tüm diller; aksi halde yalnız o dil.
            $table->string('locale_scope', 2)->default('*');
            $table->string('from_path', 191);
            $table->string('to_url', 2048)->nullable();
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('hits')->default(0);
            $table->timestamp('last_hit_at')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['locale_scope', 'from_path']);
        });

        Schema::create('cms_not_found_hits', function (Blueprint $table) {
            $table->id();
            $table->char('locale', 2)->nullable();
            $table->string('path', 191);
            $table->unsignedInteger('hits')->default(1);
            $table->timestamp('last_seen_at');
            $table->string('referrer')->nullable();

            $table->unique(['path', 'locale']);
            $table->index('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_not_found_hits');
        Schema::dropIfExists('cms_redirects');
        Schema::dropIfExists('site_routes');
    }
};
