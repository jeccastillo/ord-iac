# UI/UX fix notes (plan 02-08)

| ID | cause | files |
|---|---|---|
| S-01 | hero card was a static link card; now renders the current-issue cover card (Vol/Issue/year, article count with singular/plural) from `latestArticles[].issue`; subject chips, news and call-for-proposals data are not in the props (Developer, see requests) | resources/js/Pages/Public/Home.vue |
| S-02 | "1 articles" had no singular; added "Current issue" badge on the newest issue and moved the count above the title; PDF chips, Subject area filter and Past issues compact cards need props (Developer) | resources/js/Pages/Public/Archive.vue |
| S-03 | breadcrumb now shows Vol/Issue/year, Pages shown in the metadata row, "In this issue" sidebar card added from `article.issue`; type/subject chips, Received/Accepted, Related articles, affiliations need props (Developer) | resources/js/Pages/Public/Article.vue |
| S-04 | login page had no header/nav landmark (and its header sat inside an aside); new AuthHeader (header + nav) used in a non-aside left panel | resources/js/Components/AuthHeader.vue, resources/js/Pages/Auth/Login.vue |
| S-05 | stat labels now "Active submissions / In peer review / Published / Drafts"; added the "No action needed from you" / "Action needed" strip with View details; "Updated" date on the featured card; manuscript ID line needs `manuscripts[].reference` (Developer) | resources/js/Pages/Author/Dashboard.vue |
| S-06 | keywords input had `outline-none` (no focus ring) so it now gets the global ring; file inputs are `tabindex=-1` so keyboard focus lands on the visible Browse button instead of an invisible control; added the corresponding-author card from `auth.user` | resources/js/Components/ManuscriptFields.vue, resources/js/Components/FileDrop.vue |
| S-07 | restructured to the mockup: revisions-required banner, tracker, left decision/abstract/comments, right upload-revision and history, "Decision: ..." header with Back to dashboard; reviewer comment tabs, deadline and decision letter need props (Developer) | resources/js/Pages/Author/Manuscript.vue |
| S-08 | added article-type and subject chips, Manuscript ID / Received / Keywords block, "Received n days ago" badge, assigned-reviewers list (`assignments[]`) with status/due date, "n of n reviews in" badge (`reviewSummary`); comment visibility stays a select because F-10 asserts a select | resources/js/Pages/Eic/Desk.vue |

