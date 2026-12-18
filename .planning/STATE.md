---
gsd_state_version: "1.0"
current_phase: 3
current_phase_name: Publication
status: executing
last_updated: "2026-12-18T23:22:20.322Z"
state_head: 90ad4825d8b25c5350100482b7fcbff591c606ce
progress:
  total_phases: 6
  completed_phases: 0
  total_plans: 15
  completed_plans: 9
  percent: 0
---

# Project State

## Project Reference

See: .planning/PROJECT.md (updated 2026-12-18)

**Core value:** Blind review and file access are enforced server-side, and every status change is logged and notifies the next actor.
**Current focus:** Phase 3 — Publication

## Current Position

Phase: 3 (Publication) — EXECUTING
Status: Executing Phase 3
Next: Phase 3, Publication.

## Decisions

- Inertia + Vue, shared EIC queue, iACADEMY users must use SSO (see PROJECT.md Key Decisions)
- Security and QA agent owns browser walks; UI/UX only fixes logged rows
- Waivers (WALK-ROWS.md): call-for-proposals card, decision letter card, combined admin users+activity screen, Profile link, reviewer invitation card, Request extension, Last saved. Admin Add user tracked as ADM-01 (Phase 6)
- Root .htaccess routes all requests into public/; README documents docroot

## Blockers

- None. Unverified: .env exposure (user check), real Tab key traversal (user check), live SSO providers.
