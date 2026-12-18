# Phase 02 Plan 02 — Developer summary

Status: Tasks 1 and 2 implemented; Task 3 is pending Architect approval. The contract heading remains marked pending.

## Implementation

- Added ArticleType, nullable draft fields and article_type migration, draft save/update routes, owner-only draft policy, private versioned files, draft audit records, resume props, and same-record submission through StatusTransition.
- Added the pending Phase 2 contract addendum; EIC queue excludes drafts and desk props include article_type.
- Ran `php -d error_reporting=0 artisan migrate --force` successfully.
- Removed only `storage/logs/apache-phase2-error.log` and `storage/logs/apache-phase2-output.log` from the earlier Apache attempt. Apache was not started or reconfigured.

## Verification

- Red-first output: `evidence/red/02-02-draft.txt` — 3 tests failed before implementation.
- `php -d error_reporting=0 vendor/bin/phpunit --filter ManuscriptDraftTest` — 3 passed, 69 assertions.
- Contract contains ArticleType and StoreManuscriptRequest contains article_type.
- `php -d error_reporting=0 artisan test` — 74 passed, 3 failed, 556 assertions. The failures are in Security-owned tests: ExpandedSecurityTest traversal submission fixture omits required article_type; RouteAuditTest route inventory does not include the new draft POST routes; RouteAuditTest manuscript submission fixture omits article_type. These tests were not edited.

## Deviations and risks

- The migration also makes title, abstract, keywords, and subject_area nullable because the existing schema otherwise cannot save an empty or partial draft. Its rollback fills nulls with empty values before restoring constraints.
- Updated the existing developer-owned ArticleEndpointsTest payload to include the newly required article_type.
- The full-suite green gate remains blocked by the Security-owned test fixtures and route inventory; approval is not implied by this summary.

## Architect checkpoint

The pending addendum specifies draft store/update routes, draft_id on submission, ArticleType values, Author/Submit articleTypes and draft, dashboard resume_url, and EIC desk article_type. The draft tests cover save and update, invalid article type, private files, cross-author and non-draft denial, create/resume props, same-row submission, and EIC queue exclusion.
