<?php

namespace App\Support\DataTables;

use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * A filter control shown above a DataTable (select or date range).
 */
class Filter
{
    public string $type = 'select';

    /** @var array<string|int, string> */
    public array $options = [];

    /** Applies the filter: called with the query builder and the selected value. */
    public Closure $apply;

    public function __construct(public string $key, public string $label)
    {
        $this->apply = fn (Builder $query, mixed $value) => $query->where($key, $value);
    }

    /**
     * @param  array<string|int, string>  $options
     */
    public static function select(string $key, string $label, array $options): self
    {
        $filter = new self($key, $label);
        $filter->options = $options;

        return $filter;
    }

    /**
     * Date range filter on a timestamp column; the value is "YYYY-MM-DD to YYYY-MM-DD".
     */
    public static function dateRange(string $key, string $label, ?string $column = null): self
    {
        $column ??= $key;
        $filter = new self($key, $label);
        $filter->type = 'date_range';
        $filter->apply = function (Builder $query, mixed $value) use ($column): void {
            $parts = preg_split('/\s+(?:to|থেকে)\s+/u', trim((string) $value)) ?: [];
            $from = $parts[0] ?? null;
            $to = $parts[1] ?? $from;

            if ($from && strtotime($from)) {
                $query->where($column, '>=', date('Y-m-d 00:00:00', (int) strtotime($from)));
            }

            if ($to && strtotime($to)) {
                $query->where($column, '<=', date('Y-m-d 23:59:59', (int) strtotime($to)));
            }
        };

        return $filter;
    }

    public function using(Closure $apply): self
    {
        $this->apply = $apply;

        return $this;
    }
}
