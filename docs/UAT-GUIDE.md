# ORD Research Portal — User Acceptance Test (UAT) Guide

**Environment:** https://ord-dev.iacademy.edu.ph (DEV, test data only)
**Tester:** ______________  **Date:** ______________  **Browser/version:** ______________

Passwords are NOT in this document. Get them from the credentials sheet supplied with it.

---

## 0. Before you start

### Scope
The **Article track** (submission → desk review → peer review → decision → revision → copyediting → publication), the **public site**, the **CMS/admin** area, notifications, and access control are built and are tested here.

The **Project track** (PI, technical/ethics evaluators, Research Director) is described in the spec but has **no screens yet**. Section 14 only checks that those roles fail safely. Do not log defects for missing Project-track features.

### Test accounts (all email-verified)

| Account email | Role | Used for |
|---|---|---|
| `author@ord-dev.test` | Author | Main submitter |
| `author2@ord-dev.test` | Author | Second author (access-control tests) |
| `eic@ord-dev.test` | Editor-in-Chief | Desk review, assign, decide, publish |
| `reviewer@ord-dev.test` | Reviewer | Main reviewer |
| `reviewer2@ord-dev.test` | Reviewer | Second reviewer |
| `language_editor@ord-dev.test` | Language editor | Copyediting |
| `research_admin@ord-dev.test` | Research admin | Users, activity log, CMS |
| `multirole@ord-dev.test` | Author + Reviewer | Role switcher |
| `pi@`, `evaluator_technical@`, `evaluator_ethics@`, `director@ord-dev.test` | Project-track roles | Section 14 only |

### Tips
- Use **two browsers (or one normal + one private window)** so two roles can be logged in at once.
- Mail is not delivered on DEV (written to a server log). Judge notifications by the **in-portal bell/notifications page** (`/notifications`). Email content/delivery is out of scope.
- The database starts **empty** (no manuscripts). Test 3 creates the data the rest of the run depends on, so **run sections 3 → 9 in order**.
- `.test` email addresses cannot receive mail, so email-verification and password-reset links cannot be tested without developer help (marked **[DEV HELP]**).

### Files to prepare
| File | Used as |
|---|---|
| `anon.docx` — a Word doc with **no author names** | Anonymized manuscript |
| `ident.docx` — same doc **with** author names on the title page. Put a unique word in it, e.g. `IDENTIFIED-MARK` | Identified manuscript |
| `revision.docx`, `response.docx` | Revision and Response-to-Reviewers matrix |
| `copyedited.docx` | Copyeditor upload |
| `final.pdf` — any small PDF | Final publication PDF |
| `bad.exe` (rename any file) and `big.pdf` (> 20 MB) | Negative upload tests |

### How to record results
Mark each row **P** (pass), **F** (fail), **B** (blocked) or **N/A**. For every **F**, write the Test ID, what you did, what you expected and what happened, and attach a screenshot (include the URL bar). "Expected" is the pass criterion. If the page behaves differently, mark F even if it seems reasonable.

---

## 1. Public site (logged out)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| 1.1 | Open `/` | Home page loads; header, menu, footer, "Submit research" button and "Log in" link show; no console errors | | |
| 1.2 | Click each top-menu item: About Us, Research Activities, Research & Publications, Book of Abstracts, Article Submission, Project Submission | Each page loads with its own title. Pages with no body show a notice "This page has no content yet. Please check back soon." (they are empty until section 11.3 fills them) | | |
| 1.3 | Open `/archive` | Archive page loads; empty-state message if nothing is published yet | | |
| 1.4 | Open `/book-of-abstracts` | Page loads without error | | |
| 1.5 | Open `/pages/does-not-exist` and `/articles/99999` | A clean 404 page, no stack trace | | |
| 1.6 | Click "Submit research" while logged out | Sent to the login page (not an error) | | |
| 1.7 | Try `/author`, `/eic`, `/admin/users` while logged out | Redirected to login | | |
| 1.8 | Resize the browser to phone width (~375px) on `/` and one content page | Layout stays usable; menu collapses or wraps; no horizontal scroll | | |

