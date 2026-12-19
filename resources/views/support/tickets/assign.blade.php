<x-offcanvas-form :title="__('Assign ticket')" :action="route('tickets.assign', $ticket)" :submit="__('Assign')">
    <p class="mb-3"><span class="fw-medium">{{ $ticket->number }}</span> · {{ $ticket->subject }}</p>
    <x-form.select name="assigned_to" :label="__('Assign to')" :options="$staff" :value="$ticket->assigned_to" :placeholder="__('Nobody (back to the queue)')" :tom="false"
        :help="__('They get a notification, and the customer gets an SMS with their name and mobile if that SMS is on.')" />
    <x-form.textarea name="note" :label="__('Note for them')" rows="2" class="mb-0" />
</x-offcanvas-form>
