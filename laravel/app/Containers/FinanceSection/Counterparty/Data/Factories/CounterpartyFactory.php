<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Counterparty\Data\Factories;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\Counterparty\Models\Counterparty;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Counterparty>
 */
class CounterpartyFactory extends Factory
{
    protected $model = Counterparty::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->unique()->company().' '.fake()->unique()->numerify('####'),
            'key' => fake()->unique()->bothify('cp-????-####'),
        ];
    }
}
