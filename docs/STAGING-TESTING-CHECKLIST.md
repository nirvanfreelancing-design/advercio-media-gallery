# Staging testing checklist — Advercio Media Gallery 1.0.0

Run this on a **staging copy** of the site, never on the live site. Record the WordPress version, PHP version, theme and the result (✅/❌ and notes) for every line.

> Most functional items below are also covered automatically by `tests/integration/` on WordPress 6.6 and 7.1, on SQLite and MySQL, with a default theme and headless Chromium. That includes the update path against a simulated GitHub. This checklist confirms them on the **real stack**: your theme and plugins, caching/CDN, real phones, screen readers and a real published GitHub release, none of which the automated tests can cover.

Environment: WordPress ______ · PHP ______ · Theme ______ · Tester ______ · Date ______

## 1. Install and activate
- [ ] Upload `dist/advercio-media-gallery.zip` through Plugins → Add New → Upload. It installs to `wp-content/plugins/advercio-media-gallery/`.
- [ ] Activates with no PHP warnings or notices (`WP_DEBUG` and `WP_DEBUG_LOG` on; check `debug.log`).
- [ ] Works with VSK News Core and Advercio News Blocks **deactivated**, and again with them **active**: no conflicts.
- [ ] The Media Gallery menu shows Dashboard, Photo Albums, Add New Album, Videos, Video Collections, Categories, Album Tags, Media Library, Settings and Documentation.
- [ ] The seven Hindi default categories exist. Deactivating and reactivating doesn't duplicate them, and deleted defaults are not re-created.
- [ ] Settings → Permalinks: album and video single URLs and archives resolve (no 404).

## 2. Photo albums
- [ ] Add New Album: select 20+ images in one Media Library session; the tiles appear in selection order.
- [ ] Selecting already-added images skips duplicates and announces it.
- [ ] Drag-and-drop reorder, then save: the order persists after reload.
- [ ] Alt + ←/→ on a tile button moves the tile.
- [ ] Set cover: it becomes the featured image. Removing the cover tile falls back to the first image.
- [ ] Captions and credits save and appear in the gallery and lightbox. An empty caption falls back to the attachment caption.
- [ ] Event date, location and photographer save; the photographer suggestions list reuses earlier names.
- [ ] Remove a single image and remove selected; the confirmation dialogs appear.
- [ ] Albums list: image-count, cover, category and date columns; category filter; sorting; bulk Publish and Draft.
- [ ] Permanently deleting a Media Library image removes it from albums and updates the count.
- [ ] A Contributor can't edit others' albums; an Author can only edit their own.

## 3. Videos
- [ ] YouTube watch URL, youtu.be URL, Shorts URL and a bare 11-character ID are all accepted. The Shorts embed uses a 9:16 ratio.
- [ ] An invalid URL shows an error notice and doesn't save broken data.
- [ ] Self-hosted .mp4 URL plays in the native player; `javascript:` and other non-video URLs are rejected.
- [ ] Media Library video upload plays.
- [ ] Featured flag, collection, duration (e.g. `4:05`), menu order and bulk Feature and Unfeature all work.
- [ ] Front end: no request to youtube.com or youtube-nocookie.com before clicking play (check the browser Network tab). Clicking loads the `youtube-nocookie.com` embed and autoplays.
- [ ] With "YouTube privacy" off, the iframe embeds directly.
- [ ] The single video page outputs valid VideoObject JSON-LD (Google Rich Results Test).

## 4. Gallery viewer and lightbox
- [ ] Grid, masonry, justified and horizontal layouts render correctly at desktop, tablet (768px) and mobile (375px).
- [ ] Columns, gap, aspect ratio and row height settings take effect.
- [ ] The lightbox opens on click and on Enter. ←/→, +/− (zoom) and Esc work. Focus stays inside, and returns to the thumbnail on close.
- [ ] Swipe left and right works on a real phone (iOS Safari and Android Chrome).
- [ ] Zoom (button, double-click) works and resets on slide change.
- [ ] The counter shows "3 / 40". Captions and credits appear.
- [ ] With load-more pagination, navigating past the last loaded image loads the next page in the lightbox.
- [ ] Load more and numbered pagination both work; there are no duplicate images.
- [ ] With "Reduce motion" set at OS level, animations are disabled.
- [ ] A screen reader (NVDA or VoiceOver) announces the dialog, image alt text and counter.

## 5. Blocks (block editor on a normal post or page)
- [ ] All seven blocks appear under the "Advercio Media" category and insert without "This block contains unexpected content" errors.
- [ ] Each block's server-side preview updates when settings change.
- [ ] The front end matches the preview. Saving and reloading the post keeps the settings.
- [ ] Album and video selectors search by title. Category and collection token fields work.
- [ ] The "Shortcode" panel output, pasted into a Shortcode block, renders the same thing.

## 6. Shortcodes
- [ ] Each of the seven shortcodes renders on a page, with the examples from Media Gallery → Documentation.
- [ ] An invalid id, or a draft or private album, renders nothing for visitors (no PHP notice).
- [ ] `[advercio_album_grid show_filters="yes"]`: keyword, category, photographer, year and sort filters change the results; the reset link clears them.

## 7. Dashboard, Media Library and Settings
- [ ] The dashboard counts match reality (compare against the Albums and Videos lists). They update within 10 minutes, or immediately after publishing or trashing.
- [ ] Media Library screen: type, usage and search filters; "Add to album" adds the selected images without duplicates.
- [ ] Settings: every field saves; invalid values are clamped (e.g. 99 columns → 8).
- [ ] View tracking is off by default. When on, views increase at most once per visitor per hour, and the "Most viewed" panel appears.

## 8. Performance and assets
- [ ] Pages without a gallery load no Advercio Media Gallery CSS or JS (check page source).
- [ ] Images use `loading="lazy"` and `srcset`. There is no layout shift on load (Lighthouse CLS).
- [ ] A 200-image album page passes Lighthouse performance in the same range as a normal post.
- [ ] Works with the site's caching or CDN plugin: load-more REST requests aren't blocked.

## 9. Updates (use a test repository or a test release first)
- [ ] With a published GitHub Release that has a higher version and an `advercio-media-gallery.zip` asset, Dashboard → Updates shows the update. "Check for updates" on the Plugins screen works.
- [ ] The update installs into the same folder, stays active, and keeps settings and albums.
- [ ] A **draft** release is not offered to sites.

## 10. Uninstall
- [ ] With "Delete data on uninstall" **off**, deleting the plugin keeps the albums, videos, terms and settings in the database.
- [ ] With it **on** (test on a disposable copy), albums, videos, terms, plugin meta, options and transients are removed. **Media Library attachments are not deleted.**
- [ ] Multisite (if used): network activation works, and uninstall cleans each site.

## Sign-off
- [ ] No PHP errors in `debug.log`; no JS errors in the browser console on any tested screen.
- [ ] Approved for production by ______ on ______.
