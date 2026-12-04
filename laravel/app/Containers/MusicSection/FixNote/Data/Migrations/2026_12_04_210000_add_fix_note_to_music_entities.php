<?php declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('music_artists', function (Blueprint $table) {
            $table->text('fix_note')->nullable()->after('description');
        });

        Schema::table('music_albums', function (Blueprint $table) {
            $table->text('fix_note')->nullable()->after('description');
        });

        Schema::table('music_tracks', function (Blueprint $table) {
            $table->text('fix_note')->nullable()->after('lyrics');
        });
    }

    public function down(): void
    {
        Schema::table('music_artists', function (Blueprint $table) {
            $table->dropColumn('fix_note');
        });

        Schema::table('music_albums', function (Blueprint $table) {
            $table->dropColumn('fix_note');
        });

        Schema::table('music_tracks', function (Blueprint $table) {
            $table->dropColumn('fix_note');
        });
    }
};
