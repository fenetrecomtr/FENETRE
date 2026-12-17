<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| SSS grubunun başlığının altında görünen açıklama ve eylem düğmesi. Üç alan da dil başına JSON değeridir (`name` gibi):
| açıklama düz metin, düğme yazısı ve düğme adresi her dilde ayrı girilir; boş bırakılan dilde düğme basılmaz.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cms_faq_groups', function (Blueprint $table): void {
            $table->json('description')->nullable()->after('name');
            $table->json('action_label')->nullable()->after('description');
            $table->json('action_url')->nullable()->after('action_label');
        });
    }

    public function down(): void
    {
        Schema::table('cms_faq_groups', function (Blueprint $table): void {
            $table->dropColumn(['description', 'action_label', 'action_url']);
        });
    }
};
