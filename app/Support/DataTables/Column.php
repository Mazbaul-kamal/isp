<?php

namespace App\Support\DataTables;

use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * One column of a server-side DataTable.
 */
class Column
{
    public string $label;

    /** Database column used for search/sort, or null when not backed by one. */
    public ?string $dbColumn = null;

    public bool $searchable = false;

    public bool $orderable = false;

    public bool $visible = true;

    public bool $exportable = true;

    public string $class = '';

    /** HTML for the table cell, called with the row model. Must escape user data. */
    public ?Closure $render = null;

    /** Plain value for exports, called with the row model. */
    public ?Closure $exportValue = null;

    /** Custom search, called with the query builder and the search term. */
    public ?Closure $searchUsing = null;

    /** Custom sort, called with the query builder and the direction asc|desc. */
    public ?Closure $orderUsing = null;

    public function __construct(public string $key, string $label)
    {
        $this->label = $label;
        $this->dbColumn = $key;
    }

    public static function make(string $key, string $label): self
    {
        return new self($key, $label);
    }

    public static function money(string $key, string $label): self
    {
        return self::make($key, $label)->orderable()->class('text-end text-nowrap')
            ->render(fn (Model $row): string => e(bdt($row->getAttribute($key))))
            ->exportUsing(fn (Model $row): string => (string) $row->getAttribute($key));
    }

    public function searchable(bool|Closure $searchable = true): self
    {
        if ($searchable instanceof Closure) {
            $this->searchUsing = $searchable;
            $this->searchable = true;
        } else {
            $this->searchable = $searchable;
        }

        return $this;
    }

    public function orderable(bool|Closure $orderable = true): self
    {
        if ($orderable instanceof Closure) {
            $this->orderUsing = $orderable;
            $this->orderable = true;
        } else {
            $this->orderable = $orderable;
        }

        return $this;
    }

    public function column(?string $dbColumn): self
    {
        $this->dbColumn = $dbColumn;

        return $this;
    }

    public function hidden(): self
    {
        $this->visible = false;

        return $this;
    }

    public function notExportable(): self
    {
        $this->exportable = false;

        return $this;
    }

    public function class(string $class): self
    {
        $this->class = $class;

        return $this;
    }

    public function render(Closure $render): self
    {
        $this->render = $render;

        return $this;
    }

    public function exportUsing(Closure $value): self
    {
        $this->exportValue = $value;

        return $this;
    }

    public function html(Model $row): string
    {
        if ($this->render !== null) {
            return ($this->render)($row);
        }

        return e((string) data_get($row, $this->key));
    }

    public function plain(Model $row): string|int|float|null
    {
        if ($this->exportValue !== null) {
            return ($this->exportValue)($row);
        }

        if ($this->render !== null) {
            return trim(html_entity_decode(strip_tags(($this->render)($row))));
        }

        $value = data_get($row, $this->key);

        return is_scalar($value) || $value === null ? $value : (string) $value;
    }
}
