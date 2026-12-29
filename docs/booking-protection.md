# Booking protection

Public booking is limited so automated requests cannot fill the calendar.

## Defaults

| Limit | Default | Where to change it |
| --- | --- | --- |
| Minimum notice | 240 minutes | Settings, Business Logic, book advance timeout |
| Booking horizon | 30 days | Settings, Business Logic, future booking limit |
| Bookings per email | 5 in 7 days | Settings, Business Logic |
| Bookings per IP address | 5 in 7 days | Settings, Business Logic |
| Daily booking cap | 10 per provider day | Settings, Business Logic |
| Availability lookups | 60 per minute per IP | Code only |
| Booking requests | 5 per 10 minutes per IP | Code only |
| REST API | Off | Settings, API, Enable the REST API |

Gmail addresses ignore dots and plus tags, so `alex.batistella+meet@gmail.com` counts as `alexbatistella@gmail.com`.

A blocked booking shows a general message. It does not say which limit was reached.

Login allows 5 failed attempts per IP address and per username, then locks that IP or username. Each later lock lasts twice as long, up to 2 hours.
