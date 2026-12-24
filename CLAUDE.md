# CLAUDE.md: Sanad Platform

Read this file and `PROJECT_STATUS.md` completely at the start of every session.
When documentation and code disagree, the code is right: fix the documentation.

## 1. Identity and purpose

- **Name:** Sanad (سند), a multi-teacher educational platform. The UI is Arabic and RTL.
- **Repository:** `YusRadwan/sanad-platform-all`, a fork, **public** on GitHub. Never commit anything private.
- **What it does:** teachers publish courses (videos, notes, links, exams), students get access through enrollment codes or admin activation, and the platform tracks watching, exams and revenue. A "center" module covers in-person groups, attendance and payment tracking.
- **Business flow:** there is no online payment gateway. Access comes from a redeemed code, an admin toggle, a complimentary manual activation, or a center activation.

### Roles

| Role | Notes |
|---|---|
| `student` | Consumes content, sits exams, joins centers |
| `instructor` | Manages own courses, question bank, center, employees, statistics |
| `admin` | Manages the whole platform, `Gate::before` bypasses policies |
| `employee` | Works for one instructor or one admin and acts through the owner's session, limited by permission keys |

## 2. Tech stack

Versions come from the lockfiles on 2026-12-24.

| Layer | Technology |
|---|---|
| Backend | PHP ^8.3, Laravel 12.64.0, PHPUnit 11, Pint |
| Database | MySQL 8.0+ (Eloquent, UUID string keys, utf8mb4) |
| Frontend | React 19.2.8, TypeScript 5.8.3 (strict), Vite 6.4.3, Tailwind CSS 4.3.3 |
| Frontend libraries | React Router 8.3.1, axios 1.20.0, motion, recharts, dnd-kit, lucide-react. `dompurify` is installed but not used. |
| Frontend tests | Vitest 3.2.7, jsdom |
| Build machine | Node 22, Composer 2 |
| Hosting | Hostinger shared hosting, deployed by GitHub Actions |

There is no Redis, queue worker, scheduler, Docker, JWT or WebSocket in this project.

## 3. Architecture

The React SPA and the Laravel JSON API share one origin. The SPA calls the relative base URL `/api/v1`.

```
backend/                 Laravel API
  app/Actions/<Domain>/  Business operations, one invokable class each
  app/Http/Controllers/  Thin controllers
  app/Http/Requests/     Validation, extends ApiFormRequest
  app/Http/Resources/    Response shapes
  app/Http/Middleware/   CSRF, roles, lockout throttle, JSON envelope, headers
  app/Http/Responses/    ApiResponse envelope
  app/Models/            Eloquent models, extend BaseModel (UUID)
  app/Policies/          Ownership and subscription rules
  app/Support/           Access helpers, EmployeePermissions, SecurityLog
  app/Rules/ app/Enums/  Validation rules, backed enums
  database/              64 migrations, 4 seeders
  docs/                  open-decisions.md, authorization-freeze-table.md
  routes/api.php         Every API route
  tests/                 Unit, Feature, Concurrency, Manual
frontend/src/
  App.tsx                All client routes, lazy-loaded pages
  components/Admin|Instructor|Student/   Dashboard pages
  components/home|site/  Public homepage and catalogue
  components/UI/         Shared UI kit
  services/              API calls, all through services/api.ts
  repositories/          Browser-side auth and settings storage
  context/ hooks/ utils/ types/ constants/
deploy/hostinger/        Release script, installer, api.php bridge, .htaccess
docs/DEPLOYMENT.md       Reference for a self-managed Nginx server (not the live setup)
.github/workflows/       Build, deploy, backup, inspection
```

Request path: route middleware, then FormRequest, controller, Action, model, Resource, `ApiResponse`.

## 4. Coding standards

### Backend
- Start every PHP file with `declare(strict_types=1);` and prefer `final` classes.
- Keep controllers thin. Put business logic in an invokable Action under `app/Actions/<Domain>/`.
- Validate in a FormRequest that extends `ApiFormRequest`, never inline.
- Return data through a Resource and `ApiResponse`. Never return a raw model.
- User-facing messages are Arabic. Many strings are pinned by tests, so do not reword them casually.
- Use 4 spaces, LF endings and UTF-8 (`backend/.editorconfig`).

### Frontend
- TypeScript is strict and rejects unused locals and parameters. Avoid adding new `any`.
- Call the API only through `src/services/*`, which use the shared axios instance.
- Reuse `components/UI/` before creating a new control.
- Lazy-load new pages in `App.tsx` and wrap private ones in `ProtectedRoute`.
- Build RTL and mobile first, with light and dark modes.
- The visual system is «كراسة سند»: paper and ink neutrals, Sanad blue as the only accent, Readex Pro and Reem Kufi fonts. Tokens and the `.sanad-theme` layer live in `src/index.css`.
- Use WebP for new images.

## 5. API rules

- Prefix: `/api/v1`. Envelope on every response: `{ "success", "message", "data" }`. Empty data becomes `{}`.
- Register literal segments before wildcard segments.
- **Adding, removing or renaming a route** also requires a matching row in `backend/docs/authorization-freeze-table.md` and an updated count in `ProjectClosureAuditTest`.
- **Adding a write route where `''` and `null` differ** requires an entry in `AppServiceProvider::preserveEmptyStringsOnClearableWrites()`. Forgetting it can fail silently with a 200.
- Never accept a user or teacher id on self-service routes. Identity comes from the session.

## 6. Database rules

- Change the schema only through a new migration. Never edit one that has already run.
- Deployment does **not** run migrations. See `DEPLOYMENT.md`.
- `Subscription::scopeActive()` is the only definition of "subscribed". Do not rewrite the condition elsewhere.
- Wrap multi-row writes in `DB::transaction()`.
- Record money through the existing Revenue actions. Manual activation is complimentary and must not create revenue.

