# 02-05 Summary (Task 2, UI/UX): article-track browser walk, run r1

## Method (replaces the plan's "browser tools")
The Obscura browser tool could not give honest evidence (no `document.fonts` for the page's own @font-face, no rounded-full rendering, no console clear), so, with Architect approval, the walk used **headless Google Chrome (159) driven over the Chrome DevTools Protocol** by a Node script (`.claude-flow/walk/*.mjs`, built-in WebSocket only, no dependencies, outside the app source). Chrome ran with a fresh temporary `--user-data-dir`, debug port bound to 127.0.0.1:9333, and visited only http://127.0.0.1:8000 and :8001. All Chrome processes started by the walk were killed and every temp profile deleted. No source file or database was changed by this task (the only DB writes were app actions through the UI: one saved draft "Phase 2 walk manuscript r1" (draft 17) and one reviewer assignment on the seeded awaiting_reviewers sample, used for S-09/S-10).

Evidence per row: `evidence/console/ID.txt` (all console, exception and network-error messages, level-prefixed), `screens/ID.png` (1440px wide, real PNG, full page height), `evidence/fonts/ID.json` (S rows: loaded `document.fonts` families, Plus Jakarta Sans present on every S row), plus `02-BROWSER-LOG.md`. S-06 also has `screens/S-06-step1.png` (panels 2 and 3 were unreachable).

Walk-method limits, stated plainly:
- CDP mouse and key events are not delivered to the portal pages in this headless build (they worked on /login). Clicks are therefore synthetic `element.click()`, Enter in the keyword box is a synthetic KeyboardEvent, typing uses real `Input.insertText`.
- Because real Tab is unavailable, the keyboard check is: every tabbable control (DOM order, no positive tabindex) must show an outline or box-shadow when `:focus` and `:focus-visible` are forced via CDP `CSS.forcePseudoState`. It proves reachability and ring styling, not the browser's own Tab traversal.
- The `confirm()` dialog is auto-accepted by the script (not reached: F-11 is blocked).
- Mockup comparison was done by viewing each S screenshot against its image in docs/design. Differences are listed in the log row.

## Result: 24 rows logged, gate green
`node check-walk.cjs complete S-04..S-11,F-01..F-15,F-25` -> `24 rows complete` (exit 0).

Passed (6): F-02, F-03, F-04, F-05, S-09, F-25 (port 8001: both SSO buttons present and keyboard-styled, both redirects 302 to accounts.google.com and login.microsoftonline.com).

### Failed rows by owner
**Developer (10)**
- F-06 root cause for F-07..F-15: **the Subject area select has no options** (`ExpertiseTag` count is 0 and DatabaseSeeder seeds none), so the required field of step 1 cannot be filled and no manuscript can be submitted through the UI. Fix: seed subject areas (or source them elsewhere).
- F-07, F-08, F-09, F-10, F-11, F-13, F-14, F-15: blocked by F-06 (walk manuscript cannot exist).
- F-12: blocked by F-06, and independently `ReviewerController::show` passes no `comments` prop and Review.vue renders none, so VIS-everyone/VIS-reviewers can never appear on the reviewer view. Needs a `comments` prop (visibleTo reviewer) from the backend, then a render in Review.vue (UI/UX).
- F-01: six wrong passwords produce an HTTP 429 from `throttle:5,1`, which the login page cannot show: there is no throttle message (no role=alert), and the console records `error: ... 429 (Too Many Requests)`. Developer should turn the throttle into a validation error (redirect back with an email error); UI/UX alternative is an Inertia `invalid` handler. Note: the limiter counts every POST /login (including successful ones) per IP, so more than 5 logins a minute from one machine get 429.

**UI/UX (7)**
- S-04: login page has no header and no nav landmark.
- S-05: stat labels differ from mockup, no "No action needed" info strip, no manuscript ID line or ID column (ID needs a backend field).
- S-06: keywords input has no visible focus ring; author/corresponding-author card from image8 absent; panels 2 and 3 not reachable (Developer, see F-06).
- S-07: (audited the seeded major_revisions sample) no revisions-required banner with deadline, no reviewer/editor comment tabs, no decision letter card; needs reviewer comments and a deadline from the backend.
- S-08: (audited seeded under_desk_review) no article-type chips, no Manuscript ID/Received/Keywords block, header badge, visibility select vs segmented control.
- S-10: "Recommendation" fieldset legend renders on top of the card border (real layout bug); no "Request extension" or "Last saved".
- S-11: (audited seeded under_review) no reviewer score table, no comment tabs, no revision deadline field, button text "Send decision" vs "Release decision".

S-07, S-08, S-10, S-11 used seeded sample manuscripts because the walk manuscript could not be created; this is stated in each log row. S-10 used a reviewer assignment I created on the seeded awaiting_reviewers sample.

## Deviations
- Browser method replaced as above (approved).
- Real mouse/keyboard events and the real Tab key could not be used (see limits).
- F-08..F-15 rows carry a screenshot of the seeded sample page, not the walk manuscript.
- No F row was run on the walk manuscript beyond F-04/F-05, so T-02-15/16/17 (comment and author-identity leakage) are **not yet exercised in the browser**; they need the re-walk after the seed fix.
- The walk database now contains the walk draft, and the seeded awaiting_reviewers sample is now under_review with an assignment; re-seed before the next run (run id r2).
- F-26..F-31 and the S-01..S-03, S-12..S-19 rows were not part of this assignment.