## 2. Registration, login, password

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| 2.1 | Log in as `author@ord-dev.test` with the wrong password | Clear error; no login | | |
| 2.2 | Log in with the correct password | Lands on the Author dashboard | | |
| 2.3 | Log out (menu) | Back to a public page; `/author` now redirects to login | | |
| 2.4 | `/register`: submit empty | Field-level errors for name, email, password | | |
| 2.5 | `/register`: use an existing email (`author@ord-dev.test`) | "email already taken" error | | |
| 2.6 | `/register`: weak password (`abc`) and mismatched confirmation | Rejected with a message | | |
| 2.7 | `/register`: valid new user, e.g. `uat1@ord-dev.test`, with a backup email | Account created; sent to the "verify your email" screen; cannot open `/author` until verified | | |
| 2.8 | **[DEV HELP]** Developer supplies the verification link for `uat1` and you open it | Account verified; you reach the dashboard | | |
| 2.9 | `/forgot-password` with a real account email | Neutral confirmation message (no hint whether the email exists). Repeat 7 times quickly: throttled | | |
| 2.10 | Click the Google and Microsoft sign-in buttons if shown | SSO is **not configured** on DEV. It should fail gracefully (error message), not a crash. Mark N/A if there are no buttons | | |
| 2.11 | Log in 10 times with a wrong password | Account/IP is throttled with a message | | |

## 3. Author: submit a manuscript (log in as `author@`)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| 3.1 | Open the Author dashboard | Empty list/empty state; "new submission" action visible | | |
| 3.2 | Click to create a submission. Submit the empty form | Errors on title, abstract, keywords, subject area, article type and both files | | |
| 3.3 | Fill in: title `UAT Article 1`, abstract, 3 keywords, subject area, article type (check all 4 appear: Original Research, Review Article, Short Communication, Case Study). Add 2 co-authors (name, affiliation, email). Attach `anon.docx` and `ident.docx` | Accepted for input; keyword and co-author add/remove controls work | | |
| 3.4 | Attach `bad.exe` as a file | Rejected (only .docx/.pdf allowed) | | |
| 3.5 | Attach a file larger than the limit (over 10 MB) | Rejected with a size message | | |
| 3.6 | Click **Save draft** (before submitting) | Draft saved; status **Draft**; appears on the dashboard | | |
| 3.7 | Reopen the draft, edit the title to `UAT Article 1 (edited)`, save again | Change persists; no duplicate draft | | |
| 3.8 | Submit the manuscript | Status becomes **Submitted**; confirmation shown; stage tracker and status history visible; two files listed | | |
| 3.9 | Open the manuscript page | Title, abstract, keywords, co-authors, files and history are all correct. The Author can open both files | | |
| 3.10 | Create 2 more small submissions (`UAT Article 2`, `UAT Article 3`) and submit them | Used later for the reject and revision paths | | |

## 4. EIC: desk review (log in as `eic@`, second browser)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| 4.1 | Open the EIC queue | The 3 submitted manuscripts appear; filters/sorting work if offered | | |
| 4.2 | Open `UAT Article 1` | Detail page shows the **identified** file and the author names | | |
| 4.3 | Post a comment with visibility **Staff**, then one with **Confidential** | Both appear in the thread with the right visibility labels | | |
| 4.4 | On `UAT Article 2`, do **Return for formatting** | Status **Returned for formatting**; Author notified (check section 10) | | |
| 4.5 | On `UAT Article 3`, do **Desk reject** | Status **Desk rejected**; Author notified; item no longer in the active queue | | |
| 4.6 | On `UAT Article 1`, do **Send to peer review** | Status **Awaiting reviewers** | | |

## 5. EIC: assign reviewers and reviewer review

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| 5.1 | As EIC, on `UAT Article 1`, assign `reviewer@` | Assignment shown; status moves toward **Under review** | | |
| 5.2 | Assign `reviewer2@` as well. Try to assign `reviewer@` again | Duplicate is blocked or has no effect, with a clear message | | |
| 5.3 | Try to assign the **author** (`author@`) as reviewer if they appear in the list | Not offered, or rejected (conflict of interest) | | |
| 5.4 | Log in as `reviewer@` (third browser or after logout) | Reviewer dashboard lists `UAT Article 1` as assigned. Nothing else is visible | | |
| 5.5 | Open the assignment | Shows title, abstract and the **anonymized** file only. **No author names, no co-authors, no identified file** | | |
| 5.6 | Download the file the reviewer sees and open it | It is `anon.docx`; the text `IDENTIFIED-MARK` is not present | | |
| 5.7 | Submit the review form empty | Errors: four scores (1-5), comments to authors, recommendation | | |
| 5.8 | Enter a score of 0 and 6 | Rejected (must be 1-5) | | |
| 5.9 | Fill in all four scores (originality, methodology, clarity, literature), comments to authors, **confidential** comments to the EIC, recommendation **Minor revisions**. Submit | Review saved; assignment shows completed; cannot be submitted twice | | |
| 5.10 | Log in as `reviewer2@` and submit a review with recommendation **Accept** | Saved as above | | |
| 5.11 | As EIC, open `UAT Article 1` | Both reviews visible, with scores and recommendations, including the confidential comments | | |
| 5.12 | As `author@`, open `UAT Article 1` | Author sees reviewers' comments to authors only. **Confidential comments and reviewer identities are NOT shown** | | |

