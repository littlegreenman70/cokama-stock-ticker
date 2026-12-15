#!/usr/bin/env bash
# PHP code passed to wp eval is intentionally single-quoted.
# shellcheck disable=SC2016
#
# Docker smoke test for Cokama Stock Ticker.
#
# Usage: bin/smoke-test.sh <php-version>   e.g. bin/smoke-test.sh 7.4
#        bin/smoke-test.sh --local         run against www.cokama.new with WP-CLI
#
# Starts WordPress + MySQL, activates this plugin alongside Elementor and
# Cokama Spreadsheet Tables (to prove the shared Cokama Tools menu and two
# Cokama plugins cooperate), seeds a value, renders the ticker, checks the
# debug log, then uninstalls with data removal enabled and fails if the
# uninstall produces any fatal error. Local mode runs the same render checks
# against www.cokama.new and restores the previous ticker options afterwards.
#
# Options:
#   COKAMA_TK_SMOKE_EXTRA  tar.gz of extra plugins, or one plugin folder, used
#                          while the extra plugin is not on wordpress.org yet.
#   COKAMA_TK_SMOKE_CORE   WordPress core folder mounted over /usr/src/wordpress,
#                          for the PHP 7.4 image which ships WordPress 6.1.1.
#   COKAMA_TK_SMOKE_PORT   Host port for the test site (default 8898).
#
# Docker is required. Nothing is written outside the containers.

set -euo pipefail

LOCAL=0
if [ "${1:-}" = "--local" ]; then
	LOCAL=1
	VERSION="local"
	SITE="${COKAMA_SMOKE_SITE:-/opt/homebrew/var/www/www.cokama.new}"
else
	VERSION="${1:?Usage: bin/smoke-test.sh <--local|php-version>}"
fi
ROOT="${COKAMA_TK_SMOKE_ROOT:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
KEY="${VERSION//./}"
DB="cokama-tk-smoke-db-${KEY}"
WEB="cokama-tk-smoke-web-${KEY}"
NET="cokama-tk-smoke-net-${KEY}"
PORT="${COKAMA_TK_SMOKE_PORT:-8898}"
PLUGIN="cokama-stock-ticker"
DEBUG_OFFSET=0
if [ "${LOCAL}" = "1" ]; then
	WP_PATH="${SITE}"
	if [ -f "${WP_PATH}/wp-content/debug.log" ]; then
		DEBUG_OFFSET="$(wc -c < "${WP_PATH}/wp-content/debug.log" | tr -d ' ')"
	fi
else
	WP_PATH="/var/www/html"
fi

cleanup() {
	if [ "${LOCAL}" = "1" ]; then
		wp_cli eval --allow-root '
			$prev = json_decode( (string) getenv( "COKAMA_TK_SMOKE_PREV" ), true );
			if ( is_array( $prev ) ) {
				if ( ! empty( $prev["settings_exists"] ) ) {
					update_option( "cokama_tk_settings", $prev["settings"], false );
				} else {
					delete_option( "cokama_tk_settings" );
				}
				if ( ! empty( $prev["state_exists"] ) ) {
					update_option( "cokama_tk_state", $prev["state"], false );
				} else {
					delete_option( "cokama_tk_state" );
				}
			}
		' >/dev/null 2>&1 || true
		return
	fi
	docker rm -f "${WEB}" >/dev/null 2>&1 || true
	docker rm -f "${DB}" >/dev/null 2>&1 || true
	docker network rm "${NET}" >/dev/null 2>&1 || true
}
if [ "${LOCAL}" = "1" ]; then
	wp_cli() {
		php -d memory_limit=512M /opt/homebrew/bin/wp --path="${SITE}" "$@"
	}
	COKAMA_TK_SMOKE_PREV="$(wp_cli eval --allow-root 'echo wp_json_encode( array(
		"settings_exists" => false !== get_option( "cokama_tk_settings", false ),
		"settings" => get_option( "cokama_tk_settings", null ),
		"state_exists" => false !== get_option( "cokama_tk_state", false ),
		"state" => get_option( "cokama_tk_state", null )
	) );')"
	export COKAMA_TK_SMOKE_PREV
	trap cleanup EXIT
	echo "== local: using ${SITE} =="
else
trap cleanup EXIT

echo "== PHP ${VERSION}: starting MySQL and WordPress =="
docker network create "${NET}" >/dev/null
docker run -d --name "${DB}" --network "${NET}" \
	-e MYSQL_ROOT_PASSWORD=root \
	-e MYSQL_DATABASE=wordpress \
	mysql:8.0 >/dev/null

