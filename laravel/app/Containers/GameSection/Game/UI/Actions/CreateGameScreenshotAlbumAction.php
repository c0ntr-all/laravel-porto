<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Game\UI\Actions;

use App\Containers\GallerySection\Album\Data\DTO\AlbumCreateData;
use App\Containers\GallerySection\Album\Tasks\CreateAlbumTask;
use App\Containers\GallerySection\Album\UI\API\Transformers\AlbumTransformer;
use App\Containers\GallerySection\Image\Data\DTO\UploadImageFromWindowsDto;
use App\Containers\GallerySection\Image\UI\Actions\UploadImagesFromWindowsAction;
use App\Containers\GameSection\Game\Models\Game;
use App\Containers\GameSection\Game\Support\GameScreenshotPath;
use App\Containers\GameSection\Game\Tasks\FindGameScreenshotAlbumTask;
use App\Containers\GameSection\Game\Tasks\ListGameScreenshotsTask;
use App\Containers\GameSection\Game\UI\API\Requests\ListGameScreenshotsRequest;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class CreateGameScreenshotAlbumAction extends BaseAction
{
    public function __construct(
        private readonly ListGameScreenshotsTask $listGameScreenshotsTask,
        private readonly FindGameScreenshotAlbumTask $findGameScreenshotAlbumTask,
        private readonly CreateAlbumTask $createAlbumTask,
        private readonly UploadImagesFromWindowsAction $uploadImagesFromWindowsAction,
    ) {}

    public function asController(Game $game, ListGameScreenshotsRequest $request): JsonResponse
    {
        $userId = (int) auth()->id();
        $appId = (int) $game->steam_id;
        $shots = $this->listGameScreenshotsTask->run($game);
        if ($appId < 1 || $shots === []) {
            throw new UnprocessableEntityHttpException('Для этой игры нет скриншотов на компьютере.');
        }

        $folder = GameScreenshotPath::screenshotsWindowsPath($appId);
        $paths = array_map(
            static fn (array $shot): string => $folder.'\\'.$shot['name'],
            $shots,
        );

        $album = $this->findGameScreenshotAlbumTask->run($game, $userId);
        $created = $album === null;

        if ($album === null) {
            $album = $this->createAlbumTask->run(AlbumCreateData::from([
                'user_id' => $userId,
                'name' => $game->name,
                'description' => $folder,
            ]));
        }

        $this->uploadImagesFromWindowsAction->handle($album, UploadImageFromWindowsDto::from([
            'user_id' => $userId,
            'paths' => $paths,
        ]));

        return fractal($album->refresh()->loadCount('images'), new AlbumTransformer)
            ->withResourceName('albums')
            ->addMeta([
                'message' => $created
                    ? 'Альбом со скриншотами создан.'
                    : 'Скриншоты добавлены в альбом.',
                'created' => $created,
            ])
            ->respond($created ? 201 : 200, [], JSON_PRETTY_PRINT);
    }
}
