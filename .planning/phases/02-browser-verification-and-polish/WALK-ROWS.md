# Phase 2 browser walk: rows, evidence rules, log format

Read by plans 02-05, 02-06, 02-07, 02-08, 02-09 and 02-10. The gate script is `check-walk.cjs` in this folder; `check-db.php` checks the final database state.

**Run id:** every walk run (02-05 first walk, 02-09 re-walk) starts with a fresh `migrate:fresh --seed` by the Developer, who writes a new run id (lowercase letters and digits, e.g. r1, r2) to `evidence/run-id.txt`. Below, RUN means that value. The walk manuscript title is "Phase 2 walk manuscript RUN" and the registered external user is walker-RUN@external.test, so every run is satisfiable on its own.

**Accepted risk (Architect):** evidence files are written by the project's own agents and could in principle be hand-made. The gate only checks presence, PNG signature, timestamps and content rules; a person spot-checks the screenshots against the mockups at the end of the phase. No nonce or image-size checks are built.

## Servers (started by the Developer in 02-05 Task 1)
- http://127.0.0.1:8000 â€” the app with the real dev config (SSO not configured locally).
- http://127.0.0.1:8001 â€” same app started with dummy SSO environment values, used only for F-25.
The Apache /ord-portal subpath is not a supported UI entry point (README "Serving").

## Log format: 02-BROWSER-LOG.md
One markdown table, one row per ID, no pipe characters inside cells:

| ID | role | URL | mockup | expected | result | console | owner | screenshot |

- result: exactly `passed` or `failed`.
- console: exactly `none` when evidence/console/ID.txt has no line starting with `error` or `warning`; otherwise the first such line.
- owner: `-` for passed rows; `UI/UX` (resources/js, resources/css, resources/views/app.blade.php) or `Developer` (app/, routes/, database/, config) for failed rows. A row blocked by an earlier failure is failed with "blocked by F-NN" in expected and the owner of the blocking row.

## Evidence per row (all files written after evidence/walk-start.stamp; for the final clean check, after the last fix stamp)
1. Clear the console before the step.
2. After the step, write every console message to `evidence/console/ID.txt`, one per line, prefixed by its level (`error: `, `warning: `, `info: `, `log: `). Write an empty file when there were none.
3. Save a real PNG screenshot (the gate checks the PNG signature) to `screens/ID.png` (every S and F row) at 1440px wide; public screens S-01, S-02, S-03, S-18 also at 390px as `screens/ID-390.png`.
4. S rows only: in the page run `await document.fonts.ready`, then collect the families of every FontFace in `document.fonts` with status `loaded`, strip quotes, de-duplicate, and write `{"loaded": [...]}` to `evidence/fonts/ID.json`. Every S row needs `Plus Jakarta Sans`; S-01, S-02, S-03 also need `Source Serif 4`.
5. S rows only: accessibility checks; any miss fails the row: keyboard-only navigation reaches every control with a visible focus ring; every input has a label; exactly one h1 plus header/nav/main landmarks; images have alt text; text and badge contrast meets WCAG AA; on S-06 each wizard step change moves focus to the step heading.
6. S-01..S-12: compare with the mockup image for layout, spacing, colours, icons and shapes; write mismatches into expected of a failed row.
7. T-01 evidence is `evidence/T-01.txt`, the PHPUnit output of CommentFlowVisibilityTest.

## Screens (S rows)
The 12 Phase 1 mockup screens (docs/design; image1-2 are flowcharts):
- S-01 1.1 Home â€” image3 â€” / â€” guest
- S-02 1.2 Journal archive â€” image4 â€” /archive â€” guest
- S-03 1.3 Article page â€” image5 â€” /articles/{id of "Sample manuscript: published"} â€” guest
- S-04 1.4 Log in â€” image6 â€” /login â€” guest
- S-05 2.1 Author dashboard â€” image7 â€” /author â€” author
- S-06 2.2 Submit manuscript â€” image8 â€” /author/manuscripts/create, all three wizard panels â€” author
- S-07 2.3 Decision + revision â€” image9 â€” /author/manuscripts/{walk id} after F-13 â€” author
- S-08 3.1 EIC desk review â€” image10 â€” /eic/manuscripts/{walk id} â€” eic
- S-09 3.2 Reviewer dashboard â€” image11 â€” /reviewer â€” reviewer
- S-10 3.3 Review form â€” image12 â€” /reviewer/assignments/{walk assignment id} â€” reviewer
- S-11 3.4 EIC decision â€” image13 â€” decision panel on /eic/manuscripts/{walk id} after F-11 â€” eic
- S-12 5.2 Users + activity log â€” image21 â€” /admin/users and /admin/activity â€” research_admin
Screens without a mockup (mockup column `-`):
- S-13 EIC queue /eic Â· S-14 Register /register Â· S-15 Forgot password /forgot-password Â· S-16 Reset password /reset-password/{token} Â· S-17 Verify email notice /email/verify Â· S-18 CMS page /pages/about-us Â· S-19 Notifications /notifications
Out of scope (later phases): 3.5, 4.1-4.5, 5.1 (image14-image20).

