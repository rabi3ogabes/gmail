# MailHub — Multi-Gmail Account Manager

Manage many Gmail accounts you own or are authorized to manage, from one place,
using Google's official **OAuth 2.0 + Gmail API**.

> **Security model:** MailHub never stores or replays Gmail session cookies.
> Each account authorizes once through Google's consent screen and the app stores
> only an **encrypted refresh token**. This is the sanctioned, durable, secure way
> to get one-click access per account.

This repository is built in phases (see `../MailHub-Build-Prompt.md`).

---

## ✅ Phase 1 — Foundation & Architecture (done)

- Laravel 13 application (PHP 8.3+).
- Single-admin authentication via Laravel Breeze (Blade). **Public self-registration
  is disabled** — admins are provisioned by the seeder/command.
- Audit log: the `actions` table records every meaningful action (login/logout now,
  account connect/disconnect and mail actions in later phases). No secrets are logged.
- SQLite for local development (zero-config). MySQL/PostgreSQL for production.
- Pest/PHPUnit test suite, all green. Pint formatting.

### Routes verified
| Route | Result |
|-------|--------|
| `/` | `200` landing page |
| `/login` | `200` |
| `/register` | `404` (intentionally disabled) |
| `/dashboard` | `302 → /login` when unauthenticated |

---

## Local setup

```bash
# 1. Install dependencies
composer install
npm install && npm run build

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Database (SQLite by default)
touch database/database.sqlite
php artisan migrate

# 4. Create the admin account (reads ADMIN_* from .env)
php artisan db:seed

# 5. Run
php artisan serve
```

Default admin (change before any shared use): `admin@mailhub.test` / `password`.

### Environment keys

```env
# Single admin account (used by the seeder)
ADMIN_NAME="MailHub Admin"
ADMIN_EMAIL=admin@mailhub.test
ADMIN_PASSWORD=change-me

# Google OAuth (used from Phase 3)
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI="${APP_URL}/oauth/google/callback"
```

### Switching to MySQL / PostgreSQL