## 7. Authentication, authorization and security

- **Auth:** server session in the HttpOnly cookie `sanad_session`. Never add JWT or bearer tokens.
- **CSRF:** double submit, cookie `sanad_csrf` and header `X-CSRF-Token`. Only login and register are exempt.
- **Cookies:** `SESSION_SECURE_COOKIE=true` in production, and `SESSION_SAME_SITE` stays `lax`.
- **Route guards:** `auth`, `active`, `role:*`, `employee.permission:*`, `center.enabled`, `throttle.lockout:*`. Keep `active` right after `auth`.
- **Permission keys** are defined in `App\Support\EmployeePermissions` and mirrored in `frontend/src/constants/employeePermissions.ts`. Change both together.
- **Frontend role checks are UX only.** The server must enforce every rule.
- **Because `Gate::before` lets admins pass every policy,** a rule that must also bind admins belongs in the Action or FormRequest.
- **Guests on public routes:** use `Gate::forUser($request->user())->allows(...)`. The `?->can() ?? false` form silently denies guests.
- **Passwords:** `PasswordPolicy` requires 12+ characters with a letter and a digit. `StudentPasswordPolicy` requires 6+ characters.
- **Uploads** live in `backend/storage/uploads`, outside the web root, and are served by `FileController`. Images: jpg, jpeg, png, webp. Documents: pdf, doc, docx, ppt, pptx. SVG is not allowed. The application sets no size limit, only PHP does.
- **Raw HTML:** the frontend does not render any. If a feature ever needs it, sanitise with DOMPurify first.
- **User-supplied URLs** go through the existing helpers: `SafeUrl` on the backend and `utils/urlValidation` on the frontend.
- **Sensitive operations** are logged with `SecurityLog`. Never log passwords.
- Never commit `.env`, database dumps, keys or real user data.

## 8. Development and testing

```bash
# Backend, from backend/
composer install
cp .env.example .env          # then set the DB_* values
php artisan key:generate
php artisan migrate
php artisan db:seed --class=AdminUserSeeder   # needs SEED_ADMIN_* in .env
php artisan serve             # http://localhost:8000

# Frontend, from frontend/
npm ci
npm run dev                   # http://localhost:3000, proxies /api to :8000
```

Set `VITE_BACKEND_URL` if the backend runs on another address.

| Check | Command | Needs |
|---|---|---|
| Backend syntax | `composer lint` | PHP |
| Backend unit | `composer test` | PHP |
| Backend feature | `composer test:feature` | `.env` with `APP_KEY`, MySQL database `sanad_platform_v2_test` |
| Frontend types | `npm run lint` | Node |
| Frontend unit | `npm test` | Node |
| Frontend build | `npm run build` | Node |

- No workflow runs the PHPUnit or Vitest suites on `main`. **Run them locally before every merge.**
- Add or update a test for every behaviour change, including the refused cases for permissions.
- Compare results with the known failures in `PROJECT_STATUS.md`. Do not hide a failure by weakening its test.

## 9. Deployment rules

- **Every push or merge to `main` deploys to https://sanad.yusufradwan.com**, documentation included.
- For documentation-only merges, put `[skip ci]` in the merge commit message.
- Work on a branch and open a pull request. Never push directly to `main`.
- Read `DEPLOYMENT.md` before any deployment work.

### Branches

| Branch | Role |
|---|---|
| `main` | Default branch, deployed to `sanad.yusufradwan.com` |
| `test/video-providers` | Backend source for the older test site, includes video watch sessions |
| `feature/video-watch-session-analytics` | The same feature plus seven newer commits, mostly Bunny player fixes |
| `codex/sanad-project-context` | Unmerged handoff notes from 2026-11-16 |

`main` and `test/video-providers` have diverged. Do not merge them without an explicit request and a compatibility review.

## 10. AI agent instructions

### Approval
- Do not create, edit, delete, push or deploy until the owner writes the word «نفذ». Reading and analysis are always allowed.
- Reply to the owner in Egyptian Arabic. Keep these four files in English.

### Start of every session
1. Read `CLAUDE.md` and `PROJECT_STATUS.md` completely. For any code work, attach the repository `YusRadwan/sanad-platform-all` first.
2. Read `CHANGELOG.md` when history matters, and `DEPLOYMENT.md` before deployment work.
3. Verify important claims against the code.

### Before every task
1. Understand the requirement and list the affected files.
2. Follow the architecture and security rules above.
3. Decide which tests are needed.
4. Avoid unrelated changes.

### After every task
1. `PROJECT_STATUS.md`: update the state, last completed task, current working point and next steps.
2. `CHANGELOG.md`: record what changed, in which files, why, the real test results and what remains.
3. `CLAUDE.md`: update only if rules, architecture or technologies changed.
4. `DEPLOYMENT.md`: update only if deployment changed.
5. Copy every changed file to the Claude project, under `claude/`, so new chats see the same state.

The files in this repository are the originals. If a project copy differs, trust the repository and refresh the copy.

### Before ending every session
- Separate finished work from unfinished work, and record bugs and blockers.
- Leave the exact stopping point so the next session can continue without an explanation from the owner.

### Restrictions
- Never invent features, results, prices, reviews or numbers.
- Never mark an unverified feature as completed.
- Never write secrets or real environment values in any file.
- Never use vague entries such as "Updated the project".
- Never run the production workflows (deploy, migrate, seed) without explicit approval.
- `backend/docs/open-decisions.md` explains why unusual code exists. Check it before "fixing" something odd. Its section headings can be outdated, so trust the status index at the end of the file.