MYSQL_WAIT=0
until docker exec "${DB}" mysql -uroot -proot -h127.0.0.1 -e 'SELECT 1' >/dev/null 2>&1; do
	MYSQL_WAIT=$((MYSQL_WAIT + 2))
	if [ "${MYSQL_WAIT}" -ge 120 ]; then
		echo "FAIL: MySQL did not accept queries within 120 seconds" >&2
		exit 1
	fi
	sleep 2
done

docker run -d --name "${WEB}" --network "${NET}" -p "${PORT}:80" \
	-e WORDPRESS_DB_HOST="${DB}" \
	-e WORDPRESS_DB_USER=root \
	-e WORDPRESS_DB_PASSWORD=root \
	-e WORDPRESS_DB_NAME=wordpress \
	-e WORDPRESS_DEBUG=1 \
	${COKAMA_TK_SMOKE_CORE:+-v "${COKAMA_TK_SMOKE_CORE}:/usr/src/wordpress:ro"} \
	"wordpress:php${VERSION}-apache" >/dev/null

for _ in $(seq 1 90); do
	if docker exec "${WEB}" test -f "${WP_PATH}/wp-config.php"; then
		break
	fi
	sleep 2
done

echo "== PHP ${VERSION}: installing WordPress =="
wp_cli() {
	docker run --rm --user root --volumes-from "${WEB}" --network "${NET}" \
		-e WORDPRESS_DB_HOST="${DB}" -e WORDPRESS_DB_USER=root -e WORDPRESS_DB_PASSWORD=root -e WORDPRESS_DB_NAME=wordpress \
		--entrypoint wp "wordpress:cli-php${VERSION}" "$@"
}

wp_cli core install --allow-root --url="http://localhost:${PORT}" \
	--title="Cokama TT smoke ${VERSION}" \
	--admin_user=admin --admin_password=admin --admin_email=smoke@example.test \
	--skip-email >/dev/null

wp_cli config set WP_DEBUG true --raw --allow-root >/dev/null
wp_cli config set WP_DEBUG_LOG true --raw --allow-root >/dev/null

echo "== PHP ${VERSION}: copying this plugin =="
docker exec "${WEB}" mkdir -p "${WP_PATH}/wp-content/plugins/${PLUGIN}"
tar -C "${ROOT}" \
	--exclude='.git' \
	--exclude='node_modules' \
	--exclude='vendor' \
	--exclude='test-results' \
	--exclude='tests/wordpress' \
	--exclude='tests/e2e/.auth' \
	-cf - . | docker exec -i "${WEB}" tar -xf - -C "${WP_PATH}/wp-content/plugins/${PLUGIN}"

echo "== PHP ${VERSION}: activating alongside Elementor and Cokama Spreadsheet Tables =="
#
# Extra plugins, in order of preference:
#   1. COKAMA_TK_SMOKE_EXTRA: a tar.gz of plugin folders, or one plugin folder
#      (used while Cokama Spreadsheet Tables is not on wordpress.org yet).
#   2. The sibling ../cokama-spreadsheet-tables working copy, when present.
#   3. wordpress.org, which is where they live after release.
#
if [ -n "${COKAMA_TK_SMOKE_EXTRA:-}" ]; then
	if [ -d "${COKAMA_TK_SMOKE_EXTRA}" ]; then
		EXTRA_NAME="$(basename "${COKAMA_TK_SMOKE_EXTRA}")"
		docker exec "${WEB}" mkdir -p "${WP_PATH}/wp-content/plugins/${EXTRA_NAME}"
		tar -C "${COKAMA_TK_SMOKE_EXTRA}" \
			--exclude='.git' --exclude='node_modules' --exclude='vendor' \
			--exclude='test-results' --exclude='tests/wordpress' \
			-cf - . | docker exec -i "${WEB}" tar -xf - -C "${WP_PATH}/wp-content/plugins/${EXTRA_NAME}"
	else
		docker exec -i "${WEB}" tar -xzf - -C "${WP_PATH}/wp-content/plugins" < "${COKAMA_TK_SMOKE_EXTRA}"
	fi
	wp_cli plugin activate --all --allow-root
elif [ -d "${ROOT}/../cokama-spreadsheet-tables" ]; then
	SIBLING="$(cd "${ROOT}/../cokama-spreadsheet-tables" && pwd)"
	docker exec "${WEB}" mkdir -p "${WP_PATH}/wp-content/plugins/cokama-spreadsheet-tables"
	tar -C "${SIBLING}" \
		--exclude='.git' --exclude='node_modules' --exclude='vendor' \
		--exclude='test-results' --exclude='tests/wordpress' \
		-cf - . | docker exec -i "${WEB}" tar -xf - -C "${WP_PATH}/wp-content/plugins/cokama-spreadsheet-tables"
	wp_cli plugin install elementor --activate --allow-root >/dev/null
	wp_cli plugin activate cokama-spreadsheet-tables --allow-root
