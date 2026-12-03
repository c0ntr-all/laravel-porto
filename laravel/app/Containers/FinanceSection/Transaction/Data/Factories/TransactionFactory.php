<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Data\Factories;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\Transaction\Enums\TransactionDirectionEnum;
use App\Containers\FinanceSection\Transaction\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'counterparty_id' => function (array $attributes): int {
                return Counterparty::factory()->create([
                    'user_id' => $attributes['user_id'],
                ])->id;
            },
            'operation_type_id' => function (array $attributes): int {
                return OperationType::factory()->create([
                    'user_id' => $attributes['user_id'],
                ])->id;
            },
            'amount' => fake()->randomFloat(2, 1, 50_000),
            'direction' => fake()->randomElement(TransactionDirectionEnum::cases()),
            'occurred_on' => fake()->date(),
            'occurred_time' => fake()->boolean(70) ? fake()->time('H:i:s') : null,
        ];
    }

    public function expense(): static
    {
        return $this->state(fn (): array => [
            'direction' => TransactionDirectionEnum::EXPENSE,
        ]);
    }

    public function income(): static
    {
        return $this->state(fn (): array => [
            'direction' => TransactionDirectionEnum::INCOME,
        ]);
    }
}
