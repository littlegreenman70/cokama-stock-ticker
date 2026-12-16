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
	'#cmplz-cookiebanner-container',
	'#cmplz-manage-consent',
	'.cmplz-cookiebanner',
	'.cmplz-manage-consent',
	'.e-notice',
	'#e-admin-top-bar .e-admin-top-bar__notice',
	'.notice:not(.cokama-notice)',
	'.elementor-license-banner',
	'#elementor-notice-bar',
	'.e-notice-bar',
	'[class*="elementor-license"]',
	'[id*="elementor-notice"]',
	'.jupiterx-corner-buttons'
];

const CAPTURE_CSS = [
	'#cmplz-cookiebanner-container,#cmplz-manage-consent,.cmplz-cookiebanner,.cmplz-manage-consent{display:none!important}',
	'.e-notice,.e-notice-bar{display:none!important}',
	'#e-admin-top-bar .e-admin-top-bar__notice{display:none!important}',
	'.notice:not(.cokama-notice){display:none!important}',
	'.elementor-license-banner,#elementor-notice-bar,.e-notice-bar,[class*="elementor-license"],[id*="elementor-notice"]{display:none!important}',
	'.jupiterx-corner-buttons{display:none!important}',
	'.yoast-issue-counter,[class*="yoast-issue-counter"],#wpadminbar .wpseo-score-icon{display:none!important}'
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


async function assertNoUnwantedContent(page) {
	const problems = await page.evaluate(() => {
		const visible = (node) => {
			const style = window.getComputedStyle(node);
			const box = node.getBoundingClientRect();
			return style.display !== 'none' && style.visibility !== 'hidden' && style.opacity !== '0' && box.width > 0 && box.height > 0;
		};
		const badText = [];
		const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
		let node;
		while ((node = walker.nextNode())) {
			const text = (node.nodeValue || '').trim();
			if (!text || !node.parentElement || !visible(node.parentElement)) {
				continue;
			}
			if (/Activate Your License|Activate your license/i.test(text) || /E2E|\d{10}/.test(text)) {
				badText.push(text.slice(0, 160));
			}
		}
		const pink = [];
		document.querySelectorAll('body *').forEach((element) => {
			if (!visible(element)) {
				return;
			}
			const bg = window.getComputedStyle(element).backgroundColor || '';
			const match = bg.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([0-9.]+))?\)/);
			if (!match) {
				return;
			}
			const r = Number(match[1]);
			const g = Number(match[2]);
			const alpha = match[4] === undefined ? 1 : Number(match[4]);
			if (alpha > 0.05 && r > 180 && g < 80) {
				pink.push(element.tagName + '.' + element.className + ' ' + bg);
			}
		});
		return { badText, pink };
	});
	if (problems.badText.length) {
		throw new Error('Unwanted visible text: ' + problems.badText.join(' | '));
	}
	if (problems.pink.length) {
		throw new Error('Pink/magenta background visible: ' + problems.pink.slice(0, 8).join(' | '));
	}
	console.log('  CHECK no E2E/timestamps and no pink licence bar');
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

	const foreign = await page.evaluate((allow) => {
		const visible = (node) => {
			const style = window.getComputedStyle(node);
			const box = node.getBoundingClientRect();
			return style.display !== 'none' && style.visibility !== 'hidden' && Number(style.opacity) !== 0 && box.width > 0 && box.height > 0;
		};
		const overlaps = (a, b) => !(a.right <= b.left || a.left >= b.right || a.bottom <= b.top || a.top >= b.bottom);
		const roots = Array.from(document.querySelectorAll('.cokama-ticker'));
		const overlays = [];
		document.querySelectorAll('body *').forEach((node) => {
			const style = window.getComputedStyle(node);
			if (style.position !== 'fixed' && style.position !== 'sticky') {
				return;
			}
			if (node.closest('#wpadminbar, #adminmenuwrap, #adminmenuback, #wpfooter, header, nav, .site-header, #elementor-panel, #elementor-panel-elements-search-area, #elementor-editor-wrapper, .elementor-element, [class*="cokama"]')) {
				return;
			}
			if (allow.some((selector) => node.matches(selector))) {
				return;
			}
			if (!visible(node)) {
				return;
			}
			const rect = node.getBoundingClientRect();
			if (rect.width * rect.height < 2500) {
				return;
			}
			if (roots.length && !roots.some((root) => overlaps(rect, root.getBoundingClientRect()))) {
				return;
			}
			overlays.push(node.tagName + '#' + node.id + '.' + node.className);
		});
		const badText = [];
		const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
		let textNode;
		while ((textNode = walker.nextNode())) {
			const text = (textNode.nodeValue || '').trim();
			const parent = textNode.parentElement;
			if (!text || !parent || !visible(parent) || parent.closest('.cokama-ticker, #wpadminbar, #adminmenu, #adminmenuwrap, #elementor-panel')) {
				continue;
			}
			if (!/\b(accept|cookie)\b/i.test(text)) {
				continue;
			}
			const box = parent.getBoundingClientRect();
			let fixed = false;
			let cursor = parent;
			while (cursor && cursor !== document.body) {
				const cs = window.getComputedStyle(cursor);
				if (cs.position === 'fixed' || cs.position === 'sticky') {
					fixed = true;
					break;
				}
				cursor = cursor.parentElement;
			}
			const inPlugin = roots.some((root) => overlaps(box, root.getBoundingClientRect()));
			if (roots.length && !fixed && !inPlugin) {
				continue;
			}
			badText.push(text.slice(0, 140));
		}
		return { overlays, badText };
	}, allowed);

	if (foreign.overlays.length) {
		throw new Error('Floating element overlay: ' + foreign.overlays.join(' | '));
	}
	if (foreign.badText.length) {
		throw new Error('Cookie or accept text outside the plugin: ' + foreign.badText.join(' | '));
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
	await assertNoUnwantedContent(page);
	if (selector) {
		await page.locator(selector).screenshot({ path: path.join(OUT, filename) });
	} else {
		await page.screenshot({ path: path.join(OUT, filename), fullPage });
	}
	console.log('Saved ' + filename);
}

