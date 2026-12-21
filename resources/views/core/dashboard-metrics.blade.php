<div class="row g-3 mb-4">
    @foreach($metrics['stats'] as $stat)
        <div class="col-6 col-lg-4 col-xxl-3"><x-stat-card class="dashboard-stat" :label="__($stat[0])" :value="$stat[1]" :icon="$stat[2]" :tone="$stat[3]" :hint="$stat[4] ?? null" /></div>
    @endforeach
</div>
@if($metrics['trend'])
    <x-card class="mb-4" :title="__('Billing and collections')" :subtitle="__('Last six months')">
        <div data-billing-chart='@json($metrics["trend"])' aria-hidden="true"></div>
        <details>
            <summary class="small text-body-secondary">{{ __('Monthly figures') }}</summary>
            <div class="table-responsive"><table class="table table-sm mt-2">
                <thead><tr><th>{{ __('Month') }}</th>@foreach($metrics['trend']['series'] as $series)<th>{{ $series['name'] }}</th>@endforeach</tr></thead>
                <tbody>@foreach($metrics['trend']['labels'] as $i=>$month)<tr><th>{{ $month }}</th>@foreach($metrics['trend']['series'] as $series)<td>{{ bdt($series['data'][$i]) }}</td>@endforeach</tr>@endforeach</tbody>
            </table></div>
        </details>
    </x-card>
@endif
<div class="row g-3 mb-4">
    @foreach($metrics['groups'] as $label=>$rows)
        <div class="col-md-6">
            <x-card class="h-100" :title="__($label)" :subtitle="$label === 'Package distribution' ? __('Current subscribers') : __('This month')">
                <div class="dashboard-breakdown">
                    @forelse($rows as $row)
                        <div class="d-flex justify-content-between gap-3 border-bottom py-2"><span>{{ $row->label ?? __('Unassigned') }}</span><strong>{{ $label === 'Package distribution' ? num($row->amount) : bdt($row->amount) }}</strong></div>
                    @empty
                        <span class="text-body-secondary">{{ __('No records yet') }}</span>
                    @endforelse
                </div>
            </x-card>
        </div>
    @endforeach
</div>
