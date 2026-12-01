<?php declare(strict_types=1);

namespace App\Containers\LifelogSection\Post\UI\Actions;

use App\Containers\AppSection\Tag\Data\DTO\TagsCreateDto;
use App\Containers\AppSection\Tag\Tasks\CreateTagsByNamesTask;
use App\Containers\LifelogSection\Post\Data\DTO\PostCreateDto;
use App\Containers\LifelogSection\Post\Enums\PostContentTypeEnum;
use App\Containers\LifelogSection\Post\Models\Post;
use App\Containers\LifelogSection\Post\Tasks\ListTagsByNamesTask;
use App\Containers\LifelogSection\Post\Tasks\AttachPostContentTask;
use App\Containers\LifelogSection\Post\Tasks\CreatePostTask;
use App\Containers\AppSection\Attachment\Tasks\CreateAttachmentsTask;
use App\Containers\LifelogSection\Post\Tasks\SyncPostTagsTask;
use App\Containers\LifelogSection\Post\Support\PostContentHandlerRegistry;
use App\Containers\MovieSection\Folder\Tasks\AddMovieToWatchedFolderByMovieIdTask;
use App\Containers\LifelogSection\Post\UI\API\Requests\CreateRequest;
use App\Containers\LifelogSection\Post\UI\API\Transformers\PostTransformer;
use App\Ship\Enums\ContainerAliasEnum;
use App\Ship\Enums\EventTypesEnum;
use App\Ship\Parents\Actions\UseCaseAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CreatePostAction extends UseCaseAction
{
    protected ?ContainerAliasEnum $containerAliasEnum = ContainerAliasEnum::LL_POST;
    protected ?EventTypesEnum $eventTypesEnum = EventTypesEnum::CREATED;

    public function __construct(
        private readonly CreatePostTask            $createPostTask,
        private readonly ListTagsByNamesTask       $listTagsByNamesTask,
        private readonly CreateTagsByNamesTask     $createTagsByNamesTask,
        private readonly SyncPostTagsTask          $syncPostTagsTask,
        private readonly CreateAttachmentsTask $createAttachmentsTask,
        private readonly AttachPostContentTask $attachPostContentTask,
        private readonly AddMovieToWatchedFolderByMovieIdTask $addMovieToWatchedFolderByMovieIdTask,
        private readonly PostContentHandlerRegistry $postContentHandlerRegistry,
    )
    {
        parent::__construct();
    }

    /**
     * @throws \Exception
     */
    public function handle(PostCreateDto $postCreateDto): Post
    {
        //TODO: SubAction
        $post = DB::transaction(function() use ($postCreateDto) {
            $post = $this->createPostTask->run($postCreateDto);

            $tagsCreateDto = TagsCreateDto::from($postCreateDto->toArray());
            $tagsIdsForSync = [];

            // Проверяем существуют ли теги из тех, что присланы как новые
            if (!empty($tagsCreateDto->new_tags)) {
                $existingNewTags = $this->listTagsByNamesTask->run($tagsCreateDto->new_tags, $postCreateDto->user_id);
                $existingNewTags?->each(function ($existingTag) use (&$tagsIdsForSync, &$tagsCreateDto) {
                    $tagsIdsForSync[] = $existingTag->id;
                    unset($tagsCreateDto->new_tags[array_search($existingTag->name, $tagsCreateDto->new_tags)]);
                });

                // Остались еще теги посли проверки?
                if (!empty($tagsCreateDto->new_tags)) {
                    $newTags = $this->createTagsByNamesTask->run($tagsCreateDto);

                    if ($newTags) {
                        $tagsIdsForSync = array_merge($tagsIdsForSync, $newTags->pluck('id')->toArray());
                    }
                }
            }
            if (!empty($postCreateDto->tags)) {
                $tagsIdsForSync = array_merge($tagsIdsForSync, $postCreateDto->tags);
            }

            if (!empty($tagsIdsForSync)) {
                $this->syncPostTagsTask->run($post, $postCreateDto->user_id, $tagsIdsForSync);
            }

            if (!empty($postCreateDto->attachments)) {
                $this->createAttachmentsTask->run(
                    $post,
                    $postCreateDto->user_id,
                    ContainerAliasEnum::LL_POST->value,
                    $postCreateDto->attachments
                );
            }

            $this->attachPostContentTask->run($post, $postCreateDto->toContentAttachDto());

            // Use persisted post flag — drafts must never land in «Просмотрено».
            if (
                !$post->is_draft
                && $post->content_type === PostContentTypeEnum::MOVIE
                && $postCreateDto->movie_id !== null
            ) {
                $this->addMovieToWatchedFolderByMovieIdTask->run(
                    $postCreateDto->user_id,
                    $postCreateDto->movie_id,
                    $post->datetime,
                );
            }

            return $post
                ->load($this->postContentHandlerRegistry->eagerLoadRelationsFor())
                ->loadCount('comments');
        });

        $this->recordUseCase($post);

        return $post;
    }

    /**
     * @throws \Exception
     */
    public function asController(CreateRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['is_draft'] = $request->boolean('is_draft');
        $validated['user_id'] = auth()->id();

        $postCreateDto = PostCreateDto::from($validated);

        $post = $this->handle($postCreateDto);

        return fractal($post, new PostTransformer($postCreateDto->user_id))
            ->parseIncludes(['user', 'tags', 'attachments', 'movies.genres', 'movies.countries', 'task.taskList', 'album', 'note'])
            ->withResourceName('ll_posts')
            ->addMeta(['message' => 'New post successfully created!'])
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
