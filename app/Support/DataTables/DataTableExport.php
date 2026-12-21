<?php

namespace App\Support\DataTables;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Streams a filtered DataTable query to CSV/Excel in chunks.
 *
 * @template TModel of Model
 */
class DataTableExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * @param  Builder<TModel>  $query
     * @param  list<Column>  $columns
     */
    public function __construct(private Builder $query, private array $columns) {}

    /**
     * @return Builder<TModel>
     */
    public function query(): Builder
    {
        return $this->query;
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_map(fn (Column $c): string => $c->label, $this->columns);
    }

    /**
     * @param  TModel  $row
     * @return list<string|int|float|null>
     */
    public function map($row): array
    {
        return array_map(function (Column $column) use ($row): string|int|float|null {
            $value = $column->plain($row);
            if (is_string($value) && ! is_numeric($value) && preg_match('/^\s*[=+@-]/u', $value)) {
                return "'".$value;
            }

            return $value;
        }, $this->columns);
    }
}
