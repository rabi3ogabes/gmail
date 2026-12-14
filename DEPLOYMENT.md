# MailHub — Deployment Runbook (Phase 8)

Production deployment, queue worker, scheduler, caching, and go-live checklist.

---

## 1. Server requirements

- PHP **8.3+** with extensions: `dom, curl, libxml, mbstring, zip, pcntl, pdo, openssl,
  bcmath, fileinfo` + your DB driver (`pdo_mysql` or `pdo_pgsql`).
- **Composer**, **Node 20+** / npm.
- **MySQL 8** or **PostgreSQL 15**.
- A web server (**Nginx** or Apache) with **HTTPS** (Let's Encrypt).
- **Supervisor** (queue worker) and **cron** (scheduler).

---

## 2. First-time setup

```bash
git clone https://github.com/rabi3ogabes/gmail.git /var/www/mailhub
cd /var/www/mailhub

cp .env.production.example .env        # then edit with real values
composer install --no-dev --optimize-autoloader
npm ci && npm run build

php artisan key:generate               # if APP_KEY is empty
php artisan migrate --force
php artisan db:seed --force            # creates the single admin from ADMIN_* env
php artisan storage:link
php artisan optimize                   # config + route + view + event caches
```

Point your web server's document root at `/var/www/mailhub/public`. Ensure
`storage/` and `bootstrap/cache/` are writable by the web user (`www-data`).

### Google Cloud
1. Create a project, **enable the Gmail API**.
2. Configure the **OAuth consent screen**; for production you must pass Google's
   **verification** for the restricted Gmail scopes.
3. Create a **Web** OAuth client; set the redirect URI to
   `https://your-domain/oauth/google/callback` (must match `GOOGLE_REDIRECT_URI`).
4. Put the client id/secret in `.env`.

---

## 3. Queue worker (Supervisor)

Jobs (`SyncGmailAccount`) run on the `database` queue, so a worker must be running.

```bash
sudo cp deploy/supervisor/mailhub-worker.conf /etc/supervisor/conf.d/
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start mailhub-worker:*
```

Edit paths/user in the conf to match your server. Logs: `storage/logs/worker.log`.

---

## 4. Scheduler (cron)

The scheduler drives `mail:sync` (hourly) and `accounts:verify-tokens` (daily).
Add one cron entry:

```cron
* * * * * cd /var/www/mailhub && php artisan schedule:run >> /dev/null 2>&1
```

---

## 5. Zero-downtime deploys

Use the provided script (maintenance window is brief; worker restarts gracefully):

```bash
bash deploy/deploy.sh
```

It enables maintenance mode, pulls, installs `--no-dev`, builds assets, migrates,
rebuilds caches, runs `queue:restart`, and lifts maintenance mode. For true
zero-downtime, use an atomic-symlink releases layout (e.g. Deployer/Envoyer) and run
the same steps per release, then switch the `current` symlink.

> After **every** deploy, run `php artisan queue:restart` so workers pick up new code.
> `deploy.sh` already does this.

---

## 6. Go-live checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` set.
- [ ] HTTPS enforced; `SESSION_SECURE_COOKIE=true`.
- [ ] Production DB configured; `migrate --force` run.
- [ ] Admin seeded; **default password changed**.
- [ ] Google OAuth client verified; redirect URI matches `APP_URL`.
- [ ] `php artisan optimize` run; `storage:link` created.
- [ ] Supervisor worker running (`supervisorctl status`).
- [ ] Cron scheduler entry installed (`php artisan schedule:list` to confirm due times).
- [ ] `storage/` + `bootstrap/cache/` writable.
- [ ] Backups configured (DB + `.env`).
- [ ] Error monitoring wired (see below).
- [ ] CI green on `main` (tests + Pint; triage PHPStan).

---

## 7. Error monitoring

`LOG_LEVEL=warning` in production. Tokens are never logged (the model hides
`refresh_token`). To add Sentry (optional):

```bash
composer require sentry/sentry-laravel
php artisan sentry:publish --dsn=YOUR_DSN
```

Laravel reports unhandled exceptions automatically once the DSN is set.

---

## 8. Backups & recovery

- Back up the **database** (accounts, encrypted tokens, audit log) and **`.env`**
  (holds `APP_KEY` — without it, stored tokens cannot be decrypted).
- Store `.env`/`APP_KEY` separately from DB dumps.
- To rotate a leaked Google secret: revoke it in Google Cloud, update `.env`, redeploy;
  affected accounts reconnect via the dashboard.

---

## 9. Troubleshooting

| Symptom | Fix |
|---|---|
| Accounts stuck "Needs re-auth" | Reconnect from dashboard; check Google client/secret + consent status. |
| Jobs not processing | `supervisorctl status`; check `storage/logs/worker.log`. |
| Schedule not firing | Confirm the cron entry; `php artisan schedule:list`. |
| 419 / session errors | `SESSION_SECURE_COOKIE` requires HTTPS; verify `APP_URL`. |
| Config changes ignored | `php artisan optimize:clear` then `php artisan optimize`. |
