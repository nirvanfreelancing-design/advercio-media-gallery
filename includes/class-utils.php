<?php
/**
 * Pure helper functions (no database access) — covered by unit tests.
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Stateless helpers for parsing, validating and normalising data.
 */
final class Utils {

	public const LAYOUTS = [ 'grid', 'masonry', 'justified', 'horizontal' ];

	public const ASPECT_RATIOS = [ 'original', '1:1', '4:3', '3:2', '16:9', '3:4', '2:3' ];

	public const PAGINATION_MODES = [ 'none', 'numbers', 'load_more' ];

	public const MOBILE_BEHAVIOURS = [ 'stack', 'swipe' ];

	public const VIDEO_SOURCES = [ 'youtube', 'url', 'attachment' ];

	public const VIDEO_EXTENSIONS = [ 'mp4', 'm4v', 'webm', 'ogv', 'ogg', 'mov' ];

	public const ALBUM_ORDERS = [ 'newest', 'oldest', 'title', 'event_date', 'views', 'menu_order' ];

	/**
	 * Extracts a YouTube video ID from any common YouTube URL form, including Shorts.
	 *
	 * @param string $url URL or bare 11-character ID.
	 * @return string Video ID or empty string.
	 */
	public static function parse_youtube_id( string $url ): string {
		$url = trim( $url );

		if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $url ) ) {
			return $url;
		}

		$parts = wp_parse_url( $url );
		if ( empty( $parts['host'] ) || empty( $parts['scheme'] ) || ! in_array( strtolower( $parts['scheme'] ), [ 'http', 'https' ], true ) ) {
			return '';
		}

		$host = strtolower( preg_replace( '/^(www\.|m\.|music\.)/', '', $parts['host'] ) );
		$path = $parts['path'] ?? '';
		$id   = '';

		if ( 'youtu.be' === $host ) {
			$id = ltrim( $path, '/' );
		} elseif ( in_array( $host, [ 'youtube.com', 'youtube-nocookie.com' ], true ) ) {
			if ( preg_match( '#^/(?:embed|shorts|live|v|e)/([^/?]+)#', $path, $m ) ) {
				$id = $m[1];
			} elseif ( '/watch' === rtrim( $path, '/' ) && ! empty( $parts['query'] ) ) {
				parse_str( $parts['query'], $query );
				$id = isset( $query['v'] ) && is_string( $query['v'] ) ? $query['v'] : '';
			}
		}

		$id = strtok( (string) $id, '/?&#' );

		return ( is_string( $id ) && preg_match( '/^[A-Za-z0-9_-]{11}$/', $id ) ) ? $id : '';
	}

	/**
	 * Whether a YouTube URL is a Shorts URL (rendered in portrait).
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function is_youtube_short( string $url ): bool {
		return (bool) preg_match( '#^https?://(?:www\.|m\.)?youtube\.com/shorts/#i', trim( $url ) );
	}

	/**
	 * Validates a self-hosted video URL: http(s) with an allowed video extension.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function is_allowed_video_url( string $url ): bool {
		$parts = wp_parse_url( trim( $url ) );

		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) || ! in_array( strtolower( $parts['scheme'] ), [ 'http', 'https' ], true ) ) {
			return false;
		}

		$extension = strtolower( pathinfo( $parts['path'] ?? '', PATHINFO_EXTENSION ) );

		return in_array( $extension, self::VIDEO_EXTENSIONS, true );
	}

	/**
	 * Normalises a duration typed by an editor ("90", "1:30", "01:02:03", "PT1M30S").
	 *
	 * @param string $value Raw value.
	 * @return string "M:SS" or "H:MM:SS", or empty string when invalid.
	 */
	public static function sanitize_duration( string $value ): string {
		$seconds = self::duration_to_seconds( $value );

		return $seconds > 0 ? self::format_duration( $seconds ) : '';
	}

	/**
	 * Converts a duration string to seconds.
	 *
	 * @param string $value Duration.
	 * @return int
	 */
	public static function duration_to_seconds( string $value ): int {
		$value = strtoupper( trim( $value ) );

		if ( '' === $value ) {
			return 0;
		}

		if ( preg_match( '/^PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/', $value, $m ) && 'PT' !== $value ) {
			return ( (int) ( $m[1] ?? 0 ) ) * 3600 + ( (int) ( $m[2] ?? 0 ) ) * 60 + (int) ( $m[3] ?? 0 );
		}

		if ( ! preg_match( '/^\d{1,6}(?::\d{1,2}){0,2}$/', $value ) ) {
			return 0;
		}

		$parts   = array_map( 'intval', explode( ':', $value ) );
		$seconds = 0;

		foreach ( $parts as $index => $part ) {
			if ( $index > 0 && $part > 59 ) {
				return 0;
			}
			$seconds = $seconds * 60 + $part;
		}

		return $seconds;
	}

	/**
	 * Formats seconds as "M:SS" or "H:MM:SS".
	 *
	 * @param int $seconds Seconds.
	 * @return string
	 */
	public static function format_duration( int $seconds ): string {
		$hours   = intdiv( $seconds, 3600 );
		$minutes = intdiv( $seconds % 3600, 60 );
		$secs    = $seconds % 60;

		return $hours > 0
			? sprintf( '%d:%02d:%02d', $hours, $minutes, $secs )
			: sprintf( '%d:%02d', $minutes, $secs );
	}

	/**
	 * ISO 8601 duration for schema.org markup.
	 *
	 * @param string $duration Duration string.
	 * @return string
	 */
	public static function iso_duration( string $duration ): string {
		$seconds = self::duration_to_seconds( $duration );

		return $seconds > 0 ? 'PT' . $seconds . 'S' : '';
	}

	/**
	 * Sanitises an album item list coming from the editor form.
	 *
	 * Each item: [ 'id' => int, 'caption' => string, 'credit' => string ].
	 * Invalid IDs are dropped and duplicates removed while keeping order.
	 *
	 * @param mixed $raw Raw items.
	 * @return array<int, array{id:int, caption:string, credit:string}>
	 */
	public static function sanitize_items( $raw ): array {
		if ( ! is_array( $raw ) ) {
			return [];
		}

		$items = [];
		$seen  = [];

		foreach ( $raw as $item ) {
			if ( is_numeric( $item ) ) {
				$item = [ 'id' => $item ];
			}

			if ( ! is_array( $item ) || ! isset( $item['id'] ) || ! is_scalar( $item['id'] ) ) {
				continue;
			}

			$id = absint( $item['id'] );
			if ( ! $id || isset( $seen[ $id ] ) ) {
				continue;
			}

			$seen[ $id ] = true;
			$items[]     = [
				'id'      => $id,
				'caption' => isset( $item['caption'] ) && is_string( $item['caption'] ) ? sanitize_textarea_field( $item['caption'] ) : '',
				'credit'  => isset( $item['credit'] ) && is_string( $item['credit'] ) ? sanitize_text_field( $item['credit'] ) : '',
			];
		}

		return $items;
	}

	/**
	 * Interprets truthy/falsy attribute values; returns null for "use default".
	 *
	 * @param mixed $value Value.
	 * @return bool|null
	 */
	public static function to_bool_or_null( $value ): ?bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_int( $value ) ) {
			return 0 !== $value;
		}

		$value = strtolower( trim( (string) $value ) );

		if ( in_array( $value, [ '1', 'true', 'yes', 'on', 'show' ], true ) ) {
			return true;
		}

		if ( in_array( $value, [ '0', 'false', 'no', 'off', 'hide' ], true ) ) {
			return false;
		}

		return null;
	}

	/**
	 * Clamps an integer into a range; returns $default for empty/invalid input.
	 *
	 * @param mixed $value    Value.
	 * @param int   $min      Minimum.
	 * @param int   $max      Maximum.
	 * @param int   $fallback Fallback.
	 * @return int
	 */
	public static function clamp_int( $value, int $min, int $max, int $fallback ): int {
		if ( '' === $value || null === $value || ! is_numeric( $value ) ) {
			return $fallback;
		}

		return max( $min, min( $max, (int) $value ) );
	}

	/**
	 * Picks an allowed value or the fallback.
	 *
	 * @param mixed         $value    Value.
	 * @param array<string> $allowed  Allowed values.
	 * @param string        $fallback Fallback.
	 * @return string
	 */
	public static function pick( $value, array $allowed, string $fallback ): string {
		$value = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : '';

		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	/**
	 * Merges block/shortcode display arguments over global settings.
	 *
	 * Empty strings / nulls mean "inherit the global setting".
	 *
	 * @param array<string, mixed> $args     Per-instance arguments.
	 * @param array<string, mixed> $defaults Global settings.
	 * @return array<string, mixed>
	 */
	public static function normalize_display_args( array $args, array $defaults ): array {
		$get = static fn( string $key ) => array_key_exists( $key, $args ) && '' !== $args[ $key ] && null !== $args[ $key ] ? $args[ $key ] : null;

		$bool = static function ( string $key ) use ( $get, $defaults ): bool {
			$value = self::to_bool_or_null( $get( $key ) );
			return null === $value ? (bool) ( $defaults[ $key ] ?? false ) : $value;
		};

		$columns = self::clamp_int( $get( 'columns' ), 1, 8, (int) ( $defaults['columns'] ?? 3 ) );

		return [
			'layout'          => self::pick( $get( 'layout' ), self::LAYOUTS, (string) ( $defaults['layout'] ?? 'grid' ) ),
			'columns'         => $columns,
			'columns_tablet'  => self::clamp_int( $get( 'columns_tablet' ), 1, 6, min( $columns, (int) ( $defaults['columns_tablet'] ?? 2 ) ) ),
			'columns_mobile'  => self::clamp_int( $get( 'columns_mobile' ), 1, 4, (int) ( $defaults['columns_mobile'] ?? 1 ) ),
			'aspect_ratio'    => self::pick( $get( 'aspect_ratio' ), self::ASPECT_RATIOS, (string) ( $defaults['aspect_ratio'] ?? '4:3' ) ),
			'gap'             => self::clamp_int( $get( 'gap' ), 0, 64, (int) ( $defaults['gap'] ?? 12 ) ),
			'row_height'      => self::clamp_int( $get( 'row_height' ), 80, 600, (int) ( $defaults['row_height'] ?? 220 ) ),
			'show_captions'   => $bool( 'show_captions' ),
			'show_credits'    => $bool( 'show_credits' ),
			'lightbox'        => $bool( 'lightbox' ),
			'lazy_load'       => $bool( 'lazy_load' ),
			'pagination'      => self::pick( $get( 'pagination' ), self::PAGINATION_MODES, (string) ( $defaults['pagination'] ?? 'load_more' ) ),
			'per_page'        => self::clamp_int( $get( 'per_page' ), 1, 100, (int) ( $defaults['per_page'] ?? 24 ) ),
			'mobile_behavior' => self::pick( $get( 'mobile_behavior' ), self::MOBILE_BEHAVIOURS, (string) ( $defaults['mobile_behavior'] ?? 'stack' ) ),
		];
	}

	/**
	 * Converts "4:3" into a CSS aspect-ratio value ("4 / 3"); "original" => "auto".
	 *
	 * @param string $ratio Ratio key.
	 * @return string
	 */
	public static function aspect_ratio_css( string $ratio ): string {
		if ( ! preg_match( '/^(\d{1,2}):(\d{1,2})$/', $ratio, $m ) || 0 === (int) $m[2] ) {
			return 'auto';
		}

		return (int) $m[1] . ' / ' . (int) $m[2];
	}

	/**
	 * Flex values for a justified-layout tile, preserving the image's aspect ratio.
	 *
	 * @param int $width      Image width.
	 * @param int $height     Image height.
	 * @param int $row_height Target row height in px.
	 * @return array{grow: float, basis: int, ratio: float}
	 */
	public static function justified_flex( int $width, int $height, int $row_height ): array {
		$ratio = ( $width > 0 && $height > 0 ) ? $width / $height : 1.5;
		$ratio = max( 0.25, min( 4.0, $ratio ) );

		return [
			'grow'  => round( $ratio * 100, 2 ),
			'basis' => (int) round( $ratio * $row_height ),
			'ratio' => round( $ratio, 4 ),
		];
	}

	/**
	 * Builds a page slice from a list.
	 *
	 * @param array<int, mixed> $items    Items.
	 * @param int               $page     1-based page.
	 * @param int               $per_page Items per page; 0 = all.
	 * @return array{items: array<int, mixed>, total: int, pages: int, page: int, has_more: bool}
	 */
	public static function paginate( array $items, int $page, int $per_page ): array {
		$total = count( $items );

		if ( $per_page <= 0 ) {
			return [
				'items'    => array_values( $items ),
				'total'    => $total,
				'pages'    => 1,
				'page'     => 1,
				'has_more' => false,
			];
		}

		$pages = max( 1, (int) ceil( $total / $per_page ) );
		$page  = max( 1, min( $page, $pages ) );

		return [
			'items'    => array_slice( $items, ( $page - 1 ) * $per_page, $per_page ),
			'total'    => $total,
			'pages'    => $pages,
			'page'     => $page,
			'has_more' => $page < $pages,
		];
	}

	/**
	 * Validates a Y-m-d date string.
	 *
	 * @param string $date Date.
	 * @return string Valid date or empty string.
	 */
	public static function sanitize_date( string $date ): string {
		$date = trim( $date );

		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) ) {
			return '';
		}

		return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $date : '';
	}

	/**
	 * Parses a comma-separated list (or array) of positive integers.
	 *
	 * @param mixed $value Value.
	 * @return array<int, int>
	 */
	public static function parse_id_list( $value ): array {
		if ( is_string( $value ) || is_int( $value ) ) {
			$value = explode( ',', (string) $value );
		}

		if ( ! is_array( $value ) ) {
			return [];
		}

		return array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) );
	}

	/**
	 * Parses a comma-separated list of slugs.
	 *
	 * @param mixed $value Value.
	 * @return array<int, string>
	 */
	public static function parse_slug_list( $value ): array {
		if ( is_string( $value ) ) {
			$value = explode( ',', $value );
		}

		if ( ! is_array( $value ) ) {
			return [];
		}

		return array_values( array_unique( array_filter( array_map( static fn( $v ) => sanitize_title( (string) $v ), $value ) ) ) );
	}
}
