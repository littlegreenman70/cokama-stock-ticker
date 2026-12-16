# Progress

## Done

- Part A (this prompt): Pro screenshots recaptured with DOM pre-shot assertions and Complianz deactivated; Tables and Timetables screenshots checked with the same assertion; Timetables designed default look; smoke script options; shared six-theme engine wired into Tables and Timetables; zips rebuilt and verified.
- Stock Ticker skeleton, build tooling copied from Timetables, CI with Subversion, suppression audit, reproducible zip.
- Value source: JSON path picking and field finder, CSV column/row match, number cleaning, encrypted request header.
- Hourly WP-Cron refresh, last good value, stale after three failures, one alert and one recovery email, fetch log of 20.
- Admin screen: one value, Test now, Refresh now, preview, status, cron line, market-data note, one dismissible Pro line.
- Front end: shortcode, block, Elementor widget, three layouts, six shared themes, no JavaScript.
- Tests: 53 unit, 11 integration, 5 Playwright end-to-end, all green locally.
- Screenshots: 9 clean shots with DOM assertions, contact sheet built.
- Zip: 188 KB, Plugin Check 0/0, suppressions 0.

## Next

- Cormac checks the name on wordpress.org, then submits the zip.
- Docker smoke on PHP 7.4 and 8.4 is Claude's cloud step.
- Pro add-on: several values, minute refresh, live on-page refresh, ticker bar, sparklines, many-value table. Hooks already exist.
## Prompt 07

- Done: zero change renders `No change` in muted text with screen-reader `unchanged`; unit test asserts it and forbids `0.00`.
- Done: screenshots include Card and Large up/down examples; shots 4 and 6 use content+context clips; capture checks no E2E/10-digit/pink.
- Done: contact sheet and docs copies rebuilt; smoke script fixes; zip rebuilt.

## Prompt 08

- Done: shots 4, 5 and 6 recaptured as Inline (up), Card (down) and Large (up) element captures with 24 px context; bounding-box assertions and readme captions updated.
- Done: capture overlay guard rejects any outside fixed/sticky overlay or cookie text; element captures pass the same guard.
- Done: `.wordpress-org/` assets built by `bin/build-assets.sh` with assertions; assets contact sheet built.
- Done: `str_getcsv()` escape argument made explicit for PHP 8.4; unit and integration tests pass. Zip rebuilt and verified. Docker smoke remains the cloud step.

## Prompt 09

- Done: shots 4, 5 and 6 recaptured as 24 px padded element screenshots (padding=24px, ticker box 48,48 in 2x pixels, 0 cut text elements, 0 headings in capture). Contact sheet rebuilt.
- Done: zip rebuilt (188K, SHA-256 fdd820f983c94b2bb14f4d6fd32406800f7299a583d03a5392630d001824bc5c), Plugin Check 0/0, check-suppressions 0, Playwright 5/5.

## Prompt 10

- Done: added `cokama_tk_admin_screen_callback` filter so Stock Ticker Pro can take over Cokama Tools > Stock Ticker without duplicate forms or assets; unit test `test_screen_callback_takeover` added.
- Done: free lint, PHP 7.4 compat, PHPStan, PHPUnit (54 unit + 12 integration) and suppression check pass; branch pushed and PR #1 remains green.

## Prompt 11

- Done: added `bin/check-zip-fresh.sh` comparing every PHP/JS/CSS file in the built zip with committed HEAD.
- Done: rebuilt `~/Downloads/cokama-stock-ticker.zip` so it includes commit 29cb7ab (screen takeover hook); freshness check PASS.

## Prompt 14

- Done: all PHP/JS strings translatable; admin.js now uses `wp.i18n`; POT, five draft locales `.po`/`.mo`/`.json`, `bin/check-i18n.sh`, `bin/build-i18n.sh`, PHPUnit `TranslationTest`, Playwright `german.spec.js`, German capture steps `screenshot-10`/`screenshot-11`.
- Next for nightly review: run full checks and retake screenshots including German shots.
