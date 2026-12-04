<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\Correspondent\Data\Factories;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\Correspondent\Models\Correspondent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Correspondent>
 */
class CorrespondentFactory extends Factory
{
    protected $model = Correspondent::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->unique()->company().' '.fake()->unique()->numerify('####'),
            'key' => fake()->unique()->bothify('cp-????-####'),
        ];
    }
}
