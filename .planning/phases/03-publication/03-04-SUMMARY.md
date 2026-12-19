---
phase: 03-publication
plan: 04
subsystem: frontend
tags: [vue, inertia, copyediting, publication, cms, book-of-abstracts]
requires: [03-01, 03-02, 03-03]
provides: [Eic/CopyeditingQueue, Eic/Publish, Copyeditor/Queue, Copyeditor/Manuscript, Admin/Content, Admin/PageEdit, Admin/ActivityEdit, Admin/NewsEdit, Public/BookOfAbstracts]
key-files:
  created: [resources/js/Pages/Eic/CopyeditingQueue.vue, resources/js/Pages/Eic/Publish.vue, resources/js/Pages/Copyeditor/Queue.vue, resources/js/Pages/Copyeditor/Manuscript.vue, resources/js/Pages/Admin/Content.vue, resources/js/Pages/Admin/PageEdit.vue, resources/js/Pages/Admin/ActivityEdit.vue, resources/js/Pages/Admin/NewsEdit.vue, resources/js/Pages/Public/BookOfAbstracts.vue, resources/js/Components/ContentForm.vue]
  modified: [resources/js/Layouts/PortalLayout.vue, resources/js/Layouts/PublicLayout.vue]
status: complete
commits: 3
plan_head_before: 497fa43ec04be511a8847182515bdcde69c53c3d
plan_head_after: d30594813d9e11a1a1187a99e741cc9f4fdd97f4
---

# Phase 3 Plan 04: Publication screens Summary

Vue screens for copyediting, the 3.5 publish screen, staff content admin and the Book of Abstracts, built strictly against the approved Phase 3 props addenda. No PHP edits. `npm run build` passes; `phpunit` full suite: 158 tests, 4667 assertions, 1 skipped, 0 failures (run with an injected APP_KEY since the worktree has no dotenv; `php artisan test` shows spurious file_get_contents warnings in this worktree, plain phpunit is clean).

## Tasks
1. `b6131e1` Eic/CopyeditingQueue (assign editor per accepted row), Eic/Publish, portal nav (Copyediting for EIC and language editor, Content for research_admin; nav highlight now picks the most specific link).
2. `e0ddcb3` Copyeditor/Queue, Copyeditor/Manuscript (files, FileDrop for docx/pdf, Mark language editing done).
3. `d305948` Admin/Content (tabs), PageEdit/ActivityEdit/NewsEdit via shared ContentForm, Public/BookOfAbstracts, public nav link.

## Selectors for the tester (03-05)
- Queue: `[data-testid=copyediting-queue]`, `#le-{id}` select, `assign-editor-{id}`, `assign-submit-{id}`
- Publish: `publish-files`, `publish-checklist`, checkboxes `#chk-technical_formatting` / `#chk-layout_compliance` (`checklist-{key}`; `language_editing` is always disabled), form `publish-form`, fields `#issue_id`, `#pages`, `#published_at`, `#final_pdf` (file input), button `publish-submit`, disabled reason `publish-reason`, `new-issue` details (`#vol-number`, `#vol-year`, `#iss-volume`, `#iss-number`, `#iss-year`)
- Copyeditor: `copyeditor-queue`, `copyeditor-files`, `copyeditor-upload` (`#copyedited_file`), `language-done`, `language-done-badge`
- Admin content: `content-pages|news|activities|issues`, `new-pages|news|activities`, `delete-{kind}-{id}` (window.confirm), form `content-form`, `#cf-title|slug|body|excerpt|published_at`, `content-save`, `content-delete`; issues forms `#nv-number #nv-year #ni-volume #ni-number #ni-year`
- Book of Abstracts: `book-of-abstracts`, headings `#boa-issue-{id}`

## Deviations from Plan
- **Plan names `Admin/ContentEdit.vue`; the approved addendum defines three pages** (`Admin/PageEdit`, `ActivityEdit`, `NewsEdit`). Built those, sharing `Components/ContentForm.vue`. No `ContentEdit.vue` exists.
- Final PDF upload field added in the Publication card (Architect-decided deviation from mockup).

## Gaps found (need Architect decision, not fixed per "props follow addendum exactly")
- `Eic/Publish` has no `volumes` prop, but `POST /eic/issues` needs `volume_id`. The inline "New issue" form therefore takes a numeric Volume ID by hand, which is poor UX. Suggested fix: add `volumes[{id,number,year}]` to `Eic/Publish` props; then swap the input for a select.
- Admin issue inline edit reads the issue number by parsing `Vol. N No. M` from `issues[].label`; the addendum gives no separate `number`. Suggested fix: add `number` to `Admin/Content.issues`.

## Self-Check: PASSED
All files created, 3 commits present, build and test suite green.
