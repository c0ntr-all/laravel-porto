<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_achievements', function (Blueprint $table) {
            $table->string('steam_internal_name')->nullable()->after('game_id');
            $table->string('steam_localized_name')->nullable()->after('steam_internal_name');
            $table->text('steam_localized_desc')->nullable()->after('steam_localized_name');
            $table->string('steam_icon', 512)->nullable()->after('steam_localized_desc');
            $table->string('steam_icon_gray', 512)->nullable()->after('steam_icon');
            $table->boolean('steam_hidden')->default(false)->after('steam_icon_gray');
            $table->string('steam_player_percent_unlocked', 16)->nullable()->after('steam_hidden');
        });

        DB::statement('ALTER TABLE game_achievements MODIFY steam_internal_key INT UNSIGNED NULL AFTER steam_player_percent_unlocked');

        Schema::table('game_achievements', function (Blueprint $table) {
            $table->unsignedInteger('steam_min_progress_int')->nullable()->after('steam_internal_key');
            $table->unsignedInteger('steam_max_progress_int')->nullable()->after('steam_min_progress_int');
            $table->unsignedInteger('steam_groupid')->nullable()->after('steam_max_progress_int');
            $table->boolean('steam_archived')->default(false)->after('steam_groupid');
            $table->unsignedTinyInteger('steam_progress_type')->nullable()->after('steam_archived');
        });

        DB::table('game_achievements')->update([
            'steam_internal_name' => DB::raw('steam_api_name'),
            'steam_localized_name' => DB::raw('name'),
            'steam_localized_desc' => DB::raw('description'),
            'steam_icon' => DB::raw('icon'),
            'steam_icon_gray' => DB::raw('icon_gray'),
            'steam_hidden' => DB::raw('hidden'),
            'steam_player_percent_unlocked' => DB::raw('player_percent_unlocked'),
            'steam_min_progress_int' => DB::raw('min_progress'),
            'steam_max_progress_int' => DB::raw('max_progress'),
            'steam_groupid' => DB::raw('group_id'),
            'steam_archived' => DB::raw('archived'),
            'steam_progress_type' => DB::raw('progress_type'),
        ]);

        DB::statement('ALTER TABLE game_achievements MODIFY steam_internal_name VARCHAR(255) NOT NULL');
        DB::statement('ALTER TABLE game_achievements MODIFY steam_localized_name VARCHAR(255) NOT NULL');

        Schema::table('game_achievements', function (Blueprint $table) {
            $table->dropForeign(['game_id']);
            $table->dropUnique(['game_id', 'steam_api_name']);
            $table->dropColumn([
                'name',
                'description',
                'steam_api_name',
                'icon',
                'icon_gray',
                'hidden',
                'player_percent_unlocked',
                'min_progress',
                'max_progress',
                'group_id',
                'archived',
                'progress_type',
            ]);
            $table->index('game_id');
            $table->unique(['game_id', 'steam_internal_name']);
            $table->foreign('game_id')->references('id')->on('games')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('game_achievements', function (Blueprint $table) {
            $table->dropForeign(['game_id']);
            $table->dropUnique(['game_id', 'steam_internal_name']);
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->string('steam_api_name')->nullable();
            $table->string('icon', 512)->nullable();
            $table->string('icon_gray', 512)->nullable();
            $table->boolean('hidden')->default(false);
            $table->string('player_percent_unlocked', 16)->nullable();
            $table->unsignedInteger('min_progress')->nullable();
            $table->unsignedInteger('max_progress')->nullable();
            $table->unsignedInteger('group_id')->nullable();
            $table->boolean('archived')->default(false);
            $table->unsignedTinyInteger('progress_type')->nullable();
        });

        DB::table('game_achievements')->update([
            'name' => DB::raw('steam_localized_name'),
            'description' => DB::raw('steam_localized_desc'),
            'steam_api_name' => DB::raw('steam_internal_name'),
            'icon' => DB::raw('steam_icon'),
            'icon_gray' => DB::raw('steam_icon_gray'),
            'hidden' => DB::raw('steam_hidden'),
            'player_percent_unlocked' => DB::raw('steam_player_percent_unlocked'),
            'min_progress' => DB::raw('steam_min_progress_int'),
            'max_progress' => DB::raw('steam_max_progress_int'),
            'group_id' => DB::raw('steam_groupid'),
            'archived' => DB::raw('steam_archived'),
            'progress_type' => DB::raw('steam_progress_type'),
        ]);

        DB::statement('ALTER TABLE game_achievements MODIFY name VARCHAR(255) NOT NULL');
        DB::statement('ALTER TABLE game_achievements MODIFY steam_api_name VARCHAR(255) NOT NULL');

        Schema::table('game_achievements', function (Blueprint $table) {
            $table->unique(['game_id', 'steam_api_name']);
            $table->foreign('game_id')->references('id')->on('games')->cascadeOnDelete();
            $table->dropColumn([
                'steam_internal_name',
                'steam_localized_name',
                'steam_localized_desc',
                'steam_icon',
                'steam_icon_gray',
                'steam_hidden',
                'steam_player_percent_unlocked',
                'steam_min_progress_int',
                'steam_max_progress_int',
                'steam_groupid',
                'steam_archived',
                'steam_progress_type',
            ]);
        });
    }
};
