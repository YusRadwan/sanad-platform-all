# Deployment Guide

**Live method:** GitHub Actions deploys to Hostinger over FTP on every push to `main`.

Related files:
- `deploy/hostinger/README.md`: first-time setup, step by step, in Arabic.
- `docs/DEPLOYMENT.md`: reference for a self-managed Nginx and PHP-FPM server. It is **not** the current setup.

> This guide was written from the repository on 2026-12-24. The live server was not inspected.

## 1. Server requirements

| Item | Requirement |
|---|---|
| Hosting | Hostinger shared hosting with FTP, hPanel and phpMyAdmin |
| PHP | 8.3 or newer |
| PHP extensions | `pdo_mysql`, `mbstring`, `json`, `fileinfo`, `zip` (the installer needs `zip`) |
| Database | MySQL 8.0+ according to the project. The live engine and version are unverified. |
| Web server | Must honour `.htaccess` rewrite rules |
| SSL | Required |
| PHP limits | `upload_max_filesize` and `post_max_size` at `200M`, as recommended in the setup guide |

Node 22 and Composer 2 run only in GitHub Actions.

## 2. Server layout

```
domains/sanad.yusufradwan.com/
  public_html/          Built React app, api.php, .htaccess
  sanad-backend/        Laravel, vendor, .env, storage (outside the web root)
  sanad-backend.prev/   Previous backend release, kept until the next deployment
```

`.htaccess` sends `/api/*` to `api.php`, which starts Laravel. Every other path opens the React app. Keep `sanad-backend` outside `public_html`, otherwise private files could become reachable.

## 3. GitHub configuration

Set these under Settings, Secrets and variables, Actions. Names only, never write values here.

| Type | Names |
|---|---|
| Secrets | `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD` |
| Optional variables | `FTP_FRONTEND_DIR`, `FTP_BACKEND_DIR`, `SITE_URL` |
| Secrets for the older SSH workflows | `HOSTINGER_SSH_HOST`, `HOSTINGER_SSH_PORT`, `HOSTINGER_SSH_USER`, `HOSTINGER_SSH_PRIVATE_KEY_B64`, `HOSTINGER_SSH_KNOWN_HOSTS` |

## 4. Environment variables

The file is `sanad-backend/.env` on the server. Start from `deploy/hostinger/env.hostinger.example`.

| Group | Names |
|---|---|
| Application | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `APP_TIMEZONE`, `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE`, `APP_MAINTENANCE_DRIVER`, `BCRYPT_ROUNDS` |
| Database | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` |
| Session | `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_ENCRYPT`, `SESSION_COOKIE`, `SESSION_PATH`, `SESSION_DOMAIN`, `SESSION_SECURE_COOKIE`, `SESSION_HTTP_ONLY`, `SESSION_SAME_SITE` |
| CSRF and CORS | `CSRF_COOKIE`, `CSRF_HEADER`, `CORS_ALLOWED_ORIGINS`, `CORS_ALLOW_CREDENTIALS` |
| Logging | `LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL`, `LOG_DAILY_DAYS`, `LOG_SECURITY_LEVEL`, `LOG_SECURITY_DAILY_DAYS`, `LOG_DEPRECATIONS_CHANNEL` |
| Drivers | `CACHE_STORE`, `CACHE_PREFIX`, `QUEUE_CONNECTION`, `FILESYSTEM_DISK`, `BROADCAST_CONNECTION` |
| Mail | `MAIL_MAILER`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` |
| First admin | `SEED_ADMIN_USERNAME`, `SEED_ADMIN_EMAIL`, `SEED_ADMIN_PASSWORD`, `SEED_ADMIN_FULL_NAME` |
| Optional, read by the code | `RATE_LIMIT_ENABLED`, `UPLOAD_STORAGE_PATH` |

Required production settings:
- `APP_DEBUG` is `false`.
- `SESSION_SECURE_COOKIE` is `true`.
- `SESSION_SAME_SITE` is `lax`.
- When importing an existing database, reuse the `APP_KEY` that belongs to it.

## 5. Database

**First setup:** create the database and user in hPanel, then import the SQL file through phpMyAdmin.

**Migrations are never run by the deployment.** For every release that contains a new migration:

1. Back up the database.
2. Apply the schema change before or together with the code that needs it:
   - With SSH: run `php artisan migrate:status`, then `php artisan migrate --force` inside `sanad-backend`.
   - Without SSH: generate the SQL locally with `php artisan migrate --pretend`, review it, and import it in phpMyAdmin. Then add the matching row to the `migrations` table, so Laravel does not run it again.
3. Check the health endpoint and the affected feature.

Whether SSH is available for the current site is unverified.

## 6. Build commands

The workflow runs these. Use the same commands to check a release locally.

```bash
cd frontend && npm ci && npm run build
cd ../backend && composer install --no-dev --optimize-autoloader --no-interaction
cd .. && deploy/hostinger/build-release.sh release
```

## 7. Deployment steps

**Before merging:** run the backend and frontend tests locally. The workflow checks the build and PHP syntax only, it does **not** run tests.

**To deploy:** merge into `main`, or run "Deploy Sanad to Hostinger (FTP)" manually. The workflow then:

