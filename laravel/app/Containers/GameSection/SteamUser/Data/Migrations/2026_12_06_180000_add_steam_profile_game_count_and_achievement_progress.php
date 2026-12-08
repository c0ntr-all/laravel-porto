<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('steam_users', function (Blueprint $table) {
            $table->unsignedInteger('game_count')->nullable()->after('time_created');
        });

        Schema::table('game_owned_games', function (Blueprint $table) {
            $table->unsignedInteger('achievements_unlocked')->nullable()->after('last_played_at');
            $table->unsignedInteger('achievements_total')->nullable()->after('achievements_unlocked');
            $table->timestamp('achievements_synced_at')->nullable()->after('achievements_total');
        });
    }

    public function down(): void
    {
        Schema::table('steam_users', function (Blueprint $table) {
            $table->dropColumn('game_count');
        });

        Schema::table('game_owned_games', function (Blueprint $table) {
            $table->dropColumn([
                'achievements_unlocked',
                'achievements_total',
                'achievements_synced_at',
            ]);
        });
    }
};
