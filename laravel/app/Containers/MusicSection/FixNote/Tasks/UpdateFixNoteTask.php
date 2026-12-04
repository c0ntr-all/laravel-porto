<?php declare(strict_types=1);

namespace App\Containers\MusicSection\FixNote\Tasks;

use Illuminate\Database\Eloquent\Model;

class UpdateFixNoteTask
{
    public function run(Model $model, ?string $note): Model
    {
        $trimmed = trim((string) $note);
        $model->setAttribute('fix_note', $trimmed === '' ? null : $trimmed);
        $model->save();

        return $model;
    }
}
