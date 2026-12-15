'use strict';

const fs = require('fs');
const path = require('path');
const { SITE, wp, captureGerman } = require('./helpers/german');

(async () => {
	const fixture = '/opt/homebrew/var/www/www.cokama.new/wp-content/uploads/cokama-tk-fixtures/quote.json';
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
			'post', 'create', '--post_type=page', '--post_status=publish',
			'--post_title=German ticker demo', '--post_name=cokama-german-ticker',
			'--post_content=' + content, '--porcelain',
		]));
	}
	const pageUrl = wp(['eval', 'echo get_permalink(' + pageId + ');']);
	await captureGerman({
		domain: 'cokama-stock-ticker',
		auth: path.join(__dirname, '.auth', 'state.json'),
		outDir: path.join(__dirname, '..', '..', '.wordpress-org'),
		adminPath: '/wp-admin/admin.php?page=cokama-stock-ticker',
		adminWait: '.cokama-tk-wrap',
		adminFile: 'screenshot-10-german-admin.png',
		frontPath: pageUrl,
		frontWait: '.cokama-ticker',
		frontFile: 'screenshot-11-german-frontend.png',
	});
})().catch((error) => {
	console.error(error.message);
	process.exit(1);
});