## Forms (F rows) and the assertion that decides each
The walk manuscript is titled exactly "Phase 2 walk manuscript RUN". Seeded users: `<role>@example.test` / `password`.
- F-01 login: wrong password for author shows the inline error and stays on /login; six wrong passwords for language_editor@example.test show the throttle message
- F-02 login author@example.test: lands on /author
- F-03 wizard: Continue on empty step 1 keeps wizard-step-1 in the DOM, wizard-step-2 absent, validation bubble on Title
- F-04 Save draft on step 1 with only the title and Article type "Original research": flash "Draft saved", URL has ?draft={id}, /author shows the row with status draft and a Resume link
- F-05 Resume from /author: wizard opens with title and article type filled in
- F-06 server error: finish step 1, attach fixtures/not-a-docx.docx as file 1 and a valid docx as file 2, submit on step 3: page returns to wizard-step-2 with the file_anonymized error
- F-07 submit the resumed draft with valid files: /author lists "Phase 2 walk manuscript RUN" once, status submitted (the draft became the submission)
- F-08 EIC desk decision send_to_review on the walk manuscript: status awaiting_reviewers
- F-09 EIC assigns reviewer@example.test: assignment row with due date; reviewer bell count rises
- F-10 EIC posts four comments in this order with these bodies and visibilities: VIS-everyone/everyone, VIS-reviewers/reviewers, VIS-confidential/confidential, VIS-staff/staff; the select lists the four options in that order and the thread shows the four badges
- F-11 reviewer submits scores 1-5, comments to authors, confidential comment containing CONFIDENTIAL-MARKER, recommendation; accepts the confirm dialog: assignment shows completed, form locked
- F-12 reviewer view: VIS-everyone and VIS-reviewers shown; VIS-confidential and VIS-staff absent; no author name or affiliation anywhere
- F-13 EIC decides major_revisions with comments: status major_revisions; author bell count rises
- F-14 author view of /author/manuscripts/{walk id} and /notifications: VIS-everyone present; VIS-reviewers, VIS-confidential, VIS-staff and CONFIDENTIAL-MARKER absent from the page text
- F-15 author uploads revision and response matrix fixtures: status revision_submitted
- F-16 EIC desk decision return_for_formatting on "Sample manuscript: submitted": status returned_for_formatting
- F-17 EIC desk decision desk_reject on "Sample manuscript: under_desk_review": status desk_rejected
- F-18 EIC decides accept on "Sample manuscript: under_review": status accepted
- F-19 register walker-RUN@external.test with a backup email: lands on the verify-email notice
- F-20 "Resend verification email" on /email/verify (POST /email/verification-notification): status message shown and a second verification mail for walker-RUN@external.test appears in storage/logs/laravel.log
- F-21 open the newest verification link from storage/logs/laravel.log: email verified, lands in the portal
- F-22 forgot password for walker-RUN@external.test: status message shown
- F-23 open the reset link from storage/logs/laravel.log, set a new password, log in with it: login succeeds
- F-24 SSO on port 8000 (not configured): /login shows no SSO buttons; GET /auth/google/redirect and /auth/microsoft/redirect return 503 (SsoController aborts with 503 when a provider is not configured) without a stack trace, never 500
- F-25 SSO on port 8001 (dummy config, Microsoft placeholder tenant UUID `00000000-0000-0000-0000-000000000000`): /login shows "Continue with iACADEMY Google" and "Continue with iACADEMY Microsoft", both reachable by keyboard with a visible focus ring; `curl -s -o /dev/null -w '%{http_code} %{redirect_url}'` on each redirect URL gives 302 to accounts.google.com and login.microsoftonline.com
- F-26 role switch as research_admin@example.test (also holds reviewer): active role label and dashboard change, and switching back works
- F-27 logout: lands on a public page; /author then redirects to /login
- F-28 archive search q=Sample: list filtered, URL carries q
- F-29 admin users as research_admin: filter q=author and role=author, then a pagination link: filters kept on every page
- F-30 notifications as eic: list renders, unread count clears, pagination link works
- F-31 CMS pages: all nine slugs (about-us, research-activities, article-submission, project-submission, vision-mission, our-team, research-playbook, journal-access, book-of-abstracts) render with a heading; screenshot shows the last one
- T-01 CommentFlowVisibilityTest (Security and QA, 02-06 Task 3)


## Architect waivers (Phase 2, recorded 2026-12-18)
Mockup elements that belong to later phases are NOT failures in the S-row mockup comparison. Do not count these as mismatches:
- S-01: the call-for-proposals deadline card (project track, Phase 4).
- S-07: the decision letter card (the PDF letter is the project-track decision, Phase 4). The author-facing decision text and revision deadline are still required.
- S-12: the combined users+activity screen, the recent-activity panel on Users and the Staff filter tab (deferred to Phase 5 admin work). Users and Activity stay two pages. The role filter, search and pagination are still required.
Everything else in the mockup comparison stands.

### Additional Architect waivers (r3 triage, 2026-12-18)
No page or feature exists for these and the spec does not require them in Phase 2, so they are NOT mockup failures:
- S-05: sidebar 'Profile' link (no profile page). 'My submissions' is the dashboard list, so it is not required as a separate link.
- S-09: the reviewer invitation card (accept/decline). Not in the contract.
- S-10: 'Request extension' and 'Last saved'. Not in the contract.
- S-11: the EIC decision stays embedded in the desk page (one page); it is not a separate screen.
Still required (UI/UX fixes): sidebar icons for existing nav items; reviewer/editor comments as tabs (S-07, S-11); comment visibility as an accessible segmented control (S-08); the two missing reviewer metrics on S-09 ONLY from data already in the props.
Keyboard rows S-04/S-06: headless Chrome cannot deliver real Tab events, so the check is a DOM focus-order analysis (document order of focusable elements, no positive tabindex, visible focus style) plus a manual keyboard pass by the user in the final human check. This limitation is recorded, not hidden.
- S-12 'Add user' button: waived for Phase 2; tracked as requirement ADM-01 (Phase 6).
