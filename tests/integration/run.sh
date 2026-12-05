#!/usr/bin/env bash
#
# Real WordPress integration tests.
#
# Installs WordPress (from the official GitHub mirror) on SQLite, installs the plugin from the
# production ZIP in dist/, then runs:
#   1. integration-test.php  - PHP checks inside WordPress (activation, saving, shortcodes, blocks, REST, dashboard).
#   2. browser-test.js       - Playwright checks in Chromium (lightbox, load more, admin screens, block editor).
#   3. update-test.php       - update to a simulated v1.0.1 GitHub release via Plugin Update Checker.
#   4. uninstall-test.php    - uninstall with "delete data" off, then on.
#
# Usage: tests/integration/run.sh <wordpress-version> [port]
#   e.g. tests/integration/run.sh 7.1.5
# Requires: php (pdo_sqlite, gd), git, unzip, node with the playwright package and Chromium.
# Run `npm run zip` (or bin/build-zip.sh) first so dist/advercio-media-gallery.zip exists.
# Set AMG_IT_SKIP_BROWSER=1 to skip the Playwright step.
# Database: SQLite by default. For MySQL/MariaDB set AMG_IT_DB=mysql and AMG_IT_DB_HOST, AMG_IT_DB_USER,
# AMG_IT_DB_PASSWORD, AMG_IT_DB_NAME (the database is dropped and recreated: use a throwaway one).

set -euo pipefail

WP_VERSION="${1:?Usage: run.sh <wordpress-version> [port]}"
PORT="${2:-8089}"
HERE="$(cd "$(dirname "$0")" && pwd)"
ROOT="$(cd "${HERE}/../.." && pwd)"
ZIP="${ROOT}/dist/advercio-media-gallery.zip"
WORK="${AMG_IT_DIR:-${ROOT}/.integration}"
SQLITE_TAG="v2.2.23"
DB="${AMG_IT_DB:-sqlite}"
SITE="${WORK}/site-${WP_VERSION}-${DB}"

[[ -f "${ZIP}" ]] || { echo "Missing ${ZIP}. Run npm run zip first." >&2; exit 1; }
mkdir -p "${WORK}"

# Sources (cached between runs).
if [[ ! -d "${WORK}/wordpress-${WP_VERSION}" ]]; then
	git -c advice.detachedHead=false clone -q --depth 1 --branch "${WP_VERSION}" https://github.com/WordPress/WordPress.git "${WORK}/wordpress-${WP_VERSION}"
fi
if [[ ! -d "${WORK}/sqlite-${SQLITE_TAG}" ]]; then
	git -c advice.detachedHead=false clone -q --depth 1 --branch "${SQLITE_TAG}" https://github.com/WordPress/sqlite-database-integration.git "${WORK}/sqlite-${SQLITE_TAG}"
fi

# Fresh site.
rm -rf "${SITE}"
mkdir -p "${SITE}"
cp -r "${WORK}/wordpress-${WP_VERSION}/." "${SITE}/"
rm -rf "${SITE}/.git"
if [[ "${DB}" == "sqlite" ]]; then
	# -L: the plugin's wp-includes/database folder is a symlink inside the monorepo.
	cp -rL "${WORK}/sqlite-${SQLITE_TAG}/packages/plugin-sqlite-database-integration" "${SITE}/wp-content/plugins/sqlite-database-integration"
	sed -e "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#${SITE}/wp-content/plugins/sqlite-database-integration#" \
		-e "s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#" \
		"${SITE}/wp-content/plugins/sqlite-database-integration/db.copy" > "${SITE}/wp-content/db.php"
	mkdir -p "${SITE}/wp-content/database"
	DB_DEFINES="define( 'DB_NAME', 'wp' ); define( 'DB_USER', '' ); define( 'DB_PASSWORD', '' ); define( 'DB_HOST', '' );
define( 'DB_DIR', __DIR__ . '/wp-content/database/' ); define( 'DB_FILE', '.ht.sqlite' );"
else
	: "${AMG_IT_DB_HOST:?}" "${AMG_IT_DB_USER:?}" "${AMG_IT_DB_PASSWORD?}" "${AMG_IT_DB_NAME:?}"
	AMG_IT_DB_HOST="${AMG_IT_DB_HOST}" AMG_IT_DB_USER="${AMG_IT_DB_USER}" AMG_IT_DB_PASSWORD="${AMG_IT_DB_PASSWORD}" AMG_IT_DB_NAME="${AMG_IT_DB_NAME}" php -r '
		$db = new mysqli( getenv( "AMG_IT_DB_HOST" ), getenv( "AMG_IT_DB_USER" ), getenv( "AMG_IT_DB_PASSWORD" ) );
		$name = $db->real_escape_string( getenv( "AMG_IT_DB_NAME" ) );
		$db->query( "DROP DATABASE IF EXISTS `$name`" );
		$db->query( "CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci" ) || exit( 1 );
		echo "Database: " . $db->server_info . PHP_EOL;'
	DB_DEFINES="define( 'DB_NAME', getenv( 'AMG_IT_DB_NAME' ) ); define( 'DB_USER', getenv( 'AMG_IT_DB_USER' ) ); define( 'DB_PASSWORD', (string) getenv( 'AMG_IT_DB_PASSWORD' ) ); define( 'DB_HOST', getenv( 'AMG_IT_DB_HOST' ) );"
