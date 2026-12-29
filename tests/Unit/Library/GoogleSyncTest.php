<?php

namespace Tests\Unit\Library;

use Google\Service\Calendar\ConferenceData;
use Google\Service\Calendar\ConferenceRequestStatus;
use Google\Service\Calendar\CreateConferenceRequest;
use Google\Service\Calendar\EntryPoint;
use Google\Service\Calendar\Event;
use Google_Service_Calendar;
use Google_sync;
use ReflectionClass;
use Tests\TestCase;

class GoogleSyncTest extends TestCase
{
    private function event(?ConferenceData $conference_data): Event
    {
        $event = new Event();
        $event->setId('event-id');
        if ($conference_data) {
            $event->setConferenceData($conference_data);
        }

        return $event;
    }

    private function conference_data(?string $uri, ?string $status_code): ConferenceData
    {
        $conference_data = new ConferenceData();

        if ($uri) {
            $entry_point = new EntryPoint();
            $entry_point->setEntryPointType('video');
            $entry_point->setUri($uri);
            $conference_data->setEntryPoints([$entry_point]);
        }

        if ($status_code) {
            $status = new ConferenceRequestStatus();
            $status->setStatusCode($status_code);
            $create_request = new CreateConferenceRequest();
            $create_request->setStatus($status);
            $conference_data->setCreateRequest($create_request);
        }

        return $conference_data;
    }

    /**
     * @param Event[] $events Events to be returned by the consecutive Google Calendar fetches.
     */
    private function get_meeting_link(Event $event, array $events = []): ?string
    {
        require_once APPPATH . 'libraries/Google_sync.php';

        // The constructor only loads CodeIgniter dependencies that this check does not need.
        $google_sync = (new ReflectionClass(Google_sync::class))->newInstanceWithoutConstructor();

        $service = (new ReflectionClass(Google_Service_Calendar::class))->newInstanceWithoutConstructor();

        $service->events = new class ($events) {
            public function __construct(private array $events) {}

            public function get($calendar_id, $event_id, $params = []): Event
            {
                return array_shift($this->events);
            }
        };

        $service_property = (new ReflectionClass(Google_sync::class))->getProperty('service');
        $service_property->setAccessible(true);
        $service_property->setValue($google_sync, $service);

        $method = (new ReflectionClass(Google_sync::class))->getMethod('get_meeting_link');
        $method->setAccessible(true);

        return $method->invoke($google_sync, $event, 'calendar-id');
    }

    public function testMeetingLinkIsReadFromTheResponse()
    {
        $event = $this->event($this->conference_data('https://meet.google.com/abc-defg-hij', 'success'));

        $this->assertEquals('https://meet.google.com/abc-defg-hij', $this->get_meeting_link($event));
    }

    public function testPendingConferenceIsFetchedAgain()
    {
        $event = $this->event($this->conference_data(null, 'pending'));

        $resolved_event = $this->event($this->conference_data('https://meet.google.com/abc-defg-hij', 'success'));

        $this->assertEquals('https://meet.google.com/abc-defg-hij', $this->get_meeting_link($event, [$resolved_event]));
    }

    public function testMissingConferenceIsNotFetchedAgain()
    {
        $this->assertNull($this->get_meeting_link($this->event(null)));
    }

    public function testAppointmentGuestIsInvitedByEmail()
    {
        require_once APPPATH . 'libraries/Google_sync.php';

        setting(['google_meet_link_generation' => '0']);

        $google_sync = (new ReflectionClass(Google_sync::class))->newInstanceWithoutConstructor();
        $captured = new class {
            public ?Event $event = null;
            public array $params = [];
        };

        $service = (new ReflectionClass(Google_Service_Calendar::class))->newInstanceWithoutConstructor();
        $service->events = new class ($captured) {
            public function __construct(private object $captured) {}

            public function insert($calendar_id, Event $event, $params = []): Event
            {
                $this->captured->event = $event;
                $this->captured->params = $params;
                $event->setId('created-event');

                return $event;
            }
        };

        $service_property = (new ReflectionClass(Google_sync::class))->getProperty('service');
        $service_property->setAccessible(true);
        $service_property->setValue($google_sync, $service);

        $appointment = [
            'start_datetime' => '2026-12-30 09:00:00',
            'end_datetime' => '2026-12-30 10:00:00',
            'notes' => 'Please call first',
            'location' => null,
        ];

        $google_sync->add_appointment(
            $appointment,
            [
                'first_name' => 'Jane',
                'last_name' => 'Doe',
                'email' => 'jane@example.com',
                'timezone' => 'UTC',
                'settings' => ['google_calendar' => 'primary'],
            ],
            ['name' => '60-minute call'],
            [
                'first_name' => 'test',
                'last_name' => '-',
                'email' => 'enforcingwheel@gmail.com',
            ],
            ['company_name' => 'Company'],
        );

        $attendees = $captured->event->getAttendees();

        $this->assertSame('all', $captured->params['sendUpdates']);
        $this->assertCount(2, $attendees);
        $this->assertSame('jane@example.com', $attendees[0]->getEmail());
        $this->assertSame('Jane Doe', $attendees[0]->getDisplayName());
        $this->assertSame('enforcingwheel@gmail.com', $attendees[1]->getEmail());
        $this->assertNull($attendees[1]->getDisplayName());
        $this->assertSame("Guest: test\n\nPlease call first", $captured->event->getDescription());
        $this->assertSame(
            'Please call first',
            $google_sync->notes_from_appointment_description($captured->event->getDescription(), [
                'first_name' => 'test',
                'last_name' => '-',
            ]),
        );
    }

    public function testAppointmentDeleteNotifiesGuests()
    {
        require_once APPPATH . 'libraries/Google_sync.php';

        $google_sync = (new ReflectionClass(Google_sync::class))->newInstanceWithoutConstructor();
        $captured = new class {
            public array $params = [];
        };

        $service = (new ReflectionClass(Google_Service_Calendar::class))->newInstanceWithoutConstructor();
        $service->events = new class ($captured) {
            public function __construct(private object $captured) {}

            public function delete($calendar_id, $event_id, $params = []): void
            {
                $this->captured->params = $params;
            }
        };

        $service_property = (new ReflectionClass(Google_sync::class))->getProperty('service');
        $service_property->setAccessible(true);
        $service_property->setValue($google_sync, $service);

        $google_sync->delete_appointment(
            ['settings' => ['google_calendar' => 'primary']],
            'event-id',
        );

        $this->assertSame('all', $captured->params['sendUpdates']);
    }
}
