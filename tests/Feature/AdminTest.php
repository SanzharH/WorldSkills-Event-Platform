<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Event;
use App\Models\EventSession;
use App\Models\EventTicket;
use App\Models\Organizer;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Organizer interface (A1–A7) against the data of the provided dump.
 * Organizer 1 owns events 1–3, organizer 2 owns events 4–5.
 */
class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function demo1(): Organizer
    {
        return Organizer::find(1);
    }

    // A1 — login / logout

    public function test_a1a_organizer_can_sign_in(): void
    {
        $this->post('/login', ['email' => 'demo1@worldskills.org', 'password' => 'demopass1'])
            ->assertRedirect(route('events.index'));

        $this->assertAuthenticatedAs($this->demo1());
        $this->get(route('events.index'))->assertOk()
            ->assertSee('Organizerdemo1')->assertSee('Sign out')->assertSee('Manage Events');
    }

    public function test_a1b_wrong_credentials_or_attendee_data_are_rejected(): void
    {
        $cases = [
            ['email' => 'demo1@worldskills.org', 'password' => 'wrong'],
            ['email' => 'nobody@worldskills.org', 'password' => 'demopass1'],
            ['email' => 'hyakovich0@va.gov', 'password' => '35DGZX'], // attendee data
            ['email' => '', 'password' => ''],
        ];

        foreach ($cases as $credentials) {
            $this->from('/login')->post('/login', $credentials)->assertRedirect('/login');
            $this->get('/login')->assertSee('Email or password not correct');
            $this->assertGuest();
        }
    }

    public function test_a1c_sign_out_and_pages_are_not_cached(): void
    {
        $this->actingAs($this->demo1());

        $this->get(route('events.index'))
            ->assertHeader('Pragma', 'no-cache')
            ->assertHeaderContains('Cache-Control', 'no-store');

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('events.index'))->assertRedirect(route('login'));
    }

    // A2 — events

    public function test_a2a_lists_only_own_events_sorted_by_date_with_registration_counts(): void
    {
        $response = $this->actingAs($this->demo1())->get(route('events.index'))->assertOk();

        $response->assertSeeInOrder(['React Conf 2018', 'WorldSkills Conference 2019', 'React Conf 2019']);
        $response->assertDontSee('Vuejs Amsterdam')->assertDontSee('ng conf');

        $count = Event::find(1)->registrations()->count();
        $response->assertSee(number_format($count).' registrations');
    }

    public function test_a2c_create_event(): void
    {
        $response = $this->actingAs($this->demo1())
            ->post(route('events.store'), ['name' => 'New Event', 'slug' => 'new-event', 'date' => '2027-05-01']);

        $event = Event::where('slug', 'new-event')->firstOrFail();
        $this->assertSame(1, $event->organizer_id);
        $response->assertRedirect(route('events.show', $event));
        $this->followRedirects($response)->assertSee('Event successfully created');
    }

    public function test_a2d_slug_already_used_by_same_organizer_keeps_input(): void
    {
        $this->actingAs($this->demo1())->from(route('events.create'))
            ->post(route('events.store'), ['name' => 'Keep me', 'slug' => 'wsc-2019', 'date' => '2027-05-01'])
            ->assertRedirect(route('events.create'))
            ->assertSessionHasErrors(['slug' => 'Slug is already used']);

        $this->get(route('events.create'))->assertSee('value="Keep me"', false);
        $this->assertSame(1, Event::where('slug', 'wsc-2019')->count());
    }

    public function test_a2d_slug_of_another_organizer_is_allowed(): void
    {
        $this->actingAs($this->demo1())
            ->post(route('events.store'), ['name' => 'Vue', 'slug' => 'vuejs-2019', 'date' => '2027-05-01'])
            ->assertSessionHasNoErrors();
    }

    public function test_a2e_invalid_slug(): void
    {
        $message = "Slug must not be empty and only contain a-z, 0-9 and '-'";

        foreach (['', 'Upper', 'with space', 'ümlaut', 'under_score'] as $slug) {
            $this->actingAs($this->demo1())
                ->post(route('events.store'), ['name' => 'X', 'slug' => $slug, 'date' => '2027-05-01'])
                ->assertSessionHasErrors(['slug' => $message]);
        }
    }

    public function test_a2g_update_event(): void
    {
        $response = $this->actingAs($this->demo1())->put(route('events.update', 1), [
            'name' => 'WSC renamed', 'slug' => 'wsc-2019', 'date' => '2019-09-24',
        ]);

        $response->assertRedirect(route('events.show', 1));
        $this->followRedirects($response)->assertSee('Event successfully updated');
        $this->assertSame('WSC renamed', Event::find(1)->name);
    }

    public function test_a2h_detail_shows_tickets_sessions_channels_and_rooms(): void
    {
        $this->actingAs($this->demo1())->get(route('events.show', 1))->assertOk()
            ->assertSee('Early Bird')->assertSee('Available until June 1, 2019')
            ->assertSee('50 tickets available')
            ->assertSee('Different place, same skills')
            ->assertSee('Roadmaps to thriving societies / Main hall')
            ->assertSee('Main hall');
    }

    // Tenant isolation

    public function test_organizer_cannot_access_events_of_another_organizer(): void
    {
        $this->actingAs($this->demo1());

        $this->get(route('events.show', 4))->assertNotFound();
        $this->get(route('events.edit', 4))->assertNotFound();
        $this->put(route('events.update', 4), ['name' => 'x', 'slug' => 'x', 'date' => '2027-01-01'])->assertNotFound();
        $this->get(route('reports.capacity', 4))->assertNotFound();
        $this->get(route('tickets.create', 4))->assertNotFound();
        $this->post(route('channels.store', 4), ['name' => 'Hack'])->assertNotFound();

        $this->assertSame('Vuejs Amsterdam', Event::find(4)->name);
        $this->assertSame(0, Channel::where('name', 'Hack')->count());
    }

    public function test_nested_resources_of_another_event_are_not_reachable(): void
    {
        $this->actingAs($this->demo1());
        $foreignSession = EventSession::whereIn('room_id', Event::find(4)->rooms()->select('rooms.id'))->first();
        $foreignTicket = EventTicket::where('event_id', 4)->first();
        $foreignChannel = Channel::where('event_id', 4)->first();
        $foreignRoom = Room::where('channel_id', $foreignChannel->id)->first();

        // Own event in the URL, foreign child id.
        $this->get(route('sessions.edit', [1, $foreignSession->id]))->assertNotFound();
        $this->get(route('tickets.edit', [1, $foreignTicket->id]))->assertNotFound();
        $this->get(route('channels.edit', [1, $foreignChannel->id]))->assertNotFound();
        $this->get(route('rooms.edit', [1, $foreignRoom->id]))->assertNotFound();

        // Own event, but pointing a new room / session at foreign parents.
        $this->post(route('rooms.store', 1), ['name' => 'Hack', 'channel' => $foreignChannel->id, 'capacity' => 10])
            ->assertSessionHasErrors('channel');
        $this->post(route('sessions.store', 1), $this->sessionData(['room' => $foreignRoom->id]))
            ->assertSessionHasErrors('room');
    }

    // A3 — tickets

    public function test_a3b_create_tickets_with_each_validity_rule(): void
    {
        $this->actingAs($this->demo1());

        $this->post(route('tickets.store', 1), ['name' => 'Plain', 'cost' => '10', 'special_validity' => ''])
            ->assertRedirect(route('events.show', 1))->assertSessionHas('success', 'Ticket successfully created');
        $this->post(route('tickets.store', 1), ['name' => 'Limited', 'cost' => '20', 'special_validity' => 'amount', 'amount' => '5']);
        $this->post(route('tickets.store', 1), ['name' => 'Dated', 'cost' => '30', 'special_validity' => 'date', 'valid_until' => '2027-01-31 18:00']);

        $this->assertNull(EventTicket::where('name', 'Plain')->first()->special_validity);
        $this->assertSame(['type' => 'amount', 'amount' => 5], EventTicket::where('name', 'Limited')->first()->special_validity);
        $this->assertSame('Available until January 31, 2027', EventTicket::where('name', 'Dated')->first()->description());
    }

    public function test_a3b_ticket_name_and_cost_are_required(): void
    {
        $this->actingAs($this->demo1())
            ->post(route('tickets.store', 1), ['name' => '', 'cost' => ''])
            ->assertSessionHasErrors(['name' => 'Name is required.', 'cost' => 'Cost is required.']);
    }

    public function test_update_ticket(): void
    {
        $this->actingAs($this->demo1())
            ->put(route('tickets.update', [1, 1]), ['name' => 'Normal+', 'cost' => '220', 'special_validity' => 'amount', 'amount' => '100'])
            ->assertRedirect(route('events.show', 1))
            ->assertSessionHas('success', 'Ticket successfully updated');

        $ticket = EventTicket::find(1);
        $this->assertSame('Normal+', $ticket->name);
        $this->assertSame('100 tickets available', $ticket->description());
    }

    // A4 — sessions

    private function sessionData(array $overrides = []): array
    {
        return array_merge([
            'type' => 'workshop',
            'title' => 'Hands-on',
            'speaker' => 'Someone',
            'room' => 1,
            'cost' => '15',
            'start' => '2019-09-23 18:00',
            'end' => '2019-09-23 19:00',
            'description' => 'Bring a laptop',
        ], $overrides);
    }

    public function test_a4b_create_session(): void
    {
        $this->actingAs($this->demo1())->post(route('sessions.store', 1), $this->sessionData())
            ->assertRedirect(route('events.show', 1))
            ->assertSessionHas('success', 'Session successfully created');

        $session = EventSession::where('title', 'Hands-on')->firstOrFail();
        $this->assertSame('2019-09-23 18:00:00', $session->start->format('Y-m-d H:i:s'));
        $this->assertEquals(15, $session->cost);
    }

    public function test_a4b_all_fields_but_cost_are_required(): void
    {
        $this->actingAs($this->demo1())->post(route('sessions.store', 1), ['type' => 'talk', 'room' => 1])
            ->assertSessionHasErrors(['title', 'speaker', 'start', 'end', 'description'])
            ->assertSessionDoesntHaveErrors('cost');
    }

    public function test_a4c_room_already_booked(): void
    {
        // Session 1 occupies room 1 on 2019-09-23 09:00–09:45.
        $this->actingAs($this->demo1())
            ->post(route('sessions.store', 1), $this->sessionData(['start' => '2019-09-23 09:30', 'end' => '2019-09-23 10:00']))
            ->assertSessionHasErrors(['room' => 'Room already booked during this time']);

        // Back-to-back is fine.
        $this->post(route('sessions.store', 1), $this->sessionData(['start' => '2019-09-23 09:45', 'end' => '2019-09-23 10:00']))
            ->assertSessionHasNoErrors();
    }

    public function test_a4e_update_session_does_not_clash_with_itself(): void
    {
        $this->actingAs($this->demo1())
            ->put(route('sessions.update', [1, 1]), $this->sessionData([
                'type' => 'talk', 'title' => 'Renamed', 'start' => '2019-09-23 09:00', 'end' => '2019-09-23 09:50',
            ]))
            ->assertRedirect(route('events.show', 1))
            ->assertSessionHas('success', 'Session successfully updated');

        $this->assertSame('Renamed', EventSession::find(1)->title);
    }

    // A5 / A6 — channels and rooms

    public function test_a5_create_and_update_channel(): void
    {
        $this->actingAs($this->demo1());

        $this->post(route('channels.store', 1), ['name' => ''])->assertSessionHasErrors(['name' => 'Name is required.']);
        $this->post(route('channels.store', 1), ['name' => 'Side'])
            ->assertSessionHas('success', 'Channel successfully created');

        $channel = Channel::where('event_id', 1)->where('name', 'Side')->firstOrFail();
        $this->put(route('channels.update', [1, $channel->id]), ['name' => 'Side 2'])
            ->assertSessionHas('success', 'Channel successfully updated');
        $this->assertSame('Side 2', $channel->fresh()->name);
    }

    public function test_a6_create_and_update_room(): void
    {
        $this->actingAs($this->demo1());

        $this->post(route('rooms.store', 1), ['name' => 'Room X', 'channel' => 2, 'capacity' => 99])
            ->assertSessionHas('success', 'Room successfully created');

        $room = Room::where('name', 'Room X')->firstOrFail();
        $this->assertSame(2, $room->channel_id);

        $this->put(route('rooms.update', [1, $room->id]), ['name' => 'Room Y', 'channel' => 3, 'capacity' => 120])
            ->assertSessionHas('success', 'Room successfully updated');
        $this->assertSame(['Room Y', 3, 120], [$room->fresh()->name, $room->fresh()->channel_id, $room->fresh()->capacity]);
    }

    // A7 — room capacity

    public function test_a7_capacity_report_data(): void
    {
        $response = $this->actingAs($this->demo1())->get(route('reports.capacity', 1))->assertOk();

        $rows = collect($response->viewData('rows'))->keyBy('title');
        $eventRegistrations = Event::find(1)->registrations()->count();

        // Talks: every event registration counts.
        $this->assertSame($eventRegistrations, $rows['Different place, same skills']['attendees']);
        $this->assertSame(380, $rows['Different place, same skills']['capacity']);

        // Workshop: only its session registrations; this one is overbooked (A7b).
        $workshop = EventSession::where('title', 'Training and innovation')->first();
        $this->assertSame($workshop->registrations()->count(), $rows['Training and innovation']['attendees']);
        $this->assertGreaterThan($rows['Training and innovation']['capacity'], $rows['Training and innovation']['attendees']);

        $response->assertSee('assets/js/Chart.min.js', false);
    }
}