Set `DB_CONNECTION=mysql` (or `pgsql`) and the usual `DB_HOST`, `DB_PORT`,
`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, then re-run `php artisan migrate`.

---

## Tests & quality

```bash
php artisan test        # full suite
./vendor/bin/pint       # format
```

---

## Google Cloud setup (needed from Phase 3)

1. Create a project in Google Cloud Console and **enable the Gmail API**.
2. Configure the **OAuth consent screen** (External). Add your account(s) as
   **test users** while unverified.
3. Create an **OAuth 2.0 Client ID** (Web application) and add the redirect URI
   matching `GOOGLE_REDIRECT_URI`.
4. Copy the client ID and secret into `.env`.

> Gmail scopes are **restricted**: in testing mode you can connect a limited list
> of test accounts freely. Connecting many accounts in production requires Google's
> OAuth verification (and possibly a security assessment). Build in testing mode first.

---

## ✅ Phase 2 — Data model & security core (done)

- `gmail_accounts` table: `label`, `email` (unique), `google_user_id`, `avatar_url`,
  `refresh_token` (**encrypted at rest**), `scopes` (json), `status` enum, `last_synced_at`,
  soft deletes.
- `GmailAccount` model: `encrypted` cast on the token, `status` cast to `AccountStatus`
  enum, `refresh_token` hidden from array/JSON.
- `GoogleClientFactory` → `GoogleTokenManager` → `GmailService` service layer.
  Access tokens are fetched on demand, cached in-memory only, never persisted. A rejected
  refresh token marks the account `needs_reauth` and throws `TokenRefreshException`.
- `config/google.php` holds the OAuth scopes, redirect and revoke endpoints.
- Tests prove encryption-at-rest, token hiding, enum casting, token refresh + caching,
  and the needs-reauth failure path.

---

## ✅ Phase 3 — OAuth connect / disconnect (done)

- **Connect:** `GET /oauth/google/redirect` starts Google consent with a random,
  single-use `state` stored in the session; `GET /oauth/google/callback` validates the
  state (CSRF), exchanges the code, reads the account profile, and stores the account with
  an encrypted refresh token.
- Requires a refresh token (we request `access_type=offline` + `prompt=consent`); handles
  user denial, invalid state, and missing-token cases with a friendly message.
- Reconnecting a previously disconnected account restores it in place.
- **Disconnect:** `DELETE /accounts/{account}` revokes the grant at Google's revoke endpoint
  (best-effort) then soft-deletes locally, so no token stays in use.
- Every connect/disconnect is written to the audit log.
- A functional dashboard lists connected accounts with status pills and Connect/Disconnect
  (the polished, dark-mode version is Phase 4).

---

## ✅ Phase 4 — Polished dashboard (done)

- Refined, premium admin shell with a **brand mark**, sticky translucent nav, and a user menu.
- **Light & dark mode** with a toggle that persists to `localStorage` and is applied before
  paint (no flash of the wrong theme).
- **KPI cards** (total / connected / needs re-auth), **live client-side search** (Alpine),
  responsive **account cards** with avatars, status pills, last-synced time, and actions.
- Empty state, auto-dismissing **toasts** for flash messages, soft shadows, rounded cards.
- Status-pill utilities live on the `AccountStatus` enum and are safelisted for Tailwind.
- Verified visually in both themes with zero console errors; full suite still green.

---

## ✅ Phase 5 — Per-account mail features (done)

- **Inbox** — paginated message list (sender, subject, snippet, date, unread indicator)
  with a **Load more** cursor.
- **Read** — full message view; email HTML is rendered inside a **sandboxed iframe**
  (no scripts, no same-origin) to neutralize malicious email markup; plain-text fallback.
- **Compose & send** — validated form, sends as the selected account via the Gmail API
  (RFC-2822 + base64url), audit-logged as `mail.sent`.
- **Search** — Gmail query syntax passthrough (e.g. `from:boss is:unread`).
- **Labels** — list user labels, apply/remove on a message.
- **Resilience** — accounts in `needs_reauth`, and any mid-request token failure, redirect
  to the dashboard with a clear reconnect message instead of erroring.
- `MailboxService` keeps its parsing/encoding as pure static helpers, unit-tested without
  the network; controllers are feature-tested with the service mocked.

---

## ✅ Phase 6 — Sync, jobs & reliability (done)

- **`SyncGmailAccount`** queued job refreshes each account's profile + **unread count**:
  - a revoked/expired token flags the account `needs_reauth` and does **not** retry;
  - a Gmail **quota / rate-limit** error (429, or 403 with a rate-limit reason) is retried
    with **exponential backoff** (`10s → 30s → 60s → 120s`, 5 tries);
  - other errors are recorded on the account (`last_error`) and fail the job.
- **`mail:sync`** command queues a sync for all connected accounts — **scheduled hourly**.
- **`accounts:verify-tokens`** command proactively detects revoked tokens and flags
  `needs_reauth` — **scheduled daily** — so the dashboard prompts reconnection before the
  admin hits an error.
- Dashboard shows per-account **unread counts** and a **Reconnect** action for accounts
  that need re-auth.

> Running these in production needs a queue worker and the scheduler (see Phase 8).

---

## ✅ Phase 7 — Quality, hardening & docs (done)

**Security**
- Encrypted tokens at rest; `refresh_token` hidden from array/JSON and never rendered
  (covered by tests).
- Baseline **security headers** on every response (`X-Content-Type-Options`,
  `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`,
  `X-Permitted-Cross-Domain-Policies`) via `SecurityHeaders` middleware.
- Email HTML is rendered in a **sandboxed iframe** (no scripts/same-origin).
- CSRF on all state-changing routes; every app route behind `auth`.
- HTTPS enforced in production (`URL::forceScheme('https')`); set
  `SESSION_SECURE_COOKIE=true` behind TLS.
- OAuth `state` is single-use and verified.

**Quality / CI** (`.github/workflows/tests.yml`)
- **Tests** job (PHP 8.3 / 8.4) runs the full suite.
- **Pint** job enforces code style (`./vendor/bin/pint --test`).
- **PHPStan** job (Larastan, `phpstan.neon`) runs static analysis — currently advisory
  (`continue-on-error`) until the first full pass is triaged, then flip it to blocking.
- Convenience scripts: `composer test`, `composer lint`, `composer analyse`.

> Note: this sandbox can't download the PHPStan phar, so the static-analysis job was wired
> into CI but not executed locally; run `composer analyse` on your machine to triage it.

---

## ✅ Phase 8 — Deploy (done)

- **[`DEPLOYMENT.md`](DEPLOYMENT.md)** — full runbook: server requirements, first-time setup,
  Google Cloud, queue worker, scheduler, zero-downtime deploys, go-live checklist,
  error monitoring, backups, and troubleshooting.
- **`deploy/deploy.sh`** — pull → `composer install --no-dev` → build assets → `migrate --force`
  → rebuild caches (`optimize`) → `queue:restart` → up.
- **`deploy/supervisor/mailhub-worker.conf`** — Supervisor program for the queue worker.
- **`.env.production.example`** — production env template (HTTPS, secure cookies, DB,
  queue/scheduler).
- Verified `config:cache` / `route:cache` / `view:cache` / `event:cache` all build cleanly
  (no closures block optimization).

**All 8 phases complete.** 🎉

---

## Project status

- **74 tests, 216 assertions** — green.
- Pint — clean. PHPStan/Larastan — configured (advisory in CI; see Phase 7 note).
- 8/8 phases shipped: foundation → data/security → OAuth → dashboard → mail → sync →
  hardening → deploy.
