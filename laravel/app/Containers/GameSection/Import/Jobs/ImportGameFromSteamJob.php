<?php

declare(strict_types=1);

namespace App\Containers\GameSection\Import\Jobs;

use App\Containers\GameSection\Import\Enums\GameImportStatusEnum;
use App\Containers\GameSection\Import\Models\GameImport;
use App\Containers\GameSection\Import\UI\Actions\ImportGameFromSteamAction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ImportGameFromSteamJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 80;

    public function __construct(
        public readonly int $importId,
    ) {}

    public function handle(ImportGameFromSteamAction $action): void
    {
        $import = GameImport::query()->find($this->importId);
        if ($import === null || $import->status !== GameImportStatusEnum::Pending) {
            return;
        }

        $action->process($import);
    }

    public function failed(?Throwable $exception): void
    {
        $import = GameImport::query()->find($this->importId);
        if ($import === null || $import->status !== GameImportStatusEnum::Pending) {
            return;
        }

        $import->status = GameImportStatusEnum::Failed;
        $import->error_message = $exception?->getMessage() ?: 'Game import failed.';
        $import->finished_at = now();
        $import->save();
    }
}
