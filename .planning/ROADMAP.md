# Roadmap: ORD Research Portal

## Phases

- [x] **Phase 1: Foundation, public site and article review** — built and tested (74 tests)
- [~] **Phase 2: Browser verification and polish** — real-browser pass over Phase 1 screens
- [ ] **Phase 3: Publication** — copyediting, volumes/issues, archive and article pages
- [ ] **Phase 4: Project track** — calls, proposals, admin review, parallel panels, Director decision + PDF
- [ ] **Phase 5: Post-award** — milestones, tranches, funding reports
- [ ] **Phase 6: Metrics and notifications** — metrics dashboards, reminders, editable email templates

## Phase Details

### Phase 1: Foundation, public site and article review
**Goal:** A working login, role model, file store, notifications, activity log, CMS and the article track through decision and revision.
**Requirements:** FND-01..06, ART-01..06
**Success Criteria:**
1. Reviewers can never reach author identity or the identified file
2. Every status change is logged and notifies the next actor
3. Author can submit, receive a decision and upload a revision

### Phase 2: Browser verification and polish
**Goal:** Every Phase 1 screen works in a real browser and matches its mockup.
**Requirements:** XCT-03
**UI hint**: yes
**Success Criteria:**
1. All forms submit end to end with the seeded users
2. No console errors; fonts and shapes render correctly
3. The submit form is a 3-step wizard as in the mockup, including Save draft and Article type
4. Private files are confirmed not directly served by Apache (.env checked by hand by the user)
**Plans:** 10 plans

Plans:
- [ ] 02-01-PLAN.md — Start Apache, root .htaccess guard with positive control, docroot docs, live WebRootExposureTest (wave 1)
- [ ] 02-02-PLAN.md — Developer: draft save/resume routes, article_type, tests, contract addendum + Architect approval checkpoint (wave 1)
- [ ] 02-03-PLAN.md — UI/UX: self-hosted fonts, four comment visibilities on EIC desk (wave 1)
- [ ] 02-04-PLAN.md — UI/UX: 3-step wizard with Save draft and Article type, dashboard Resume (wave 2)
- [ ] 02-05-PLAN.md — Walk setup (Developer) and article-track walk S-04..S-11, F-01..F-15 (wave 3)
- [ ] 02-06-PLAN.md — Remaining walk rows and CommentFlowVisibilityTest as T-01 (wave 4)
- [ ] 02-07-PLAN.md — Developer fixes, max 8 rows, failing-first tests (wave 5)
- [ ] 02-08-PLAN.md — UI/UX fixes, max 8 rows (wave 5)
- [ ] 02-09-PLAN.md — Reseed (run r2), T-01 re-run, re-walk article track after the last fix (wave 6)
- [ ] 02-10-PLAN.md — Re-walk remaining rows, final clean/db/build/test gates, human spot-check (wave 7)

### Phase 3: Publication
**Goal:** Accepted manuscripts are copyedited, assigned to an issue and published to the public archive.
**Requirements:** ART-07, ART-08, ART-09
**UI hint**: yes
**Success Criteria:**
1. Language editor can copyedit and return a manuscript
2. EIC can publish into a volume/issue and notices go out
3. Published articles and the Book of Abstracts appear publicly
**Plans:** 5/5 plans executed

Plans:
- [x] 03-01-PLAN.md — Copyediting and publication backend, Architect checkpoint (Developer, wave 1)
- [x] 03-02-PLAN.md — Staff CMS admin, Book of Abstracts backend, Architect checkpoint (Developer, wave 2)
- [x] 03-03-PLAN.md — Security tests for copyediting, publication and CMS (Security and QA, wave 2)
- [x] 03-04-PLAN.md — Screens: 3.5 publish, copyeditor pages, content admin, Book of Abstracts (UI/UX, wave 3)
- [x] 03-05-PLAN.md — Browser walk of 23 rows and final gates (Security and QA, wave 4)

### Phase 4: Project track
**Goal:** PIs apply to calls and get a Director decision with an auto-generated PDF letter.
**Requirements:** PRJ-01..05
**UI hint**: yes
**Success Criteria:**
1. Evaluators see only the blinded proposal
2. Technical and ethics panels run in parallel
3. Decision letter PDF is generated

### Phase 5: Post-award
**Goal:** Approved projects track milestones and tranches.
**Requirements:** PRJ-06, PRJ-07
**Success Criteria:**
1. PI logs milestones and budget change requests
2. Admin releases tranches and exports funding reports

### Phase 6: Metrics and notifications
**Goal:** Metrics, reminders and editable emails.
**Requirements:** XCT-01, XCT-02
**Success Criteria:**
1. Metrics match review_assignments data
2. Overdue reviews send reminders
3. Staff edit email templates without a developer