## Fixed beyond the first 8 rows (shared causes or user-priority items; log rows stay failed until 02-09)
| ID | cause | files |
|---|---|---|
| S-10 | "Recommendation" `<legend>` rendered over the card border; replaced fieldset/legend with a radiogroup section + heading | resources/js/Pages/Reviewer/Review.vue |
| F-12 | Review.vue now renders the new `comments` prop (Editor comments, via CommentThread) | resources/js/Pages/Reviewer/Review.vue |
| S-11 | per-reviewer score table (originality/method/clarity/literature/average/recommends) from `reviews[].scores`; button now "Release decision"; revision deadline field needs a backend field (Developer) | resources/js/Pages/Eic/Desk.vue |
| S-14, S-15, S-16, S-17 | same landmark defect as S-04: AuthHeader added above `<main>` on Register, ForgotPassword, ResetPassword, VerifyEmail | resources/js/Components/AuthHeader.vue, resources/js/Pages/Auth/*.vue |
| F-29 | Users page had no role filter: added All/Authors/Reviewers/PIs/EIC/Admins group driving `?role=` (kept with `q`); pagination keeps filters via the backend's withQueryString | resources/js/Pages/Admin/Users.vue |

## Developer requests (exact props; UI/UX did not guess)
| Page | prop | shape |
|---|---|---|
| Public/Home, Public/Article | `article.subject_area`, `article.article_type_label` | string, string (chips) |
| Public/Home | `callForProposal` | `{title, deadline, budget_cap}` or null |
| Public/Archive | `issues[].articles[].pdf_url`; `subjectAreas[]`; `filters.subject_area` | string or null; string[]; string |
| Public/Article | `article.received_at`, `article.accepted_at`; `related[]`; `authors[]` as objects | ISO strings; `[{id,title}]`; `[{name,affiliation}]` |
| Author/Dashboard | `manuscripts[].reference`, `manuscripts[].submitted_at` | e.g. `ORD-ART-2026-014`; ISO |
| Author/Manuscript | `manuscript.reviewComments[]`; `decision.revision_due_at`; `decisionLetter` | `[{id, reviewer_label, recommendation, comments_to_authors, submitted_at}]` (anonymised, author-safe); ISO date; `{url, sent_at, sent_by}` or null |
| Eic/Desk | `/decide` accepts `revision_deadline` | date, stored with the decision |
| Admin/Users | `recentActivities[]` for a combined Users + activity screen; a Staff role filter | `[{id, user_name, description, created_at}]` (10 newest); a `staff` filter value |

## Fix round after the r2 re-walk (reactive props, readable timestamps)
| ID | cause | files |
|---|---|---|
| F-08 | Eic/Desk.vue copied `props.manuscript` once (`const m = props.manuscript`), so after the desk-decision POST the redirect updated the Inertia props but the page kept showing the first values (status badge stayed "Submitted" 10 s later). Now `m` and `base` are `computed()` over the props. | resources/js/Pages/Eic/Desk.vue |
| F-13 | same stale copy on the desk after "Release decision" (badge stayed "Under review"); fixed by the same computed props | resources/js/Pages/Eic/Desk.vue |
| F-15 | Author/Manuscript.vue had the same one-time copy, so the badge and the `canRevise` form did not follow the revision POST (badge stayed "Major revisions"). `m` is now a computed over `props.manuscript`. | resources/js/Pages/Author/Manuscript.vue |
| S-08 | comment timestamps printed the raw ISO string; new `fmtDateTime` (e.g. "Dec 18, 2026, 5:35 PM") used in CommentThread (desk, reviewer and author pages), Notifications, status history and the decision/feedback dates on Author/Manuscript | resources/js/utils/format.js, resources/js/Components/CommentThread.vue, resources/js/Pages/Portal/Notifications.vue, resources/js/Pages/Author/Manuscript.vue |

Failing-first (old behaviour, captured in the r2 re-walk before the fix): `evidence/red-uiux/{F-08,F-13,F-15,S-08}-before.png`, `-console-before.txt` and `-row-before.json`. F-08 row: "status is Submitted 10 s after the decision" although the server had moved on; S-08 row: raw ISO timestamps. After the fix, a throwaway-manuscript Chrome smoke showed the desk badge change to "Awaiting reviewers" in 459 ms and to "Under review" (assignment), "Major revisions" (Release decision) and the author badge to "Revision submitted" in 454 ms, each with a page marker proving no reload, and no raw ISO timestamps on the author page or notifications.

Audit of every other page for one-time prop copies (`const x = props.y` read in the template): StageTracker, Dashboard (computed), Queue, Reviewer/Dashboard, Reviewer/Review (`prev` only seeds the local form; `locked` is computed from props), Author/Submit (`d` only seeds the local wizard form; draft id is watched), Admin/Users and Activity, Notifications (functions that read props on each render), Article, Archive (`years()` reads props each call; `f` is local search state) were already reactive or are local form state. Public/Home `issue` was computed once and is now a computed.

## r3 mockup fixes (QA-routed rows; Architect waivers respected)
| ID | cause | files |
|---|---|---|
| S-05 | before: sidebar links were text only; after: decorative icons (home, plus, bell) on the existing nav items, same for desk queue (inbox), Users, Activity log and the reviewer Dashboard; no Profile link, no separate My submissions link (waived) | resources/js/Components/NavIcon.vue, resources/js/Layouts/PortalLayout.vue |
| S-07 | before: reviewer feedback and editor comments were stacked cards; after: one "Feedback" card with accessible tabs (tablist/tab/tabpanel, roving tabindex, Left/Right/Home/End): "Reviewer 1", "Reviewer 2", ..., "Editor's comments" | resources/js/Components/Tabs.vue, resources/js/Pages/Author/Manuscript.vue |
| S-11 | before: per-review comments were stacked cards under the score table; after: tabs "Comments for authors" and "Confidential to you" (same Tabs component); the comment thread and composer stay a separate section; EIC decision stays embedded (waived) | resources/js/Pages/Eic/Desk.vue, resources/js/Components/Tabs.vue |
| S-08 | before: comment visibility was a `<select id="comment-vis">`; after: a segmented radiogroup `div#comment-vis[role=radiogroup]` with four `input[type=radio][name=visibility]` in order everyone, reviewers, confidential, staff, each with `aria-label` exactly the value; POST field name and values unchanged | resources/js/Components/CommentThread.vue |
| S-09 | before: only assigned and completed cards; after: "Total manuscripts assigned", "Reviews completed" and "Active assignments" (= assigned - completed, derived from the props); Average turnaround renders only when `metrics.average_turnaround_days` exists. Invitation card waived | resources/js/Pages/Reviewer/Dashboard.vue |

Developer request (S-09): `Reviewer/Dashboard` `metrics.average_turnaround_days` (number or null, mean days from accepted_at to completed_at over completed assignments; the spec lists average turnaround).

Selector changes for QA's F-10 script: the select `#comment-vis` is gone. Use `#comment-vis[role=radiogroup]` and click `input[name=visibility][value=everyone|reviewers|confidential|staff]` (accessible names exactly those four words; DOM order = the required order; assert `[...document.querySelectorAll('#comment-vis input')].map(i => i.value)`). Textarea `#comment-body` and the "Post comment" button are unchanged. New roles: `[role=tablist]`, `[role=tab]` (aria-selected), `[role=tabpanel]` on Author/Manuscript (tab ids `fb-tab-r<id>` / `fb-tab-editor`) and Eic/Desk (`rv-tab-authors`, `rv-tab-confidential`).

## S-02 Past issues (archive)
| ID | cause | files |
|---|---|---|
| S-02 | before: every issue was a full-size card, no "Past issues" section; after: the newest issue (sorted by year, volume, number) stays the featured "Current issue" card, older issues sit under an h2 "Past issues" as compact cards (cover swatch, Vol./Issue, year, article count) built on native `<details>/<summary>` that expand to the article list with title links, authors, pages and PDF chips. Filters (q, year, subject_area) are untouched and still apply server-side to all issues; with a filter only the issues that match are shown. | resources/js/Pages/Public/Archive.vue |
