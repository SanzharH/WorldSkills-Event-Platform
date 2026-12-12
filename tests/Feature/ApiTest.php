<?php

namespace Tests\Feature;

use App\Models\Attendee;
use App\Models\Event;
use App\Models\EventTicket;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Attendee API (B1–B4) against the data of the provided dump.
 */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    /** Logs attendee 1 (Horacio Yakovich) in and returns the token. */
    private function login(string $lastname = 'Yakovich', string $code = '35DGZX'): string
    {
        return $this->postJson('/api/v1/login', ['lastname' => $lastname, 'registration_code' => $code])
            ->assertOk()->json('token');
    }

    // B1

    public function test_b1a_lists_only_upcoming_events_sorted_by_date(): void
    {
        $this->travelTo('2019-09-01');

        $this->getJson('/api/v1/events')->assertOk()->assertExactJson(['events' => [
            ['id' => 1, 'name' => 'WorldSkills Conference 2019', 'slug' => 'wsc-2019', 'date' => '2019-09-23',
                'organizer' => ['id' => 1, 'name' => 'Organizerdemo1', 'slug' => 'demo1']],
            ['id' => 5, 'name' => 'ng conf', 'slug' => 'ng-2019', 'date' => '2019-09-30',
                'organizer' => ['id' => 2, 'name' => 'Organizerdemo2', 'slug' => 'demo2']],
            ['id' => 3, 'name' => 'React Conf 2019', 'slug' => 'react-conf-2019', 'date' => '2019-10-24',
                'organizer' => ['id' => 1, 'name' => 'Organizerdemo1', 'slug' => 'demo1']],
            ['id' => 4, 'name' => 'Vuejs Amsterdam', 'slug' => 'vuejs-2019', 'date' => '2020-02-14',
                'organizer' => ['id' => 2, 'name' => 'Organizerdemo2', 'slug' => 'demo2']],
        ]]);
    }

    public function test_b1a_event_on_today_counts_as_upcoming(): void
    {
        $this->travelTo('2019-09-23 15:00');

        $this->assertSame(1, $this->getJson('/api/v1/events')->json('events.0.id'));
    }

    // B2

    public function test_b2a_event_detail_structure(): void
    {
        $this->travelTo('2019-07-01');

        $response = $this->getJson('/api/v1/organizers/demo1/events/wsc-2019')->assertOk();

        $response->assertJsonPath('id', 1)
            ->assertJsonPath('slug', 'wsc-2019')
            ->assertJsonPath('date', '2019-09-23')
            ->assertJsonPath('channels.0.id', 1)
            ->assertJsonPath('channels.0.rooms.0.id', 1)
            ->assertJsonPath('channels.0.rooms.0.sessions.0', [
                'id' => 1,
                'title' => 'Different place, same skills',
                'description' => $response->json('channels.0.rooms.0.sessions.0.description'),
                'speaker' => 'Jens Bjornavold',
                'start' => '2019-09-23 09:00:00',
                'end' => '2019-09-23 09:45:00',
                'type' => 'talk',
                'cost' => null,
            ]);

        $this->assertSame([
            ['id' => 1, 'name' => 'Normal', 'description' => null, 'cost' => 210.0, 'available' => true],
            ['id' => 2, 'name' => 'Early Bird', 'description' => 'Available until June 1, 2019', 'cost' => 110.0, 'available' => false],
            ['id' => 3, 'name' => 'Hotel Package', 'description' => '50 tickets available', 'cost' => 550.0, 'available' => true],
        ], $response->json('tickets'));

        // Workshop cost is a number (session 4 "Designing skills pathways" costs 50).
        $sessions = collect($response->json('channels'))->pluck('rooms')->flatten(1)->pluck('sessions')->flatten(1)->keyBy('id');
        $this->assertSame(50.0, $sessions[4]['cost']);
        $this->assertSame('workshop', $sessions[4]['type']);
        $this->assertCount(12, $sessions);
    }

    public function test_b2a_date_ticket_is_available_until_the_end_of_its_day(): void
    {
        $this->travelTo('2019-06-01 23:59');
        $this->assertTrue($this->getJson('/api/v1/organizers/demo1/events/wsc-2019')->json('tickets.1.available'));

        $this->travelTo('2019-06-02 00:00:01');
        $this->assertFalse($this->getJson('/api/v1/organizers/demo1/events/wsc-2019')->json('tickets.1.available'));
    }

    public function test_b2a_not_found_messages(): void
    {
        $this->getJson('/api/v1/organizers/nope/events/wsc-2019')
            ->assertNotFound()->assertExactJson(['message' => 'Organizer not found']);

        $this->getJson('/api/v1/organizers/demo1/events/nope')
            ->assertNotFound()->assertExactJson(['message' => 'Event not found']);

        // Event exists but belongs to another organizer.
        $this->getJson('/api/v1/organizers/demo2/events/wsc-2019')
            ->assertNotFound()->assertExactJson(['message' => 'Event not found']);
    }

    // B3

    public function test_b3a_login_returns_attendee_and_md5_token(): void
    {
        $this->postJson('/api/v1/login', ['lastname' => 'Yakovich', 'registration_code' => '35DGZX'])
            ->assertOk()
            ->assertExactJson([
                'firstname' => 'Horacio',
                'lastname' => 'Yakovich',
                'username' => 'attendee1',
                'email' => 'hyakovich0@va.gov',
                'token' => md5('attendee1'),
            ]);

        $this->assertSame(md5('attendee1'), Attendee::find(1)->login_token);
    }

    public function test_b3a_invalid_login(): void
    {
        foreach ([
            ['lastname' => 'Yakovich', 'registration_code' => 'WRONG1'],
            ['lastname' => 'Darthe', 'registration_code' => '35DGZX'], // code of another attendee
            ['lastname' => '', 'registration_code' => ''],
            [],
        ] as $body) {
            $this->postJson('/api/v1/login', $body)->assertUnauthorized()->assertExactJson(['message' => 'Invalid login']);
        }
    }

    public function test_b3b_logout_invalidates_the_token(): void
    {
        $token = $this->login();

        $this->postJson("/api/v1/logout?token={$token}")->assertOk()->assertExactJson(['message' => 'Logout success']);
        $this->postJson("/api/v1/logout?token={$token}")->assertUnauthorized()->assertExactJson(['message' => 'Invalid token']);
        $this->postJson('/api/v1/logout')->assertUnauthorized()->assertExactJson(['message' => 'Invalid token']);
        $this->getJson("/api/v1/registrations?token={$token}")->assertUnauthorized();
    }

    public function test_md5_of_username_is_not_accepted_before_login(): void
    {
        $this->getJson('/api/v1/registrations?token='.md5('attendee1'))
            ->assertUnauthorized()->assertExactJson(['message' => 'User not logged in']);
    }

    // B4

    public function test_b4a_register_with_sessions(): void
    {
        $this->travelTo('2019-08-01');
        $token = $this->login();
        $event = Event::find(1);
        $workshopIds = $event->sessions()->where('type', 'workshop')->limit(2)->pluck('id')->all();

        $this->postJson("/api/v1/organizers/demo1/events/wsc-2019/registration?token={$token}", [
            'ticket_id' => 1, 'session_ids' => $workshopIds,
        ])->assertOk()->assertExactJson(['message' => 'Registration successful']);

        $registration = Registration::where('attendee_id', 1)->latest('id')->first();
        $this->assertSame(1, $registration->ticket_id);
        $this->assertEqualsCanonicalizing($workshopIds, $registration->sessions()->pluck('sessions.id')->all());
        $this->assertNotNull($registration->registration_time);
    }

    public function test_b4a_requires_login(): void
    {
        $this->postJson('/api/v1/organizers/demo1/events/wsc-2019/registration', ['ticket_id' => 1])
            ->assertUnauthorized()->assertExactJson(['message' => 'User not logged in']);
        $this->postJson('/api/v1/organizers/demo1/events/wsc-2019/registration?token=bad', ['ticket_id' => 1])
            ->assertUnauthorized()->assertExactJson(['message' => 'User not logged in']);
    }

    public function test_b4a_user_already_registered(): void
    {
        $this->travelTo('2019-08-01');
        $token = $this->login();
        $url = "/api/v1/organizers/demo1/events/wsc-2019/registration?token={$token}";

        $this->postJson($url, ['ticket_id' => 1])->assertOk();
        // A different ticket of the same event still counts as registered.
        $this->postJson($url, ['ticket_id' => 3])->assertUnauthorized()->assertExactJson(['message' => 'User already registered']);
    }

    public function test_b4a_date_ticket_no_longer_available(): void
    {
        $this->travelTo('2019-08-01');
        $token = $this->login();

        $this->postJson("/api/v1/organizers/demo1/events/wsc-2019/registration?token={$token}", ['ticket_id' => 2])
            ->assertUnauthorized()->assertExactJson(['message' => 'Ticket is no longer available']);
    }

    public function test_b4a_amount_ticket_no_longer_available_when_sold_out(): void
    {
        $this->travelTo('2019-08-01');
        $ticket = EventTicket::find(3); // Hotel Package, 50 tickets
        $sold = $ticket->registrations()->count();
        $ticket->update(['special_validity' => ['type' => 'amount', 'amount' => $sold + 1]]);

        $first = $this->login('Wauchope', 'B35B6T');
        $second = $this->login('Dunk', '36PQWG');
        $url = '/api/v1/organizers/demo1/events/wsc-2019/registration?token=';

        // Only attendees not registered for event 1 yet can be used.
        $this->assertFalse(Registration::whereIn('attendee_id', [3, 12])->whereIn('ticket_id', [1, 2, 3])->exists());

        $this->postJson($url.$first, ['ticket_id' => 3])->assertOk();
        $this->postJson($url.$second, ['ticket_id' => 3])
            ->assertUnauthorized()->assertExactJson(['message' => 'Ticket is no longer available']);
    }

    public function test_b4a_rejects_ticket_or_sessions_of_another_event(): void
    {
        $this->travelTo('2019-08-01');
        $token = $this->login();
        $url = "/api/v1/organizers/demo1/events/wsc-2019/registration?token={$token}";
        $foreignSession = Event::find(4)->sessions()->value('id');

        $this->postJson($url, ['ticket_id' => 8])->assertStatus(422);
        $this->postJson($url, ['ticket_id' => 1, 'session_ids' => [$foreignSession]])->assertStatus(422);
        $this->postJson($url, [])->assertStatus(422);
        $this->assertFalse(Registration::where('attendee_id', 1)->whereIn('ticket_id', [1, 8])->exists());
    }

    public function test_b4a_unknown_event_returns_404(): void
    {
        $token = $this->login();

        $this->postJson("/api/v1/organizers/demo1/events/nope/registration?token={$token}", ['ticket_id' => 1])
            ->assertNotFound()->assertExactJson(['message' => 'Event not found']);
    }

    public function test_b4b_registrations_of_user_ordered_by_id(): void
    {
        $token = $this->login('Darthe', 'UP243M'); // attendee 2 has two registrations in the dump
        $expected = Registration::where('attendee_id', 2)->orderBy('id')->with('ticket.event', 'sessions')->get();
        $this->assertNotEmpty($expected, 'attendee 2 has registrations in the dump');

        $response = $this->getJson("/api/v1/registrations?token={$token}")->assertOk();

        $this->assertSame(
            $expected->map(fn ($r) => $r->ticket->event->id)->all(),
            collect($response->json('registrations'))->pluck('event.id')->all(),
        );

        $first = $expected->first();
        $response->assertJsonPath('registrations.0.event.slug', $first->ticket->event->slug)
            ->assertJsonPath('registrations.0.event.organizer.slug', $first->ticket->event->organizer->slug)
            ->assertJsonPath('registrations.0.session_ids', $first->sessions->pluck('id')->sort()->values()->all());
    }

    public function test_b4b_requires_login(): void
    {
        $this->getJson('/api/v1/registrations')
            ->assertUnauthorized()->assertExactJson(['message' => 'User not logged in']);
    }
}
