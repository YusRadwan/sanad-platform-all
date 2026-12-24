# Changelog

Newest first. Entries before 2026-12-24 were rebuilt from the git history of `main` (51 commits).
Work that exists only on other branches is listed at the end.
"Not recorded" means the commit gives no reason. Test results for older entries are unknown unless stated.

## 2026-12-24

### Added
- **Project documentation:** `CLAUDE.md`, `PROJECT_STATUS.md`, `CHANGELOG.md`, `DEPLOYMENT.md`.
  - Reason: let every session continue from the last working point.
  - Tests: existing suites were run on `5bdeb0a`. Results are in `PROJECT_STATUS.md`.
  - Remaining: known issues were documented, not fixed. Application code was not modified.
- **Copies of the four files in the Claude project**, so a new chat can start from the current state. The rule to keep them in sync is in `CLAUDE.md`, section 10.

### Deployment
- **Live API confirmed healthy** by the owner: `/api/v1/health` on `sanad.yusufradwan.com` returned `"database":true`. No deployment was made.

## 2026-12-02

### Deployment
- **Automatic FTP deployment to `sanad.yusufradwan.com` on every push to `main`** (`8af916b`). It builds, backs up the live site, uploads and checks the health endpoint.
  - Files: `.github/workflows/deploy-hostinger.yml`, `deploy/hostinger/*`, `.gitignore`.
- **FTP paths corrected** to be relative to the site's own FTP root (`72a1db4`).
  - Files: `deploy-hostinger.yml`, `deploy/hostinger/README.md`.
- **Upload retries added** after Hostinger reset the connection (`988e708`).
  - Files: `deploy-hostinger.yml`.
- **File-by-file upload replaced** by two zip files and a one-time installer (`5bdeb0a`). The previous backend is kept as `sanad-backend.prev`.
  - Files: `deploy-hostinger.yml`, `deploy/hostinger/unpack.php`, `build-release.sh`, `README.md`.
  - Reason: uploading about 7,500 files took over an hour and the connection dropped.
  - Result: the upload succeeded and the homepage loaded, but the API health check returned HTTP 500. The three earlier runs that day failed.

### Fixed
- **Storage skeleton written to the wrong folder** when `build-release.sh` received a relative path (`5bdeb0a`).

## 2026-11-21

### Added
- **New homepage** in the «كراسة سند» design, with a grade picker, courses by grade and teachers (`5481ed3`).
  - Files: `frontend/src/components/home/*`, `App.tsx`, `Header.tsx`, `Footer.tsx`, `frontend/index.html`.
  - Reason: let visitors see courses and prices before signing up.
- **Demo catalogue seeder** with 5 teachers and 11 courses, plus a manual workflow (`5481ed3`).
  - Files: `backend/database/seeders/DemoCatalogSeeder.php`, `.github/workflows/seed-demo-catalog-production.yml`.
  - Result: the workflow ran successfully on the test site the same day.
- **Student page frame with section tabs** (`b0185ad`).
  - Files: `frontend/src/components/Student/StudentShell.tsx` and the student pages.
  - Reason: these sections were only reachable from the header menu.

### Changed
- **Homepage accessibility and contrast** improved after an audit (`e05a237`): reduced motion, a carousel pause button, mobile order, Arabic labels.
- **Public pages** moved to the new design, and `/courses` and `/teachers` rebuilt with a grade filter (`cf9dfd9`).
- **Student, instructor and admin areas** moved to the new design (`b0185ad`, `e174330`).
  - Files: `frontend/src/components/Student/*`, `Instructor/*`, `Admin/*`, `Sidebar.tsx`, `index.css`.

### Fixed
- **Direct links to `/teacher/:id`** showed "not found" because the list was never loaded (`cf9dfd9`).
- **Teacher courses** are now matched by `teacher_id` over the whole catalogue, not by name in the first 12 courses (`cf9dfd9`).
- **Privacy, terms and 404 pages** no longer show a second header and footer. The privacy page no longer shows today's date as its last update (`cf9dfd9`).

### Removed
- **Old homepage sections, carousels and cards** replaced by the new design (`5481ed3`, `cf9dfd9`).

## 2026-11-16

### Deployment
- **Guarded Hostinger backend workflow added** (`fca58ba`), then **removed** in favour of the existing package deployment (`0f54652`).
  - Files: `deploy-backend-hostinger.yml` (added, then removed), `deploy-backend-production.yml`.
- **Composer scripts that need `proc_open` avoided** in the backend deployment (`64cb86c`).
  - Files: `deploy-backend-production.yml`.

## 2026-11-13

