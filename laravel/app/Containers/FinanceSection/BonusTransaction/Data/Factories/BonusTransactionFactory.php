<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\BonusTransaction\Data\Factories;

use App\Containers\FinanceSection\BonusTransaction\Models\BonusTransaction;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BonusTransaction>
 */
class BonusTransactionFactory extends Factory
{
    protected $model = BonusTransaction::class;

    public function definition(): array
    {
        return [
            'transaction_id' => Transaction::factory(),
            'name' => fake()->words(2, true),
            'income' => fake()->randomFloat(2, 0.01, 5_000),
            'outcome' => 0,
        ];
    }
}
