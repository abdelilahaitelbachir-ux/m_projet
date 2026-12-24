# AirFly integration test plan

Run against a disposable database and Stripe sandbox, not live keys.

1. Fresh install: import `airfly.sql`, then `production_upgrade.sql`; verify the admin account and 48 seats per demo flight.
2. Registration/login: weak password rejected; correct login rotates session ID; repeated bad logins trigger account/IP lockout; wait 15 minutes and verify reset.
3. Password recovery: request link; inspect DB to confirm only SHA-256 hash is stored; verify expiry, single use and that another browser session is logged out after password reset.
4. Booking concurrency: open the same flight/seat in two browsers and submit simultaneously; exactly one pending booking must own the seat.
5. Stripe success: use a Stripe test card in Checkout; return page must remain pending until signed webhook; then booking=confirmed, seats=booked, payment=paid and outbox=queued.
6. Stripe failure/expiry: fail payment, let Checkout expire, deliver `checkout.session.expired`; verify seat returns to available and booking=expired. Run the CLI cleanup job for a missed webhook.
7. Duplicate webhook: resend the same event ID; there must be no duplicate confirmation or email outbox record.
8. Tamper test: alter amount/currency/metadata or send invalid signature; webhook must reject and booking must remain unconfirmed.
9. Cancellation: cancel another user's booking (must fail); cancel a departed booking (must fail); cancel paid future booking (refund requested once; seats released only after refund request accepted).
10. Refund webhook: deliver `charge.refunded` or `refund.failed`; verify payment state updates correctly.
11. PDF/email: verify PDF contains PNR, internal flight number, route, dates, passenger account details, seats, amount and paid status; SMTP failure leaves booking confirmed and outbox retryable.
12. Pagination: seed more than 100 bookings; verify user/admin pages return bounded pages and correct total metadata.
13. Cache: repeat same flight search and confirm cache hit; add/deactivate flight and wait at most 30 seconds for cache expiry.
14. Audit: add/deactivate a flight, export CSV, admin login/logout; verify audit rows and confirm UPDATE/DELETE triggers reject mutation.
15. CSV injection: export names beginning with `=`, `+`, `-` or `@`; verify values are prefixed/sanitized.
16. Deployment: verify `.env`, `config`, `src`, `database`, `storage`, `bin` and `vendor` cannot be fetched directly; HTTPS cookies are Secure.
