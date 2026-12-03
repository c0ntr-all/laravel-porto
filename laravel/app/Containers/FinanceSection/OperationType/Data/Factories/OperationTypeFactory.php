<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\OperationType\Data\Factories;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\OperationType\Models\OperationType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OperationType>
 */
class OperationTypeFactory extends Factory
{
    protected $model = OperationType::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->unique()->words(2, true).' '.fake()->unique()->numerify('####'),
            'key' => fake()->unique()->bothify('op-????-####'),
        ];
    }
}
