# Phase 02 Plan 09 — Task 1

The prior development database was backed up to database/database.sqlite.bak; the database was freshly migrated and seeded, and the research admin received the reviewer role. Run ID is r2. Fixtures were regenerated using .NET ZIP tooling because PHP ZipArchive is unavailable; PHP finfo reported `fixtures ok`. The frontend build passed.

Verification: port 8000 /login returned 200; port 8001 Google and Microsoft redirect endpoints returned 302 with the placeholder tenant UUID. CommentFlowVisibilityTest: OK (5 tests, 97 assertions); `check-walk.cjs clean T-01`: `1 rows clean`.

Seed counts: 4 subject areas, 34 users, 25 EIC notifications; reviewer role attachment count 1. Existing walk-start and fix stamps were preserved as Task 1 requires. Both servers remain running. UI/UX owns Task 2; no browser re-walk was performed.

---

# 02-09 Task 2 (UI/UX): re-walk S-04..S-11, F-01..F-15, run r2

Method as before: headless Chrome 159 over CDP (`.claude-flow/walk/rewalk.mjs`, `rewalk-resume.mjs`, `finalize-rewalk.mjs`), temporary profile, 127.0.0.1 only, Chrome killed and profiles deleted, no source edits, no migrations, no reseed. All evidence is new (r2 results folder cleared first). Gate: `check-walk.cjs complete S-04..S-11,F-01..F-15` -> `23 rows complete`. The `clean` gate will fail: 9 rows are failed (below).

## Leaks: none observed
F-12 (reviewer page) and F-14 (author manuscript page and /notifications) searched both the visible text and the page data (Inertia JSON) on real data (four comments existed). VIS-confidential, VIS-staff, VIS-reviewers (author side) and author identity (reviewer side) were absent. **Limit:** CONFIDENTIAL-MARKER never entered the database in this run because the review submit failed (below), so the confidential-review part of the leak check is vacuous here; T-01 covers it at HTTP level.

## Passed (14)
S-04, S-05, S-06 (all three panels, focus moves to each step panel), S-09, S-10, F-01 (inline error; throttle message "Too many login attempts. Please try again in 51 seconds."), F-02, F-03, F-04, F-05, F-06 (error: "The file anonymized field must be a file of type: pdf, docx."), F-07, F-09 (assigned list shows Reviewer Demo with Due Jan 8, 2027; reviewer notification badge 1), F-10 (select order everyone, reviewers, confidential, staff; four visibility badges).

## Failed (9), all owner UI/UX
1. **F-08 and F-13, F-15: real product bug, stale page after a POST.** After "Send to peer review" the desk status badge still read "Submitted" 10 s later although the server had changed state (F-09 could then assign a reviewer). Cause in code: `Eic/Desk.vue` does `const m = props.manuscript`, a non-reactive copy, so Inertia prop updates never reach the page; `Author/Manuscript.vue` has the same pattern (F-15: badge stayed "Major revisions" after the revision upload; F-13: badge stayed "Under review"). This also explains the unexplained delay seen in 02-06 F-16..F-18. Fix: read from `props.manuscript` / a computed, not a one-time copy.
2. **S-08: comment timestamps render as raw ISO strings** ("2026-12-18T09:26:43.000000Z") in `CommentThread.vue` (also visible on the reviewer and author pages). Use `fmtDate`. Rest of the desk matches the mockup (chips, ID/Received/Keywords, assigned reviewer with due date, "0 of 1 reviews in", Release decision).
3. **F-11: walk invalid (my harness, not the product).** The CDP dialog handler caused a second, suppressed `confirm()` and no submit, so the review was not submitted. A diagnostic probe with a stubbed `confirm` proved the page works (one confirm, POST /reviewer/assignments/1, then "submitted"), but that probe submitted a review without the CONFIDENTIAL-MARKER after the decision, so this run's review data is unusable.
4. **F-12, S-11, S-07, F-14 (and F-13, F-15 above): invalid chain.** Their automated checks ran on real pages but depend on a submitted review with the marker. S-11 had no reviews table (no review), S-07 could not show the Reviewer feedback section, F-14's marker check was vacuous. They are logged failed so nothing passes from a broken chain.

## What is needed
- UI/UX fixes (02-08 gap closure): reactive props in `Eic/Desk.vue` and `Author/Manuscript.vue`; formatted comment dates in `CommentThread.vue`.
- A **reseed (r3)** by the Developer and a full re-run of `rewalk.mjs` (script now stubs `window.confirm`, which also records that the confirm fired once). The chain F-11..F-15, S-07, S-11 and the reviewer-feedback section can only be validated on fresh data.
- Not started: 02-10.

## r3 environment refresh

The prior database was backed up; migrations and seeders ran fresh; the reviewer role was attached to research admin. Fixtures were regenerated with .NET ZIP tooling and passed PHP finfo verification. The frontend build passed. Run ID: r3. Counts: 4 subject areas, 34 users, 25 EIC notifications. Port 8000 login: 200; port 8001 Google and Microsoft redirects: 302. CommentFlowVisibilityTest: OK (5 tests, 97 assertions); clean T-01: 1 rows clean. Existing walk-start and fix stamps were preserved. Both servers remain running; the browser walk is owned by Security and QA.
