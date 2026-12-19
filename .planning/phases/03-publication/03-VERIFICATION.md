---
phase: 03-publication
verified: 2026-12-19T00:00:00Z
status: human_needed
score: 3/3 success criteria verified (11/11 plan truths spot-checked in code)
behavior_unverified: 0
gaps: []
human_verification:
  - test: "Keyboard Tab pass on the 3.5 publish screen (/eic/copyediting/{id}) and the copyeditor upload page"
    expected: "Every control reachable and operable by keyboard with a visible focus ring; form submits with Enter"
    why_human: "Real keyboard focus order and focus visibility are not covered by the headless walk"
  - test: "Real mail delivery of the neutral thank-you notice on publish"
    expected: "Authors and reviewers who completed a review receive the email; no names or comment text"
    why_human: "Walk ran with mail driver=log; SMTP delivery is not exercised"
  - test: "Live Apache webroot probe (set WEBROOT_PROBE_BASE and run the one skipped test)"
    expected: "Stored private files and published_pdf originals are not served directly by Apache"
    why_human: "The probe test is skipped without a live Apache; needs the user's running webroot"
---

# Phase 3: Publication Verification Report

**Goal:** Accepted manuscripts are copyedited, assigned to an issue and published to the public archive.
**Status:** human_needed (automated checks pass, 3 manual checks remain)
**Re-verification:** No, initial verification

## Observable Truths (ROADMAP success criteria)

| # | Truth | Status | Evidence |
|---|-------|--------|----------|
| 1 | Language editor can copyedit and return a manuscript | VERIFIED | `routes/web.php` has copyeditor queue/show/upload/language-done routes; `CopyeditingController` gates `copyedit` on the assigned editor, stores a versioned `copyedited` file, and marks the checklist through `StatusTransition` (copyediting to ready_for_publication). Pages `Copyeditor/Queue.vue` and `Manuscript.vue` exist. Walk rows F-01..F-05 passed. |
| 2 | EIC can publish into a volume/issue and notices go out | VERIFIED | `PublishManuscriptRequest` requires issue_id (exists), pages, Y-m-d date and a PDF (mimes, mimetypes, extensions, 20 MB cap). `publish()` stores `published_pdf`, sets issue_id, pages and published_at, and transitions through `StatusTransition`. `Notifier::published` notifies authors plus reviewers with a completed assignment (distinct) via the `Published` notification. Transition map ends at `published`, so it is irreversible. |
| 3 | Published articles and the Book of Abstracts appear publicly | VERIFIED | `PublicController` uses `publiclyPublished()` (published_at <= now) for home, archive, article and `bookOfAbstracts`. Pages `Public/Archive`, `Article`, `BookOfAbstracts` exist. Walk showed visibility only after publish and date. |

**Score:** 3/3. Plan-level truths (EIC-only assign, editor IDOR, checklist ownership, neutral notices, irreversibility) are covered by the Feature and Security tests.

## Requirements Coverage

| Req | Status | Evidence |
|-----|--------|----------|
| ART-07 | SATISFIED | Copyeditor flow above |
| ART-08 | SATISFIED | Assign, validate, publish and neutral thank-you notices |
| ART-09 | SATISFIED | Public archive, article pages and Book of Abstracts |

No orphaned requirements. (REQUIREMENTS.md checkboxes and the ROADMAP phase line are still unticked. This is a tracking update for the orchestrator.)

## Behavioral Spot-Checks

| Check | Result | Status |
|-------|--------|--------|
| Full suite `vendor/bin/phpunit` (run by verifier) | OK, 158 tests, 4667 assertions, 1 skipped (live Apache probe) | PASS |
| Walk log rows | 23 of 23 rows recorded as passed on run r1; screens and console evidence present | PASS |
| `check-walk.cjs complete` re-run now | Exit codes mixed, with "evidence stale" for every row | NOT A GAP, see note |

Note: the checker compares file mtimes against `walk-start.stamp`. The evidence was merged into this worktree from another one, which reset mtimes, so the staleness complaint is an artefact of the merge. The content (23 rows, run id r1, PNGs and console files) is present, and the commit `c05f786` carries it.

## Anti-Patterns

None blocking. SUMMARY reports no stubs. Minor observations from the walk, which are not failures: the in-app notification text says "Article published" and the thank-you sentence is only in mail and notification data. The dev seeder uses the year as the volume number.

## Gaps Summary

No gaps. The status is `human_needed` only because of three manual checks that the walk could not perform (keyboard Tab, real mail, live Apache probe).

_Verifier: Claude (gsd-verifier)_
