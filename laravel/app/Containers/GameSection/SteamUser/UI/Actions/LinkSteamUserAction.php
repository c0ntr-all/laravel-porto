<?php

declare(strict_types=1);

namespace App\Containers\GameSection\SteamUser\UI\Actions;

use App\Containers\AppSection\User\Models\User;
use App\Containers\GameSection\SteamUser\Data\Repositories\SteamUserRepository;
use App\Containers\GameSection\SteamUser\Exceptions\SteamIdAlreadyLinkedException;
use App\Containers\GameSection\SteamUser\Models\SteamUser;
use App\Containers\GameSection\SteamUser\UI\API\Requests\LinkRequest;
use App\Containers\GameSection\SteamUser\UI\API\Transformers\SteamUserTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class LinkSteamUserAction extends BaseAction
{
    public function __construct(
        private readonly SteamUserRepository $steamUserRepository,
    ) {}

    public function handle(User $user, string $steamId): SteamUser
    {
        $steamId = trim($steamId);
        $existing = $this->steamUserRepository->findBySteamId($steamId);
        if ($existing !== null && (int) $existing->user_id !== (int) $user->id) {
            throw new SteamIdAlreadyLinkedException($steamId, (int) $existing->user_id);
        }

        return $this->steamUserRepository->link($user, $steamId);
    }

    public function asController(LinkRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $steamUser = $this->handle($user, (string) $request->validated('steam_id'));
        } catch (SteamIdAlreadyLinkedException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }

        return fractal($steamUser, new SteamUserTransformer)
            ->withResourceName(ContainerAliasEnum::STEAM_USER->value)
            ->addMeta(['message' => 'Steam ID saved.'])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
