---
status: testing
phase: 03-publication
source: [03-VERIFICATION.md]
started: 2026-12-19
updated: 2026-12-19
---

## Current Test

number: 1
name: Keyboard Tab pass on the 3.5 publish screen and the copyeditor upload page
expected: |
  Every control reachable and operable by keyboard with a visible focus ring; form submits with Enter
awaiting: user response

## Tests

### 1. Keyboard Tab pass on the 3.5 publish screen (/eic/copyediting/{id}) and the copyeditor upload page
expected: Every control reachable and operable by keyboard with a visible focus ring; form submits with Enter
result: [pending]

### 2. Real mail delivery of the neutral thank-you notice on publish
expected: Authors and reviewers who completed a review receive the email; no names or comment text
result: [pending]

### 3. Live Apache webroot probe (set WEBROOT_PROBE_BASE and run the one skipped test)
expected: Stored private files and published_pdf originals are not served directly by Apache
result: [pending]

## Summary

total: 3
passed: 0
issues: 0
pending: 3
skipped: 0
blocked: 0

## Gaps
