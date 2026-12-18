<style>
    body { font-family: hindsiliguri; font-size: 9pt; color: #1e293b; }
    h1 { font-size: 13pt; margin: 0 0 4px; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th { background: #f1f5f9; text-align: left; padding: 5px 6px; font-size: 8pt; border-bottom: 1px solid #cbd5e1; }
    table.data td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; }
    .meta { color: #64748b; font-size: 8pt; margin-bottom: 8px; }
</style>
@include('pdf.header')
<h1>{{ $title }}</h1>
<div class="meta">{{ __('Total') }}: {{ $rows->count() }} @if ($limited) ({{ __('first :count rows; use Excel for the full list', ['count' => \App\Support\DataTables\DataTable::PDF_ROW_LIMIT]) }}) @endif</div>
<table class="data">
    <thead>
        <tr>
            <th>#</th>
            @foreach ($columns as $column)
                <th>{{ $column->label }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $i => $row)
            <tr>
                <td>{{ $i + 1 }}</td>
                @foreach ($columns as $column)
                    <td>{{ $column->plain($row) }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
