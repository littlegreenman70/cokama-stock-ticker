/**
 * Capture clean screenshots for the wordpress.org listing and the report.
 *
 * Cleanliness is enforced: before each shot the DOM is checked and the run
 * fails if any cookie box, Elementor notice or foreign admin notice is
 * visible. Complianz is deactivated for the capture and reactivated after.
 *
 * Usage: node tests/e2e/capture-screenshots.js
 */
const { chromium } = require('@playwright/test');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const BASE = process.env.COKAMA_TK_BASE_URL || 'https://www.cokama.new';
const WP = '/opt/homebrew/var/www/www.cokama.new';
const OUT = path.join(__dirname, '..', '..', '.wordpress-org');
const AUTH = path.join(__dirname, '.auth', 'state.json');
const FIXTURE = path.join(WP, 'wp-content/uploads/cokama-tk-fixtures/quote.json');
const URL = BASE + '/wp-content/uploads/cokama-tk-fixtures/quote.json';

const FORBIDDEN = [
	'[class*="cmplz"]',
	'.e-notice',
	'#e-admin-top-bar .e-admin-top-bar__notice',
	'.notice:not(.cokama-notice)',
	'.elementor-license-banner',
	'#elementor-notice-bar',
	'.jupiterx-corner-buttons'
];

const CAPTURE_CSS = [
	'[class*="cmplz"]{display:none!important}',
	'.e-notice{display:none!important}',
	'#e-admin-top-bar .e-admin-top-bar__notice{display:none!important}',
	'.notice:not(.cokama-notice){display:none!important}',
	'.elementor-license-banner,#elementor-notice-bar{display:none!important}',
	'.jupiterx-corner-buttons{display:none!important}'
].join('\n');

fs.mkdirSync(OUT, { recursive: true });

function wp(args) {
	return execFileSync('wp', args.concat(['--allow-root']), { cwd: WP, encoding: 'utf8' }).trim();
}

function setPrice(price) {
	const data = JSON.parse(fs.readFileSync(FIXTURE, 'utf8'));
	data.quote.price = price;
	fs.writeFileSync(FIXTURE, JSON.stringify(data, null, 1));
}

async function assertClean(page, allowed = []) {
	const visible = await page.evaluate((selectors) => {
		return selectors.filter((selector) =>
			Array.from(document.querySelectorAll(selector)).some((node) => {
				const style = window.getComputedStyle(node);
				const rect = node.getBoundingClientRect();
				return style.display !== 'none' && style.visibility !== 'hidden' && rect.width > 0 && rect.height > 0;
			})
		);
	}, FORBIDDEN);

	if (visible.length) {
		throw new Error('Notice visible: ' + visible.join(' | '));
	}

	const overlays = await page.evaluate((allow) => {
		const found = [];
		document.querySelectorAll('body *').forEach((node) => {
			const style = window.getComputedStyle(node);
			if (style.position !== 'fixed' && style.position !== 'sticky') {
				return;
			}
			if (node.closest('#wpadminbar, #adminmenuwrap, #adminmenuback, #wpfooter, header, nav, .site-header, .elementor-element, [class*="cokama"]')) {
				return;
			}
			if (allow.some((selector) => node.matches(selector))) {
				return;
			}
			const rect = node.getBoundingClientRect();
			if (rect.width * rect.height > 2500 && style.display !== 'none' && style.visibility !== 'hidden') {
				found.push(node.className || node.tagName);
			}
		});
		return found;
	}, allowed);

	if (overlays.length) {
		throw new Error('Floating element overlay: ' + overlays.join(' | '));
	}
}

async function shot(page, filename, options = {}) {
	const { allow = [], selector = null, fullPage = false, prepare = null } = options;
	await page.addStyleTag({ content: CAPTURE_CSS });
	if (prepare) {
		await prepare();
	}
	await page.waitForTimeout(300);
	await assertClean(page, allow);
	if (selector) {
		await page.locator(selector).screenshot({ path: path.join(OUT, filename) });
	} else {
		await page.screenshot({ path: path.join(OUT, filename), fullPage });
	}
	console.log('Saved ' + filename);
}

async function signIn(browser) {
	const context = await browser.newContext({
		baseURL: BASE,
		ignoreHTTPSErrors: true,
		viewport: { width: 1440, height: 1000 },
		deviceScaleFactor: 2,
		storageState: AUTH
	});
	const page = await context.newPage();
	return { context, page };
}

