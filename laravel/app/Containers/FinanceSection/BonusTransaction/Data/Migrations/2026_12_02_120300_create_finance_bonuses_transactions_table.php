<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_bonuses_transactions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('transaction_id');
            $table->string('name', 255);
            $table->decimal('income', 15, 2)->default(0);
            $table->decimal('outcome', 15, 2)->default(0);
            $table->timestamps();

            $table->foreign('transaction_id')
                ->references('id')
                ->on('finance_transactions')
                ->cascadeOnDelete();

            $table->index('transaction_id');
        });

        DB::statement(
            'ALTER TABLE finance_bonuses_transactions ADD CONSTRAINT finance_bonuses_transactions_movement CHECK (`income` <> 0 OR `outcome` <> 0)',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_bonuses_transactions');
    }
};
