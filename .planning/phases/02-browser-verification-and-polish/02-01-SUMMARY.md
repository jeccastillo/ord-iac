# Phase 02 Plan 01 — Task 1 summary

Apache was already running; the localhost precondition returned 302. Apache was not started or restarted by the developer.

| Path | Before | After |
|---|---:|---:|
| robots.txt (positive control) | 404 | 200 |
| composer.json | 200 | 404 |
| artisan | 200 | 404 |
| vendor/autoload.php | 200 | 404 |
| database/database.sqlite | 200 | 404 |
| storage/logs/laravel.log | 200 | 404 |
| storage/app/private/seed/manuscript/1/identified.pdf | 200 | 404 |

The positive control passed, each of the six source files existed, and every protected response was exactly 403 or 404. The plan's shell gate was implemented equivalently in PowerShell using curl.exe and Test-Path. The root `.htaccess` and README Serving section were added; `public/.htaccess` was not changed.

Task 2 and its removal check belong to Security and QA and were not performed.

## Unverified

.env exposure was not probed by user decision. The user should check http://localhost/ord-portal/.env by hand; expected result: 404.

## Task 2 — Security and QA

Added `tests/Feature/Security/WebRootExposureTest.php` with static root guard checks and live Apache HTTP probes. With `WEBROOT_PROBE_BASE=http://localhost/ord-portal`, `php -d error_reporting=0 vendor/bin/phpunit --filter WebRootExposureTest --fail-on-skipped` passed: 2 tests, 29 assertions, no skips. The robots.txt positive control returned 200; all protected probe responses were 403 or 404, including the seeded identified upload and freshly written private and log probes. Temporary probe files were removed.

For the removal check, the root guard was temporarily renamed and restored in a `finally` block. The test exited 1 and reported `EXPOSED composer.json (200)`; it also detected exposure of the other requested paths and both temporary probes. The guard was confirmed restored, and the same live test passed again: 2 tests, 29 assertions, no skips.

With the probe base still set, `php -d error_reporting=0 artisan test --compact` passed: 83 tests, 610 assertions.