(async () => {
	// No cookie box can appear in an admin or front-end shot.
	let complianz = false;
	try {
		wp(['plugin', 'deactivate', 'complianz-gdpr']);
		complianz = true;
	} catch (error) {
		console.log('Complianz already inactive.');
	}

	const browser = await chromium.launch();
	try {
		// 1. Empty state.
		wp(['eval', 'delete_option("cokama_tk_settings"); delete_option("cokama_tk_state"); delete_option("cokama_tk_header"); delete_option("cokama_tk_last_test");']);
		const { context, page } = await signIn(browser);
		await page.goto('/wp-admin/admin.php?page=cokama-stock-ticker');
		await shot(page, 'screenshot-1.png', { fullPage: false, selector: '.cokama-tk-admin__cols' });

		// 2. Source form with the field finder results.
		await page.locator('#cokama-tk-label').fill('Cokama plc share price');
		await page.locator('#cokama-tk-url').fill(URL);
		await page.locator('#cokama-tk-prefix').fill('€');
		await page.locator('#cokama-tk-find').click();
		await page.locator('.cokama-tk-field', { hasText: 'quote.price' }).waitFor();
		await shot(page, 'screenshot-2.png', {
			prepare: async () => {
				await page.locator('#cokama-tk-fields').scrollIntoViewIfNeeded();
			}
		});

		// 3. A test result.
		await page.locator('.cokama-tk-field', { hasText: 'quote.price' }).click();
		await Promise.all([page.waitForNavigation(), page.getByRole('button', { name: 'Test now' }).click()]);
		await page.locator('.cokama-tk-test').scrollIntoViewIfNeeded();
		await shot(page, 'screenshot-3.png', { selector: '.cokama-tk-test' });

		// Save the settings, then seed a value and a real change.
		setPrice(11.9);
		wp(['cokama-tk', 'refresh']);
		setPrice(12.34);
		wp(['cokama-tk', 'refresh']);

		// A demo page: three layouts.
		const content = '<!-- wp:html --><h2>Inline</h2><div class="tk-inline">[cokama_ticker layout="inline"]</div><h2>Card</h2><div class="tk-card">[cokama_ticker layout="card"]</div><h2>Large figure</h2><div class="tk-large">[cokama_ticker layout="large" align="center"]</div><!-- /wp:html -->';
		const existing = wp(['post', 'list', '--post_type=page', '--name=cokama-ticker-demo', '--field=ID', '--format=ids']);
		const demoId = existing || wp(['post', 'create', '--post_type=page', '--post_title=Stock Ticker Demo', '--post_name=cokama-ticker-demo', '--post_status=publish', '--post_content=' + content, '--porcelain']);
		if (existing) {
			wp(['post', 'update', demoId, '--post_content=' + content]);
		}

		// A falling value, so the down arrow appears in one shot.
		setPrice(9.5);
		wp(['cokama-tk', 'refresh']);
		await page.goto('/?page_id=' + demoId);
		await shot(page, 'screenshot-4.png', { selector: '.tk-inline' });

		setPrice(12.34);
		wp(['cokama-tk', 'refresh']);
		await page.goto('/?page_id=' + demoId);
		await shot(page, 'screenshot-5.png', { selector: '.tk-card' });
		await shot(page, 'screenshot-6.png', { selector: '.tk-large' });

		// 7. A stale value: three failures keep the last good value.
		wp(['eval', 'update_option("cokama_tk_settings", array_merge(get_option("cokama_tk_settings", array()), array("url"=>"https://www.cokama.new/wp-content/uploads/cokama-tk-fixtures/bad.json")));']);
		for (let i = 0; i < 3; i += 1) {
			try {
				wp(['cokama-tk', 'refresh']);
			} catch (error) {
				// The failure is the point.
			}
		}
		await page.goto('/wp-admin/admin.php?page=cokama-stock-ticker');
		await page.locator('.cokama-tk-preview').scrollIntoViewIfNeeded();
		await shot(page, 'screenshot-7.png', { selector: '.cokama-tk-preview' });

		// 8. The Elementor widget.
		wp(['eval', 'update_option("cokama_tk_settings", array_merge(get_option("cokama_tk_settings", array()), array("url"=>"https://www.cokama.new/wp-content/uploads/cokama-tk-fixtures/quote.json")));']);
		try {
			wp(['cokama-tk', 'refresh']);
		} catch (error) {
			console.log('Refresh after restore failed.');
		}
		const elementorId = wp(['eval', [
			'$existing = get_page_by_path("cokama-ticker-elementor");',
			'if ($existing) { echo $existing->ID; return; }',
			'$id = wp_insert_post(array("post_title"=>"Ticker widget","post_name"=>"cokama-ticker-elementor","post_status"=>"publish","post_type"=>"page","post_content"=>""));',
			'update_post_meta($id, "_elementor_edit_mode", "builder");',
			'update_post_meta($id, "_elementor_template_type", "wp-page");',
			'update_post_meta($id, "_elementor_version", "3.30.0");',
			'update_post_meta($id, "_wp_page_template", "elementor_canvas");',
			'$data = array(array("id"=>"a1","elType"=>"section","settings"=>array(),"elements"=>array(array("id"=>"b1","elType"=>"column","settings"=>array("_column_size"=>100,"_inline_size"=>null),"elements"=>array(array("id"=>"c1","elType"=>"widget","widgetType"=>"cokama-ticker","settings"=>array("cokama_tk_theme"=>"soft","cokama_tk_layout"=>"large","cokama_tk_align"=>"center"),"elements"=>array()))))));',
			'update_post_meta($id, "_elementor_data", wp_slash(wp_json_encode($data)));',
			'echo $id;'
		].join(' ')]);
		await page.goto('/?page_id=' + elementorId);
		await page.locator('.cokama-ticker').first().waitFor();
		await shot(page, 'screenshot-8.png', { selector: '.cokama-ticker', allow: ['.elementor-widget-container'] });

		// 9. Phone view with a day filter style narrow column.
		const phone = await browser.newContext({
			baseURL: BASE,
			ignoreHTTPSErrors: true,
			viewport: { width: 390, height: 844 },
			deviceScaleFactor: 2,
			isMobile: true,
			hasTouch: true,
			storageState: AUTH
		});
		const phonePage = await phone.newPage();
		await phonePage.goto('/?page_id=' + demoId);
		await phonePage.locator('.tk-card .cokama-ticker').waitFor();
		await shot(phonePage, 'screenshot-9.png', { selector: '.tk-card', allow: ['.elementor-widget-container'] });
		await phone.close();

		await context.close();
	} finally {
		await browser.close();
		if (complianz) {
			wp(['plugin', 'activate', 'complianz-gdpr']);
		}
	}
})().catch((error) => {
	console.error(error.message);
	process.exit(1);
});
