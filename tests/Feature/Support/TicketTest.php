<?php

use App\Modules\Core\Jobs\SendSmsJob;
use App\Modules\Core\Services\SettingsService;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Models\ConnectionRequest;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Support\Models\Outage;
use App\Modules\Support\Models\Ticket;
use App\Modules\Support\Models\TicketCategory;
use App\Modules\Support\Notifications\TicketAssigned;
use App\Modules\Support\Notifications\TicketOverdue;
use Database\Seeders\TicketCategorySeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    app(SettingsService::class)->set(['network.demo_mode' => true]);
    Carbon::setTestNow('2026-12-10 10:00');
    (new TicketCategorySeeder)->run();
    $this->noInternet = TicketCategory::query()->where('name', 'No internet')->sole();
    $this->zone = Zone::factory()->create();
    $this->subscriber = Subscriber::factory()->create([
        'zone_id' => $this->zone->id,
        'router_id' => Router::factory()->create()->id,
        'package_id' => Package::factory()->create()->id,
        'phone' => '01711000009',
        'status' => Subscriber::STATUS_ACTIVE,
    ]);
    $this->agent = userWithRole('Support Agent');
    $this->tech = userWithRole('Technician', ['phone' => '01811000009']);
});

function openTicket(array $overrides = []): Ticket
{
    test()->actingAs(test()->agent)->post(route('tickets.store'), [
        'subscriber_id' => test()->subscriber->id,
        'category_id' => test()->noInternet->id,
        'subject' => 'No internet since morning',
        'channel' => 'phone',
        'priority' => 'normal',
        ...$overrides,
    ])->assertRedirect();

    return Ticket::query()->latest('id')->firstOrFail();
}

it('opens a ticket for a subscriber with an SLA from the category and an SMS', function () {
    Queue::fake();
    $ticket = openTicket();

    expect($ticket->number)->toBe('TK'.str_pad((string) $ticket->id, 6, '0', STR_PAD_LEFT))
        ->and($ticket->zone_id)->toBe($this->zone->id)
        ->and($ticket->status)->toBe(Ticket::STATUS_OPEN)
        ->and($ticket->sla_due_at->toDateTimeString())->toBe('2026-12-10 14:00:00')
        ->and($ticket->updates()->count())->toBe(1);

    Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job) => $job->purpose === 'support.created' && $job->to === '01711000009' && str_contains($job->message, $ticket->number));

    $urgent = openTicket(['priority' => 'urgent']);
    expect($urgent->sla_due_at->toDateTimeString())->toBe('2026-12-10 11:00:00');

    $this->actingAs($this->agent)->get(route('tickets.index'))->assertOk();
    $this->actingAs($this->agent)->getJson(route('tickets.index', ['draw' => 1, 'filters' => ['status' => 'active']]))->assertOk()->assertJsonPath('recordsFiltered', 2);
    $this->actingAs($this->agent)->get(route('tickets.show', $ticket))->assertOk()->assertSee($this->subscriber->name);
    $this->actingAs($this->agent)->get(route('subscribers.show', [$this->subscriber, 'tab' => 'tickets']))->assertOk()->assertSee($ticket->number);
});

it('takes a ticket from a caller who is not a subscriber', function () {
    $this->actingAs($this->agent)->post(route('tickets.store'), [
        'category_id' => $this->noInternet->id, 'subject' => 'Wants a new line', 'channel' => 'walk_in', 'priority' => 'low',
    ])->assertSessionHasErrors(['contact_name', 'contact_phone']);

    $ticket = openTicket(['subscriber_id' => null, 'contact_name' => 'Jamal', 'contact_phone' => '01911000001', 'zone_id' => $this->zone->id]);

    expect($ticket->subscriber_id)->toBeNull()
        ->and($ticket->contactName())->toBe('Jamal')
        ->and($ticket->contactPhone())->toBe('01911000001');
});

it('assigns a ticket, notifies the technician and SMS the customer', function () {
    Notification::fake();
    Queue::fake();
    $ticket = openTicket();

    $this->actingAs($this->agent)->post(route('tickets.assign', $ticket), ['assigned_to' => $this->tech->id])->assertSessionHas('success');

    expect($ticket->refresh()->status)->toBe(Ticket::STATUS_ASSIGNED)->and($ticket->assigned_to)->toBe($this->tech->id);
    Notification::assertSentTo($this->tech, TicketAssigned::class, fn (TicketAssigned $n) => $n->url === route('technician.ticket', $ticket));
    Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job) => $job->purpose === 'support.assigned' && str_contains($job->message, $this->tech->name));

    $this->actingAs($this->tech)->post(route('tickets.assign', $ticket), ['assigned_to' => null])->assertForbidden();
});

