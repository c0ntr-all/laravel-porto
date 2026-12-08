<?php

declare(strict_types=1);

namespace App\Containers\FinanceSection\SpendingCategory\Data\Factories;

use App\Containers\AppSection\User\Models\User;
use App\Containers\FinanceSection\SpendingCategory\Models\SpendingCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpendingCategory>
 */
class SpendingCategoryFactory extends Factory
{
    protected $model = SpendingCategory::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->unique()->words(2, true).' '.fake()->unique()->numerify('####'),
            'icon' => fake()->randomElement(SpendingCategory::ICONS),
        ];
    }
}
