#!/usr/bin/env bash
#
# Builds the production ZIP: dist/advercio-media-gallery.zip
#
# The archive contains a single top-level folder named "advercio-media-gallery" (the plugin slug),
# compiled blocks (build/), and production Composer dependencies (vendor/ with Plugin Update Checker).
# Development files listed in .distignore are excluded.
#
# Usage: bash bin/build-zip.sh [--skip-build]

set -euo pipefail

SLUG="advercio-media-gallery"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIST="${ROOT}/dist"
STAGE="${DIST}/${SLUG}"

cd "${ROOT}"

VERSION="$(sed -n 's/^ \* Version:[[:space:]]*//p' "${SLUG}.php" | head -n1 | tr -d '[:space:]')"
CONST_VERSION="$(sed -n "s/^define( 'ADVERCIO_MEDIA_GALLERY_VERSION', '\([^']*\)' );/\1/p" "${SLUG}.php")"
README_VERSION="$(sed -n 's/^Stable tag:[[:space:]]*//p' readme.txt | tr -d '[:space:]')"
PACKAGE_VERSION="$(node -p "require('./package.json').version")"

for v in "${CONST_VERSION}" "${README_VERSION}" "${PACKAGE_VERSION}"; do
	if [[ "${v}" != "${VERSION}" ]]; then
		echo "Version mismatch: header=${VERSION} constant=${CONST_VERSION} readme=${README_VERSION} package.json=${PACKAGE_VERSION}" >&2
		exit 1
	fi
done

if [[ "${1:-}" != "--skip-build" ]]; then
	npm run build
fi

if [[ ! -f build/blocks/photo-gallery/block.json ]]; then
	echo "Missing compiled blocks in build/. Run npm run build first." >&2
	exit 1
fi

rm -rf "${DIST}"
mkdir -p "${STAGE}"

# Copy everything except .distignore entries (tar is available everywhere; rsync is not).
EXCLUDES=("--exclude=./vendor" "--exclude=./dist")
while IFS= read -r line; do
	[[ -z "${line}" || "${line}" == \#* ]] && continue
	EXCLUDES+=("--exclude=./${line}")
done < .distignore

tar -cf - "${EXCLUDES[@]}" . | tar -xf - -C "${STAGE}"

# Production-only Composer dependencies, installed fresh inside the staging folder.
cp composer.json "${STAGE}/"
if [[ -f composer.lock ]]; then
	cp composer.lock "${STAGE}/"
fi
composer install --working-dir="${STAGE}" --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-progress
rm -f "${STAGE}/composer.lock"

# Strip VCS metadata that source installs may leave behind.
find "${STAGE}/vendor" -name '.git' -prune -exec rm -rf {} +

# Sanity checks on the staged plugin.
for required in "${SLUG}.php" uninstall.php readme.txt includes/class-plugin.php assets/js/frontend.js build/blocks/photo-gallery/block.json vendor/autoload.php vendor/yahnis-elsts/plugin-update-checker/plugin-update-checker.php; do
	if [[ ! -e "${STAGE}/${required}" ]]; then
		echo "Production package is missing ${required}" >&2
		exit 1
	fi
done

if [[ -d "${STAGE}/src" || -d "${STAGE}/tests" || -d "${STAGE}/node_modules" ]]; then
	echo "Development folders leaked into the package." >&2
	exit 1
fi

(cd "${DIST}" && zip -rq "${SLUG}.zip" "${SLUG}")

echo "Built ${DIST}/${SLUG}.zip (version ${VERSION})"