it('lets the technician work the ticket in the field app with photos', function () {
    Storage::fake('local');
    Queue::fake();
    $ticket = openTicket(['assigned_to' => $this->tech->id]);
    $other = openTicket();

    $this->actingAs($this->tech)->get(route('dashboard'))->assertRedirect(route('technician.home'));
    $this->actingAs($this->tech)->get(route('technician.home'))->assertOk()->assertSee($ticket->subject);
    $this->actingAs($this->tech)->get(route('technician.tickets'))->assertOk()->assertSee($ticket->number)->assertDontSee($other->number);
    $this->actingAs($this->tech)->get(route('technician.ticket', $other))->assertNotFound();
    $this->actingAs($this->tech)->get(route('technician.ticket', $ticket))->assertOk();

    $this->actingAs($this->tech)->post(route('technician.progress', $ticket), ['status' => 'resolved'])->assertSessionHasErrors('note');
    $this->actingAs($this->tech)->post(route('technician.progress', $ticket), ['status' => 'closed', 'note' => 'x'])->assertSessionHasErrors('status');

    $this->actingAs($this->tech)->post(route('technician.progress', $ticket), [
        'status' => 'resolved',
        'note' => 'Patch cord replaced at the box.',
        'photos' => [UploadedFile::fake()->image('box.jpg')],
    ])->assertRedirect(route('technician.ticket', $ticket));

    $ticket->refresh();
    $update = $ticket->updates()->reorder('id', 'desc')->firstOrFail();

    expect($ticket->status)->toBe(Ticket::STATUS_RESOLVED)
        ->and($ticket->resolved_at)->not->toBeNull()
        ->and($ticket->first_response_at)->not->toBeNull()
        ->and($update->getMedia('photos'))->toHaveCount(1)
        ->and($update->sms_sent)->toBeTrue();

    Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job) => $job->purpose === 'support.resolved');

    $photo = $update->getFirstMedia('photos');
    $this->actingAs($this->tech)->get(route('tickets.media', [$ticket, $photo]))->assertOk();
    $this->actingAs($this->agent)->get(route('tickets.media', [$other, $photo]))->assertNotFound();

    $this->actingAs($this->tech)->get(route('technician.tickets', ['show' => 'done']))->assertOk()->assertSee($ticket->number);
});

it('reopens, closes and recalculates the SLA when the priority changes', function () {
    $ticket = openTicket();

    $this->actingAs($this->agent)->put(route('tickets.update', $ticket), ['subject' => 'Down', 'category_id' => $this->noInternet->id, 'priority' => 'high'])->assertSessionHas('success');
    expect($ticket->refresh()->sla_due_at->toDateTimeString())->toBe('2026-12-10 12:00:00');

    $this->actingAs($this->agent)->post(route('tickets.progress', $ticket), ['status' => 'closed']);
    expect($ticket->refresh()->closed_at)->not->toBeNull()->and($ticket->resolved_at)->not->toBeNull();

    $this->actingAs($this->agent)->post(route('tickets.progress', $ticket), ['note' => 'Customer called again'])->assertSessionHas('error');
    $this->actingAs($this->agent)->post(route('tickets.progress', $ticket), ['status' => 'open', 'note' => 'Customer called again'])->assertSessionHas('success');

    expect($ticket->refresh()->status)->toBe(Ticket::STATUS_OPEN)->and($ticket->closed_at)->toBeNull()->and($ticket->resolved_at)->toBeNull();

    $this->actingAs($this->agent)->delete(route('tickets.destroy', $ticket))->assertRedirect(route('tickets.index'));
    expect(Ticket::query()->count())->toBe(0)->and(Ticket::withTrashed()->count())->toBe(1);
});

it('flags tickets past their SLA once and notifies the assignee', function () {
    Notification::fake();
    $ticket = openTicket(['assigned_to' => $this->tech->id]);
    $waiting = openTicket();

    Carbon::setTestNow('2026-12-10 15:00');
    $this->artisan('tickets:sla')->assertSuccessful();
    $this->artisan('tickets:sla')->assertSuccessful();

    expect($ticket->refresh()->sla_breached_at)->not->toBeNull()->and($waiting->refresh()->sla_breached_at)->not->toBeNull();
    Notification::assertSentToTimes($this->tech, TicketOverdue::class, 1);
    Notification::assertSentTo($this->agent, TicketOverdue::class, fn (TicketOverdue $n) => $n->ticket->is($waiting));

    $this->actingAs($this->agent)->getJson(route('tickets.index', ['draw' => 1, 'filters' => ['sla' => 'overdue']]))->assertJsonPath('recordsFiltered', 2);
});

