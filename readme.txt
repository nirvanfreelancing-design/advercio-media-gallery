=== Advercio Media Gallery ===
Contributors: advercio
Tags: gallery, photo album, video gallery, lightbox, youtube
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Photo albums, video collections, a lightbox and seven Gutenberg blocks for news and organisation websites. Standalone: it works with any standard WordPress site.

== Description ==

Advercio Media Gallery is a complete media publishing toolkit:

* **Dashboard** with real statistics: albums, images in albums, videos, collections, categories, recent uploads, recent activity and (optionally) most viewed items.
* **Photo albums** – pick many images from the Media Library at once, drag-and-drop (or Alt + Arrow keys) to reorder, choose a cover, add per-image captions and photographer credits, event date, location and photographer.
* **Video gallery** – YouTube videos and Shorts, self-hosted video URLs and Media Library uploads. YouTube loads through a privacy-friendly click-to-play facade on youtube-nocookie.com. Videos are never downloaded or re-hosted.
* **Gallery viewer** – grid, masonry, justified and horizontal layouts, plus a lightbox with keyboard navigation, swipe, zoom, captions, credits and a counter.
* **Categories** – a shared category taxonomy seeded with Hindi defaults (कार्यक्रम, सामाजिक गतिविधियां, सांस्कृतिक कार्यक्रम …), plus album tags and video collections.
* **Seven Gutenberg blocks** and seven equivalent shortcodes.
* **Search and filtering** for album archives (keyword, category, photographer, year, sort order).
* **Media Library screen** showing which images are used in albums, with a bulk "add to album" action.
* **Automatic updates** from GitHub Releases.

No other Advercio plugin is required.

= Shortcodes =

* `[advercio_photo_gallery id="123"]`
* `[advercio_album_grid categories="karyakram" show_filters="yes"]`
* `[advercio_featured_album id="123"]`
* `[advercio_video_gallery collections="interviews"]`
* `[advercio_featured_video featured="yes"]`
* `[advercio_media_carousel source="albums" limit="8"]`
* `[advercio_gallery_categories show_count="yes"]`

The complete attribute reference is in **Media Gallery → Documentation** inside WordPress.

= Privacy =

* YouTube embeds use youtube-nocookie.com and are only loaded after the visitor clicks play (configurable).
* Before play, the poster image is the video's featured image. If none is set, the thumbnail is loaded from YouTube's image server (i.ytimg.com); set a featured image to avoid that request.
* View counting is **off** by default. When enabled it stores only a counter per album or video; no personal data or IP addresses are stored (a short-lived hashed throttle key prevents repeated counts).

== Installation ==

1. Download `advercio-media-gallery.zip` from the GitHub Releases page.
2. In WordPress go to **Plugins → Add New → Upload Plugin**, upload the ZIP and activate it.
3. Open **Media Gallery → Settings** to choose default layouts, then create your first album under **Media Gallery → Add New Album**.

== Frequently Asked Questions ==

= Does it need VSK News Core or Advercio News Blocks? =

No. The plugin is completely independent.

= Will deleting an album delete my images? =

No. Albums reference Media Library attachments. Uninstalling never deletes attachments; album data is removed on uninstall only if you enable "Delete data on uninstall".

= Can visitors download YouTube videos? =

No. The plugin embeds videos with the official player; it never downloads or proxies video files.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
