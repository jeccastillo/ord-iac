---
phase: 03-publication
plan: 03
subsystem: testing
tags: [security, phpunit, copyediting, publication, cms, xss]
requires:
  - phase: 03-publication
    provides: copyediting/publish routes (03-01), CMS and Book of Abstracts (03-02)
provides:
  - PublicationSecurityTest (10 adversarial tests through real routes)
  - CmsSecurityTest (11 adversarial tests, one intentionally red)
affects: [03-04, 03-05]
requirements-completed: [ART-07, ART-08, ART-09]
key-files:
  created: [tests/Feature/Security/PublicationSecurityTest.php, tests/Feature/Security/CmsSecurityTest.php, evidence/red/cms-security-title-red.txt]
  modified: []
status: complete
commits: 2
plan_head_before: 9bb5c12c131f0f786d7e3b29a4bb6a94bfe105f6
plan_head_after: c823b2fc3fd0892b6e225e5261cf22132067b324
actuals:
  tasks: 2
  commits: 2
completed: 2026-12-19
---

# Phase 3 Plan 03: Publication and CMS security tests Summary

Independent adversarial tests for copyediting, publication, the staff CMS and the Book of Abstracts; all pass except one that exposes a real finding (CMS titles stored with raw markup).

## Tasks
- Task 1 (d59a420): `PublicationSecurityTest`, 10 tests / 652 assertions, all green. Covers assignment (EIC only, accepted only, editor role only, replay gives 422/validation error and no second history row), editor IDOR on queue, show, upload, language-done and file ids, role matrix plus forged `active_role` on all 11 new routes, checklist ownership and state machine, publish content checks (PNG/HTML/PHP renamed .pdf, double extensions, empty, oversize, bad issue/pages/date), irreversibility through every status route, future-dated embargo on archive/article/pdf/Book of Abstracts/related, neutral single notices, activity log per new mutating route (route list enumerated, test fails if a new route appears), mass assignment.
- Task 2 (c823b2f): `CmsSecurityTest`, 11 tests. Role matrix over all 16 CMS routes, 30-payload XSS corpus through create and update for pages, news and activities with a structural DOM check of the stored value and the public `/pages/{slug}` props, size/slug/link validation, the nine navigation slugs cannot be deleted or renamed, activity/page route crossover blocked, mass assignment, volume/issue validation, logging without raw bodies, Book of Abstracts exposure.

## Verification
- `php artisan test --filter=PublicationSecurity`: green.
- `php artisan test --filter=CmsSecurity`: 10 green, 1 red (finding below).
- Full `php artisan test`: 1 failed (`CmsSecurityTest > titles excerpts and slugs cannot carry markup`), everything else passes (4636 assertions). Output in `evidence/red/cms-security-title-red.txt`.
- Mutation check (throwaway copy under the OS temp dir, `.git` excluded, deleted afterwards): `HtmlSanitizer::clean()` changed to return its input. Result: `hostile html is sanitized...` and `legitimate markup survives and poisoned legacy rows...` failed as intended, so the tests do detect a broken sanitizer. The copy was removed.

## Findings (not fixed, tests only)
1. **CMS titles are stored with raw markup (low, defense in depth).** `CmsAdminController` sanitizes `body` and strips tags from news `excerpt`, but page, news and activity `title` are stored verbatim (`<script>alert(1)</script>` is persisted and returned in Home props). React escapes text so it is not exploitable today, but any future `dangerouslySetInnerHTML`, email template or non-React consumer of titles would be. Owner: Developer. Fix: `strip_tags` titles in `CmsContentRequest::prepareForValidation` or `newsData`/controller. Test `test_titles_excerpts_and_slugs_cannot_carry_markup` stays red until fixed.

No vulnerability was found in copyediting, publication, editor IDOR, notifications, mass assignment, embargo or Book of Abstracts exposure.

## Deviations from Plan
- No red-first run for the publication tests: the app code already existed (tests written against landed 03-01/03-02), so a "failing first" capture is not meaningful; the only red output is the finding above.
- [Rule 3] Worktree lacked `.env`/APP_KEY: tests ran with a throwaway `APP_KEY` env var (dotenv never read); `vendor/` copied from the primary checkout.
- Task 3-style checkpoint in the plan text does not apply to this plan (tasks 1 and 2 only).
- `commits` counts the two test commits; the SUMMARY commit follows and is not counted.

## Known Stubs
None.

## Threat Flags
None beyond the finding above.

## Self-Check: PASSED
