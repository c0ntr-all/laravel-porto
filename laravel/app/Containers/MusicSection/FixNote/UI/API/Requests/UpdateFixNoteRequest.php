<?php declare(strict_types=1);

namespace App\Containers\MusicSection\FixNote\UI\API\Requests;

use App\Ship\Parents\Requests\AdminRequest;

class UpdateFixNoteRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'note' => ['present', 'nullable', 'string', 'max:5000'],
        ];
    }
}
