# Feedback submission v0.3

The original required name, job title, company, class date, and rating (1–10)
fields are retained. Comments are optional and limited to 4,000 characters.
New class dates must be valid, from January 1, 2000 to the local Gulf Coast
date. New records preserve timestamps in America/Chicago, and enter both
pending review and pending publication. No historical information changes.

A dedicated secure HTTP-only SameSite feedback session, CSRF token,
honeypot and 30-second per-session successful-submission interval reduce
accidental duplicate and automated submissions. Prepared statements and
escaped output protect form input. A 303 redirect avoids refresh resubmission.
This is development protection; a cross-session and/or server-level
rate-limiting and abuse-control strategy must be reviewed before a public
production launch. No raw IP address or browser metadata is collected.

The feedback validation CLI uses an insert inside a transaction and rolls
it back, verifying that the original record count remains unchanged.
The MariaDB auto-increment sequence may advance by one as a result.
Public feedback displays approved comments and ratings without participant
names or employers. Review procedures and final privacy wording must be
agreed with the customer before production launch.
