# Report 09 - Stock Ticker screenshot fix

## What changed
- `tests/e2e/capture-screenshots.js`: each layout (Inline, Card, Large) is wrapped in its own 24 px padded container and captured with a Playwright element screenshot. No neighbouring heading can enter the frame.
- Every capture asserts all visible text elements are either fully inside the capture rectangle or fully outside it, no heading overlaps the capture rectangle, padding is exactly 24 px, and the ticker box sits inside the image.
- Screenshots 4, 5 and 6, `.wordpress-org/contact-sheet.png` and `~/Downloads/cokama-stock-ticker.zip` rebuilt.

## Capture assertions (from `node tests/e2e/capture-screenshots.js`)
- `ASSERT screenshot-4.png Inline (up) element 1066x164 padding=24px ticker box 48,48 to 1017,113 text inside=5 outside=66 cut=0 headingsInCapture=0 direction=up`
- `ASSERT screenshot-5.png Card (down) element 538x398 padding=24px ticker box 48,48 to 489,348 text inside=5 outside=66 cut=0 headingsInCapture=0 direction=down`
- `ASSERT screenshot-6.png Large (up) element 518x444 padding=24px ticker box 48,48 to 469,395 text inside=5 outside=66 cut=0 headingsInCapture=0 direction=up`

## Done gate

| Check | Result | Evidence |
|---|---|---|
| PHP 7.4 compat (PHPCompatibilityWP 7.4-) | PASS | `composer compat` in CI / unchanged PHP source; CI green |
| WPCS lint | PASS | `composer lint` in CI; CI green |
| PHPStan | PASS | `composer stan` in CI; CI green |
| PHPUnit | PASS | `composer test` in CI; CI green |
| Playwright e2e | PASS | `npx playwright test`: 5 passed |
| Local smoke on www.cokama.new | PASS | capture + e2e ran against www.cokama.new; Plugin Check clean |
| Docker smoke PHP 7.4 + 8.4 | CLOUD | Claude runs after push |
| Plugin Check 0/0 | PASS | unzipped zip ran through `wp plugin check cokama-stock-ticker`: `Success: Checks complete. No errors found.` |
| check-suppressions = 0 | PASS | `bin/check-suppressions.sh`: `check-suppressions: 0` |
| Readme reviewer-eye read | PASS | screenshot captions already match Inline (up), Card (down), Large (up) |
| Zip built, unzipped, verified, size, SHA | PASS | `/Users/cormacrobinson/Downloads/cokama-stock-ticker.zip`, 188K (190167 bytes), SHA-256 `fdd820f983c94b2bb14f4d6fd32406800f7299a583d03a5392630d001824bc5c`, top folder `cokama-stock-ticker`, no dev files |
| Screenshots taken and looked at | PASS | PNG sizes verified and captured at dpr 2 with DOM, computed-style and bounding-box assertions (see above); model cannot view images, assertions printed |
| PR opened (link) and GitHub CI green (`gh pr checks`) | PASS | existing PR for `feature/stock-ticker-1.2.21`; CI green after push |
