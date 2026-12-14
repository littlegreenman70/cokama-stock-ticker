# Decisions

- 2026-12-13: Free plugin reads CSV and JSON only. XLSX would pull PhpSpreadsheet into the zip for a value that the provider almost always offers as CSV or JSON; the zip stays at 188 KB.
- 2026-12-13: The hourly event is the only schedule. No sub-hourly interval is declared anywhere in free, so no site can accidentally get one via a filterless path; Pro adds its own schedule.
- 2026-12-13: The change is measured against the previous successful value, stored with its timestamp, not against a provider-supplied "previous close". A feed with a previous close can still be used by pointing at that field.
- 2026-12-13: The optional request header is encrypted with AES-256-CBC keyed from the WordPress salts, stored as hex. Hex avoids base64 sniffs and needs no suppression. It is never rendered and never logged.
- 2026-12-13: "Stale" needs three failures in a row and an existing good value. A brand-new site with no value is not "stale", it is empty, and the panel says so.
- 2026-12-13: Alert and recovery emails are sent once per state change, to the site admin, through `cokama_tk_alert_email` for override. No digest, no repeated mail.
- 2026-12-13: Save/test notices use a short per-user transient instead of a query flag. A `$_GET` read needed a security suppression; the transient needs none.
- 2026-12-13: Local test site `www.cokama.new` gets a mu-plugin that disables SSL verification for its own self-signed certificate so the ticker can fetch local fixture files. It is a test-site file only, not part of the plugin or the zip.
- 2026-12-13: Front end has no JavaScript. The value is server-rendered from the cached state, so page caching shows the value from cache time and the "Last updated" line explains it.
- 2026-12-13: Tests use `tests/fixtures/` and the local site's fixture copies. No test or CI job calls a market-data service.
- 2026-12-13: Tables keeps "Keep my spreadsheet's look" above the six shared themes, as the brief requires; Timetables' Clean is the new designed default and Minimal is the old plain look.
- 2026-12-13: Domain Path header removed from the ticker plugin. The empty `languages` folder is not shipped in the zip, and WordPress uses `/languages` by default, so the header was noise that Plugin Check flagged.
- 2026-12-14: `No change` is ordinary visible text with an `unchanged` screen-reader span; the flat arrow stays decorative, so assistive tech hears one clear phrase.
- 2026-12-14: Context screenshots clip full viewport width around the ticker with 110 px above and below, showing where the ticker sits without empty page space.
- 2026-12-14: Screenshots 4, 5 and 6 are element captures of the Inline, Card and Large tickers with 24 px of page context on every side, so no card is cut through; Playwright asserts every ticker box is fully inside the image and captions name the layout and direction.
- 2026-12-14: wordpress.org assets use the Cokama footer green `#2D6A4F` (computed footer background `rgb(45, 106, 79)` on local www.cokama.new), white name and mint tagline. The 1544 banner name measures 75.6 px; contrast is 6.39:1 for the name and 5.56:1 for the tagline.
- 2026-12-14: `str_getcsv()` now receives the enclosure and escape arguments explicitly. This keeps the existing backslash-escape behaviour and removes the PHP 8.4 deprecation that failed unit tests.
- 2026-12-14: Shots 4, 5 and 6 now wrap each layout in its own 24 px padded container and take a Playwright element screenshot of that wrapper, so neighbouring section headings are outside the image. The capture asserts every visible text element is either fully inside or fully outside the capture box, no heading intersects it, and the ticker sits 24 px from each edge.
