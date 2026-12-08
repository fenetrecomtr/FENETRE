<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Kullanıcı yönetimi ve giriş güvenliği kolonları: dışa açık kimlik (ULID), davet/parola/giriş zamanları,
     * hesap kilidi ve yumuşak silme. Mevcut hesaplara ULID bu migration içinde verilir.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->char('public_id', 26)->nullable()->unique()->after('id');
            $table->timestamp('invited_at')->nullable()->after('is_active');
            $table->foreignId('invited_by')->nullable()->after('invited_at')->constrained('users')->nullOnDelete();
            $table->timestamp('password_changed_at')->nullable()->after('password');
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->timestamp('locked_until')->nullable();
            $table->unsignedSmallInteger('failed_login_count')->default(0);
            $table->softDeletes();
        });

        DB::table('users')->whereNull('public_id')->orderBy('id')->each(
            fn (object $user) => DB::table('users')->where('id', $user->id)->update(['public_id' => (string) Str::ulid()]),
        );

        Schema::table('users', function (Blueprint $table) {
            $table->char('public_id', 26)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invited_by');
            $table->dropUnique(['public_id']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'public_id', 'invited_at', 'password_changed_at', 'last_login_at', 'last_login_ip',
                'last_active_at', 'locked_until', 'failed_login_count',
            ]);
        });
    }
};
