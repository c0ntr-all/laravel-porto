<?php declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('gallery_images', 'file_mtime')) {
            Schema::table('gallery_images', function (Blueprint $table) {
                $table->unsignedInteger('file_mtime')->nullable()->after('file_size');
            });
        }

        if (!Schema::hasColumn('gallery_images', 'taken_at')) {
            Schema::table('gallery_images', function (Blueprint $table) {
                $table->dateTime('taken_at')->nullable()->after('file_mtime');
            });
        }

        if (!Schema::hasColumn('gallery_images', 'file_missing')) {
            Schema::table('gallery_images', function (Blueprint $table) {
                $table->boolean('file_missing')->default(false)->after('taken_at');
            });
        }

        $indexNames = array_column(Schema::getIndexes('gallery_images'), 'name');
        if (in_array('gallery_images_external_url_prefix', $indexNames, true)) {
            return;
        }

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE gallery_images ADD INDEX gallery_images_external_url_prefix (external_url(191))'
            );

            return;
        }

        Schema::table('gallery_images', function (Blueprint $table) {
            $table->index('external_url', 'gallery_images_external_url_prefix');
        });
    }

    public function down(): void
    {
        // file_mtime, taken_at, file_missing and the prefix index are owned by
        // 2026_11_04_120000. This migration only backfills databases where that
        // migration was recorded without them.
    }
};
