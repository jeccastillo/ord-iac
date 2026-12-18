# Requirements: ORD Research Portal

**Defined:** 2026-12-18
**Core Value:** Blind review and file access are enforced server-side, and every status change is logged and notifies the next actor.

## v1 Requirements

### Foundation (done in Phase 1)

- [x] **FND-01**: User can sign in with iACADEMY Google/Microsoft SSO or email/password, with a backup email
- [x] **FND-02**: User can hold several roles and switch between them
- [x] **FND-03**: Files are versioned, private, and served only through authorized routes
- [x] **FND-04**: Every status change writes status history and notifies the next actor
- [x] **FND-05**: Every user action is written to the activity log
- [x] **FND-06**: ORD staff can edit CMS pages and news

### Article track

- [x] **ART-01**: Author can submit a manuscript with anonymized and identified files
- [x] **ART-02**: EIC can send to review, return for formatting, or desk-reject
- [x] **ART-03**: EIC can assign reviewers by expertise, with conflict checks
- [x] **ART-04**: Reviewer sees only the anonymized file and submits a 1-5 rubric, comments, recommendation
- [x] **ART-05**: EIC can decide Accept, Minor/Major revisions or Reject, and the author is notified
- [x] **ART-06**: Author can upload a revision with a Response to Reviewers matrix
- [ ] **ART-07**: Language editor can copyedit accepted manuscripts
- [ ] **ART-08**: EIC can assign a manuscript to a volume/issue and publish it, and authors and reviewers get a thank-you notice
- [ ] **ART-09**: Public archive and article pages show published work and the Book of Abstracts

### Project track

- [ ] **PRJ-01**: Research Office can open calls for proposals
- [ ] **PRJ-02**: PI can submit a proposal with budget, duration and full file, and keep a researcher profile (ORCID, COI declarations)
- [ ] **PRJ-03**: Admin can check eligibility, budget cap, documents and plagiarism score, and pass, return or mark ineligible
- [ ] **PRJ-04**: Technical and ethics panels review the blinded proposal in parallel, and ethics uploads a signed clearance
- [ ] **PRJ-05**: Director can issue Approved, Approved subject to revisions or Disapproved, with an auto-generated PDF letter
- [ ] **PRJ-06**: Approved PI can log milestones and request budget changes
- [ ] **PRJ-07**: Admin can release grant tranches and see funding reports

### Cross-cutting

- [ ] **XCT-01**: Reviewers/EIC see assigned, completed, average turnaround and active metrics; admin sees proposal counts and amounts
- [ ] **XCT-02**: Due and overdue review reminders, and editable email templates
- [ ] **ADM-01**: Research Office admin can create users and assign or remove roles from the Users page (mockup 5.2 "Add user"); seeded demo accounts are the only way to create users today
- [ ] **XCT-03**: The 12 Phase 1 mockup screens are verified in a real browser, with the submit form as 3 steps including the mockup's Save draft and Article type. Screens 3.5, 4.1-4.5 and 5.1 are verified in the phase that builds them (3, 4, 5)

## v2 Requirements

- **V2-01**: Author–reviewer discussion thread
- **V2-02**: Plagiarism-tool integration
- **V2-03**: ORCID sync
- **V2-04**: Mobile layouts for the portal

## Out of Scope

| Feature | Reason |
|---------|--------|
| Mobile portal layouts | First release is desktop-first |

## Traceability

| Requirement | Phase | Status |
|-------------|-------|--------|
| FND-01..06, ART-01..06 | Phase 1 | Complete |
| XCT-03 | Phase 2 | Pending |
| ART-07, ART-08, ART-09 | Phase 3 | Pending |
| PRJ-01..05 | Phase 4 | Pending |
| PRJ-06, PRJ-07 | Phase 5 | Pending |
| XCT-01, XCT-02, ADM-01 | Phase 6 | Pending |

**Coverage:**
- v1 requirements: 26 total
- Mapped to phases: 26
- Unmapped: 0 ✓

---
*Requirements defined: 2026-12-18*
*Last updated: 2026-12-18 after initial definition*
