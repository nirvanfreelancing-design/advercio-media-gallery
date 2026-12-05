# Advercio Media Gallery

Photo albums, video collections, a lightbox, seven Gutenberg blocks and seven shortcodes for WordPress — by **Advercio**.

- **Standalone:** it does not need VSK News Core, Advercio News Blocks or any other Advercio plugin.
- **Requires:** WordPress 6.6+ and PHP 8.2+.
- **Text domain:** `advercio-media-gallery`. **Namespace:** `Advercio\MediaGallery`.

## Features

| Module | What it does |
| --- | --- |
| Dashboard | Real counts of albums, images used in albums, videos, collections and categories; recent albums, uploads, activity and (with tracking on) most viewed. Cached for 10 minutes and cleared on changes. |
| Photo albums | Multi-select from the Media Library, drag-and-drop or Alt + Arrow reordering, cover image, per-image caption and credit, event date, location and photographer, bulk remove. |
| Videos | YouTube (including Shorts), self-hosted URL (mp4/m4v/webm/ogv/ogg/mov) or Media Library upload. Click-to-play facade on `youtube-nocookie.com`; the poster is the featured image, or YouTube's thumbnail from `i.ytimg.com` if none is set. Nothing is ever downloaded. |
| Gallery viewer | Grid, masonry, justified and horizontal layouts. Lightbox with keyboard, swipe, 2× zoom, captions, credits, counter and focus trap. |
| Categories | Shared `advercio_gallery_category` taxonomy seeded with Hindi defaults, album tags, video collections, category cover images. |
| Blocks | Photo Gallery, Album Grid, Featured Album, Video Gallery, Featured Video, Media Carousel, Gallery Categories. |
| Search & filters | Keyword, category, photographer, year and sort order on album grids. |
| Media Library | See which images are in albums; add selected images to an album in bulk. |
| Updates | Plugin Update Checker reads GitHub Releases and installs the `advercio-media-gallery.zip` asset. |

## Installation

1. Download `advercio-media-gallery.zip` from the repository's **Releases** page. (Don't use GitHub's "Source code" ZIP: it has no `vendor/` or `build/` folders.)
2. **Plugins → Add New → Upload Plugin**, choose the ZIP, **Install**, then **Activate**.
3. Go to **Media Gallery → Settings** and set the defaults.
4. Create an album under **Media Gallery → Add New Album** and a video under **Media Gallery → Videos → Add New**.

Album and video pages display their gallery and player automatically. Turn this off in Settings if your theme has its own templates.

## Shortcodes

| Shortcode | Key attributes |
| --- | --- |
| `[advercio_photo_gallery id="123"]` | `id`, `show_title` + display attributes |
| `[advercio_album_grid]` | `ids`, `categories`, `tags`, `search`, `photographer`, `year`, `date_from`, `date_to`, `orderby`, `exclude`, `show_filters`, `show_meta`, `show_excerpt`, `show_count` + display attributes |
| `[advercio_featured_album id="123"]` | `id`, `categories`, `orderby`, `preview` |
| `[advercio_video_gallery]` | `ids`, `categories`, `collections`, `featured`, `search`, `orderby`, `show_excerpt` + display attributes |
| `[advercio_featured_video]` | `id`, `categories`, `collections`, `show_title`, `show_description` |
| `[advercio_media_carousel source="images"]` | `source` (images/albums/videos), `id`, `ids`, `categories`, `collections`, `featured`, `orderby`, `limit`, `label` |
| `[advercio_gallery_categories]` | `ids`, `parent`, `hide_empty`, `show_count`, `link_to`, `filter_url`, `display` |

Display attributes: `layout` (grid/masonry/justified/horizontal), `columns`, `columns_tablet`, `columns_mobile`, `aspect_ratio`, `gap`, `row_height`, `show_captions`, `show_credits`, `lightbox`, `lazy_load`, `pagination` (none/numbers/load_more), `per_page`, `mobile_behavior` (stack/swipe), `class`. Empty attributes use the values from Settings.

