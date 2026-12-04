<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Transaction\Data\Factories;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use App\Containers\FinanceSection\Transaction\Enums\TransactionStateEnum;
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
            'correspondent_id' => function (array $attributes): int {
                return Correspondent::factory()->create([
                    'user_id' => $attributes['user_id'],
                ])->id;
            },
            'operation_type_id' => function (array $attributes): int {
                return OperationType::factory()->create([
                    'user_id' => $attributes['user_id'],
                ])->id;
            },
            'is_nfc' => false,
            'external_transaction_id' => null,
            'card' => null,
            'amount' => fake()->randomElement([-1, 1]) * fake()->randomFloat(2, 1, 50_000),
            'state' => TransactionStateEnum::EXECUTED,
            'payment_type' => null,
            'balance_after_transaction' => null,
            'date' => fake()->date(),
            'time' => fake()->boolean(70) ? fake()->time('H:i:s') : null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Transaction $transaction): void {
            $transaction->refresh();
        });
    }

    public function expense(): static
    {
        return $this->state(fn (array $attributes): array => [
            'amount' => -1 * abs((float) ($attributes['amount'] ?? 10)),
        ]);
    }

    public function income(): static
    {
        return $this->state(fn (array $attributes): array => [
            'amount' => abs((float) ($attributes['amount'] ?? 10)),
        ]);
    }

    public function withoutAmount(): static
    {
        return $this->state(fn (): array => [
            'amount' => null,
        ]);
    }
}
