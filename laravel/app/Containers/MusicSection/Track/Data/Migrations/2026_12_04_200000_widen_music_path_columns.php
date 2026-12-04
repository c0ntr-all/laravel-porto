<?php declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('music_tracks', function (Blueprint $table) {
            $table->string('path', 1024)->nullable()->change();
        });

        Schema::table('music_albums', function (Blueprint $table) {
            $table->string('path', 1024)->change();
        });

        Schema::table('music_artists', function (Blueprint $table) {
            $table->string('path', 1024)->change();
        });
    }

    public function down(): void
    {
        Schema::table('music_tracks', function (Blueprint $table) {
            $table->string('path')->nullable()->change();
        });

        Schema::table('music_albums', function (Blueprint $table) {
            $table->string('path')->change();
        });

        Schema::table('music_artists', function (Blueprint $table) {
            $table->string('path')->change();
        });
    }
};
