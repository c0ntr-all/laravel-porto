<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_spending_categories', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('name', 255);
            $table->string('icon', 64);
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();

            $table->unique(['user_id', 'name']);
        });

        Schema::create('finance_spending_assignments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('spending_category_id');
            $table->morphs('spendable');
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();

            $table->foreign('spending_category_id')
                ->references('id')
                ->on('finance_spending_categories')
                ->cascadeOnDelete();

            $table->unique(['spendable_type', 'spendable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_spending_assignments');
        Schema::dropIfExists('finance_spending_categories');
    }
};
