# CLAUDE.md

Guidance for AI coding assistants working in this repository.

## Commands

```bash
composer dev                          # server + queue + logs + vite
composer test                         # PHPUnit (SQLite :memory:)
php artisan test --filter=SomeTest    # single test
./vendor/bin/pint                     # code style
composer setup                        # first-time setup
```

## Architecture

Laravel 13 / PHP 8.3 headless API. Controllers are thin; business logic lives in `app/Services`, all DB access goes through `app/Repositories` (interface-bound in `AppServiceProvider`). Queued work in `app/Jobs`, Mailables in `app/Mail`, external HTTP clients in `app/Library`.

`LogsTrait::saveLog($context, $method, $data)` writes structured business logs. `TelegramLogHandler` forwards `Level::Error` and above to Telegram.

## Flow

Partner landing page → `POST /api/confirm-email-generation` (registers the lead, binds click_id) → Stripe Checkout → `POST /api/stripe/webhook` (activates the subscription, triggers emails and the CPA postback) → partner-facing endpoints `checkEmail`, `get-lumora-email`, `close-subscription` guarded by per-partner API keys.

## Conventions

- Never log API keys or Stripe secrets; log identifiers only.
- Webhook handlers must stay idempotent — Stripe retries.
- New external calls go through `app/Library`, not inline `Http::` in services.
