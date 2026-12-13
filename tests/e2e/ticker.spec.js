/**
 * Cokama Stock Ticker end-to-end.
 *
 * A local fixture served by the WordPress site is the only feed: no real
 * market-data service is called.
 */
const { test, expect } = require('@playwright/test');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const WP = '/opt/homebrew/var/www/www.cokama.new';
const FIXTURE = path.join(WP, 'wp-content/uploads/cokama-tk-fixtures/quote.json');
const URL = 'https://www.cokama.new/wp-content/uploads/cokama-tk-fixtures/quote.json';

function wp(args) {
	return execFileSync('wp', args.concat(['--allow-root']), { cwd: WP, encoding: 'utf8' }).trim();
}

function setPrice(price) {
	const data = JSON.parse(fs.readFileSync(FIXTURE, 'utf8'));
	data.quote.price = price;
	fs.writeFileSync(FIXTURE, JSON.stringify(data, null, 1));
}

async function clickAndWait(page, locator) {
	await Promise.all([page.waitForNavigation(), locator.click()]);
}

test.beforeAll(() => {
	wp(['eval', 'update_option("cokama_tk_settings", array("label"=>"","url"=>"","format"=>"json","json_path"=>"","decimals"=>2,"prefix"=>"€","show_change"=>true,"show_percent"=>true,"show_updated"=>true,"theme"=>"clean","layout"=>"card")); delete_option("cokama_tk_state"); delete_option("cokama_tk_header"); delete_option("cokama_tk_last_test");']);
	setPrice(13.8);
});

test('set up a JSON source, find a field, save and test', async ({ page }) => {
	await page.goto('/wp-admin/admin.php?page=cokama-stock-ticker');

	await expect(page.getByRole('heading', { name: 'Cokama Stock Ticker' })).toBeVisible();
	await expect(page.getByText('Waiting for the first fetch.')).toBeVisible();

	await page.locator('#cokama-tk-label').fill('Cokama plc share price');
	await page.locator('#cokama-tk-url').fill(URL);
	await page.locator('#cokama-tk-prefix').fill('€');

	await page.locator('#cokama-tk-find').click();
	const priceField = page.locator('.cokama-tk-field', { hasText: 'quote.price' });
	await expect(priceField).toBeVisible();
	await priceField.click();
	await expect(page.locator('#cokama-tk-json-path')).toHaveValue('quote.price');

	await clickAndWait(page, page.getByRole('button', { name: 'Save', exact: true }));
	await expect(page.getByText('Saved.', { exact: true })).toBeVisible();
	await expect(page.locator('#cokama-tk-url')).toHaveValue(URL);

	await clickAndWait(page, page.getByRole('button', { name: 'Test now' }));
	await expect(page.getByText('Last test')).toBeVisible();
	await expect(page.locator('.cokama-tk-test__value')).toContainText('13.8');
});

test('shortcode shows the value, the arrow and the last updated line', async ({ page }) => {
	await page.goto('/wp-admin/admin.php?page=cokama-stock-ticker');
	await clickAndWait(page, page.getByRole('button', { name: 'Refresh now' }));
	await expect(page.locator('.cokama-tk-preview .cokama-ticker__value')).toContainText('13.80');

	setPrice(14.1);
	await clickAndWait(page, page.getByRole('button', { name: 'Refresh now' }));
	await expect(page.locator('.cokama-tk-preview .cokama-ticker__change--up')).toBeVisible();

	const list = wp(['post', 'list', '--post_type=page', '--name=cokama-ticker-demo', '--field=ID', '--format=ids']);
	const id = list || wp(['post', 'create', '--post_type=page', '--post_title=Stock Ticker Demo', '--post_name=cokama-ticker-demo', '--post_status=publish', '--post_content=[cokama_ticker layout="card"]', '--porcelain']);

	await page.goto('/?page_id=' + id);
	const ticker = page.locator('.cokama-ticker').first();
	await expect(ticker).toBeVisible();
	await expect(ticker.locator('.cokama-ticker__value')).toContainText('14.10');
	await expect(ticker.locator('.cokama-ticker__change')).toBeVisible();
	await expect(ticker.locator('.cokama-ticker__updated')).toContainText('Last updated');
});

test('a new value updates after Refresh now', async ({ page }) => {
	setPrice(9.99);
	await page.goto('/wp-admin/admin.php?page=cokama-stock-ticker');
	await clickAndWait(page, page.getByRole('button', { name: 'Refresh now' }));

	await expect(page.locator('.cokama-tk-preview .cokama-ticker__value')).toContainText('9.99');
	await expect(page.locator('.cokama-tk-preview .cokama-ticker__change--down')).toBeVisible();
});

test('three failures keep the last value and mark it stale', async ({ page }) => {
	wp(['eval', 'update_option("cokama_tk_settings", array("label"=>"Cokama plc share price","url"=>"https://www.cokama.new/wp-content/uploads/cokama-tk-fixtures/bad.json","format"=>"json","json_path"=>"quote.price","decimals"=>2,"prefix"=>"€","show_change"=>true,"show_updated"=>true,"theme"=>"clean","layout"=>"card"));']);

	for (let i = 0; i < 3; i += 1) {
		await page.goto('/wp-admin/admin.php?page=cokama-stock-ticker');
		await clickAndWait(page, page.getByRole('button', { name: 'Refresh now' }));
	}

	await page.goto('/wp-admin/admin.php?page=cokama-stock-ticker');
	await expect(page.locator('.cokama-ticker.is-stale')).toBeVisible();
	await expect(page.locator('.cokama-tk-preview .cokama-ticker__value')).toContainText('9.99');
	await expect(page.locator('.cokama-tk-status li.is-stale')).toBeVisible();
});
