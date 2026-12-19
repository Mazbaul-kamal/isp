<x-card :title="__('Ticket SMS')" :subtitle="__('Placeholders: {name}, {number}, {subject}, {technician}, {technician_phone}, {company}, {company_phone}')">
    @foreach (['created' => __('Ticket received SMS'), 'assigned' => __('Technician assigned SMS'), 'resolved' => __('Ticket resolved SMS')] as $event => $label)
        <x-form.switch :name="'sms_'.$event" :label="$label" :checked="(bool) old('sms_'.$event, $s['support.sms_'.$event])" class="mb-2" />
        <x-form.textarea :name="'sms_'.$event.'_template'" :value="$s['support.sms_'.$event.'_template']" rows="2" required @class(['mb-0' => $loop->last]) />
    @endforeach
</x-card>

<x-card :title="__('Outage SMS')" :subtitle="__('Sent to active subscribers in the affected zones when you choose to. Placeholders: {zone}, {title}, {message}, {until}, {company}')" class="mt-3">
    <x-form.textarea name="sms_outage_start_template" :label="__('Outage notice SMS')" :value="$s['support.sms_outage_start_template']" rows="2" required />
    <x-form.textarea name="sms_outage_end_template" :label="__('Service restored SMS')" :value="$s['support.sms_outage_end_template']" rows="2" required class="mb-0" />
</x-card>