fi

# Throwaway keys for a disposable local test site.
cat > "${SITE}/wp-config.php" <<CFG
<?php
${DB_DEFINES}
define( 'DB_CHARSET', 'utf8mb4' ); define( 'DB_COLLATE', '' );
\$table_prefix = 'wp_';
foreach ( [ 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' ] as \$amg_key ) { define( \$amg_key, 'integration-test-only-' . \$amg_key ); }
define( 'WP_DEBUG', true ); define( 'WP_DEBUG_LOG', __DIR__ . '/debug.log' ); define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_HOME', 'http://127.0.0.1:${PORT}' ); define( 'WP_SITEURL', 'http://127.0.0.1:${PORT}' );
define( 'AUTOMATIC_UPDATER_DISABLED', true ); define( 'WP_HTTP_BLOCK_EXTERNAL', true );
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }
require_once ABSPATH . 'wp-settings.php';
CFG

cat > "${SITE}/amg-install.php" <<'PHP'
<?php
define( 'WP_INSTALLING', true );
$_SERVER['HTTP_HOST'] = '127.0.0.1'; $_SERVER['REQUEST_URI'] = '/';
require __DIR__ . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
$r = wp_install( 'AMG Test', 'admin', 'admin@example.test', true, '', 'admin-test-pass' );
if ( is_wp_error( $r ) ) { fwrite( STDERR, $r->get_error_message() . "\n" ); exit( 1 ); }
echo 'Installed WordPress ' . get_bloginfo( 'version' ) . "\n";
PHP
(cd "${SITE}" && php amg-install.php 2> >(grep -v sendmail >&2))

unzip -q "${ZIP}" -d "${SITE}/wp-content/plugins/"
cp "${HERE}/router.php" "${SITE}/router.php"

STATUS=0

echo "== Activation"
ACTIVATION="$(php "${HERE}/activate.php" "${SITE}")" || STATUS=1
echo "${ACTIVATION}"
[[ "${ACTIVATION}" == "activated" ]] || STATUS=1

echo "== PHP integration tests"
php "${HERE}/integration-test.php" "${SITE}" || STATUS=1

if [[ "${AMG_IT_SKIP_BROWSER:-0}" != "1" ]]; then
	echo "== Browser tests"
	IDS="$(php "${HERE}/seed-pages.php" "${SITE}" | tail -n1)"
	(cd "${SITE}" && PHP_CLI_SERVER_WORKERS=4 php -S "127.0.0.1:${PORT}" router.php > "${WORK}/server-${WP_VERSION}.log" 2>&1) &
	SERVER_PID=$!
	trap 'kill "${SERVER_PID}" 2>/dev/null || true; pkill -f "php -S 127.0.0.1:${PORT}" 2>/dev/null || true' EXIT
	for _ in $(seq 1 50); do curl -fsS -o /dev/null "http://127.0.0.1:${PORT}/" 2>/dev/null && break; sleep 0.2; done
	mkdir -p "${WORK}/screenshots-${WP_VERSION}-${DB}"
	(cd "${ROOT}" && node "${HERE}/browser-test.js" "http://127.0.0.1:${PORT}" "${IDS}" "${WORK}/screenshots-${WP_VERSION}-${DB}") || STATUS=1
fi

echo "== Update from GitHub release (simulated API, real Plugin_Upgrader)"
for SCENARIO in draft no-asset none published; do
	php "${HERE}/update-test.php" "${SITE}" "${ZIP}" "${SCENARIO}" || STATUS=1
done

echo "== Uninstall (keep data)"
php "${HERE}/uninstall-test.php" "${SITE}" 0 || STATUS=1
php "${HERE}/activate.php" "${SITE}" > /dev/null
echo "== Uninstall (delete data)"
php "${HERE}/uninstall-test.php" "${SITE}" 1 || STATUS=1

echo "== debug.log"
# WordPress core's own update checks fail offline; anything else is a finding.
if [[ -f "${SITE}/debug.log" ]] && grep -v -E 'wp_update_(plugins|themes)|wp_version_check|wp-includes/update\.php' "${SITE}/debug.log" | grep -q .; then
	grep -v -E 'wp_update_(plugins|themes)|wp_version_check|wp-includes/update\.php' "${SITE}/debug.log"
	STATUS=1
else
	echo "  ok   no PHP errors, warnings or notices"
fi

exit "${STATUS}"