1. Builds the frontend and installs the backend packages. A failure here leaves the server untouched.
2. Checks the FTP login and folders.
3. Saves the live files as a GitHub artifact for 30 days, without `vendor`, `.env` or `storage`.
4. Uploads two zip files and a one-time installer.
5. Unpacks the new backend, moves `.env` and `storage` into it, and swaps the folders.
6. Unpacks the frontend and deletes old assets.
7. Checks `/api/v1/health`. On a first deployment a failure is only a warning, so **a green run does not prove that the API works**. Always do the checks in section 13.

**To merge without deploying** (documentation only): put `[skip ci]` in the merge commit message.

## 8. Permissions and storage

- PHP must be able to write to `sanad-backend/storage` and `sanad-backend/bootstrap/cache`.
- Uploads are in `storage/uploads` and are served through Laravel. Never link or copy them into `public_html`.
- Deployments keep `.env` and everything in `storage`.

## 9. Queues, cron and caching

- **Queues:** none. All work runs inside the request.
- **Cron:** the application needs none. `backend/scripts/crontab.example` has optional backup and health-check jobs written for a self-managed server.
- **Cache and sessions:** the project documentation describes file-based storage. The live `.env` was not checked.
- **Laravel caches:** the workflow does not run `config:cache` or `route:cache`. If you run them by hand, repeat it after every `.env` or route change.

## 10. SSL and security

- Enable SSL in hPanel before first use. Login does not work over plain HTTP because the session cookie is secure.
- `.htaccess` redirects HTTP to HTTPS and blocks hidden and sensitive file types.
- The workflow uses FTP **without encryption** (`ftp:ssl-allow no`), so the credentials travel in clear text. Use an FTP account limited to this site, and consider moving to FTPS or SFTP.
- Live-backup artifacts are attached to runs of a public repository. They exclude `.env`, `storage` and `vendor`.

## 11. Backup and restore

| What | How |
|---|---|
| Code | Automatic artifact `live-backup-before-<commit>`, kept 30 days |
| Previous backend | `sanad-backend.prev` on the server |
| Database | **Not backed up by the deployment.** Export it from phpMyAdmin before risky changes. |
| Uploads | **Not backed up by the deployment.** Copy `sanad-backend/storage/uploads`. |

`backend/scripts/backup.sh` dumps the database and uploads on a server with shell access. `backup-sanad-production.yml` targets the older `orchid-gerbil` site, not `sanad.yusufradwan.com`.

**Restore:** import the database dump into a new empty database, restore the uploads from the same date, point `.env` to the new database, then run the checks in section 13. A restore has not been tested.

## 12. Rollback

**Backend, fast:**
1. In File Manager, rename `sanad-backend` to `sanad-backend.bad`.
2. Rename `sanad-backend.prev` to `sanad-backend`.
3. Move `.env` and `storage` from `sanad-backend.bad` into `sanad-backend`.
4. Check the health endpoint.

**Frontend:** upload the `public_html` files from the `live-backup-before-<commit>` artifact.

**Preferred, for both:** revert the commit in git and merge the revert, which deploys the older code.

A rollback does not undo database changes. Restore the database separately when a migration was involved.

## 13. Post-deployment checks

1. `https://sanad.yusufradwan.com/api/v1/health` returns 200 with `"database":true`.
2. The homepage opens and shows courses.
3. An inner page such as `/courses` still works after a refresh.
4. Login works and the session survives a refresh.
5. `/.env` is refused, and `/storage/uploads/x` does not return a file.
6. `sanad-backend/storage/logs` has no new errors.

## 14. Troubleshooting

| Symptom | Likely cause |
|---|---|
| `backend_not_found` | `sanad-backend` is misplaced or `vendor` is missing. Deploy again. |
| "Installer failed" | Read the run log. The `zip` extension is a common cause. |
| 500 from `/api` | Missing `.env`, empty `APP_KEY`, wrong database settings or wrong PHP version. Check the logs. |
| 503 with `"database":false` | Wrong database settings, or the database is down |
| Login succeeds, then logs out | The site is open over HTTP. Enable SSL. |
| Inner pages return 404 on refresh | `.htaccess` is missing from `public_html` |
| "Cannot open ..." in the run | Wrong `FTP_FRONTEND_DIR` or `FTP_BACKEND_DIR` |
| Errors about a missing table or column | A migration was not applied. See section 5. |

## 15. Older test site

These workflows run manually over SSH and target `orchid-gerbil-115887.hostingersite.com`, which the handoff notes of 2026-11-16 call the test site.

| Workflow | Purpose |
|---|---|
| `deploy-production.yml` | Frontend only, from a selected branch, with backup and rollback |
| `deploy-backend-production.yml` | Backend only. **Always packages `test/video-providers`**, whichever branch you start it from. |
| `backup-sanad-production.yml` | Database and file backup |
| `inspect-*.yml` | Read-only inspection |
| `migrate-video-watch-sessions-production.yml` | One migration, which is not in `main` |
| `seed-demo-catalog-production.yml` | Demo teachers and courses, after a database backup |

- Hostinger disabled PHP `proc_open` there, so Composer runs with `--no-scripts` followed by `php artisan package:discover`. Keep this workaround.
- "Production" in these file names refers to this older site. Do not run them until the owner confirms that it is still in use.
