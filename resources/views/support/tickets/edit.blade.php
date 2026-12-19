@php use App\Modules\Support\Models\Ticket; @endphp
<x-offcanvas-form :title="__('Edit ticket')" :action="route('tickets.update', $ticket)" method="PUT">
    <p class="small text-body-secondary mb-3">{{ __('Changing the category or priority recalculates the SLA from when the ticket was opened.') }}</p>
    <x-form.input name="subject" :label="__('Subject')" :value="$ticket->subject" required />
    <x-form.select name="category_id" :label="__('Category')" :options="$categories" :value="$ticket->category_id" :tom="false" required />
    <x-form.select name="priority" :label="__('Priority')" :options="collect(Ticket::PRIORITIES)->map(fn ($p) => __($p))->all()" :value="$ticket->priority" :tom="false" required />
    <x-form.textarea name="description" :label="__('Details')" :value="$ticket->description" rows="3" class="mb-0" />
</x-offcanvas-form>