function pngSize(file) {
	const buffer = fs.readFileSync(file);
	if (buffer.length < 24 || buffer.toString('ascii', 1, 4) !== 'PNG') {
		throw new Error('Not a PNG: ' + file);
	}
	return { width: buffer.readUInt32BE(16), height: buffer.readUInt32BE(20) };
}

async function shotWithContext(page, filename, selector, expected) {
	await page.addStyleTag({ content: CAPTURE_CSS });
	await page.locator(selector).first().scrollIntoViewIfNeeded();
	await page.waitForTimeout(300);
	await assertClean(page, ['.elementor-widget-container']);
	await assertNoUnwantedContent(page);
	const plan = await page.evaluate((sel) => {
		const wrapper = document.querySelector(sel);
		if (!wrapper) {
			throw new Error('Missing capture wrapper ' + sel);
		}
		const ticker = wrapper.querySelector('.cokama-ticker') || wrapper;
		const rect = wrapper.getBoundingClientRect();
		const tRect = ticker.getBoundingClientRect();
		const style = window.getComputedStyle(wrapper);
		const visible = (node) => {
			const cs = window.getComputedStyle(node);
			const box = node.getBoundingClientRect();
			return cs.display !== 'none' && cs.visibility !== 'hidden' && Number(cs.opacity) !== 0 && box.width > 0 && box.height > 0;
		};
		const contains = (outer, inner) => inner.left >= outer.left - 0.5 && inner.top >= outer.top - 0.5 && inner.right <= outer.right + 0.5 && inner.bottom <= outer.bottom + 0.5;
		const disjoint = (a, b) => a.right <= b.left + 0.5 || a.left >= b.right - 0.5 || a.bottom <= b.top + 0.5 || a.top >= b.bottom - 0.5;
		const textInside = [];
		const textOutside = [];
		const textCut = [];
		let headingsInCapture = [];
		Array.prototype.forEach.call(document.querySelectorAll('body *'), (node) => {
			if (node.closest('.cokama-ticker') === null && node !== ticker) {
				if (/^H[1-6]$/.test(node.tagName) && visible(node)) {
					const hb = node.getBoundingClientRect();
					if (!disjoint(hb, rect)) {
						headingsInCapture.push(node.tagName + ':' + (node.textContent || '').trim());
					}
				}
			}
			if (!visible(node)) {
				return;
			}
			let hasText = false;
			Array.prototype.forEach.call(node.childNodes, (child) => {
				if (child.nodeType === 3 && (child.nodeValue || '').trim() !== '') {
					hasText = true;
				}
			});
			if (!hasText) {
				return;
			}
			const box = node.getBoundingClientRect();
			const label = node.tagName + '.' + node.className + ':' + (node.textContent || '').trim().slice(0, 40);
			if (contains(rect, box)) {
				textInside.push(label);
			} else if (disjoint(rect, box)) {
				textOutside.push(label);
			} else {
				textCut.push(label + ' @ ' + Math.round(box.left) + ',' + Math.round(box.top) + ' ' + Math.round(box.width) + 'x' + Math.round(box.height));
			}
		});
		const direction = ticker.querySelector('.cokama-ticker__change--up') ? 'up' : (ticker.querySelector('.cokama-ticker__change--down') ? 'down' : 'none');
		return {
			rect: { left: rect.left, top: rect.top, right: rect.right, bottom: rect.bottom, width: rect.width, height: rect.height },
			tickerBox: { left: tRect.left, top: tRect.top, right: tRect.right, bottom: tRect.bottom },
			padding: {
				top: parseFloat(style.paddingTop),
				right: parseFloat(style.paddingRight),
				bottom: parseFloat(style.paddingBottom),
				left: parseFloat(style.paddingLeft)
			},
			direction,
			textInside,
			textOutside,
			textCut,
			headingsInCapture
		};
	}, selector);
	const pad = plan.padding;
	if (Math.abs(pad.top - 24) > 0.5 || Math.abs(pad.right - 24) > 0.5 || Math.abs(pad.bottom - 24) > 0.5 || Math.abs(pad.left - 24) > 0.5) {
		throw new Error('Capture padding is not 24px for ' + filename + ': ' + JSON.stringify(pad));
	}
	if (plan.headingsInCapture.length) {
		throw new Error('A heading falls inside the capture for ' + filename + ': ' + plan.headingsInCapture.join(' | '));
	}
	if (plan.textCut.length) {
		throw new Error('A text element is cut by the capture edge for ' + filename + ': ' + plan.textCut.join(' | '));
	}
	if (expected && plan.direction !== expected.direction) {
		throw new Error('Caption mismatch for ' + filename + ': expected ' + expected.direction + ' but ticker shows ' + plan.direction);
	}
	const out = path.join(OUT, filename);
	await page.locator(selector).screenshot({ path: out });
	const size = pngSize(out);
	const dpr = await page.evaluate(() => window.devicePixelRatio || 1);
	const wantW = Math.round(plan.rect.width * dpr);
	const wantH = Math.round(plan.rect.height * dpr);
	if (Math.abs(size.width - wantW) > 4 || Math.abs(size.height - wantH) > 4) {
		throw new Error('Element screenshot size mismatch for ' + filename + ': image ' + size.width + 'x' + size.height + ' element ' + wantW + 'x' + wantH);
	}
	const relativeBox = {
		left: Math.round((plan.tickerBox.left - plan.rect.left) * dpr),
		top: Math.round((plan.tickerBox.top - plan.rect.top) * dpr),
		right: Math.round((plan.tickerBox.right - plan.rect.left) * dpr),
		bottom: Math.round((plan.tickerBox.bottom - plan.rect.top) * dpr)
	};
	if (relativeBox.left < 0 || relativeBox.top < 0 || relativeBox.right > size.width || relativeBox.bottom > size.height) {
		throw new Error('Ticker box falls outside the image for ' + filename + ': ' + JSON.stringify(relativeBox) + ' image ' + size.width + 'x' + size.height);
	}
	console.log('ASSERT ' + filename + ' ' + (expected ? expected.label : '') + ' element ' + size.width + 'x' + size.height + ' padding=24px ticker box ' + relativeBox.left + ',' + relativeBox.top + ' to ' + relativeBox.right + ',' + relativeBox.bottom + ' text inside=' + plan.textInside.length + ' outside=' + plan.textOutside.length + ' cut=0 headingsInCapture=0 direction=' + plan.direction);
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

	try {
		wp(['eval', 'foreach (get_posts(array("post_type"=>"any","post_status"=>"any","posts_per_page"=>-1)) as $p) { if (preg_match("/E2E|[0-9]{10}/i", $p->post_title)) { wp_delete_post($p->ID, true); } }']);
	} catch (error) {
		console.log('No test posts to delete.');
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

		// A demo page: three layouts, each in its own padded wrapper so the shot
		// is an element screenshot of the layout with 24px of space around it.
		const wrapStyle = 'display:inline-block;padding:24px;box-sizing:border-box;max-width:100%';
		const content = '<!-- wp:html -->'
			+ '<h2>Inline</h2><div class="tk-shot tk-shot--inline" style="' + wrapStyle + '"><div class="tk-inline">[cokama_ticker layout="inline"]</div></div>'
			+ '<h2>Card</h2><div class="tk-shot tk-shot--card" style="' + wrapStyle + '"><div class="tk-card">[cokama_ticker layout="card"]</div></div>'
			+ '<h2>Large figure</h2><div class="tk-shot tk-shot--large" style="' + wrapStyle + '"><div class="tk-large">[cokama_ticker layout="large" align="center"]</div></div>'
			+ '<!-- /wp:html -->';
		const existing = wp(['post', 'list', '--post_type=page', '--name=cokama-ticker-demo', '--field=ID', '--format=ids']);
		const demoId = existing || wp(['post', 'create', '--post_type=page', '--post_title=Stock Ticker Demo', '--post_name=cokama-ticker-demo', '--post_status=publish', '--post_content=' + content, '--porcelain']);
		if (existing) {
			wp(['post', 'update', demoId, '--post_content=' + content]);
		}

		// Captions match the images: Inline (up), Card (down), Large (up).
		await page.goto('/?page_id=' + demoId);
		await page.locator('.tk-inline .cokama-ticker__change--up').waitFor();
		await shotWithContext(page, 'screenshot-4.png', '.tk-shot--inline', { direction: 'up', label: 'Inline (up)' });

		setPrice(9.5);
		wp(['cokama-tk', 'refresh']);
		await page.goto('/?page_id=' + demoId);
		await page.locator('.tk-card .cokama-ticker__change--down').waitFor();
		await shotWithContext(page, 'screenshot-5.png', '.tk-shot--card', { direction: 'down', label: 'Card (down)' });

		setPrice(12.34);
		wp(['cokama-tk', 'refresh']);
		await page.goto('/?page_id=' + demoId);
		await page.locator('.tk-large .cokama-ticker__change--up').waitFor();
		await shotWithContext(page, 'screenshot-6.png', '.tk-shot--large', { direction: 'up', label: 'Large (up)' });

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

		// 8. The Elementor widget. Move the price up from the last good 12.34.
		wp(['eval', 'update_option("cokama_tk_settings", array_merge(get_option("cokama_tk_settings", array()), array("url"=>"https://www.cokama.new/wp-content/uploads/cokama-tk-fixtures/quote.json")));']);
		setPrice(13.4);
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
		await page.locator('.cokama-ticker__change--up').waitFor();
		console.log('ASSERT shot 8 Elementor Large layout shows up change');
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
		setPrice(9.5);
		wp(['cokama-tk', 'refresh']);
		const phonePage = await phone.newPage();
		await phonePage.goto('/?page_id=' + demoId);
		await phonePage.locator('.tk-card .cokama-ticker__change--down').waitFor();
		console.log('ASSERT shot 9 phone Card layout shows down change');
		await shot(phonePage, 'screenshot-9.png', { selector: '.tk-card', allow: ['.elementor-widget-container'] });
		await phone.close();

		await context.close();
		execFileSync('node', [path.join(__dirname, 'capture-german.js')], { stdio: 'inherit' });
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
