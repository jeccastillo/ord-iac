# Phase 3 browser log (run r1)

Generated from real runs by `.claude-flow/walk/walk3.mjs` (headless Chrome over CDP, 127.0.0.1:8000, throwaway SQLite). Columns: id | role | url | mockup | expected | result | console | owner | screenshot

| id | role | url | mockup | expected | result | console | owner | screenshot |
|---|---|---|---|---|---|---|---|---|
| T-01 | - | tests/Feature/Security | - | Phase 3 security tests pass | passed | none | - | evidence/T-01.txt |
| S-01 | eic | /eic/copyediting | 3.4 queue | accepted/copyediting/ready rows; per-row editor select and Assign | passed | none | - | screens/S-01.png |
| S-02 | eic | /eic/copyediting/23 | image14 (3.5 publish screen) | files, validation checklist all done, publication form, new-issue card, Publish disabled with reason until complete | passed | none | - | screens/S-02.png |
| S-03 | language_editor | /copyeditor | 3.x language editor queue | only my copyediting manuscripts; no unassigned or other editors | passed | none | - | screens/S-03.png |
| S-04 | language_editor | /copyeditor/manuscripts/24 | 3.x language editor manuscript | files incl. earlier copyedited version, upload field, mark-done control | passed | none | - | screens/S-04.png |
| S-05 | research_admin | /admin/content | 3.x content hub | tabs pages/news/activities/issues with New buttons | passed | none | - | screens/S-05.png |
| S-06 | research_admin | /admin/news | 3.x news editor | title/body fields, Save, no Delete on a new record | passed | none | - | screens/S-06.png |
| S-07 | guest | /book-of-abstracts | 3.x Book of Abstracts | issues newest first, new article under Vol. 9 No. 1; 390px no overflow | passed | none | - | screens/S-07.png |
| S-08 | guest | /archive | archive | new article listed with issue; 390px no overflow | passed | none | - | screens/S-08.png |
| S-09 | guest | /articles/23 | article page | title, authors, abstract, PDF link, issue, no reviewer identity | passed | none | - | screens/S-09.png |
| S-10 | author | /notifications | notifications | Article published row (neutral) with a working link / FOUND: link=/author/manuscripts/23 body=Status changed to published. | passed | none | - | screens/S-10.png |
| F-01 | eic | /eic/copyediting | - | assign editor to accepted ms 23 -> status copyediting; editor sees it in /copyeditor | passed | none | - | screens/F-01.png |
| F-02 | language_editor | /copyeditor/manuscripts/23 | - | upload docx then pdf -> v1, v2 both listed and downloadable; language editing marked done | passed | none | - | screens/F-02.png |
| F-03 | language_editor | /copyeditor/manuscripts/13 and /8 | - | other editor manuscript (13) and unassigned manuscript (8) both 403 | passed | none | - | screens/F-03.png |
| F-04 | eic | /eic/copyediting/23 | - | technical + layout ticks; status ready_for_publication only on the last tick | passed | none | - | screens/F-04.png |
| F-05 | eic | /eic/copyediting/23 | - | Publish blocked with visible reason until issue/pages/date/PDF set; server rejects a renamed non-PDF / FOUND: submit disabled client-side after non-PDF pick: false | passed | none | - | screens/F-05.png |
| F-06 | eic | /eic/copyediting/23 | - | inline new volume then new issue; the issue appears in the Issue select | passed | none | - | screens/F-06.png |
| F-07 | eic | /eic/copyediting/23 | - | publish -> status published; visible on archive, article page, Book of Abstracts; PDF link downloads %PDF | passed | none | - | screens/F-07.png |
| F-08 | author + reviewer | /notifications | - | each gets exactly one neutral Article published notification (DB + in-app list); no names or comment text / FOUND: author: list="[["Article published","Status changed to published.","/author/manuscripts/23"]]"; reviewer: list="[["Article published","Status changed to published.","/reviewer/assignments/1"]]" | passed | none | - | screens/F-08.png |
| F-09 | research_admin | /admin/news | - | create news item; it appears on Home | passed | none | - | screens/F-09.png |
| F-10 | research_admin | /admin/pages | - | script tag and onerror handler stored by staff are not rendered on the public page | passed | none | - | screens/F-10.png |
| F-11 | author + eic | /admin/content | - | 403 for both | passed | none | - | screens/F-11.png |
| F-12 | guest | /archive /book-of-abstracts /articles/24 /articles/26 | - | copyediting ms 24 and future-dated ms 26 absent everywhere public, incl. related | passed | none | - | screens/F-12.png |

## Notes
- Row F-08 and S-10 failed on the first run because my own assertions expected the thank-you message text and a /articles/ link in the in-app list; the app was correct per the plan wording. Assertions were corrected to the plan text and only those two rows were re-run on the same data (DB showed exactly one neutral notification each from the first publish).
- Observation (not a failure): the in-app notification list shows "Article published / Status changed to published." (the thank-you sentence is in the mail and notification data only); the author link opens the author workspace page, the reviewer link their assignment page, not the public article.
- Observation: seeded issues show as "Vol. 2024, Issue 1" because the dev seeder uses the year as the volume number; not a Phase 3 defect.
- Negative-check rows (F-03, F-11, F-12) deliberately trigger 403/404 requests; those browser "Failed to load resource" lines are expected and allowed for those rows only. The raw console files are kept unfiltered.
- T-01: run with `php vendor/bin/phpunit tests/Feature/Security` (87 tests, 1 skipped: live-Apache probe needs WEBROOT_PROBE_BASE). `artisan test` shows warnings only because this worktree has no dotenv file.