it('announces an outage by SMS to active subscribers in the zone and its sub-zones', function () {
    Queue::fake();
    $child = Zone::factory()->create(['parent_id' => $this->zone->id]);
    Subscriber::factory()->create(['zone_id' => $child->id, 'phone' => '01711000010', 'status' => Subscriber::STATUS_ACTIVE]);
    Subscriber::factory()->create(['zone_id' => $child->id, 'phone' => '01711000011', 'status' => Subscriber::STATUS_TERMINATED]);
    Subscriber::factory()->create(['zone_id' => Zone::factory()->create()->id, 'phone' => '01711000012', 'status' => Subscriber::STATUS_ACTIVE]);

    $this->actingAs($this->agent)->post(route('outages.store'), [
        'title' => 'Fiber cut', 'message' => 'Road work cut the cable.', 'zones' => [$this->zone->id],
        'starts_at' => '2026-12-10 09:30', 'expected_end_at' => '2026-12-10 16:00', 'send_sms' => '1',
    ])->assertRedirect(route('outages.index'));

    $outage = Outage::query()->sole();
    expect($outage->sms_count)->toBe(2);
    Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job) => $job->purpose === 'support.outage_start' && str_contains($job->message, 'Road work'));
    Queue::assertNotPushed(SendSmsJob::class, fn (SendSmsJob $job) => in_array($job->to, ['01711000011', '01711000012'], true));

    $this->actingAs($this->tech)->get(route('technician.outages'))->assertOk()->assertSee('Fiber cut');
    $this->actingAs($this->agent)->get(route('outages.index'))->assertOk()->assertSee('Fiber cut');

    $this->actingAs($this->agent)->post(route('outages.resolve', $outage), ['send_sms' => '1'])->assertSessionHas('success');
    expect($outage->refresh()->resolved_at)->not->toBeNull()->and($outage->sms_count)->toBe(4);
    $this->actingAs($this->agent)->post(route('outages.resolve', $outage))->assertSessionHas('error');

    $this->actingAs($this->tech)->post(route('outages.store'), ['title' => 'x'])->assertForbidden();
});

it('records an installation from the technician app', function () {
    $job = ConnectionRequest::factory()->create(['zone_id' => $this->zone->id, 'technician_id' => $this->tech->id, 'scheduled_at' => now()]);
    $job->forceFill(['stage' => 'survey'])->save();
    $foreign = ConnectionRequest::factory()->create(['zone_id' => $this->zone->id]);

    $this->actingAs($this->tech)->get(route('technician.jobs'))->assertOk()->assertSee($job->name);
    $this->actingAs($this->tech)->get(route('technician.job', $foreign))->assertNotFound();
    $this->actingAs($this->tech)->post(route('technician.install', $job), ['installation_note' => 'ONU ZTE, 120 m cable'])->assertRedirect(route('technician.jobs'));

    expect($job->refresh()->stage)->toBe('installation')->and($job->installation_note)->toBe('ONU ZTE, 120 m cable');
});

it('manages ticket categories and the support settings', function () {
    $owner = userWithRole('ISP Owner');

    $this->actingAs($owner)->get(route('ticket-categories.index'))->assertOk();
    $this->actingAs($owner)->post(route('ticket-categories.store'), ['name' => 'Cable TV', 'sla_hours' => '৪৮', 'is_active' => '1'])->assertSessionHas('success');
    expect(TicketCategory::query()->where('name', 'Cable TV')->value('sla_hours'))->toBe(48);

    $this->actingAs($this->tech)->get(route('ticket-categories.index'))->assertForbidden();

    $this->actingAs($owner)->get(route('settings.edit', 'support'))->assertOk();
    $this->actingAs($owner)->put(route('settings.update', 'support'), [
        'sms_created' => '1',
        'sms_created_template' => 'Got it {number}',
        'sms_assigned_template' => 'Tech {technician}',
        'sms_resolved_template' => 'Done {number}',
        'sms_outage_start_template' => 'Down {zone}',
        'sms_outage_end_template' => 'Up {zone}',
    ])->assertSessionHas('success');

    expect(setting('support.sms_resolved'))->toBeFalse()->and(setting('support.sms_created_template'))->toBe('Got it {number}');
});

it('finds subscribers for pickers', function () {
    $this->actingAs($this->agent)->getJson(route('subscribers.lookup', ['q' => $this->subscriber->code]))
        ->assertOk()->assertJsonPath('0.value', (string) $this->subscriber->id);
    $this->actingAs(userWithRole('Reseller'))->getJson(route('subscribers.lookup', ['q' => 'ab']))->assertForbidden();
});
