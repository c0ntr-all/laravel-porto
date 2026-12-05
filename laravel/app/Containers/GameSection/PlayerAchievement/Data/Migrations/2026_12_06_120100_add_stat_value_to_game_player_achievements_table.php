<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_player_achievements', function (Blueprint $table) {
            $table->unsignedInteger('stat_value')->nullable()->after('unlock_time');
        });
    }

    public function down(): void
    {
        Schema::table('game_player_achievements', function (Blueprint $table) {
            $table->dropColumn('stat_value');
        });
    }
};
