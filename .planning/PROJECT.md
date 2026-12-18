# ORD Research Portal

## What This Is

One website for iACADEMY's Office of Research & Development (ORD): a public site plus a logged-in portal with two tracks. The article track runs journal submission through double-blind peer review, decision, revision, copyediting and publication. The project track runs research proposals through eligibility, parallel technical and ethics review, funding decision, milestones and grant tranches. Source of truth: `docs/spec.txt` and the mockups in `docs/design/`.

## Core Value

Blind review and file access are enforced server-side: reviewers and evaluators never see author identity, and every status change is logged and notifies whoever acts next.

## Requirements

### Validated

- ✓ Foundation: accounts, many roles per user with role switcher, versioned private files, notifications, activity log, CMS pages — Phase 1
- ✓ Public site: home, archive, article page, CMS pages — Phase 1
- ✓ Article track to decision and revision: submission, desk review, reviewer assignment and rubric, EIC decision, author revision — Phase 1
- ✓ Google/Microsoft SSO limited to the iACADEMY domain, email/password for external users — Phase 1
- ✓ Admin users and activity log pages — Phase 1

### Active

- [ ] Publication: copyediting, volumes/issues, archive publishing, Book of Abstracts, article pages
- [ ] Project track: calls, proposals, admin assessment, parallel technical and ethics panels, Director decision with PDF letter
- [ ] Post-award: milestones, tranches, funding reports
- [ ] Reviewer/EIC and admin metrics
- [ ] Editable email templates, due and overdue review reminders
- [ ] Browser-verified UI against all 19 mockups (submit wizard as 3 steps)

### Out of Scope

- Author–reviewer discussion thread, plagiarism-tool integration, ORCID sync — optional later per spec
- Mobile layouts for the portal — first release is desktop-first (public pages stay responsive)

## Context

Laravel 12, PHP 8.2, Inertia 3 + Vue 3, Tailwind 4, SQLite in dev (MySQL-compatible migrations), dompdf, Socialite. Built by Paseo agents (Developer, UI/UX, Security and QA) with the Architect reviewing. Phase 1 passes 74 tests. Architecture and page contract: `docs/ARCHITECTURE.md`. Demo users: `<role>@example.test`, password `password` (local only).

## Constraints

- **Security**: comment visibility and file access checked on the server; audit log of every action; HTTPS in production — from the spec
- **Tech stack**: Laravel + Vue (Inertia) — user decision
- **Compatibility**: migrations must run on MySQL as well as SQLite

## Key Decisions

| Decision | Rationale | Outcome |
|----------|-----------|---------|
| Inertia + Vue instead of a separate SPA | Least code, server-side auth stays simple | — Pending |
| Shared EIC queue, no per-item ownership | Spec has one EIC role acting on all items | — Pending |
| iACADEMY-domain users must use SSO, not password registration | Prevents SSO account pre-hijacking | ✓ Good |
| CMS HTML sanitized with a tag allowlist | Page body renders as raw HTML | ✓ Good |

## Evolution

This document evolves at phase transitions and milestone boundaries.

**After each phase transition** (via `/gsd-transition`):
1. Requirements invalidated? → Move to Out of Scope with reason
2. Requirements validated? → Move to Validated with phase reference
3. New requirements emerged? → Add to Active
4. Decisions to log? → Add to Key Decisions
5. "What This Is" still accurate? → Update if drifted

**After each milestone** (via `/gsd-complete-milestone`):
1. Full review of all sections
2. Core Value check — still the right priority?
3. Audit Out of Scope — reasons still valid?
4. Update Context with current state

---
*Last updated: 2026-12-18 after initialization (Phase 1 already built)*
