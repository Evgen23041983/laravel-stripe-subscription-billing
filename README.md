# Laravel Stripe Subscription Billing Backend

Headless **Laravel 13 / PHP 8.3** API that runs the full lifecycle of a paid web subscription sold through affiliate traffic: lead capture on a partner landing page → user registration → **Stripe Checkout / Payment Links** → webhook-driven activation → transactional emails → cancellation, refunds and disputes → **CPA postbacks** back to the affiliate network.

It is a sanitized snapshot of a production system (brand names, domains and partner identifiers replaced with fictional ones — `Lumora`, `NovaCore`, `AffNet`). The business logic, data model and tests are real.

> **Need Stripe fixed or built in your Laravel app?** I take fixed-scope jobs on Fiverr: [Stripe webhook and payment fixes for Laravel](https://www.fiverr.com/evgen_2304/integrate-stripe-payments-subscriptions-and-webhooks-in-php-laravel)

## What it does

```
Ad → partner landing page (click_id / hash)
   → POST /api/confirm-email-generation   register lead, bind click_id to email
   → Stripe Checkout Session / Payment Link (metadata: clickid, partner)
   → Stripe webhooks                       activate subscription, log lifecycle
   → transactional emails                 welcome / week-trial / lead-recovery / cancellation
   → CPA postback to affiliate network    conversion import with click_id
   → partner API                          checkEmail / close-subscription / get-email
```

Stripe events handled: `checkout.session.completed`, `customer.subscription.created`, `customer.subscription.deleted`, `invoice.paid`, `invoice.payment_failed`, `charge.succeeded`, `charge.refunded`, `charge.dispute.created / updated / closed`.

## Highlights

- **Webhook security** — raw-body signature verification via `Stripe\Webhook::constructEvent`, structured logging of every event, idempotent state updates.
- **Dispute & refund tracking** — dedicated `*_dispute_events` table so chargebacks can be reconciled against affiliate payouts.
- **Two-tier partner auth** — per-partner API keys stored in DB (rotatable without redeploy, overlap window for rotation) plus a self-provisioning `POST /api/create_api` endpoint that issues `hash` / `campaign_id` / `api_key` for traffic partners. Fail-closed middleware using `hash_equals`; key values are never logged.
- **Affiliate attribution** — click_id capture, per-campaign landing-page resolution, conversion postback with de-duplication.
- **Email log with unique index** — every transactional email is recorded once per (email, template), so retries and queue redeliveries never double-send.
- **Ops notifications** — errors above a threshold are pushed to Telegram through a custom Monolog handler.

## Architecture

```
routes/api.php
  → Controllers (thin)
    → Services (app/Services, app/Services/sub)   business logic
      → Repositories (app/Repositories)           all DB access, interface-bound
        → Eloquent / Query Builder
Jobs (app/Jobs)        queued email + postback work
Mail (app/Mail)        Mailables for each template
Library (app/Library)  HTTP clients for Stripe-adjacent services and the CPA network
```

Repositories are bound to interfaces in `AppServiceProvider`, which keeps services unit-testable with in-memory fakes.

## Running locally

```bash
composer setup            # install, copy .env, key:generate, migrate, npm build
composer dev              # server + queue worker + logs + vite
composer test             # PHPUnit against SQLite :memory:
./vendor/bin/pint         # code style
```

Required env: `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`, `STRIPE_PRICE_ID`, mail driver, optional `TELEGRAM_BOT_TOKEN`.
Forward webhooks in development with `stripe listen --forward-to localhost:8000/api/stripe/webhook`.

## Tests

37 tests passing. `tests/Feature` covers the partner-key middleware, `create_api` provisioning and the partner-scoped email registration; `tests/Unit` covers repositories and middleware in isolation.

## License

Published for portfolio review. All rights reserved — not licensed for reuse.