## 6. EIC decision and author revision

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| 6.1 | As EIC, decide **Minor revisions** on `UAT Article 1` with a comment and a revision deadline | Status **Minor revisions**; deadline set; Author notified | | |
| 6.2 | As `author@`, open the manuscript | Revision upload form visible with the deadline and the decision comments | | |
| 6.3 | Submit the revision with only one of the two files | Error: both the revision and the response matrix are required | | |
| 6.4 | Upload `revision.docx` + `response.docx` | Status **Revision submitted**; new file version listed; old version still in history | | |
| 6.5 | As EIC, review the revision, then decide **Accept** | Status **Accepted**; Author notified | | |
| 6.6 | Optional extra path: submit a 4th manuscript and run Major revisions → revise → Reject | Statuses change correctly; Reject archives with feedback | | |
| 6.7 | Check the status history on `UAT Article 1` | Every change is listed in order with who and when | | |

## 7. Copyediting

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| 7.1 | As EIC, open **Copyediting** queue | The accepted `UAT Article 1` appears | | |
| 7.2 | Assign `language_editor@` | Assignment shown; language editor notified | | |
| 7.3 | Log in as `language_editor@` | Copyeditor queue shows only this item | | |
| 7.4 | Upload `bad.exe`, then `copyedited.docx` | `.exe` rejected; `.docx` accepted and listed | | |
| 7.5 | Click **Language done** | Marked done; EIC notified | | |
| 7.6 | As EIC, tick the checklist items (technical formatting, layout compliance), then untick one | Each toggles and saves; refresh keeps state | | |
| 7.7 | Try to publish before the checklist is complete | Blocked with a clear message | | |

## 8. Publication

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| 8.1 | As EIC, create **Volume** 1 (year 2026). Try a duplicate volume number | First works; duplicate rejected | | |
| 8.2 | Create **Issue** 1 in Volume 1. Try a duplicate issue number in the same volume | First works; duplicate rejected | | |
| 8.3 | Open the publish screen. Submit empty | Errors for issue, pages, date, final PDF | | |
| 8.4 | Upload `bad.exe` or a non-PDF as the final file | Rejected (PDF only) | | |
| 8.5 | Fill in issue, pages `1-10`, today's date, `final.pdf`. Publish | Status **Published**; shown in the EIC list | | |
| 8.6 | Author notification | Author and the reviewers who completed a review each get **one** "published" notice, with no reviewer names and no comment text | | |
| 8.7 | Try publishing the same manuscript again (back button / resubmit) | Blocked; no duplicate notices | | |

## 9. Public site after publishing (logged out)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| 9.1 | Open `/archive` | `UAT Article 1` listed under Volume 1 / Issue 1 | | |
| 9.2 | Open the article | Title, abstract, authors and keywords are shown. Check what the page shows against the identified-author data | | |
| 9.3 | Download/open the article PDF | The final PDF opens | | |
| 9.4 | Search/filter the archive if available | Works | | |
| 9.5 | Check `/book-of-abstracts` | Behaves consistently with what the CMS holds | | |
| 9.6 | **Privacy:** while logged out, try the URL of a reviewer or identified file (e.g. `/files/1`, `/files/2`) | Login redirect or 403/404. **The file must never download** | | |

## 10. Notifications

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| 10.1 | As `author@`, open the bell / `/notifications` | One entry per earlier status change (submitted, returned, rejected, decision, published). Text is accurate | | |
| 10.2 | Click a notification | Opens the right manuscript | | |
| 10.3 | Mark as read (if available) | Unread count drops | | |
| 10.4 | As `reviewer@` | Assignment and publication notices exist | | |
| 10.5 | Check there are **no duplicates** for any single event | One notice per event per person | | |
| 10.6 | Pagination of notifications if there are many | Works | | |

## 11. Research admin and CMS (log in as `research_admin@`)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| 11.1 | Log in | Lands on the Users page | | |
| 11.2 | Users: search by name and email; filter by role | Results update correctly. All test users listed with roles | | |
| 11.3 | Open Content. Edit a CMS page (e.g. "About Us"): add a heading, a paragraph and a link, then save | Saved. Check the public page `/pages/about-us`: content shows with formatting | | |
| 11.4 | Put `<script>alert(1)</script>` and an `onclick` attribute into a page body, then save and view the public page | **No alert fires**; script/handler is stripped | | |
| 11.5 | Create a new page; then delete it | Appears then disappears; the public URL becomes 404 | | |
| 11.6 | Create, edit and delete a **news** item | Works; news appears on the home page | | |
| 11.7 | Create, edit and delete a **research activity** | Works; appears under Research Activities | | |
| 11.8 | Add a Volume and Issue from the admin side; edit an issue | Works; duplicates rejected | | |
| 11.9 | Activity log | Lists the actions from this run (logins, submissions, decisions, edits) with user and time | | |
| 11.10 | Fill every CMS page used by the top menu with a sentence | Public menu pages no longer show the "no content" notice | | |

