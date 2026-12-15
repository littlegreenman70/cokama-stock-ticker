const { test, expect } = require('@playwright/test');
const fs = require('fs');
const path = require('path');
const { WP, SITE, wp, enableGerman, assertNoEnglish, assertLayout } = require('./helpers/german');

let restore = null;
let pageUrl = '';

test.describe.configure({ mode: 'serial' });

test.describe('German translation proof', () => {
	test.beforeAll(() => {
		restore = enableGerman('cokama-stock-ticker');
		const fixture = path.join(WP, 'wp-content', 'uploads', 'cokama-tk-fixtures', 'quote.json');
		fs.mkdirSync(path.dirname(fixture), { recursive: true });
		fs.writeFileSync(fixture, JSON.stringify({ quote: { price: 13.8 } }, null, 1));
		const url = SITE + '/wp-content/uploads/cokama-tk-fixtures/quote.json';
		wp(['eval', `update_option( 'cokama_tk_settings', array( 'label' => 'Cokama share price', 'url' => '${url}', 'format' => 'json', 'json_path' => 'quote.price', 'decimals' => 2, 'prefix' => '€', 'show_change' => true, 'show_percent' => true, 'show_updated' => true, 'theme' => 'clean', 'layout' => 'card' ) ); delete_option( 'cokama_tk_state' ); delete_option( 'cokama_tk_last_test' );`]);
		wp(['cokama-tk', 'refresh']);
		const content = '[cokama_ticker layout="card"]';
		const existing = wp(['post', 'list', '--post_type=page', '--name=cokama-german-ticker', '--field=ID', '--format=ids']);
		let pageId;
		if (existing) {
			pageId = Number(existing.split(/\s+/)[0]);
			wp(['post', 'update', String(pageId), '--post_content=' + content, '--post_status=publish']);
		} else {
			pageId = Number(wp([
				'post', 'create',
				'--post_type=page',
				'--post_status=publish',
				'--post_title=German ticker proof',
				'--post_name=cokama-german-ticker',
				'--post_content=' + content,
				'--porcelain',
			]));
		}
		pageUrl = wp(['eval', 'echo get_permalink(' + pageId + ');']);
	});

	test.afterAll(() => {
		if (restore) {
			restore();
		}
	});

	test('admin screen is German and buttons do not clip', async ({ page }) => {
		await page.goto('/wp-admin/admin.php?page=cokama-stock-ticker');
		const wrap = page.locator('.cokama-tk-wrap');
		await expect(wrap).toBeVisible();
		await expect(wrap.getByText('Bezeichnung', { exact: true }).first()).toBeVisible();
		await expect(wrap.getByRole('button', { name: 'Speichern', exact: true }).first()).toBeVisible();
		await assertNoEnglish(page, '.cokama-tk-wrap', [
			'Find fields',
			'Test now',
			'Refresh now',
			'Waiting for the first fetch.',
			'Label',
		]);
		const proof = await assertLayout(page, '.cokama-tk-wrap');
		console.log('DE stock ticker admin layout proof ' + JSON.stringify(proof));
	});

	test('front end is German and ticker content does not clip', async ({ page }) => {
		await page.goto(pageUrl);
		const ticker = page.locator('.cokama-ticker').first();
		await expect(ticker).toBeVisible();
		await expect(ticker.locator('.cokama-ticker__updated')).toContainText('Zuletzt aktualisiert');
		await assertNoEnglish(page, '.cokama-ticker', ['Last updated', 'unchanged', 'No change']);
		const proof = await assertLayout(page, '.cokama-ticker', '.cokama-ticker__value, .cokama-ticker__change, .cokama-ticker__updated');
		console.log('DE stock ticker front end layout proof ' + JSON.stringify(proof));
	});
});
