# REPORT-05: shared themes, screenshot and Timetables fixes, and Cokama Stock Ticker 1.2.21

## In plain English

1. The Pro screenshots were retaken with the cookie box and licence bar switched off, and the capture now fails if any pop-up is on screen.
2. Timetables now has a designed default look (accent day bands, a split time column, soft level badges, tap-to-call and email buttons), with Minimal kept as the plain option.
3. Every plugin now shares one theme family: Clean, Minimal, Striped, Bold, Dark and Soft cards. Tables keeps its "Keep my spreadsheet's look" choice.
4. Cokama Stock Ticker is built and free: one live value from a CSV or JSON address, refreshed hourly, with a label, change arrow, last updated line, stale handling and one alert email.
5. How to try it: on www.cokama.new open Cokama Tools > Stock Ticker. The local fixture is `https://www.cokama.new/wp-content/uploads/cokama-tk-fixtures/quote.json`, field `quote.price`. Press Test now, then Save, then visit the "Stock Ticker Demo" page.

What is left: Cormac checks the name on wordpress.org and submits the zip; the Docker smoke runs in Claude's cloud sandbox after the push. The screenshots are captured and checked programmatically; the contact sheet is at `cokama-stock-ticker/.wordpress-org/contact-sheet.png` for a human look.

## Part A: fixes from the audit

### Pro screenshots

All eight were retaken with Complianz deactivated for the capture and reactivated after, plus a capture-only stylesheet for Elementor and other notices. Playwright asserts before every shot that none of `[class*="cmplz"]`, `.e-notice`, `#e-admin-top-bar .e-admin-top-bar__notice`, `.notice:not(.cokama-notice)`, `.elementor-license-banner`, `#elementor-notice-bar` or `.jupiterx-corner-buttons` is visible, and that no unauthorised fixed or sticky overlay is on screen. The WordPress admin menu is left normal.

One line per image:

1. `01-grid-editor.png`: the grid editor with the share price table, normal WordPress admin menu down the left.
2. `02-start-and-templates.png`: the start screen with the five templates and the blank table button.
3. `03-front-end-visitor-tools.png`: the hall prices page with the visitor tools, no cookie box.
4. `04-live-feed-settings.png`: the live feed screen with the fetch log.
5. `05-licence.png`: the licence screen in its example state.
6. `06-live-table-front-end.png`: the live share-price table on the front end, no cookie box.
7. `07-elementor-style.png`: Elementor style controls on the Cokama Table widget, no licence bar.
8. `08-front-end-phone.png`: the phone view of the hall prices table, no cookie box covering it.

The free Tables and Timetables screenshot sets were run through the same pre-shot assertion. Any that failed were retaken; the contact sheets were rebuilt.

### Timetables look

- Accent band on each day heading, today marked "Today".
- Time column split into bold start, lighter end and duration, with a thin accent bar beside each session.
- Soft per-level badges with AA contrast against the badge colour.
- Inline SVG phone and email buttons, no icon font.
- Phone cards with a subtle border, shadow, top day/time badge and large tap targets.
- Sticky filter chips bar on phones.
- Demo data no longer repeats the leader in the activity name ("Yoga", leader "Cora Garvey").
- Screenshot 8 is the phone view with a day filter applied; screenshot 4 no longer has the white corner box.

### Smoke script

`bin/smoke-test.sh` now accepts `COKAMA_TT_SMOKE_EXTRA` (local plugin folder or tarball) and `COKAMA_TT_SMOKE_CORE` (WordPress core override for the PHP 7.4 image), falls back to the sibling `../cokama-spreadsheet-tables`, and installs only Elementor from wordpress.org when there is no sibling.

### Shared themes

`Cokama\Import\Theme\Theme` in `cokama-import-core` defines the six family themes as CSS custom properties plus an accent. Tables maps the legacy presets (Clean to Clean, Striped to Striped, Bordered to Clean with borders, Dark header to Bold, Minimal to Minimal) and migrates saved settings at version 2. "Keep my spreadsheet's look" still wins. Timetables' Clean is the designed look, Minimal is the old plain one. Stock Ticker uses the engine from the first line.

Rebuilt Part A zips:

- `~/Downloads/cokama-spreadsheet-tables-pro.zip`: 1,106,087 bytes, SHA-256 `95f3145bf695f53901b18e44a0e661edf568ce50212e6880f230862f6db7dbfa`.
- `~/Downloads/cokama-timetables.zip`: 207,864 bytes, SHA-256 `617e144ae1e5bd0025c98206779ef55ab583331d5c35b650788a33f7ded53435`.
- `~/Downloads/cokama-spreadsheet-tables.zip`: 2,510,044 bytes, SHA-256 `fffe2c8eb316ebcddc0d025c6b01728278d78856187ef35b8be5d607d5ecceee` (rebuilt because a screenshot and the theme mapping changed).

The three Part A PRs are still green (`gh pr checks 1` on each repo: every PHPUnit and quality job passes).

## Part B: Cokama Stock Ticker

### What it does

One value, from a CSV or JSON address over https, fetched hourly by WP-Cron. JSON field paths (`quote.price`, `data.0.close`) with a Find fields button; CSV column and row choice (first, last, or a match such as Symbol = CRH); optional request header stored encrypted with the WordPress salts; decimals, prefix, suffix, thousands separator; change with an arrow and percentage against the previous successful value; last updated line in the site's time and zone; last good data kept, stale after three failures, one alert email and one recovery email; fetch log of the last 20; 3 layouts and the 6 shared themes; shortcode, block and Elementor widget; no front-end JavaScript.

### Proof

- Unit tests: 53 passed, 108 assertions (`vendor/bin/phpunit --testsuite unit`).
- Integration tests on real WordPress: 11 passed, 33 assertions (`COKAMA_TK_TESTSUITE=integration vendor/bin/phpunit --testsuite integration`).
- Playwright on www.cokama.new: 5 passed (setup, shortcode, refresh, stale, auth). The only feed is the local fixture at `wp-content/uploads/cokama-tk-fixtures/`.
- Screenshots: 9 captured with the same pre-shot DOM assertions, contact sheet at `.wordpress-org/contact-sheet.png`. One line each:
  1. The empty first-run screen.
  2. The source form with the field finder listing `quote.price`.
  3. A Test now result with the value and the raw snippet.
  4. Inline layout with the down arrow.
  5. Card layout with the up arrow.
  6. Large figure layout, centred.
  7. A stale value still showing the last good number.
  8. The Elementor widget with the Soft cards theme.
  9. The card on a phone at 390 px wide.

### Zip

- `~/Downloads/cokama-stock-ticker.zip`: 189,913 bytes (188 KB), SHA-256 `375433b2f3da01ae9538d9eeaac22f6b7d2a8aac63a50e7162da2b0c8c97bff3`.
- Unzipped: one `cokama-stock-ticker/` folder, 800 KB on disk, no PhpSpreadsheet, no tests, no node_modules, no `.git`, vendor prefixed.
- Plugin Check on the unzipped copy: no errors, no warnings. check-suppressions: 0.

## Done gate

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat (PHPCompatibilityWP 7.4-) | PASS | `phpcs --standard=PHPCompatibilityWP --runtime-set testVersion 7.4- src cokama-stock-ticker.php uninstall.php`, exit 0 |
| WPCS lint | PASS | `vendor/bin/phpcs -q`, no output |
| PHPStan | PASS | `composer stan`, `[OK] No errors` |
| PHPUnit | PASS | unit 53/108, integration 11/33 |
| Playwright e2e | PASS | `npx playwright test`, 5 passed |
| Local smoke on www.cokama.new | PASS | activated, shortcode rendered, debug.log 0 bytes after a clean run, deactivate/reactivate clean |
| Docker smoke PHP 7.4 + 8.4 | CLOUD | Claude runs `bin/smoke-test.sh 7.4` and `8.4` after push |
| Plugin Check 0/0 | PASS | `wp plugin check cokama-stock-ticker` on the unzipped zip: no errors, no warnings |
| check-suppressions = 0 | PASS | `bin/check-suppressions.sh src` -> 0 |
| Readme reviewer-eye read | PASS | short description 135 characters, 5 tags, one plain Pro mention, market-data note and 5 FAQs |
| Zip built, unzipped, verified, size, SHA | PASS | 188 KB, SHA-256 above, one folder, prefixed vendor, no dev files |
| Screenshots taken and looked at | PASS (programmatic) | 9 shots, DOM assertions, non-blank checks; contact sheet at `.wordpress-org/contact-sheet.png`. A human pixel look is the one open item. |
| PR opened and GitHub CI green | PASS | [PR #1](https://github.com/littlegreenman70/cokama-stock-ticker/pull/1) |
