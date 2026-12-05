# Contributing

## Requirements

- PHP 8.2+ and Composer 2
- Node.js 22 (see `.nvmrc`) and npm

## Setup

```bash
composer install
npm ci
npm run build
```

## Quality checks

Run all of these before opening a pull request — CI runs the same commands.

```bash
find . -name '*.php' -not -path './vendor/*' -not -path './node_modules/*' -print0 | xargs -0 -n1 php -l
vendor/bin/phpcs
vendor/bin/phpunit
npm run lint:js
npm run lint:css
npm run test:js
npm run build
```

Real WordPress integration tests (WordPress on SQLite + Chromium; see README):

```bash
npm run zip
bash tests/integration/run.sh 7.1.5
```

## Coding standards

- PHP follows WordPress Coding Standards (WPCS 3) with short array syntax; namespace `Advercio\MediaGallery`; text domain `advercio-media-gallery`.
- Escape late, sanitise early, verify nonces and capabilities on every write.
- No credentials, tokens or site-specific values in the repository.
- New behaviour needs unit tests (PHPUnit + Brain Monkey for PHP, Vitest for JS).

## Releasing

1. Bump the version in `advercio-media-gallery.php` (header and `ADVERCIO_MEDIA_GALLERY_VERSION`), `readme.txt` (`Stable tag`), `package.json` and `composer.json`.
2. Add a `## [x.y.z]` section to `CHANGELOG.md`.
3. Run `npm run zip` locally to confirm the package builds.
4. Commit, then tag `vx.y.z` and push the tag. The **Release** workflow builds `advercio-media-gallery.zip` and creates a **draft** GitHub Release.
5. Review the draft and publish it. Sites update only after the release is published.