The full reference, including developer filters, is in **Media Gallery → Documentation**.

## Development

```bash
composer install
npm ci
npm run build      # compiles src/blocks into build/blocks
npm run start      # watch mode
```

Checks (all run in CI by `.github/workflows/tests.yml`):

```bash
vendor/bin/phpcs
vendor/bin/phpunit
npm run lint:js
npm run lint:css
npm run test:js
```

Build the production ZIP (checks that every version number agrees):

```bash
npm run zip
```

The ZIP is written to `dist/advercio-media-gallery.zip` and contains one top-level `advercio-media-gallery/` folder with production Composer dependencies and the compiled blocks.

## Automatic updates and releases

The plugin uses [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) pointed at this repository's **published** GitHub Releases, and installs the release asset named `advercio-media-gallery.zip`.

Release process:

1. Bump the version in the plugin header, `ADVERCIO_MEDIA_GALLERY_VERSION`, `readme.txt` (`Stable tag`), `package.json` and `composer.json`, and add a `## [x.y.z]` section to `CHANGELOG.md`.
2. Commit and push a tag `vx.y.z`.
3. `.github/workflows/release.yml` checks the tag matches the plugin version, runs the full test suite, builds the ZIP and creates a **draft** release with the CHANGELOG notes.
4. A maintainer reviews and **publishes** the draft. Sites see the update only after it's published.

If the repository is private, define a read-only token in `wp-config.php` on each site (never in the plugin):

```php
define( 'ADVERCIO_MEDIA_GALLERY_GITHUB_TOKEN', 'github_pat_…' );
```

## Testing

There are three layers, all run by `.github/workflows/tests.yml` on every push.

1. **Unit and static checks** (fast, no WordPress): PHP syntax, PHPCS (WordPress security sniffs and PHP compatibility), PHPUnit with WordPress mocked by Brain Monkey, ESLint, Stylelint, Vitest in jsdom, the block build and the ZIP packaging.
2. **Real WordPress integration tests** (`tests/integration/`). These install WordPress from the official GitHub mirror on SQLite and install the plugin from the production ZIP. They then run 97 PHP checks inside WordPress (activation, album and video saving, permissions, shortcodes, blocks, REST, dashboard, deletion) and 54 Chromium checks with Playwright (lightbox, swipe, load more, filters, YouTube facade, every admin screen, album editor, settings, block editor). They also test the GitHub update path and uninstall in both modes, and fail on any PHP notice in `debug.log`. The update test simulates GitHub's API; WordPress and PUC do the real work of offering the release, downloading the ZIP asset and replacing the plugin. Draft releases and releases without the ZIP asset must not be offered. CI runs the suite on WordPress 6.6.12 with PHP 8.2 on SQLite, WordPress 7.1.5 with PHP 8.4 on SQLite, and WordPress 7.1.5 with PHP 8.3 on MySQL 8.

   ```bash
   npm run zip
   bash tests/integration/run.sh 7.1.5
   ```

   They need PHP with `pdo_sqlite` and `gd`, git, and Playwright's Chromium (`npx playwright install chromium`, or point `AMG_CHROMIUM` at an existing Chromium binary). To use MySQL/MariaDB instead of SQLite, set `AMG_IT_DB=mysql` plus `AMG_IT_DB_HOST`, `AMG_IT_DB_USER`, `AMG_IT_DB_PASSWORD` and `AMG_IT_DB_NAME`. That database is dropped and recreated, so use a throwaway one.

3. **Staging checklist.** The automated tests use a default theme, headless Chromium and a simulated GitHub. Before each release, run [the staging testing checklist](docs/STAGING-TESTING-CHECKLIST.md) on a staging copy of the real site to cover your theme and plugins, caching/CDN, real phones, screen readers and a real published release.

## License

GPL-2.0-or-later.
