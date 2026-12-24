# Project Status

**Last updated:** 2026-12-24
**Code baseline:** `main` at `5bdeb0a` (2026-12-02)

## Phase and status

Feature-complete codebase in the deployment and stabilisation phase. The application code has not changed since the redesign of 2026-11-21. The work of 2026-12-02 was deployment only.

**The new site's API was not working after the last deployment.** On 2026-12-02 the homepage loaded, but the health check returned HTTP 500. Whether this was fixed later is unverified.

## Test results on 2026-12-24

Run on commit `5bdeb0a` in a temporary environment with PHP 8.3.6, MySQL 8.0.46 and Node 22.

| Check | Result |
|---|---|
| Backend syntax | Passed, 547 files |
| Backend unit | Passed, 93 tests |
| Backend feature | **5 of 1533 failed**, see "Known issues" |
| Frontend types | Passed |
| Frontend unit | Passed, 62 tests |
| Frontend build | Passed |
| `npm audit` | **13 advisories: 3 critical, 8 high, 2 moderate** |
| `composer audit` | Not run, Packagist was unreachable |

## Features present in the code

"Present" means the code exists. The backend side is covered by the feature suite above. No screen was tested by hand in a browser.

**Public:** homepage with a grade picker, course and teacher catalogues, course and teacher pages, signup, login, teacher application form, privacy and terms pages.

**Student:** my courses, video player with progress tracking, exams, statistics, watched videos, completed exams, center page, enrollment code redemption.

**Instructor:** courses, sections and groups with scheduled visibility, videos, notes, links, question groups and bank, exams, subscriptions, revenue, general, exam and watch statistics, employee accounts, center groups, attendance, reports, course activation and payment tracking.

**Admin:** teachers, teacher applications, students, users, password reset, impersonation, enrollment codes, center codes, subscriptions, subscription cancellation, complimentary manual activation, broadcasts, employees, statistics, login activity, platform settings, profit engine, revenue, payouts, refunds, instructor statements.

## In progress

**Video watch-session analytics: built on other branches, not in `main`.**
- It records each viewing session, supports Bunny Stream, shows detailed reports and adds hours, minutes and seconds to video durations.
- It adds the migration `2026_11_08_000001_create_video_watch_sessions_table`.
- `test/video-providers` contains the feature. `feature/video-watch-session-analytics` has seven newer commits, mostly Bunny fixes, that are in neither of the other branches.
- Because `sanad.yusufradwan.com` is deployed from `main`, it does not get this feature.
- A trial merge of each branch into `main` conflicts in one file only, `validate-video-watch-session-analytics.yml`. The merged result was not tested.

**Manual activation: real-use check still open.** The handoff notes of 2026-11-16 say nobody had confirmed that an activated student can open the course.

## Known issues

1. **Route audit test fails.** `ProjectClosureAuditTest` expects 156 routes and finds 157. The route `POST /admin/manual-activations` (2026-11-13) has no row in the authorization freeze table.
2. **Three `RateLimitTest` cases fail.** They expect a lockout on the sixth login attempt, but `config/ratelimit.php` allows 20 per minute, and its comment says the increase was deliberate. The tests look outdated. Commit `1649fa8` on `test/video-providers` changes this test.
3. **`StorageIsolationTest` fails.** `backend/public/nginx.conf.example` is not on the allowed file list. Commit `1649fa8` moves the file to `docs/deployment/`.
4. **Vulnerable frontend packages.** Direct packages affected: `vite`, `vitest`, `axios`, `dompurify`, `react-router`. npm reports fixes for all 13 advisories.
5. **Reset-password permission key guards no route.** An admin employee can change a student's password without holding `admin_reset_student_password.manage` (decision 10.40).
6. **A green first deployment can hide a broken API.** The workflow only warns on a first deployment, as happened on 2026-12-02.

## Technical debt

`backend/docs/open-decisions.md` lists 126 decisions: 84 resolved, 29 accepted as is, 13 deferred.

| Severity in the log | Deferred item |
|---|---|
| High | `4.4` An admin can delete their own account and lock the platform out. Needs a product decision. |
| High | `6.11` No unique key on assignment submissions. The migration `drop_assignments_tables` removes that table, so confirm whether this still applies. |
| Medium | `8.10` Broadcasts are delivered inside the request, with no queue |
| Medium | `9.1` Uploaded files have no owner column |
| Medium | `9.2` Unused uploads are never cleaned up |
| Low | `4.1`, `4.3`, `5.6`, `6.3`, `7.10`, `7.13`, `8.7`, `9.5` |

Other debt:
- **No automated tests before deployment.** `ci.yml` was deleted on 2026-10-15, and nothing replaced it on `main`.
- **Two sites and two code lines.** The older SSH workflows serve `orchid-gerbil-115887.hostingersite.com`, called the test site in the handoff notes, with a backend built from `test/video-providers`. The FTP workflow serves `sanad.yusufradwan.com` from `main`.
- **Outdated documentation.** `frontend/README.md` describes a pre-Laravel backend, and `docs/DEPLOYMENT.md` describes an Nginx server and the deleted `ci.yml`.

## Current priorities

Suggested order, to be confirmed by the owner:

1. Confirm that `sanad.yusufradwan.com` is the production site and check that it works.
2. Decide whether to bring the video analytics branch into `main`.
3. Update the vulnerable frontend packages.
4. Fix the five failing tests, then restore automated tests before deployment.
5. Decide on item `4.4`.

## Last completed task

2026-12-24: created `CLAUDE.md`, `PROJECT_STATUS.md`, `CHANGELOG.md` and `DEPLOYMENT.md` from an inspection of the repository. Application code and configuration were not modified.

## Current working point

The four files are on the branch `docs/project-documentation`, waiting for review and merge. Video analytics is the only unfinished feature found, on the branches above.

## Deployment status

- **Method:** automatic FTP deployment to `sanad.yusufradwan.com` on every push to `main`.
- **Last deployment:** `5bdeb0a` on 2026-12-02. It was the first successful upload, after three failed runs the same day.
- **Its health check:** homepage OK, `/api/v1/health` returned HTTP 500. The run is green because a first deployment only warns. The workflow expects this until `.env` is created and the database is imported.
- **Older test site:** deployed manually over SSH. The last frontend run (2026-11-21) and backend run (2026-11-16) succeeded.
- **Runs on the test site:** database backup and `video_watch_sessions` migration on 2026-11-09, demo catalogue seeder on 2026-11-21. All succeeded.
- **Migrations on the new site:** manual, state unknown.

## Blockers

None for development. The new site needs a working `.env` and database if they were not set up after 2026-12-02. That requires hPanel access.

## Not verified

- Whether the new site's API works today.
- The production database engine, version, migration state and data.
- Whether any backup runs regularly, and whether a restore was ever tested.
- The project history before 2026-10-06.

## Next steps

1. Review and merge `docs/project-documentation` with `[skip ci]` in the merge message.
2. Open `https://sanad.yusufradwan.com/api/v1/health` and expect `"database":true`.
3. If it fails, complete the `.env` and database steps in `deploy/hostinger/README.md`, then run the checks in `DEPLOYMENT.md`.
4. Confirm whether the `orchid-gerbil` site is still in use. If not, retire its workflows.
5. Activate a course for a test student and confirm that the student can open it.
6. Decide on the video analytics merge, then start the package updates on a new branch.
