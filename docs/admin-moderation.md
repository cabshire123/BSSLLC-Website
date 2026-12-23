# Administration and feedback moderation v0.4

The protected administration page is admin.php. Existing application
administrator accounts are required; IONOS directory authentication remains
in force on development. Authentication uses database hashes, generic login
errors, secure HTTP-only Strict SameSite sessions, session ID rotation on
authentication, 20-minute idle and 8-hour absolute expiration, and CSRF
tokens on every state-changing request. Disabled and non-administrator users
are rejected on every authenticated request. Login failures are rate-limited
using identifier-hash and global audit-event counts; per-identifier
database advisory locking serializes attempts. Before public production
launch, review stronger abuse controls, MFA, monitoring, and lockout recovery.

The feedback listing supports pagination, publication/review/source filters
and ID, name or company search. The detail page allows individual review,
hiding or explicit publication. The BSSLLC TEST company is blocked from
publication. Publishing requires a valid rating and explicit confirmation
that the comment is suitable for public release. Moderation updates only
review/publication metadata; all historical source data and review notes
are retained. Audit events are committed atomically with status changes. A record version
check prevents overwriting a moderation decision made in another session.
No bulk publish or delete function is provided. Raw legacy device metadata
is not presented in the administrative view. No new schema is required.

The CLI verification temporarily hides test record 12072 inside a transaction
then rolls back both the feedback update and audit event. Audit-log
auto-increment may advance by one; the test remains pending until manually
moderated. All customer publication decisions remain with the authorized
administrator. This is a development release, not a completed production
security assessment.
