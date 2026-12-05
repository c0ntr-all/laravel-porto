<?php

declare(strict_types=1);

use App\Containers\GameSection\Game\Tasks\PersistExistingGameImagesTask;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        set_time_limit(0);

        app(PersistExistingGameImagesTask::class)->run();
    }

    public function down(): void
    {
        // Local files stay in storage. Original remote URLs are not restored.
    }
};