else
	wp_cli plugin install elementor cokama-spreadsheet-tables --activate --allow-root >/dev/null
fi
wp_cli plugin activate "${PLUGIN}" --allow-root
fi

echo "== PHP ${VERSION}: seeding a value and rendering the ticker =="
wp_cli eval --allow-root '
	update_option("cokama_tk_settings", array(
		"label" => "Cokama plc share price",
		"decimals" => 2,
		"prefix" => "€",
		"thousands" => true,
		"show_change" => true,
		"show_updated" => true,
		"theme" => "clean",
		"layout" => "card",
	));
	Cokama\StockTicker\Storage\State::record_success(11.9, time() - 60);
	Cokama\StockTicker\Storage\State::record_success(12.34, time());
'

RENDER="$(wp_cli eval --allow-root 'echo do_shortcode("[cokama_ticker theme=\"dark\"]");')"
grep -q 'class="cokama-ticker' <<<"${RENDER}" || { echo "FAIL: ticker did not render" >&2; exit 1; }
grep -q 'cokama-ticker--theme-dark' <<<"${RENDER}" || { echo "FAIL: the theme override was ignored" >&2; exit 1; }
grep -q '<data value="12.34">' <<<"${RENDER}" || { echo "FAIL: the value was not rendered" >&2; exit 1; }
grep -q 'cokama-ticker__change--up' <<<"${RENDER}" || { echo "FAIL: the change arrow was not rendered" >&2; exit 1; }
grep -q '<time datetime=' <<<"${RENDER}" || { echo "FAIL: the last updated time was not rendered" >&2; exit 1; }
if grep -q '<script' <<<"${RENDER}"; then
	echo "FAIL: the free plugin printed front-end JavaScript" >&2
	exit 1
fi

NEXT="$(wp_cli eval --allow-root 'echo (int) wp_next_scheduled("cokama_tk_refresh");')"
if [ "${NEXT}" = "0" ]; then
	echo "FAIL: the hourly refresh is not scheduled" >&2
	exit 1
fi

echo "== PHP ${VERSION}: checking debug.log =="
if [ "${LOCAL}" = "1" ]; then
	if [ -f "${WP_PATH}/wp-content/debug.log" ]; then
		NEW_LOG="$(tail -c +$((DEBUG_OFFSET + 1)) "${WP_PATH}/wp-content/debug.log" | grep -i cokama || true)"
		if [ -n "${NEW_LOG}" ]; then
			echo "FAIL: debug.log has lines from Cokama plugins" >&2
			echo "${NEW_LOG}" | tail -40 >&2
			exit 1
		fi
	fi
elif docker exec "${WEB}" sh -c "test -f ${WP_PATH}/wp-content/debug.log && grep -qi cokama ${WP_PATH}/wp-content/debug.log"; then
	echo "FAIL: debug.log has lines from Cokama plugins" >&2
	docker exec "${WEB}" grep -i cokama "${WP_PATH}/wp-content/debug.log" | tail -40 >&2
	exit 1
fi

if [ "${LOCAL}" = "1" ]; then
	echo "== local: skipping uninstall (shared site plugin stays active) =="
else
echo "== PHP ${VERSION}: uninstalling and checking data removal =="
wp_cli eval --allow-root '
	$settings = get_option("cokama_tk_settings", array());
	$settings["remove_on_uninstall"] = true;
	update_option("cokama_tk_settings", $settings);
'
UNINSTALL_LOG="$(wp_cli plugin uninstall "${PLUGIN}" --deactivate --allow-root 2>&1)" || {
	echo "${UNINSTALL_LOG}" >&2
	echo "FAIL: uninstall exited non-zero (possible fatal)" >&2
	exit 1
}
if grep -qi 'fatal error' <<<"${UNINSTALL_LOG}"; then
	echo "${UNINSTALL_LOG}" >&2
	echo "FAIL: uninstall printed a fatal error" >&2
	exit 1
fi

if wp_cli option get cokama_tk_settings --allow-root >/dev/null 2>&1; then
	echo "FAIL: settings option still exists after uninstall" >&2
	exit 1
fi
if wp_cli option get cokama_tk_state --allow-root >/dev/null 2>&1; then
	echo "FAIL: state option still exists after uninstall" >&2
	exit 1
fi
fi

echo "PASS: PHP ${VERSION} smoke test"
