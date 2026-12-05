<?php

declare(strict_types=1);

namespace App\Containers\GameSection\PlayerGame\Data\Factories;

use App\Containers\AppSection\User\Models\User;
use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GameSection\PlayerGame\Models\PlayerGame;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlayerGame>
 */
class PlayerGameFactory extends Factory
{
    protected $model = PlayerGame::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'game_id' => Game::factory(),
            'playtime_forever' => fake()->numberBetween(0, 10000),
            'rtime_last_played' => fake()->optional()->numberBetween(1_500_000_000, 1_800_000_000),
        ];
    }
}