### Added
- **Complimentary manual course activation by an admin**, unlimited or until a date, with no revenue recorded (`d868549` to `202d1d5`, merged in `d424df3`).
  - Backend: `GrantManualActivation.php`, `ManualActivationRequest.php`, `ManualActivationController.php`, `EmployeePermissions.php`, `routes/api.php`, `ManualActivationTest.php`.
  - Frontend: `Admin/ManualActivation.tsx`, `AdminSystem.tsx`, `App.tsx`, `adminService.ts`, `employeePermissions.ts`.
  - Reason: not recorded.
  - Remaining: the new route was not added to the authorization freeze table, so its audit test fails.

## 2026-11-11

### Added
- **Admin page «إلغاء اشتراك»** at `/admin/cancel-subscription`: find a student by code or phone and cancel one active course (`ecf6fd9`, merged in `eee0234`).
  - Backend: `ListSubscriptionsForAdmin.php` also returns `isCurrentlyActive`.
  - Frontend: `Admin/CancelSubscription.tsx`, `AdminSystem.tsx`, `App.tsx`, `employeePermissions.ts`.
- **Tests for its permissions and phone matching** (`f4841ff`).
  - Files: `CancelSubscriptionPageContractTest.php`, `utils/studentLookup.ts`, `utils/studentLookup.test.ts`.

### Fixed
- **Arabic-Indic digits** typed in the search are converted instead of dropped (`f4841ff`).

## 2026-11-09

### Deployment
- **SSH production workflows added and corrected** for `orchid-gerbil-115887.hostingersite.com` (`ec64c14` to `52b208b`).
  - Backup: `backup-sanad-production.yml`.
  - Inspection: `inspect-sanad-production-backend.yml`, `inspect-sanad-backend-layout.yml`.
  - Backend deployment: `deploy-backend-production.yml`.
  - Validation: `validate-video-watch-session-analytics.yml`.
  - Branch choice: `deploy-production.yml` now offers the video analytics branch.

### Database
- **Guarded workflow for the `video_watch_sessions` migration added** (`ae597ae`, `4dd73bc`, `fd85b86`).
  - Files: `migrate-video-watch-sessions-production.yml`.
  - Note: the migration file is on the video analytics branches, not in `main`. The workflow ran successfully on the test site the same day.

## 2026-11-01

### Deployment
- **Staging upload test workflow added** (`d9f2f1c`): `deploy-staging-test.yml`.
- **SSH frontend deployment added**, with backup and automatic rollback, then fixes for the key format and remote paths (`72d94d8` to `a108a53`): `deploy-production.yml`.

## 2026-10-29

### Deployment
- **Frontend build workflow added** (`b5b9632`): `build-frontend.yml`.
- **Hostinger SSH test workflow added** and adjusted (`4eb830a` to `85eac5b`): `test-hostinger-ssh.yml`.

## 2026-10-15

### Removed
- **`.claude/settings.local.json`** (`a53ecc2`). Reason: not recorded.
- **`.github/workflows/ci.yml`**, the automated test pipeline (`1f62485`). Reason: not recorded. Nothing replaced its tests.

## 2026-10-06

### Added
- **Initial import of the platform** in one commit, 782 files (`ce6d355`).
  - Content: Laravel 12 backend, React frontend, tests and documentation.
  - Earlier git history is not available. `backend/docs/open-decisions.md` describes the earlier backend rewrite.

---

# Not merged into `main`

## 2026-11-16

### Added
- **Handoff notes** `AGENTS.md` and `SANAD_PROJECT_CONTEXT.md` on `codex/sanad-project-context` (`80c82ff`, `5fcd7bf`).
- **Manual activation backend** copied to `test/video-providers` (`a792ca8`).
  - Reason: the test site's backend is built from that branch and returned 404 for the new page.

### Fixed
- **Current subscription activity** returned to the admin on `test/video-providers` (`ecebdfe`).

## 2026-11-08 to 2026-11-09

### Added
- **Video watch-session analytics** on `test/video-providers` (`a92935b` to `8cf24df`), with more Bunny player fixes on `feature/video-watch-session-analytics` (`3ab457b` to `51ff3e4`).
  - Backend: `RecordVideoWatchSession.php`, `VideoWatchSession.php`, `BuildVideoWatchStatisticsReport.php`, `LessonController.php`, `routes/api.php`.
  - Frontend: `VideoPlayerPage.tsx`, `Instructor/WatchStatistics.tsx`, `courseService.ts`.
- **Video durations in hours, minutes and seconds** (`9701f72` to `baa613c`).
  - Files: `Instructor/VideoManagement.tsx`, `CourseDetails/CourseSections.tsx`.

### Fixed
- **PDF print window** for statistics exports (`3f3cdcd`). Files: `utils/printTable.ts`.

### Database
- **New table `video_watch_sessions`**: `2026_11_08_000001_create_video_watch_sessions_table.php`.

## 2026-10-29

### Security
- **Rate-limit and storage isolation tests** updated on `test/video-providers`, and the Nginx example moved out of `backend/public` (`1649fa8`).
