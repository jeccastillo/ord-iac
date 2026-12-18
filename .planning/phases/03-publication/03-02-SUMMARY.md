---
phase: 03-publication
plan: 02
subsystem: cms-and-book-of-abstracts
tags: [laravel, cms, sanitizer, public-pages]
requires: [03-01]
provides: [staff CMS routes, Book of Abstracts public route, Manuscript::publiclyPublished scope, Phase 3 CMS props addendum]
affects: [03-04]
key-files:
  created: [app/Http/Controllers/CmsAdminController.php, app/Http/Requests/CmsContentRequest.php, tests/Feature/CmsAdminTest.php, tests/Feature/BookOfAbstractsTest.php, evidence/red/cms-red.txt]
  modified: [app/Http/Controllers/PublicController.php, app/Models/Manuscript.php, app/Models/CmsPage.php, routes/web.php, tests/Feature/Security/RouteAuditTest.php, docs/ARCHITECTURE.md]
decisions:
  - Activities stay cms_pages rows with slug prefix activity- (what Home already reads); no migration added
  - One Manuscript::publiclyPublished scope now backs Home, archive, article, pdf and Book of Abstracts
  - Authorization reuses UserPolicy::viewAny (active role research_admin)
status: complete
commits: 3
plan_head_before: 3efab7b2280b1e912f79292742358616808cf45d
plan_head_after: 6c2d2c7e2b1c38794e754cc0e8a109b309f8a08f
actuals:
  tasks: 2
  commits: 3
---

# Phase 3 Plan 02: CMS and Book of Abstracts Summary

Research admins manage pages, news, activities, volumes and issues through sanitized, validated, logged routes, and a public `/book-of-abstracts` lists publicly published articles by issue, newest first. `commits` counts the three code commits before this SUMMARY commit; `plan_head_after` is the head before the SUMMARY commit.

## Tasks
- Task 1 (a9c6782): CMS controller, `CmsContentRequest`, 16 routes, tests (`CmsAdminTest`), RouteAuditTest inventory. Red run in `evidence/red/cms-red.txt` (11 failed against base 3efab7b; only the legacy-output sanitizer test already passed because `page()` already sanitizes on output).
- Task 2 (afb5686): `GET /book-of-abstracts`, `BookOfAbstractsTest`. The published-only query is the shared `Manuscript::publiclyPublished` scope, and the existing duplicated queries in PublicController now use it.
- Task 3 (6c2d2c7): addendum appended to docs/ARCHITECTURE.md as a new section "pending Architect approval". CHECKPOINT: awaiting Architect decision (approve both 03-01 and 03-02 additions; the 03-01 section is already marked approved).

## Deviations from Plan
- [Rule 3] Tests set `inertia.testing.ensure_pages_exist=false` because React pages are built in 03-04.
- [Rule 3] The worktree had no `.env` or APP_KEY; tests were run with a throwaway `APP_KEY` environment variable (dotenv file never read). `vendor/` and `public/build` copied from the primary checkout.
- [Rule 3] The first red run was invalid (missing APP_KEY); redone in a scratch worktree at the base commit.
- RouteAuditTest: its per-route data provider only issues POSTs, so the PUT/DELETE CMS URIs were added to the inventory test only; per-route activity logging is asserted in `CmsAdminTest`.
- Home now reads activities with `activity-%` (was `activity-demo-%`) so staff-created activities show.
- No `*_cms_activities` migration: the activities table already exists as cms_pages.
- `database/seeders/RichDemoSeeder.php` not touched (no new demo state needed).

## Verification
Full `php artisan test` exits 0 (1648 assertions; PHPUnit prints a warning per test, environment related and also present in 03-01). Book of Abstracts excludes draft, submitted, accepted, copyediting, ready_for_publication and future-dated manuscripts, and the serialized props contain no emails or file paths.

## Known Stubs
None.

## Threat Flags
None beyond the planned surface: new routes are research_admin only. Slugs are validated against format and uniqueness.

## Self-Check: PASSED
