<?php

declare(strict_types=1);

namespace App\Containers\GameSection\OwnedGame\UI\Actions;

use App\Containers\GameSection\OwnedGame\Data\DTO\OwnedGameCreateData;
use App\Containers\GameSection\OwnedGame\Tasks\AddOwnedGameTask;
use App\Containers\GameSection\OwnedGame\UI\API\Requests\CreateRequest;
use App\Containers\GameSection\OwnedGame\UI\API\Transformers\OwnedGameTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class CreateOwnedGameAction extends BaseAction
{
    public function __construct(
        private readonly AddOwnedGameTask $addOwnedGameTask,
    ) {}

    public function asController(CreateRequest $request): JsonResponse
    {
        $ownedGame = $this->addOwnedGameTask->run(OwnedGameCreateData::from([
            'game_id' => (int) $request->validated('game_id'),
            'user_id' => (int) $request->user()->id,
        ]));

        return fractal($ownedGame, new OwnedGameTransformer)
            ->withResourceName(ContainerAliasEnum::GAME_OWNED_GAME->value)
            ->addMeta(['message' => 'Game added to library successfully!'])
            ->respond($ownedGame->wasRecentlyCreated ? 201 : 200, [], JSON_PRETTY_PRINT);
    }
}
