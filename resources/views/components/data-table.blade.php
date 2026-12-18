@props(['table', 'url' => null])
@php
    /** @var \App\Support\DataTables\DataTable $table */
    $columns = $table->columns();
    $filters = $table->filters();
    $bulkActions = $table->bulkActions();
    $offset = $bulkActions ? 1 : 0;
    [$orderKey, $orderDir] = $table->defaultOrder();
    $orderIndex = collect($columns)->search(fn ($c) => $c->key === $orderKey);
    $config = collect($columns)->map(fn ($c) => [
        'data' => $c->key,
        'orderable' => $c->orderable,
        'visible' => $c->visible,
        'className' => $c->class,
    ])->values();
    $url ??= url()->current();
@endphp
<div class="card table-card" data-datatable
    data-url="{{ $url }}"
    data-columns='@json($config)'
    data-order='@json($orderIndex !== false ? [[$orderIndex + $offset, $orderDir]] : [])'
    data-bulk="{{ $bulkActions ? '1' : '0' }}">
    <div class="table-toolbar">
        <div class="table-search">
            <i class="bi bi-search"></i>
            <input type="search" class="form-control" placeholder="{{ __('Search…') }}" aria-label="{{ __('Search') }}" value="{{ request('q') }}" data-dt-search>
        </div>

        @if ($filters)
            <div class="table-filters d-none d-md-flex">
                @foreach ($filters as $filter)
                    @include('components.partials.dt-filter', ['filter' => $filter])
                @endforeach
                <button type="button" class="btn btn-ghost btn-sm" data-dt-reset><i class="bi bi-x-lg"></i> {{ __('Clear') }}</button>
            </div>
            <button type="button" class="btn btn-white d-md-none" data-bs-toggle="offcanvas" data-bs-target="#dt-filters-{{ $table::class === '' ? 'x' : md5($table::class) }}">
                <i class="bi bi-funnel"></i> {{ __('Filters') }}
            </button>
        @endif

        <div class="table-actions">
            <div class="dropdown">
                <button class="btn btn-white" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                    <i class="bi bi-layout-three-columns"></i><span class="d-none d-lg-inline">{{ __('Columns') }}</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end p-2">
                    @foreach ($columns as $i => $column)
                        @if ($column->label !== '')
                            <label class="dropdown-item d-flex gap-2 align-items-center rounded">
                                <input type="checkbox" class="form-check-input m-0" data-dt-col="{{ $i }}" @checked($column->visible)>
                                {{ $column->label }}
                            </label>
                        @endif
                    @endforeach
                </div>
            </div>
            <div class="dropdown">
                <button class="btn btn-white" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-download"></i><span class="d-none d-lg-inline">{{ __('Export') }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="#" data-dt-export="xlsx"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</a></li>
                    <li><a class="dropdown-item" href="#" data-dt-export="csv"><i class="bi bi-filetype-csv me-2"></i>CSV</a></li>
                    <li><a class="dropdown-item" href="#" data-dt-export="pdf"><i class="bi bi-file-earmark-pdf me-2 text-danger"></i>PDF</a></li>
                </ul>
            </div>
            {{ $actions ?? '' }}
        </div>
    </div>

    @if ($bulkActions)
        <div class="table-bulk-bar">
            <span><strong data-bulk-count>0</strong> {{ __('selected') }}</span>
            @foreach ($bulkActions as $key => $action)
                <button type="button" class="btn btn-sm btn-white {{ $action['class'] ?? '' }}" data-bulk-action="{{ $key }}" data-url="{{ $action['url'] }}" @if (! empty($action['confirm'])) data-confirm="{{ $action['confirm'] }}" @endif>{{ $action['label'] }}</button>
            @endforeach
            <form method="POST" class="d-none" data-bulk-form data-no-loading>
                @csrf
                <input type="hidden" name="action">
            </form>
        </div>
    @endif

    <div class="table-responsive">
        <table class="table table-hover w-100">
            <thead>
                <tr>
                    @if ($bulkActions)
                        <th class="dt-select"><input type="checkbox" class="form-check-input" data-dt-select-all aria-label="{{ __('Select all') }}"></th>
                    @endif
                    @foreach ($columns as $column)
                        <th class="{{ $column->class }}">{{ $column->label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @for ($r = 0; $r < 5; $r++)
                    <tr class="table-skeleton placeholder-glow">
                        @for ($c = 0; $c < count($columns) + $offset; $c++)
                            <td><span class="placeholder col-{{ [8, 6, 10, 5, 7][($r + $c) % 5] }} rounded"></span></td>
                        @endfor
                    </tr>
                @endfor
            </tbody>
        </table>
    </div>

    @if ($filters)
        <x-offcanvas id="dt-filters-{{ md5($table::class) }}" :title="__('Filters')">
            @foreach ($filters as $filter)
                <div class="mb-3">
                    <label class="form-label">{{ $filter->label }}</label>
                    @include('components.partials.dt-filter', ['filter' => $filter, 'mobile' => true])
                </div>
            @endforeach
            <x-slot:footer>
                <button type="button" class="btn btn-white" data-dt-reset>{{ __('Clear') }}</button>
                <button type="button" class="btn btn-primary" data-bs-dismiss="offcanvas">{{ __('Apply') }}</button>
            </x-slot:footer>
        </x-offcanvas>
    @endif
</div>
