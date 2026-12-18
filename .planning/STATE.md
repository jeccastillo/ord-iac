# Project State

## Project Reference

See: .planning/PROJECT.md (updated 2026-12-18)

**Core value:** Blind review and file access are enforced server-side, and every status change is logged and notifies the next actor.
**Current focus:** Phase 2 automated gates passed; waiting on two manual user checks before closing

## Current Position

Phase: 2 of 6 (Browser verification and polish)
Status: Automated work complete (51/51 walk rows clean on run r4, 105 tests, build green). Open: user manual keyboard Tab pass (S-04, S-06 panels 1-3) and user check of http://localhost/ord-portal/.env (expect 404).
Next: Phase 3, Publication.

## Decisions

- Inertia + Vue, shared EIC queue, iACADEMY users must use SSO (see PROJECT.md Key Decisions)
- Security and QA agent owns browser walks; UI/UX only fixes logged rows
- Waivers (WALK-ROWS.md): call-for-proposals card, decision letter card, combined admin users+activity screen, Profile link, reviewer invitation card, Request extension, Last saved. Admin Add user tracked as ADM-01 (Phase 6)
- Root .htaccess routes all requests into public/; README documents docroot

## Blockers

- None. Unverified: .env exposure (user check), real Tab key traversal (user check), live SSO providers.
