<?php

namespace App\Support\DataTables;

use App\Support\Pdf\PdfService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server-side DataTable: answers the DataTables ajax protocol and exports
 * the same filtered result to CSV, Excel or PDF.
 *
 * @template TModel of Model
 */
abstract class DataTable
{
    /** Rows allowed in a PDF export (PDFs of more rows are slow and unreadable). */
    public const PDF_ROW_LIMIT = 2000;

    /**
     * @return Builder<TModel>
     */
    abstract public function query(Request $request): Builder;

    /**
     * @return list<Column>
     */
    abstract public function columns(): array;

    abstract public function title(): string;

    /**
     * @return list<Filter>
     */
    public function filters(): array
    {
        return [];
    }

    /**
     * Bulk actions: key => ['label' => ..., 'url' => ..., 'confirm' => ..., 'class' => 'danger'].
     *
     * @return array<string, array<string, string>>
     */
    public function bulkActions(): array
    {
        return [];
    }

    /**
     * Key of the default sort column and direction.
     *
     * @return array{0: string, 1: 'asc'|'desc'}
     */
    public function defaultOrder(): array
    {
        return ['id', 'desc'];
    }

    public function hasBulkActions(): bool
    {
        return $this->bulkActions() !== [];
    }

    /**
     * Query with search, filters and sort from the request applied.
     *
     * @return Builder<TModel>
     */
    public function filteredQuery(Request $request): Builder
    {
        $query = $this->query($request);
        $columns = $this->columns();

        foreach ($this->filters() as $filter) {
            $value = $request->input("filters.{$filter->key}");

            if ($value !== null && $value !== '') {
                ($filter->apply)($query, $value);
            }
        }

        $search = trim((string) $request->input('search.value', $request->input('q', '')));

        if ($search !== '') {
            $query->where(function (Builder $q) use ($columns, $search): void {
                foreach ($columns as $column) {
                    if (! $column->searchable) {
                        continue;
                    }

                    if ($column->searchUsing !== null) {
                        $q->orWhere(fn (Builder $sub) => ($column->searchUsing)($sub, $search));
                    } elseif ($column->dbColumn !== null) {
                        $q->orWhere($column->dbColumn, 'like', '%'.$search.'%');
                    }
                }
            });
        }

        $this->applyOrder($query, $request, $columns);

        return $query;
    }

    /**
     * @param  Builder<TModel>  $query
     * @param  list<Column>  $columns
     */
    protected function applyOrder(Builder $query, Request $request, array $columns): void
    {
        $index = $request->input('order.0.column');
        $direction = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        $offset = $this->hasBulkActions() ? 1 : 0;
        $column = $index !== null ? ($columns[(int) $index - $offset] ?? null) : null;

        if ($column === null || ! $column->orderable) {
            [$key, $direction] = $this->defaultOrder();
            $column = collect($columns)->firstWhere('key', $key);

            if ($column === null) {
                $query->orderBy($query->getModel()->qualifyColumn($key), $direction);

                return;
            }
        }

        if ($column->orderUsing !== null) {
            ($column->orderUsing)($query, $direction);
        } elseif ($column->dbColumn !== null) {
            $query->orderBy($column->dbColumn, $direction);
        }
    }

    public function json(Request $request): JsonResponse
    {
        $total = $this->query($request)->toBase()->getCountForPagination();
        $filtered = $this->filteredQuery($request);
        $filteredCount = (clone $filtered)->toBase()->getCountForPagination();

        $length = min(max((int) $request->input('length', 25), 1), 500);
        $start = max((int) $request->input('start', 0), 0);

        $columns = $this->columns();
        $rows = $filtered->skip($start)->take($length)->get();

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $total,
            'recordsFiltered' => $filteredCount,
            'data' => $rows->map(fn (Model $row): array => $this->row($row, $columns))->all(),
        ]);
    }

    /**
     * @param  list<Column>  $columns
     * @param  TModel  $row
     * @return array<string, mixed>
     */
    protected function row(Model $row, array $columns): array
    {
        $data = ['DT_RowId' => 'row-'.$row->getKey(), '_id' => $row->getKey()];

        foreach ($columns as $column) {
            $data[$column->key] = $column->html($row);
        }

        return $data;
    }

    public function export(Request $request, string $format): Response
    {
        $columns = array_values(array_filter($this->columns(), fn (Column $c): bool => $c->exportable));
        $filename = Str::slug($this->title()).'-'.now()->format('Y-m-d-His');

        if ($format === 'pdf') {
            $rows = $this->filteredQuery($request)->take(self::PDF_ROW_LIMIT)->get();

            return app(PdfService::class)->download('exports.table', [
                'title' => $this->title(),
                'columns' => $columns,
                'rows' => $rows,
                'limited' => $rows->count() >= self::PDF_ROW_LIMIT,
            ], $filename.'.pdf', landscape: count($columns) > 6);
        }

        $writer = $format === 'csv' ? ExcelFormat::CSV : ExcelFormat::XLSX;

        return Excel::download(
            new DataTableExport($this->filteredQuery($request), $columns),
            $filename.($format === 'csv' ? '.csv' : '.xlsx'),
            $writer,
        );
    }

    /**
     * One entry point for controllers: JSON for DataTables, a file for ?export=, otherwise null (render the page).
     */
    public function respond(Request $request): ?Response
    {
        if (in_array($request->query('export'), ['csv', 'xlsx', 'pdf'], true)) {
            return $this->export($request, (string) $request->query('export'));
        }

        if ($request->ajax() || $request->wantsJson()) {
            return $this->json($request);
        }

        return null;
    }
}
