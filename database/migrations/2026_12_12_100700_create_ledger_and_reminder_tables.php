<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Cari defter (salt-ekleme; bakiye sütunu yoktur, SUM ile türetilir) ve abonelik hatırlatmaları. */
    public function up(): void
    {
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->char('currency', 3);
            $table->string('account', 12);
            $table->string('direction', 6);
            $table->string('entry_type', 24);
            $table->decimal('amount', 19, 4);
            $table->string('source_type', 30);
            $table->unsignedBigInteger('source_id');
            $table->timestamp('occurred_at')->index();
            $table->string('memo')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            // Aynı olay aynı hesaba ikinci kez yazılamaz: yeniden denemeler idempotent.
            $table->unique(['entry_type', 'source_type', 'source_id', 'account'], 'ledger_entries_event_unique');
            $table->index(['customer_id', 'currency', 'account']);
            $table->index(['source_type', 'source_id']);
        });

        $ledger = Schema::getConnection()->getSchemaGrammar()->wrapTable('ledger_entries');
        DB::statement("ALTER TABLE {$ledger} ADD CONSTRAINT ledger_entries_amount_positive CHECK (amount > 0)");

        Schema::create('billing_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->restrictOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('kind', 24);
            $table->unsignedTinyInteger('attempt')->default(0);
            $table->date('period_start');
            $table->timestamp('scheduled_for')->index();
            $table->timestamp('sent_at')->nullable();
            $table->string('channel', 10);
            $table->string('failure')->nullable();
            $table->timestamps();
            // Aynı hatırlatma aynı dönem ve denemede iki kez gitmez.
            $table->unique(['subscription_id', 'kind', 'period_start', 'attempt'], 'billing_reminders_once_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_reminders');
        Schema::dropIfExists('ledger_entries');
    }
};
