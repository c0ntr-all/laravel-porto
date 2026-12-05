<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Achievement\Data\Factories;

use App\Containers\GameSection\Achievement\Models\Achievement;
use App\Containers\GameSection\Game\Models\Game;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Achievement>
 */
class AchievementFactory extends Factory
{
    protected $model = Achievement::class;

    public function definition(): array
    {
        return [
            'game_id' => Game::factory(),
            'steam_internal_name' => strtoupper(fake()->unique()->bothify('ACH_????_###')),
            'steam_localized_name' => fake()->unique()->words(2, true),
            'steam_localized_desc' => fake()->sentence(),
            'steam_hidden' => false,
            'steam_archived' => false,
        ];
    }
}
