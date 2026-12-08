<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INBOX = 'notifications_inbox_index';

    private const TYPE = 'notifications_type_created_index';

    /** Bildirim merkezi sorguları için: kullanıcının okunmamış/son bildirimleri ve türe göre filtre. */
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['notifiable_type', 'notifiable_id', 'read_at', 'created_at'], self::INBOX);
            $table->index(['type', 'created_at'], self::TYPE);
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(self::INBOX);
            $table->dropIndex(self::TYPE);
        });
    }
};
