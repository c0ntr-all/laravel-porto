<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Знак amount — источник правды: доход > 0, расход < 0, нет движения — NULL.
     * direction только читается и не может разойтись со знаком.
     */
    private const DIRECTION_EXPRESSION = "CASE WHEN `amount` IS NULL OR `amount` = 0 THEN NULL WHEN `amount` < 0 THEN 'expense' ELSE 'income' END";

    public function up(): void
    {
        Schema::create('finance_transactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('correspondent_id');
            $table->unsignedBigInteger('operation_type_id');
            $table->boolean('is_nfc')->default(false);
            $table->string('external_transaction_id', 64)->nullable();
            $table->string('card', 255)->nullable();
            $table->decimal('amount', 15, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('direction', 16)->nullable()->storedAs(self::DIRECTION_EXPRESSION);
            $table->string('state', 32)->default('executed');
            $table->string('payment_type', 32)->nullable();
            $table->decimal('balance_after_transaction', 15, 2)->nullable();
            $table->date('date');
            $table->time('time')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();

            $table->foreign('correspondent_id')
                ->references('id')
                ->on('finance_correspondents')
                ->restrictOnDelete();

            $table->foreign('operation_type_id')
                ->references('id')
                ->on('finance_operation_types')
                ->restrictOnDelete();

            $table->unique(['user_id', 'external_transaction_id']);
            $table->index(['user_id', 'currency']);
            $table->index(['user_id', 'date']);
            $table->index(['user_id', 'direction']);
            $table->index(['user_id', 'state']);
            $table->index(['user_id', 'correspondent_id']);
            $table->index(['user_id', 'operation_type_id']);
        });

        DB::statement(
            'ALTER TABLE finance_transactions ADD CONSTRAINT finance_transactions_amount_nonzero CHECK (`amount` IS NULL OR `amount` <> 0)',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_transactions');
    }
};
