@php
    use App\Modules\Subscribers\Models\Subscriber;
    $titles = [
        Subscriber::STATUS_ACTIVE => __('Activate connection'),
        Subscriber::STATUS_SUSPENDED => __('Suspend connection'),
        Subscriber::STATUS_TERMINATED => __('Terminate connection'),
    ];
    $help = [
        Subscriber::STATUS_ACTIVE => __('Internet is turned on at the router. A new subscriber starts their first period today.'),
        Subscriber::STATUS_SUSPENDED => __('Internet is turned off until you activate again, or until the resume date.'),
        Subscriber::STATUS_TERMINATED => __('The PPPoE account is removed from the router. The record and its history are kept.'),
    ];
@endphp
<x-offcanvas-form :title="$titles[$status]" :action="route('subscribers.status', $subscriber)" method="PATCH" :submit="$titles[$status]">
    <input type="hidden" name="status" value="{{ $status }}">
    <div class="alert {{ $status === Subscriber::STATUS_TERMINATED ? 'alert-danger' : 'alert-info' }} small">{{ $help[$status] }}</div>
    <p class="mb-3"><span class="fw-medium">{{ $subscriber->name }}</span> · <code>{{ $subscriber->code }}</code></p>
    <x-form.textarea name="reason" :label="__('Reason')" rows="2" :required="$status !== Subscriber::STATUS_ACTIVE" />
    @if ($status === Subscriber::STATUS_SUSPENDED)
        <x-form.input name="suspended_until" :label="__('Resume on')" data-datepicker :help="__('Optional. The connection turns back on automatically on this date.')" class="mb-0" />
    @endif
</x-offcanvas-form>
