<?php

declare(strict_types=1);

namespace App\Containers\GameSection\OwnedGame\Tasks;

use App\Containers\GameSection\OwnedGame\Data\DTO\OwnedGameCreateData;
use App\Containers\GameSection\OwnedGame\Data\Repositories\OwnedGameRepository;
use App\Containers\GameSection\OwnedGame\Models\OwnedGame;
use App\Ship\Parents\Tasks\Task as ParentTask;

class AddOwnedGameTask extends ParentTask
{
    public function __construct(
        private readonly OwnedGameRepository $ownedGameRepository,
    ) {}

    public function run(OwnedGameCreateData $dto): OwnedGame
    {
        return $this->ownedGameRepository->addForUser($dto->user_id, $dto->game_id);
    }
}
