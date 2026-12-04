<?php declare(strict_types=1);

namespace App\Containers\MusicSection\FixNote\Data\Filters;

use App\Ship\Parents\QueryBuilder\Filter as FilterInterface;
use Illuminate\Database\Eloquent\Builder;

class NeedsFixFilter implements FilterInterface
{
    public function __invoke(Builder $query, mixed $value, string $property): void
    {
        unset($property);

        $flag = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($flag !== true) {
            return;
        }

        $column = $query->getModel()->qualifyColumn('fix_note');
        $query->whereNotNull($column)->where($column, '!=', '');
    }
}
