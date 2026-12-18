---
phase: 03-publication
plan: 01
subsystem: copyediting-publication-backend
tags: [laravel, copyediting, publication, policies]
requires: []
provides: [copyediting routes, publish flow, Published notification, Phase 3 props addendum]
affects: [03-04]
key-files:
  created: [app/Http/Controllers/CopyeditingController.php, app/Http/Requests/CopyeditEicRequest.php, app/Http/Requests/CopyeditUploadRequest.php, app/Http/Requests/PublishManuscriptRequest.php, app/Notifications/Published.php, database/migrations/2026_12_19_000000_add_copyediting_and_publication_fields.php, tests/Feature/CopyeditingPolicyTest.php, tests/Feature/CopyeditingFlowTest.php]
  modified: [app/Models/Manuscript.php, app/Policies/ManuscriptPolicy.php, app/Policies/FilePolicy.php, app/Services/Notifier.php, routes/web.php, database/seeders/RichDemoSeeder.php, tests/Feature/Security/RouteAuditTest.php, docs/ARCHITECTURE.md]
decisions:
  - Checklist stored as json on manuscripts (done_by, done_at per item)
  - Publish stores the final PDF, sets fields and transitions in one DB transaction; stored file deleted on failure
status: complete
commits: 3
plan_head_before: 64b19f966fb8456ea99c1bb02bdf631bfe60fc59
plan_head_after: 621767e99b7920086fbcfbd62ce27e83d754fa20
actuals:
  tasks: 2
  commits: 3
---

# Phase 3 Plan 01: Copyediting and publication backend Summary

Backend for ART-07 and ART-08: EIC assigns a language editor to an accepted manuscript, a three-item validation checklist drives copyediting to ready_for_publication, and an irreversible publish step sets issue, pages, date and final PDF with a neutral thank-you to authors and completed reviewers.

## Tasks
- Task 1 (bdc5085): migration (language_editor_id, publication_checklist; pages/published_at/issue_id already existed), policies (assignCopyeditor, copyedit, validate, publish; language editor file rules), `Notifier::published` plus `Published` notification. Red run saved in `evidence/red/copyediting-red.txt`.
- Task 2 (8fb502c): controller, three form requests, 11 routes, demo seeder states (accepted, in copyediting, ready) and a language editor demo user. `RouteAuditTest` inventory extended for the 7 new mutating routes.
- Task 3 (621767e): Phase 3 props addendum appended to docs/ARCHITECTURE.md, heading "pending Architect approval". Checkpoint awaiting Architect.

## Deviations from Plan
- [Rule 3] Added `/dashboard` redirect for `language_editor` to `/copyeditor`.
- [Rule 3] `RouteAuditTest` updated because it asserts the full mutating-route inventory.
- Flow tests set `inertia.testing.ensure_pages_exist=false` because React pages are built in 03-04 (resources/js untouched).
- Red evidence was captured before the worktree had its own vendor copy; it is still a valid red run (feature absent).

## Verification
Full `php artisan test` exits 0. 11 routes match the required pattern. Test run in the worktree prints PHP warnings (file_get_contents on a missing local file, environment related, not investigated); assertions all pass. Seeder counts were covered only by the existing RichDemoSeederTest; `db:seed` was not run against MySQL.

## Known Stubs
None.

## Threat Flags
None beyond the planned surface (new authenticated routes, all policy-gated).

## Self-Check: PASSED
