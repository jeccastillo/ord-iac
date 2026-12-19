# ORD Research Portal — Architecture & Agent Contract

Source of truth: `docs/spec.txt` (requirements) and `docs/design/image*.png` (flowcharts + 19 UI screens, in doc order: image1-2 flowcharts, then screens 1.1 … 5.2).
Stack: Laravel 12 (PHP 8.2), Inertia 3 + Vue 3 (JS, `<script setup>`), Tailwind 4, SQLite in dev (MySQL-compatible migrations only), dompdf for PDF letters, Socialite for Google/Microsoft SSO.
Run PHP as `php -d error_reporting=0 artisan ...`. Composer: `php -d error_reporting=0 composer.phar ...`.

## Roles
Enum `App\Enums\Role` (string-backed, DB table `roles` seeded with slug): `author, eic, reviewer, language_editor, pi, research_admin, evaluator_technical, evaluator_ethics, director`. Many per user via `role_user`. Active role stored in session (`active_role`), switched via `POST /role/switch`. Shared Inertia props (HandleInertiaRequests): `auth.user {id,name,email}`, `auth.roles[]`, `auth.activeRole`, `unreadNotifications`, `flash`.

## Backend conventions (owner: Backend agent)
- Enums in `app/Enums` (`ManuscriptStatus`, `ProjectStatus`, `CommentVisibility`, `Role`, `SubmissionType`) with the exact status values from spec section 3.
- Services in `app/Services`: `StatusTransition` (validates allowed transitions, writes `status_history`, `activity_logs`, fires notifications — ALL status changes go through it), `FileStore` (versioned uploads on private disk, never public), `Notifier`.
- Authorization ONLY via Policies/Gates (`ManuscriptPolicy`, `FilePolicy`, `CommentPolicy`, ...). Controllers call `$this->authorize()`.
- Blind review is enforced server-side: reviewers/evaluators get only the `anonymized` file and never author fields in props. Files: `files.kind` ∈ `identified|anonymized|revision|response_matrix|proposal|clearance|...`; `identified` = EIC only. Download only through an authorized controller route that streams from private disk.
- Comments filtered by `visibility` (`everyone|reviewers|confidential|staff`) in a single query scope `Comment::visibleTo($user,$activeRole)`.
- Polymorphic submission link: `submission_type` + `submission_id` columns (morph map: `manuscript`, `project`).
- Form Requests for validation; uploads limited to docx/pdf with size cap; mime verified server-side.
- Rate-limit login; email verification for non-SSO signup; CSRF default.
- Factories + seeders: one demo user per role (password `password`, dev only) and sample data.
- Feature tests in `tests/Feature` (Pest not required; PHPUnit).

## Frontend conventions (owner: UI/UX agent)
- Pages in `resources/js/Pages/<Area>/<Name>.vue`; layouts `Layouts/PublicLayout.vue`, `Layouts/PortalLayout.vue` (sidebar with role switcher, notifications bell). Shared components in `resources/js/Components`.
- Tailwind 4 theme tokens in `resources/css/app.css` `@theme` — take colours/spacing from the screenshots. Fonts: Plus Jakarta Sans (UI), Source Serif 4 (article titles) — already linked in `resources/views/app.blade.php`.
- Use Inertia `<Link>`, `useForm`, `router`. Never trust client for authorization; hide UI by `auth.activeRole` only as UX.
- Accessibility: labels, focus states, semantic landmarks, contrast AA. Desktop-first; public pages responsive.
- Pages consume ONLY the props listed in the page contract below. If a prop is missing, fix the contract, don't invent endpoints.

## Page contract (route name → Inertia component → props)
Phase 1 (Foundation + public + Article track). Backend creates routes/controllers returning these; Frontend builds these pages.