## 12. Role switching and multi-role (log in as `multirole@`)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| 12.1 | Log in | A role (Author or Reviewer) is active; the switcher lists both | | |
| 12.2 | Switch to the other role | Dashboard and menu change; you see only that role's items | | |
| 12.3 | While acting as Author, open a Reviewer URL (`/reviewer`) | Works only for the active role, or is refused clearly. It must not show reviewer data to the wrong role | | |
| 12.4 | Log out and back in | Role resets sensibly | | |

## 13. Access control and privacy (negative tests)

Do these with the accounts named. **Every row should be refused** (login page, 403 or 404). **Any success is a high-severity fail.**

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| 13.1 | As `author2@`, open `UAT Article 1`'s author page (`/author/manuscripts/<id>`) | Refused | | |
| 13.2 | As `author@`, open `/eic` and `/admin/users` | Refused | | |
| 13.3 | As `reviewer2@`, open an assignment that belongs to `reviewer@` | Refused | | |
| 13.4 | As `reviewer@`, open `/eic/manuscripts/<id>` | Refused | | |
| 13.5 | As `reviewer@`, open `/files/<id>` for the **identified** file (try ids 1, 2, 3…) | Refused. Only the anonymized file is reachable | | |
| 13.6 | As `author2@`, open `/files/<id>` of author's files | Refused | | |
| 13.7 | As `language_editor@`, open `/eic` and `/admin/users` | Refused | | |
| 13.8 | As `eic@`, open `/admin/users` | Behaviour matches the spec (admin only). Note what happens | | |
| 13.9 | Change the id in the URL to one that does not exist | 404, not a server error | | |
| 13.10 | After logout, press the browser Back button on a private page | Page does not reload private data; login is required | | |
| 13.11 | As `reviewer@`, view page source/network responses on the review page | No author names or identified file path anywhere | | |
| 13.12 | Open `https://ord-dev.iacademy.edu.ph/.env`, `/storage/`, `/vendor/` | 403/404, never content | | |
| 13.13 | Open the site with `http://` | Redirects to `https://` | | |
| 13.14 | Look at the login page's certificate (padlock) | Valid, no warnings | | |

## 14. Project-track roles (not built yet)

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| 14.1 | Log in as `pi@`, `evaluator_technical@`, `evaluator_ethics@`, `director@` in turn | Login succeeds. Landing on the dashboard gives a **403 "forbidden" page**. Record the exact page you see. It must not crash or show another role's data | | |
| 14.2 | From each, try `/author`, `/eic`, `/reviewer`, `/admin/users` | Refused | | |

If a friendlier message than a bare 403 is wanted for these roles, log it as an **enhancement**, not a defect.

## 15. Usability, accessibility, resilience

| ID | Steps | Expected | Result | Notes |
|---|---|---|---|---|
| 15.1 | Use only the keyboard (Tab/Enter/Space) to log in and submit a manuscript | Everything is reachable; focus ring visible; logical order | | |
| 15.2 | Check the author dashboard and EIC queue at 1366×768 and at 1920×1080 | No overlap or cut-off content | | |
| 15.3 | Trigger validation errors on a form and read them | Errors are in plain English, next to the field | | |
| 15.4 | Click submit twice quickly on a form | No duplicate record created | | |
| 15.5 | Refresh the page mid-way through a form | Draft data is either kept or a sensible warning is shown | | |
| 15.6 | Browsers: repeat 2.2, 3.8 and 5.9 in Chrome, Edge and Firefox | Same result | | |
| 15.7 | Session expiry: stay logged in idle for the session lifetime (120 min) or ask developer to expire it | Next action goes to login with no data loss on safe pages | | |
| 15.8 | Page load time | Pages load in under about 3 seconds on office Wi-Fi | | |

---

## Sign-off

| Section | Pass | Fail | Blocked | N/A |
|---|---|---|---|---|
| 1 Public | | | | |
| 2 Auth | | | | |
| 3 Submit | | | | |
| 4 Desk review | | | | |
| 5 Reviewers | | | | |
| 6 Decision/revision | | | | |
| 7 Copyediting | | | | |
| 8 Publication | | | | |
| 9 Public after publish | | | | |
| 10 Notifications | | | | |
| 11 Admin/CMS | | | | |
| 12 Role switching | | | | |
| 13 Access control | | | | |
| 14 Project roles | | | | |
| 15 Usability | | | | |

**Release recommendation:** ☐ Accept  ☐ Accept with known issues  ☐ Reject
Any failure in section 13 (access control / privacy) blocks release.

Tester signature: ______________  Date: ______________
