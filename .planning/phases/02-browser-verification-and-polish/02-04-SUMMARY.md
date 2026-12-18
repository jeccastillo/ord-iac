# 02-04 Summary: 3-step submit wizard, Resume link, article type on desk (UI/UX)

Precondition checked: docs/ARCHITECTURE.md heading reads "Contract addendum (Phase 2: drafts and article type) (approved by Architect 2026-12-18)".

## Done
- **Submit.vue** rewritten as a 3-step wizard (mockup 2.2): step indicator (`<ol>`, `aria-current="step"`, filled circles and connectors for current/completed), three `v-if` panels `data-testid="wizard-step-1|2|3"`, Continue runs `reportValidity()` on every non-file input of the current panel, keywords get a custom validity message while empty, step 2 blocks while a file is missing unless the draft already holds that kind ("Already uploaded: name"). Server `onError` goes to step 1 for keys title/abstract/keywords/subject_area/article_type/coauthors, else step 2. Focus moves to the panel (`tabindex=-1`) after every step change. Panel 3 is a read-only summary with Edit links, Back and "Submit manuscript". Article type is a required select beside Subject area (from `articleTypes`). Submit posts `/author/manuscripts` (multipart, with `draft_id`). **Save draft** is a button in the PageHeader slot on every step: posts without client validation to `/author/manuscripts/drafts`, or `/author/manuscripts/{draft_id}/draft` once a draft exists; `draft` prop pre-fills every field and sets `draft_id`.
- **FileDrop.vue**: new optional `existingName` prop.
- **Dashboard.vue**: rows with `resume_url` link to it with text "Resume" (badge stays "Draft", title falls back to "Untitled draft").
- **Desk.vue**: shows `manuscript.article_type` as its human label (four ArticleType values, raw value as fallback).

## Verify output
- Task 1 greps (3 distinct and 3 total wizard-step ids, reportValidity, aria-current, article_type, /author/manuscripts/drafts, draft_id): PASS
- `npm run build`: OK (both tasks)
- `artisan test --filter='ArticleEndpointsTest|ManuscriptDraftTest'`: 6 passed (139 assertions)
- Task 2 greps (resume_url in Dashboard.vue, article_type in Desk.vue): PASS
- Full `artisan test`: 81 passed (573 assertions)

## Deviations
1. Added `resources/js/Components/ManuscriptFields.vue` (not in the plan's files list). Step 1 and step 2 both show the editable details card, and only one panel may be in the DOM, so the fields live in one shared component instead of being copied into two panels. No behaviour change otherwise.
2. Not checked in a browser (the plan assigns that to walk rows F-03..F-07 and S-06).

## Backend mismatch to report (PHP not edited)
- `saveDraft` redirects with `->with('status', 'Draft saved.')`, but `HandleInertiaRequests` shares only `flash.success` and `flash.error`, so the status text never reaches the page. The wizard shows its own "Draft saved." message on success and also displays `flash.success` if the backend ever sets it. Suggest sharing `status` as `flash.success` or using `->with('success', ...)`.

02-05 not started.