| Route name | URL | Component | Props |
|---|---|---|---|
| home | GET / | Public/Home | `news[{id,title,excerpt,published_at}]`, `latestArticles[{id,title,authors,abstract,doi,published_at}]`, `activities[...]` |
| archive | GET /archive | Public/Archive | `issues[{id,volume,number,year,articles[{id,title,authors,pages}]}]`, `filters{q,year}` |
| article.show | GET /articles/{id} | Public/Article | `article{id,title,authors,abstract,keywords,doi,published_at,pdf_url}` |
| cms.page | GET /pages/{slug} | Public/Page | `page{title,slug,body}` |
| login | GET /login | Auth/Login | `status`, `ssoEnabled{google,microsoft}` |
| register | GET /register | Auth/Register | — |
| dashboard | GET /dashboard | redirects by active role | — |
| author.dashboard | GET /author | Author/Dashboard | `manuscripts[{id,title,status,updated_at,stage}]`, `stats` |
| author.manuscripts.create/store | /author/manuscripts/create | Author/Submit | `subjectAreas[]`; post multipart: title, abstract, keywords, subject_area, coauthors[], file_identified, file_anonymized |
| author.manuscripts.show | /author/manuscripts/{id} | Author/Manuscript | `manuscript{..., status, statusHistory[], decision?, comments[] (author-visible only)}`, `canRevise` |
| author.manuscripts.revise | POST | — | revision file + response_matrix file |
| eic.queue | GET /eic | Eic/Queue | `items[{id,title,status,submitted_at}]`, `metrics` |
| eic.manuscripts.show | /eic/manuscripts/{id} | Eic/Desk | full manuscript incl. identified file link, `reviewerSuggestions[{id,name,expertise,active,avg_turnaround}]`, `reviews[]`, `comments[]` |
| eic.manuscripts.deskDecision / assignReviewer / decide | POST | — | — |
| reviewer.dashboard | /reviewer | Reviewer/Dashboard | `assignments[{id,title,due_at,status}]`, `metrics` |
| reviewer.review.show/submit | /reviewer/assignments/{id} | Reviewer/Review | `assignment`, `manuscript{title,abstract,anonymized_file_url}` (NO author data), rubric fields: scores 1-5, comments_to_authors, comments_confidential, recommendation |
| copyedit.* , publish.* | Phase 2 | Editor/* | — |
| admin.users, admin.activity | /admin/users, /admin/activity | Admin/Users, Admin/Activity | paginated |
| notifications | /notifications | Portal/Notifications | paginated |

Phase 2 (Publication) and Phase 3 (Project track + PDF letter, milestones, tranches) extend this table; the Architect updates it before each phase starts.

## Review gates (Architect)
After each agent completes: Architect reviews diff against this contract, spec statuses, and security rules; QA/Security agent writes tests (blind-review leakage, file access, comment visibility, role escalation, IDOR, upload validation, mass assignment) and reports failures; failures go back to the owning agent.

## Contract addendum (Phase 1, agreed by Architect from the UI/UX report)
Backend MUST match these; they are what the built Vue pages call/read.
- `/` renders `Public/Home` (remove the `Welcome` route; the page was deleted).
- Auth: `POST /logout`, `POST /role/switch {role: slug}`, `POST /register {name,email,backup_email,password,password_confirmation}`, SSO `/auth/google/redirect`, `/auth/microsoft/redirect` (+ callbacks), `/forgot-password`. Shared props `auth.roles` and `auth.activeRole` are role slug strings.
- Author: `POST /author/manuscripts` (multipart: title, abstract, keywords[], subject_area, coauthors[{name,affiliation,email}], file_anonymized, file_identified); `POST /author/manuscripts/{id}/revise` (revision, response_matrix).
- EIC: `POST /eic/manuscripts/{id}/desk-decision {decision: send_to_review|return_for_formatting|desk_reject}`; `/assign-reviewer {reviewer_id}`; `/decide {decision: accept|minor_revisions|major_revisions|reject, comments}`; `/comments {body, visibility: everyone|reviewers|confidential|staff}`.
- Eic/Desk props add: `manuscript.files[{id,kind,name,size,url}]`, `manuscript.authors`, `manuscript.stage`; `reviews[]` entries include `reviewer_name`, `recommendation`.
- Reviewer: `POST /reviewer/assignments/{id}` (scores{originality,methodology,clarity,literature} 1-5, comments_to_authors, comments_confidential, recommendation); page prop `assignment.review` holds a saved draft. No author data ever.
- `stats` / `metrics` are flat `{key: value}` objects.
- Admin/Users, Admin/Activity, Portal/Notifications props: `users`, `activities`, `notifications` as Laravel paginators (`data`, `links`).
- `Public/Page.body` is rendered as raw HTML => backend MUST sanitize CMS HTML on save/output (XSS). QA will test this.
- Seed CMS pages with slugs: about-us, research-activities, article-submission, project-submission, vision-mission, our-team, research-playbook, journal-access, book-of-abstracts.

### UI integration additions
- Published articles include `issue{id,volume,number,year}` (or null) and `pages`; `pdf_url` points to `GET /articles/{id}/pdf` only for a published PDF. Only files of kind `published_pdf` are public.
- `Eic/Desk` adds `assignments[{id,reviewer_id,reviewer_name,status,due_at}]` and `reviewSummary{assigned,completed,pending}`. New assignments default to `REVIEW_DUE_DAYS` (21 days).
- Author-visible manuscript comments include `visibility` and `user{name}`. Author dashboard `stats` has `active`, `in_review`, `published`, `drafts`.
- Admin user rows include `affiliation`, `login` (last login time), and `status`; `filters` includes `q` and `role`.
- Notification rows include a human-readable `body` and a `url` when the current role is authorized for the related manuscript.

## Contract addendum (Phase 2: drafts and article type) (approved by Architect 2026-12-18)

- `POST /author/manuscripts/drafts` saves a draft; `POST /author/manuscripts/{manuscript}/draft` updates an owned draft. Both accept optional submission fields and private files and redirect to the create page with `?draft={id}`.
- `POST /author/manuscripts` accepts optional `draft_id` and requires `article_type`; ArticleType values are `original_research`, `review_article`, `short_communication`, and `case_study`. Drafts may omit `article_type`.
- `Author/Submit` receives `articleTypes[{value,label}]` and `draft` (null or `{id,title,abstract,keywords,subject_area,article_type,coauthors,files}`).
- `Author/Dashboard` manuscript rows include `resume_url` for drafts, otherwise null. `Eic/Desk` includes `manuscript.article_type`.

Reviewer/Review additionally receives `comments[{id,body,visibility,created_at,user{name}}]`, filtered through `Comment::visibleTo` for the assigned reviewer. The displayed name is `Editorial team` to avoid exposing author identity; Review.vue must render this prop (UI/UX owner).

## Phase 2 props (approved by Architect 2026-12-18)

- `Public/Article`: `article.subject_area`, `article.article_type_label`, `article.received_at`, `article.accepted_at`, `article.authors[{name,affiliation}]`, and `related[{id,title}]` (at most three other published articles in the same issue). Received date is submission time; accepted date comes from status history and may be null.
- `Public/Archive`: `issues[].articles[].pdf_url`, `subjectAreas[]`, and `filters.subject_area`; `subject_area` filters published articles.
- `Author/Dashboard`: `manuscripts[].reference` and `submitted_at`.
- `Author/Manuscript`: `manuscript.reviewComments[{id,reviewer_label,comments_to_authors,submitted_at}]` contains author-facing feedback from completed reviews after a decision only, labelled Reviewer 1, Reviewer 2, etc.; everyone-visible editorial comments remain in `manuscript.comments`; `manuscript.decision.revision_due_at` is a date or null.
- `POST /eic/manuscripts/{id}/decide` accepts optional `revision_deadline` (future date, minor/major revisions only), stored as `revision_due_at` on the decision.

- `Reviewer/Dashboard.metrics.average_turnaround_days` is the mean elapsed days from acceptance (or assignment creation when acceptance is absent) to completion for that reviewer, rounded to one decimal, or null when no completed assignments have valid dates. EIC reviewer suggestions use the same calculation.


## Phase 3 props (approved by Architect 2026-12-19)

All routes require `auth` + `verified`; role is the session `active_role`; checks go through policies. Status moves only through `StatusTransition`; every change writes `activity_logs` and `status_history`. Pages `Eic/CopyeditingQueue`, `Eic/Publish`, `Copyeditor/Queue`, `Copyeditor/Manuscript` are built in 03-04.

Schema: `manuscripts.language_editor_id` (nullable FK users), `manuscripts.publication_checklist` (json: `{item:{done_by,done_at}}`). `pages`, `published_at`, `issue_id` already existed.
Checklist keys: `language_editing` (assigned language editor only), `technical_formatting`, `layout_compliance` (EIC only). When all three are done, copyediting -> ready_for_publication automatically. Publishing is irreversible: no route leaves `published`.

| Method + URI | Role | Request fields | Result |
|---|---|---|---|
| GET `/eic/copyediting` | eic | none | `Eic/CopyeditingQueue` |
| GET `/eic/copyediting/{manuscript}` | eic | none | `Eic/Publish` (404 unless accepted, copyediting, ready_for_publication, published) |
| POST `/eic/copyediting/{manuscript}/assign` | eic | `language_editor_id` (user holding role language_editor; manuscript must be accepted) | accepted -> copyediting, sets `language_editor_id` |
| POST `/eic/copyediting/{manuscript}/checklist` | eic | `item` (technical_formatting\|layout_compliance), `done` (bool) | updates item; may move to ready_for_publication; 422 unless copyediting |
| POST `/eic/volumes` | eic | `number` (int, unique), `year` | creates volume |
| POST `/eic/issues` | eic | `volume_id`, `number` (unique per volume), `year` | creates issue |
| POST `/eic/copyediting/{manuscript}/publish` | eic | `issue_id` (exists), `pages` (string, max 50), `published_at` (Y-m-d), `final_pdf` (pdf, content-verified, max 20 MB, stored as kind `published_pdf`) | ready_for_publication -> published; sets `issue_id`, `pages`, `published_at`; 422 if not ready. A future `published_at` keeps it hidden publicly |
| GET `/copyeditor` | language_editor | none | `Copyeditor/Queue`, assigned manuscripts only |
| GET `/copyeditor/manuscripts/{manuscript}` | language_editor | none | `Copyeditor/Manuscript`; 403 unless assigned |
| POST `/copyeditor/manuscripts/{manuscript}/upload` | language_editor (assigned) | `file` (pdf\|docx, max 10 MB) | new `copyedited` version; 422 unless copyediting |
| POST `/copyeditor/manuscripts/{manuscript}/language-done` | language_editor (assigned) | none | sets `language_editing` |

Props:
- `Eic/CopyeditingQueue`: `items[{id,title,status,reference,accepted_at,language_editor_name|null}]`, `editors[{id,name}]`.
- `Eic/Publish`: `manuscript{id,title,status,reference,stage,files[{id,kind,name,version,uploader,created_at,url}],checklist[{key,label,done,done_by,done_at}],language_editor{id,name}|null,pages,authors[name],reviewers_count}`, `issues[{id,label}]`, `volumes[{id,number,year}]`, `canPublish`, `notice`.
- `Copyeditor/Queue`: `items[{id,title,status,reference,accepted_at}]`, `metrics{assigned,in_copyediting,ready}`.
- `Copyeditor/Manuscript`: `manuscript{id,title,status,reference}`, `files[...]` (kinds identified, response_matrix, revision, copyedited only), `checklist[...]`.

File access: the assigned language editor may view kinds `identified`, `response_matrix`, `revision`, `copyedited`; reviewer and author rules are unchanged.
Notices: on publish, the submitting author, co-authors with accounts and reviewers with a completed review each get one `Published` notification (database + mail). Payload is `{title:"Article published",status,manuscript_id,message,url}` with a fixed neutral message and the public article link; no names, titles or comments.
`/dashboard` sends `language_editor` to `/copyeditor`.

## Phase 3 props: CMS and Book of Abstracts, plan 03-02 (approved by Architect 2026-12-19)

Active role `research_admin` only (policy `User::viewAny`); every other role gets 403. All HTML bodies pass `HtmlSanitizer` on save, and pages are sanitized again on public output. Writes validate through `CmsContentRequest` and write `activity_logs` with ids only (never request bodies). Activities are `cms_pages` rows whose slug starts with `activity-` (as Home already reads them); regular pages cannot use that prefix. The nine seeded nav slugs cannot be deleted or renamed.

| Route | Notes |
|---|---|
| GET `/admin/content` | overview |
| GET `/admin/pages/{page?}`, POST `/admin/pages`, PUT/DELETE `/admin/pages/{page}` | `title`, `slug` (`a-z0-9-`, unique), `body` |
| GET `/admin/news/{news?}`, POST `/admin/news`, PUT/DELETE `/admin/news/{news}` | `title`, `excerpt` (plain text, max 500), `body`, `published_at` nullable |
| GET `/admin/activities/{page?}`, POST `/admin/activities`, PUT/DELETE `/admin/activities/{page}` | `title`, `body`; slug generated |
| POST `/admin/volumes` | `number` (unique), `year` |
| POST `/admin/issues`, PUT `/admin/issues/{issue}` | `volume_id` (create only), `number` (unique per volume), `year` |
| GET `/book-of-abstracts` (public) | route name `book-of-abstracts`; the CMS page `/pages/book-of-abstracts` stays as intro text, link both |

Props:
- `Admin/Content`: `pages[{id,title,slug,updated_at}]`, `news[{id,title,published_at}]`, `activities[{id,title,updated_at}]`, `issues[{id,label,number,year,articles_count}]`, `volumes[{id,number,year}]`.
- `Admin/PageEdit`: `page{id,title,slug,body,slug_locked}|null`. `Admin/ActivityEdit`: `activity{id,title,body}|null`. `Admin/NewsEdit`: `news{id,title,excerpt,body,published_at}|null`. `null` means the create form.
- `Public/BookOfAbstracts`: `issues[{id,volume,number,year,articles[{id,title,authors[{name,affiliation}],abstract,keywords}]}]`, newest issue first; only `status=published` with `published_at <= now` (same `Manuscript::publiclyPublished` scope as the archive).
Saves redirect to `admin.content` (volumes and issues use `back()`). Pages for these props are built in 03-04.
