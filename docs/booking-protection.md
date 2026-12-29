# Booking protection

Public booking is limited so automated requests cannot fill the calendar.

## New settings

Migration 071 inserts these rows only when they are missing. It does not change settings that already exist.

| Setting | Inserted value | Where to change it |
| --- | --- | --- |
| Bookings per email | 5 | Settings, Business Logic, Bookings per email |
| Bookings per IP address | 5 | Settings, Business Logic, Bookings per IP address |
| Booking limit window | 7 days | Settings, Business Logic, Booking limit window (days) |
| Daily booking cap | 10 | Settings, Business Logic, Daily booking cap |
| REST API | Off | Settings, Integrations, API, Enable the REST API |

Book Advance Timeout and Future Booking Limit keep the values already stored. Change them in Settings, Business Logic if you want a different notice or horizon.

## Limits that stay in code

| Limit | Value |
| --- | --- |
| Availability lookups | 60 per minute per IP |
| Booking requests | 5 per 10 minutes per IP |

Gmail addresses ignore dots and plus tags, so `alex.batistella+meet@gmail.com` counts as `alexbatistella@gmail.com`.

A blocked booking shows a general message. It does not say which limit was reached.

Login allows 5 failed attempts per IP address and per username, then locks that IP or username. Each later lock lasts twice as long, up to 2 hours.
