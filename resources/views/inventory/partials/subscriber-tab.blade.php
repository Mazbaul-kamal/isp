@php use App\Support\Format; @endphp
@if ($equipment->isEmpty() && $materials->isEmpty())
    <x-empty-state icon="box-seam" :title="__('No equipment recorded')" :text="__('ONUs, routers and cable fitted here show up once issued or installed.')" />
@else
    @if ($equipment->isNotEmpty())
        <h3 class="fs-6 fw-semibold">{{ __('Devices') }}</h3>
        <div class="table-responsive mb-3">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th scope="col">{{ __('Item') }}</th><th scope="col">{{ __('Serial') }}</th><th scope="col">{{ __('MAC') }}</th><th scope="col">{{ __('Since') }}</th></tr></thead>
                <tbody>
                    @foreach ($equipment as $serial)
                        <tr>
                            <td>@can('inventory.view')<a href="{{ route('inventory.items.show', $serial->item_id) }}">{{ $serial->item->localName() }}</a>@else{{ $serial->item->localName() }}@endcan</td>
                            <td class="font-monospace">{{ $serial->serial }}</td>
                            <td class="font-monospace small">{{ $serial->mac ?? '—' }}</td>
                            <td class="small text-nowrap">{{ Format::date($serial->updated_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @if ($materials->isNotEmpty())
        <h3 class="fs-6 fw-semibold">{{ __('Materials') }}</h3>
        <ul class="list-group list-group-flush">
            @foreach ($materials as $row)
                <li class="list-group-item d-flex justify-content-between px-0"><span>{{ $row['item']->localName() }}</span><span class="fw-medium">{{ Format::number($row['qty']) }} {{ $row['item']->unitLabel() }}</span></li>
            @endforeach
        </ul>
    @endif
@endif
