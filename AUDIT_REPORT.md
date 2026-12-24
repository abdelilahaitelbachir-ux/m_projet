# AirFly — Security, performance and architecture audit

## Scope
Reviewed the uploaded `airfly_complet__2_.zip` source and retained its existing PHP pages, visual assets and MySQL model while adding a connected service layer. The original app used PHP/MySQL, session authentication, a local flight catalogue, seat selection, a simulated card form, an Aviationstack lookup and basic admin pages.

## High-priority findings and fixes

1. **Simulated card collection** — the previous `payment.php` asked for card number, expiry and CVV even though it did not charge a card. Replaced it with Stripe-hosted Checkout. AirFly never receives or stores card data. Removed the old Luhn/card-validation and fake booking helper.
2. **Race conditions / double booking** — added a transactional hold workflow: lock the flight and selected seat rows with `FOR UPDATE`, insert a pending booking, reserve seats as `held`, and rely on the unique `booking_seats.seat_id` constraint. Only a verified paid webhook changes seats to `booked` and booking to `confirmed`.
3. **Untrusted payment return URLs** — success-page visits do not confirm a booking. Confirmation is exclusively webhook-driven after signature, event-idempotency, session ID, payment metadata, amount and currency checks.
4. **Expired/failed payments** — Checkout sessions expire after 35 minutes; the booking hold matches. Expiry webhooks and a CLI cleanup job expire sessions before freeing seats. Payment failures remain pending until the Checkout session expires, allowing a legitimate retry within Stripe Checkout.
5. **Refund-safe cancellation** — cancellation checks ownership, booking state and departure time. Paid bookings request a full Stripe refund with a stable idempotency key before seats are released. Pending Checkout sessions are expired before the hold is released. Refund-pending and refund-failed states are tracked.
6. **Login brute force** — stores only hashes of account identifier and IP, applies exponential temporary lockout, and aggregates limits by account and IP. Suspicious lockouts are recorded in `security_events` without storing raw email addresses.
7. **Password recovery** — 256-bit random token, SHA-256 hash only in DB, 30-minute expiry, one-use invalidation, request throttling, and `session_version` increment to invalidate existing sessions after reset.
8. **Admin audit trail** — append-only `admin_audit_logs` records admin ID, action, entity, metadata, IP, user agent and UTC timestamp. Triggers reject update/delete; use a DB application account with only SELECT/INSERT on this table. Added a paginated read-only audit page.
9. **API validation** — consistent JSON envelope (`success`, `data`, `message`, `errors`), method checks, CSRF header, JSON parsing and 64 KB body cap. Existing legacy top-level fields are temporarily retained for compatibility.
10. **Performance** — removed all `SELECT *` from PHP source; changed flight availability lookup to grouped joins; added bounded pagination and total counts to user/admin booking APIs and pages; added workload-specific indexes; added normalized 30-second file cache for flight search and retained stale-cache fallback for external Aviationstack results.
11. **Secret management** — removed the hard-coded Aviationstack credential from `config/api_keys.php`; secrets are read from `.env`. HTTPS is used for the Aviationstack request. `.env`, source/config/database/storage/vendor folders are blocked from direct web access.
12. **Tickets and email** — added generated flight numbers (`AF00001` style), PDF ticket generation with Dompdf, and a durable email outbox processed by a CLI worker with PHPMailer SMTP. Mail failure does not roll back a paid booking.
13. **Session and CSRF controls** — HttpOnly/SameSite cookies, Secure on HTTPS, strict session mode, session ID regeneration, CSRF checks for state-changing forms/endpoints, and version-based invalidation after password changes.

## Main additions

- `src/Repositories/BookingRepository.php` — explicit read repository for confirmed ticket data.
- `src/Services/BookingService.php` — transactional seat holds and safe release.
- `src/Services/StripePaymentService.php` — Stripe Checkout Session creation and idempotency.
- `src/Services/StripeWebhookHandler.php` — signed webhook handling and payment state transitions.
- `src/Services/AuditLogger.php`, `Cache.php`, `Mailer.php`, `TicketService.php`.
- `src/Security/Security.php`, `src/Helpers/Validator.php`.
- `api/stripe-webhook.php`, `payment-success.php`, `payment-cancel.php`, `ticket-pdf.php`.
- `forgot-password.php`, `reset-password.php`, `bin/process-outbox.php`, `bin/expire-booking-holds.php`.
- `database/production_upgrade.sql`, `.env.example`, `composer.json`.

## Database migration

Back up the database first. For a fresh install import `database/airfly.sql`, then `database/production_upgrade.sql`. For an existing AirFly database import only `production_upgrade.sql`. The migration is intended to run once. It adds booking/payment states, flight numbers, payment/webhook/outbox/reset/throttle/audit tables, indexes and append-only audit triggers.

## Validation performed in this environment

- `php -l` passed for all 51 PHP files.
- `node --check` passed for both existing JavaScript files.
- `composer.json` parsed as valid JSON.
- Static scan found no `SELECT *` in PHP files and no copy of the original Aviationstack key in the updated project.
- Demo admin hash was verified with `password_verify('Admin123!', ...)`.

## Not yet runtime-verified

This environment did not have Composer, MySQL/MariaDB, a Stripe account, SMTP credentials or a browser/XAMPP stack. Therefore no live DB migration, concurrency test, Stripe sandbox transaction, webhook delivery, refund, SMTP send or PDF render was executed. Install dependencies and test in Stripe sandbox before deployment. Do not describe this build as production-certified until those integration tests and a security review are completed.

## Business and product limitations

- Stripe does not currently list Morocco as a supported merchant-account country. A Moroccan-registered business cannot directly onboard a Stripe merchant account using a Moroccan entity/bank account. Use Stripe only if you have a legitimate business entity and bank account in a supported country and meet Stripe's verification and local regulatory requirements. MAD is a supported presentment currency, but that does not make Morocco an eligible merchant country.
- `AF00001` is an AirFly internal flight identifier, not an airline-issued flight number. Real airline inventory, fare rules, PNR creation and ticket issuance require a GDS/airline booking API.
- Passenger details on the current project are the registered account holder's name/email plus selected seats. Separate passenger records per seat (including passport/travel-document data) are not yet modelled. Avoid collecting passport data until the required privacy and retention controls are designed.
- The current seat layout and prices are demo inventory generated locally.
- Paid flight deactivation is intentionally blocked until tickets are refunded; it does not silently invalidate paid customer tickets.
