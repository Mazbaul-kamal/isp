<?php

namespace App\Modules\Subscribers\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Reads the first sheet of an import file into rows keyed by heading. Rows are checked
 * and saved by SubscriberImportService.
 */
class SubscriberRowsImport implements ToCollection, WithHeadingRow
{
    /** @var Collection<int, Collection<string, mixed>> */
    public Collection $rows;

    public function __construct()
    {
        $this->rows = collect();
    }

    /**
     * @param  Collection<int, Collection<string, mixed>>  $collection
     */
    public function collection(Collection $collection): void
    {
        if ($this->rows->isEmpty()) {
            $this->rows = $collection;
        }
    }
}
