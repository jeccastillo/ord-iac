# 02-08 Summary: UI/UX frontend fixes

All changes are in `resources/js` only (no PHP, no migrations, no reseed). `npm run build` passes; `check-walk.cjs fixes UI/UX runtime` and `fixes UI/UX` exit 0 (`8 UI/UX rows fixed; 8 rows over the cap of 8`); `fixes-uiux.stamp` written; full suite `92 passed, 1 skipped (820 assertions)`. Notes per row are in `evidence/fixes-uiux.md` and as "fixed:" text in the `02-BROWSER-LOG.md` expected cells. Log rows stay **failed** until the 02-09 re-walk.

## Capped rows (first 8 UI/UX failures): S-01, S-02, S-03, S-04, S-05, S-06, S-07, S-08
- **S-04 (and S-14..S-17):** new `AuthHeader` (header + nav landmarks) on Login, Register, Forgot, Reset and Verify pages; Login's left panel is no longer an `<aside>`.
- **S-06:** keywords input regained the focus ring (`outline-none` removed); file inputs are `tabindex=-1` so focus lands on the visible Browse button; corresponding-author card from `auth.user`.
- **S-01/S-02/S-03:** current-issue cover card on Home, singular/plural article count and "Current issue" badge on Archive, issue breadcrumb + Pages + "In this issue" card on Article, all from props that already exist (`article.issue`, `pages`).
- **S-05:** stat labels per mockup, "No action needed / Action needed" strip, updated date.
- **S-07:** page restructured to the mockup (banner, tracker, comments left, upload + history right, "Decision: ..." header).
- **S-08:** type/subject chips, ID/Received/Keywords block, "Received n days ago" badge, assigned reviewers (`assignments`), "n of n reviews in" (`reviewSummary`).

## Fixed beyond the cap (shared cause or your priorities)
S-10 (Recommendation legend overlap replaced by a radiogroup section), F-12 UI side (Review.vue renders the new `comments` prop once ARCHITECTURE.md line 86 listed it), S-11 (score table, "Release decision"), S-14..S-17 (landmarks), F-29 (role filter group on Users, `?role=` kept with `q`). **Over cap: needs gap-closure plan** for formal tracking: S-10, S-11, S-12, S-14, S-15, S-16, S-17, F-29 (all but S-12 are code-fixed already and only need the re-walk; S-12 needs backend data first).

## Verification done
A real-Chrome smoke pass (CDP, same method as the walk) over /login, /register, /forgot-password, /, /archive, /articles/15, /author, /author/manuscripts/create, /author/manuscripts/12, /eic/manuscripts/6 and 7, /reviewer/assignments/1, /admin/users and ?role=author: no console errors or warnings, no a11y findings (landmarks, labels, one h1, contrast), every control shows a focus ring when forced. Screenshot of the Review page confirmed the legend overlap is gone. This is a smoke check only, not walk evidence.

## Not fixed (needs a backend prop, Developer requests; exact shapes in `evidence/fixes-uiux.md`)
`article.subject_area` / `article_type_label`; `callForProposal{title,deadline,budget_cap}`; Archive `issues[].articles[].pdf_url`, `subjectAreas[]`, `filters.subject_area`; Article `received_at`, `accepted_at`, `related[{id,title}]`, `authors[{name,affiliation}]`; Author/Dashboard `manuscripts[].reference`, `submitted_at`; Author/Manuscript `manuscript.reviewComments[{id,reviewer_label,recommendation,comments_to_authors,submitted_at}]`, `decision.revision_due_at`, `decisionLetter{url,sent_at,sent_by}`; `/decide` accepting `revision_deadline`; Admin/Users `recentActivities[]` (combined users + activity screen, S-12) and a Staff filter value.

## Deviations / caveats
- The log has one row per ID, so Developer requests are recorded as a table (above and in fixes-uiux.md) and as "needs Developer ..." text inside the affected rows, not as new rows.
- The comment visibility control on the EIC desk stays a select (mockup shows a segmented control) because F-10 asserts a select with four options.
- Home/Archive/Article still lack mockup details that need the props above (subject chips, PDF chips, Related articles, call/news data), so S-01..S-03 will likely still fail the re-walk until the Developer adds them.
- The "Release decision" rename and the moved Resume/Decision buttons change selectors my walk scripts use; I will adapt them for 02-09.
- Chrome and temp profiles from the smoke pass were killed and deleted.
