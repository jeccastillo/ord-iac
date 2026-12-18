# Plan 02-06 — Security and QA Task 3

Added `tests/Feature/Security/CommentFlowVisibilityTest.php`. The tests create four comments through the EIC POST, submit a review containing a confidential marker through the reviewer POST, and make the major-revisions decision through the EIC POST. Separate requests cover author, reviewer, EIC and research-admin access.

T-01 is failed and assigned to Developer in `02-BROWSER-LOG.md`. The failing-first PHPUnit output is `evidence/T-01.txt`: 5 tests, 96 assertions, 1 failure. The reviewer response omits the permitted everyone and reviewers comments. Per Architect decision, notifications contain no comment text; the test checks all four comment markers and the confidential review marker are absent from notification bodies and URLs. No restricted-comment or confidential-review leak was observed in the assertions executed.

Earlier full suite with the Apache probe enabled, before the notification assertion correction: 86 passed, 2 failed, 700 assertions; output is `evidence/T-01-full-suite.txt`. The T-01 complete gate passes. The complete gate for the whole walk fails because UI/UX-owned rows have not yet been logged.

A disposable copy outside the repository was mutated to expose all visibility values. The author manuscript leak assertion failed on the reviewers-only marker, confirming mutation sensitivity; `evidence/T-01-mutation.txt` contains the run. The temporary copy was deleted, and real application code was not changed. Research-admin access was checked as denial of the existing manuscript and reviewer endpoints; a dedicated staff comment view was not present in the inspected routes.

Failed rows from the checker at this point: Developer — T-01, F-01, F-06 through F-15. UI/UX — S-04, S-05, S-06, S-07, S-08, S-10, S-11. These include pre-existing walk findings outside this task.


---

# Plan 02-06: UI/UX part (Tasks 1 and 2), run r1, no reseed

Same method and conditions as 02-05: headless Chrome 159 over CDP (`.claude-flow/walk/*.mjs`, built-in WebSocket only), fresh temporary profile, 127.0.0.1 only, Chrome killed and all temp profiles deleted afterwards, no source changes, no migrations. Same limits as 02-05: clicks and Enter are synthetic events (CDP mouse/key input is not delivered to portal pages), the keyboard check forces `:focus`/`:focus-visible` through CDP instead of real Tab. Evidence per row: `evidence/console/ID.txt`, `screens/ID.png` (1440px), `evidence/fonts/ID.json` (S rows), and `screens/ID-390.png` for S-01, S-02, S-03, S-18 (no horizontal overflow at 390 on any of them).

Rows walked: S-01..S-03, S-12..S-19, F-16..F-24, F-26..F-31 (F-25 was walked in 02-05 and is in the log). Gates: `check-walk.cjs complete S-01..S-03,S-12..S-17,F-16..F-23` -> 17 rows complete; `complete S-18..S-19,F-24..F-31` -> 10 rows complete; whole-log `complete` -> exit 0 (51 rows).

Passed: S-13, S-18, S-19, F-16, F-17, F-18, F-19, F-20, F-21, F-22, F-23, F-24, F-25, F-26, F-27, F-28, F-31.

## Failed rows from my part, by owner
**UI/UX**
- S-14 register, S-15 forgot password, S-16 reset password, S-17 verify email: no header and no nav landmark (same defect as S-04: the standalone auth pages have only main/aside).
- S-01 home: hero card is a generic link instead of the current-issue cover card, no subject chips on article cards (empty news/call cards need data).
- S-02 archive: "1 articles" has no singular; no PDF chips, no Subject area filter, no Past issues section.
- S-03 article: no type/subject/open-access chips, no Received/Accepted/Pages row, no sidebar "In this issue"/"Related articles" (some need extra props from the Developer).
- S-12 admin: users and activity are two pages (mockup is one screen), no filter tabs, no Affiliation column, no "+ Add user".
- F-29: the Users page has no role filter control, so role=author cannot be applied from the UI.

**Developer**
- F-30: eic has no notifications in the database, so item rendering, clearing of the unread count and pagination cannot be observed. Needs seeded notifications (more than 20 for the pagination link). Likewise F-29 shows no pagination link because only 10 users exist (page size 20); listed under UI/UX above because of the missing role control, but the seed also needs more users to prove filters-kept-on-pagination.

The Developer-owned walk-manuscript rows (F-06..F-15) are from 02-05 and unchanged. None of my rows depended on the walk manuscript, so none needed "blocked by F-06".

## Notes and caveats
- F-16/F-17/F-18: the first run clicked the desk-decision buttons and read the status badge 1.2 s later, before the page showed the new status; the decisions had in fact been saved (statuses confirmed afterwards on reload). The three rows were then re-logged as passed from a reload. The 1.2 s delay itself is unexplained: it may be a slow server round trip or a desk page that does not refresh its props after the POST. I could not repeat the click (the action is one-way without a reseed), so this is unproven; re-check in the re-walk with a longer wait and a console capture of the click.
- F-20: the resend button reads "Resend link" while WALK-ROWS names it "Resend verification email"; behaviour passed (status message, second mail in storage/logs/laravel.log).
- F-21: opening the newest verification link lands on /author (works). F-23: reset flow and login with the new password work.
- F-24: both provider redirects return 503 with no stack trace on port 8000. F-25 (port 8001): 302 to accounts.google.com and login.microsoftonline.com.
- F-28 now has data (the archive shows Vol. 1, Issue 1 with the published sample); the search keeps q in the URL.
- F-26: role switch works both ways; the sidebar changes between admin and reviewer navigation.
- State changed by this walk (app actions through the UI, no migrations): walker-r1@external.test registered and verified with a reset password; seeded samples now returned_for_formatting (submitted), desk_rejected (under_desk_review) and accepted (under_review).
