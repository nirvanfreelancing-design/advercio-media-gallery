<?php
/**
 * Frontend HTML renderer for galleries, albums, videos, carousels and categories.
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Produces escaped, theme-independent markup. Used by shortcodes, blocks, REST and single templates.
 */
final class Gallery_Renderer {

	/**
	 * Unique instance counter for IDs and pagination keys.
	 *
	 * @var int
	 */
	private int $instance = 0;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings.
	 */
	public function __construct( private Settings $settings ) {}

	/**
	 * Settings accessor.
	 *
	 * @return Settings
	 */
	public function settings(): Settings {
		return $this->settings;
	}

	/**
	 * Display args normalised against global settings.
	 *
	 * @param array<string, mixed> $args Args.
	 * @return array<string, mixed>
	 */
	public function display_args( array $args ): array {
		$d = Utils::normalize_display_args( $args, $this->settings->all() );

		$d['class_name'] = isset( $args['class_name'] ) && is_string( $args['class_name'] )
			? implode( ' ', array_filter( array_map( 'sanitize_html_class', explode( ' ', $args['class_name'] ) ) ) )
			: '';

		return $d;
	}

	/**
	 * Next unique instance ID.
	 *
	 * @return int
	 */
	private function next_instance(): int {
		return ++$this->instance;
	}

	/**
	 * CSS custom properties for a container.
	 *
	 * @param array<string, mixed> $d Display args.
	 * @return string Escaped style attribute value.
	 */
	private function style_vars( array $d ): string {
		$vars = [
			'--amg-cols'   => (int) $d['columns'],
			'--amg-cols-t' => (int) $d['columns_tablet'],
			'--amg-cols-m' => (int) $d['columns_mobile'],
			'--amg-gap'    => (int) $d['gap'] . 'px',
			'--amg-ratio'  => Utils::aspect_ratio_css( (string) $d['aspect_ratio'] ),
			'--amg-row-h'  => (int) $d['row_height'] . 'px',
		];

		$out = '';
		foreach ( $vars as $name => $value ) {
			$out .= $name . ':' . $value . ';';
		}

		return esc_attr( $out );
	}

	/**
	 * Container class list.
	 *
	 * @param string               $base  Base class.
	 * @param array<string, mixed> $d     Display args.
	 * @param array<int, string>   $extra Extra classes.
	 * @return string
	 */
	private function classes( string $base, array $d, array $extra = [] ): string {
		$classes = array_merge(
			[
				'amg',
				$base,
				'amg-layout-' . $d['layout'],
				'amg-mobile-' . $d['mobile_behavior'],
				'original' === $d['aspect_ratio'] ? 'amg-ratio-original' : 'amg-ratio-fixed',
			],
			$extra
		);

		$classes = array_map( 'sanitize_html_class', $classes );

		if ( ! empty( $d['class_name'] ) ) {
			$classes[] = (string) $d['class_name'];
		}

		return esc_attr( implode( ' ', $classes ) );
	}

	/**
	 * Responsive "sizes" attribute for gallery images.
	 *
	 * @param array<string, mixed> $d Display args.
	 * @return string
	 */
	private function sizes_attr( array $d ): string {
		if ( 'horizontal' === $d['layout'] || 'justified' === $d['layout'] ) {
			return sprintf( '(max-width: 600px) 80vw, %dpx', (int) round( (int) $d['row_height'] * 2 ) );
		}

		return sprintf(
			'(max-width: 600px) calc(100vw / %1$d), (max-width: 1024px) calc(100vw / %2$d), calc(min(100vw, 1280px) / %3$d)',
			(int) $d['columns_mobile'],
			(int) $d['columns_tablet'],
			(int) $d['columns']
		);
	}

	/**
	 * Empty state message.
	 *
	 * @param string $message Message.
	 * @return string
	 */
	private function empty_state( string $message ): string {
		return '<div class="amg amg-empty"><p>' . esc_html( $message ) . '</p></div>';
	}

	/**
	 * Whether an album is viewable publicly (published, no password) or by the current user.
	 *
	 * @param int    $post_id   Post ID.
	 * @param string $post_type Expected post type.
	 * @return bool
	 */
	public static function is_viewable( int $post_id, string $post_type ): bool {
		$post = get_post( $post_id );

		if ( ! $post || $post_type !== $post->post_type ) {
			return false;
		}

		if ( post_password_required( $post ) ) {
			return false;
		}

		return 'publish' === $post->post_status || current_user_can( 'read_post', $post_id );
	}

	// --- Photo gallery ---

	/**
	 * Renders a single album's photo gallery.
	 *
	 * @param array<string, mixed> $args Args: id + display args.
	 * @return string
	 */
	public function photo_gallery( array $args ): string {
		$album_id = absint( $args['id'] ?? 0 );

		if ( ! $album_id || ! self::is_viewable( $album_id, Albums::POST_TYPE ) ) {
			return current_user_can( 'edit_posts' ) ? $this->empty_state( __( 'Select a published photo album to display.', 'advercio-media-gallery' ) ) : '';
		}

		Frontend::enqueue();

		$d        = $this->display_args( $args );
		$instance = $this->next_instance();
		$page_key = 'amg_pg' . $instance;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public pagination.
		$page  = 'numbers' === $d['pagination'] && isset( $_GET[ $page_key ] ) ? max( 1, absint( $_GET[ $page_key ] ) ) : 1;
		$chunk = $this->gallery_items_html( $album_id, $d, $page );

		if ( 0 === $chunk['total'] ) {
			return current_user_can( 'edit_post', $album_id ) ? $this->empty_state( __( 'This album has no images yet.', 'advercio-media-gallery' ) ) : '';
		}

		$id    = 'amg-gallery-' . $instance;
		$title = true === Utils::to_bool_or_null( $args['show_title'] ?? false ) ? '<h2 class="amg-gallery__title">' . esc_html( get_the_title( $album_id ) ) . '</h2>' : '';

		$html  = '<div id="' . esc_attr( $id ) . '" class="' . $this->classes( 'amg-gallery', $d ) . '" style="' . $this->style_vars( $d ) . '"';
		$html .= ' data-amg-gallery data-amg-lightbox="' . ( $d['lightbox'] ? '1' : '0' ) . '" data-amg-total="' . esc_attr( (string) $chunk['total'] ) . '"';
		$html .= ' aria-label="' . esc_attr( get_the_title( $album_id ) ) . '">';
		$html .= $title;
		$html .= '<ul class="amg-gallery__items" role="list" data-amg-items>' . $chunk['html'] . '</ul>';
		$html .= $this->pagination_html( $d, $chunk, $page_key, 'gallery/' . $album_id . '/items', $d );
		$html .= '</div>';

		return $html;
	}

	/**
	 * Renders one page of gallery items.
	 *
	 * @param int                  $album_id Album ID.
	 * @param array<string, mixed> $d        Display args.
	 * @param int                  $page     Page.
	 * @return array{html: string, total: int, pages: int, page: int, has_more: bool}
	 */
	public function gallery_items_html( int $album_id, array $d, int $page ): array {
		$items    = Albums::get_items( $album_id, false );
		$per_page = 'none' === $d['pagination'] ? 0 : (int) $d['per_page'];
		$slice    = Utils::paginate( $items, $page, $per_page );

		// Prime posts and meta for this page only (large albums stay fast).
		$ids = array_column( $slice['items'], 'id' );
		if ( $ids ) {
			_prime_post_caches( $ids, false, true );
		}

		$offset = ( $slice['page'] - 1 ) * max( 1, $per_page );
		$html   = '';

		foreach ( $slice['items'] as $index => $item ) {
			if ( 'attachment' !== get_post_type( $item['id'] ) ) {
				continue;
			}
			$html .= $this->image_item( $item, $d, $offset + (int) $index );
		}

		$slice['html'] = $html;
		unset( $slice['items'] );

		return $slice;
	}

	/**
	 * One gallery image.
	 *
	 * @param array{id:int, caption:string, credit:string} $item  Item.
	 * @param array<string, mixed>                         $d     Display args.
	 * @param int                                          $index Absolute index.
	 * @return string
	 */
	private function image_item( array $item, array $d, int $index ): string {
		$id      = $item['id'];
		$caption = '' !== $item['caption'] ? $item['caption'] : (string) wp_get_attachment_caption( $id );
		$credit  = '' !== $item['credit'] ? $item['credit'] : (string) get_post_meta( $id, Albums::META_CREDIT, true );
		$alt     = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		$meta    = wp_get_attachment_metadata( $id );
		$width   = is_array( $meta ) ? (int) ( $meta['width'] ?? 0 ) : 0;
		$height  = is_array( $meta ) ? (int) ( $meta['height'] ?? 0 ) : 0;

		$img = wp_get_attachment_image(
			$id,
			(string) $this->settings->get( 'thumbnail_size' ),
			false,
			[
				'class'    => 'amg-item__img',
				'loading'  => ( $d['lazy_load'] && $index > 1 ) ? 'lazy' : 'eager',
				'decoding' => 'async',
				'sizes'    => $this->sizes_attr( $d ),
				'alt'      => '' !== $alt ? $alt : wp_strip_all_tags( $caption ),
			]
		);

		if ( ! $img ) {
			return '';
		}

		$style = '';
		if ( 'justified' === $d['layout'] ) {
			$flex  = Utils::justified_flex( $width, $height, (int) $d['row_height'] );
			$style = sprintf( ' style="--amg-grow:%s;--amg-basis:%dpx;--amg-item-ratio:%s"', esc_attr( (string) $flex['grow'] ), (int) $flex['basis'], esc_attr( (string) $flex['ratio'] ) );
		} elseif ( $width && $height ) {
			$style = sprintf( ' style="--amg-item-ratio:%s"', esc_attr( (string) round( $width / $height, 4 ) ) );
		}

		$figcaption = '';
		if ( ( $d['show_captions'] && '' !== $caption ) || ( $d['show_credits'] && '' !== $credit ) ) {
			$figcaption  = '<figcaption class="amg-item__caption">';
			$figcaption .= ( $d['show_captions'] && '' !== $caption ) ? '<span class="amg-item__caption-text">' . esc_html( $caption ) . '</span>' : '';
			$figcaption .= ( $d['show_credits'] && '' !== $credit ) ? '<span class="amg-item__credit">' . esc_html( $credit ) . '</span>' : '';
			$figcaption .= '</figcaption>';
		}

		$html = '<li class="amg-item"' . $style . '><figure class="amg-item__figure">';

		if ( $d['lightbox'] ) {
			$large = wp_get_attachment_image_src( $id, (string) $this->settings->get( 'lightbox_image_size' ) );
			$full  = wp_get_attachment_image_url( $id, 'full' );
			$label = sprintf(
				/* translators: %d: image position. */
				__( 'Open image %d in fullscreen viewer', 'advercio-media-gallery' ),
				$index + 1
			);

			$html .= sprintf(
				'<a class="amg-item__link" href="%1$s" data-amg-lightbox-item data-amg-full="%2$s" data-amg-width="%3$d" data-amg-height="%4$d" data-amg-caption="%5$s" data-amg-credit="%6$s" data-amg-alt="%7$s" aria-label="%8$s">%9$s</a>',
				esc_url( $large ? $large[0] : (string) wp_get_attachment_url( $id ) ),
				esc_url( (string) $full ),
				$large ? (int) $large[1] : $width,
				$large ? (int) $large[2] : $height,
				esc_attr( $caption ),
				esc_attr( $credit ),
				esc_attr( $alt ),
				esc_attr( $label ),
				$img
			);
		} else {
			$html .= '<div class="amg-item__link">' . $img . '</div>';
		}

		$html .= $figcaption . '</figure></li>';

		return $html;
	}

	/**
	 * Pagination markup (numbers or load-more).
	 *
	 * @param array<string, mixed> $d        Display args.
	 * @param array<string, mixed> $chunk    Page info (pages, page, has_more).
	 * @param string               $page_key Query arg for numbered pagination.
	 * @param string               $route    REST route (relative to namespace) for load more.
	 * @param array<string, mixed> $params   Params to send to REST.
	 * @return string
	 */
	private function pagination_html( array $d, array $chunk, string $page_key, string $route, array $params ): string {
		if ( (int) $chunk['pages'] <= 1 || 'none' === $d['pagination'] ) {
			return '';
		}

		if ( 'numbers' === $d['pagination'] ) {
			$links = paginate_links(
				[
					'base'      => esc_url_raw( add_query_arg( $page_key, '%#%' ) ),
					'format'    => '',
					'current'   => (int) $chunk['page'],
					'total'     => (int) $chunk['pages'],
					'type'      => 'list',
					'prev_text' => __( '&larr; Previous', 'advercio-media-gallery' ),
					'next_text' => __( 'Next &rarr;', 'advercio-media-gallery' ),
				]
			);

			return $links ? '<nav class="amg-pagination" aria-label="' . esc_attr__( 'Gallery pages', 'advercio-media-gallery' ) . '">' . wp_kses_post( $links ) . '</nav>' : '';
		}

		$params = array_intersect_key( $params, array_flip( $this->public_param_keys() ) );

		return sprintf(
			'<div class="amg-load-more-wrap"><button type="button" class="amg-button amg-load-more" data-amg-load-more data-amg-endpoint="%1$s" data-amg-next="%2$d" data-amg-params="%3$s">%4$s</button><span class="amg-load-more-status" role="status" aria-live="polite"></span></div>',
			esc_url( rest_url( Rest_Api::NAMESPACE . '/' . $route ) ),
			(int) $chunk['page'] + 1,
			esc_attr( (string) wp_json_encode( $params ) ),
			esc_html__( 'Load more', 'advercio-media-gallery' )
		);
	}

	/**
	 * Parameters safe to round-trip through load-more requests.
	 *
	 * @return array<int, string>
	 */
	public function public_param_keys(): array {
		return [
			'layout',
			'columns',
			'columns_tablet',
			'columns_mobile',
			'aspect_ratio',
			'gap',
			'row_height',
			'show_captions',
			'show_credits',
			'lightbox',
			'lazy_load',
			'pagination',
			'per_page',
			'mobile_behavior',
			'categories',
			'collections',
			'tags',
			'ids',
			'exclude',
			'search',
			'photographer',
			'year',
			'date_from',
			'date_to',
			'orderby',
			'featured',
			'show_meta',
			'show_excerpt',
			'show_count',
		];
	}

	// --- Album grid ---

	/**
	 * Album grid with optional filters.
	 *
	 * @param array<string, mixed> $args Args.
	 * @return string
	 */
	public function album_grid( array $args ): string {
		Frontend::enqueue();

		$args['per_page'] = $args['per_page'] ?? $this->settings->get( 'albums_per_page' );
		$d                = $this->display_args( $args + [ 'layout' => 'grid' ] );
		$d['layout']      = 'grid';
		$instance         = $this->next_instance();
		$page_key         = 'amg_pg' . $instance;
		$show_filters     = true === Utils::to_bool_or_null( $args['show_filters'] ?? false );
		$query_input      = $this->album_query_input( $args );

		if ( $show_filters ) {
			$filters = Query::request_filters();
			foreach ( [ 'search', 'photographer', 'year', 'orderby' ] as $key ) {
				if ( '' !== $filters[ $key ] ) {
					$query_input[ $key ] = $filters[ $key ];
				}
			}
			if ( '' !== $filters['category'] ) {
				$query_input['categories'] = [ $filters['category'] ];
			}
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public pagination.
		$page  = 'numbers' === $d['pagination'] && isset( $_GET[ $page_key ] ) ? max( 1, absint( $_GET[ $page_key ] ) ) : 1;
		$chunk = $this->album_cards_html( $query_input + [ 'page' => $page ], $d );

		$html  = '<div class="' . $this->classes( 'amg-album-grid', $d ) . '" style="' . $this->style_vars( $d ) . '" data-amg-album-grid>';
		$html .= $show_filters ? $this->filters_form() : '';

		if ( 0 === $chunk['total'] ) {
			$html .= '<p class="amg-empty-inline">' . esc_html__( 'No albums found.', 'advercio-media-gallery' ) . '</p></div>';
			return $html;
		}

		$html .= '<ul class="amg-cards" role="list" data-amg-items>' . $chunk['html'] . '</ul>';
		$html .= $this->pagination_html( $d, $chunk, $page_key, 'albums', array_merge( $d, $query_input ) );
		$html .= '</div>';

		return $html;
	}

	/**
	 * Query input accepted from block/shortcode attributes.
	 *
	 * @param array<string, mixed> $args Args.
	 * @return array<string, mixed>
	 */
	private function album_query_input( array $args ): array {
		$input = [];

		foreach ( [ 'ids', 'categories', 'tags', 'search', 'photographer', 'year', 'date_from', 'date_to', 'orderby', 'exclude', 'show_meta', 'show_excerpt', 'show_count' ] as $key ) {
			if ( isset( $args[ $key ] ) && '' !== $args[ $key ] && [] !== $args[ $key ] ) {
				$input[ $key ] = $args[ $key ];
			}
		}

		return $input;
	}

	/**
	 * Renders a page of album cards.
	 *
	 * @param array<string, mixed> $query_input Query input incl. page.
	 * @param array<string, mixed> $d           Display args.
	 * @return array{html: string, total: int, pages: int, page: int, has_more: bool}
	 */
	public function album_cards_html( array $query_input, array $d ): array {
		$query = new \WP_Query( Query::album_query_args( $query_input + [ 'per_page' => $d['per_page'] ] ) );
		$html  = '';

		$covers = array_filter( array_map( static fn( $p ) => (int) get_post_thumbnail_id( $p ), $query->posts ) );
		if ( $covers ) {
			_prime_post_caches( $covers, false, true );
		}

		foreach ( $query->posts as $index => $post ) {
			$html .= '<li class="amg-cards__item">' . $this->album_card( $post, $d, $query_input, (int) $index ) . '</li>';
		}

		$page = max( 1, (int) ( $query_input['page'] ?? 1 ) );

		return [
			'html'     => $html,
			'total'    => (int) $query->found_posts,
			'pages'    => (int) $query->max_num_pages,
			'page'     => $page,
			'has_more' => $page < (int) $query->max_num_pages,
		];
	}

	/**
	 * Album cover card.
	 *
	 * @param \WP_Post             $post  Album.
	 * @param array<string, mixed> $d     Display args.
	 * @param array<string, mixed> $opts  Options (show_meta, show_excerpt, show_count).
	 * @param int                  $index Position.
	 * @return string
	 */
	public function album_card( \WP_Post $post, array $d, array $opts = [], int $index = 0 ): string {
		$cover      = Albums::get_cover_id( $post->ID );
		$count      = (int) get_post_meta( $post->ID, Albums::META_COUNT, true );
		$date       = (string) get_post_meta( $post->ID, Albums::META_EVENT_DATE, true );
		$location   = (string) get_post_meta( $post->ID, Albums::META_LOCATION, true );
		$show_meta  = false !== Utils::to_bool_or_null( $opts['show_meta'] ?? true );
		$show_count = false !== Utils::to_bool_or_null( $opts['show_count'] ?? true );
		$show_exc   = true === Utils::to_bool_or_null( $opts['show_excerpt'] ?? false );
		$link       = get_permalink( $post );
		$title      = get_the_title( $post );

		$img = $cover ? wp_get_attachment_image(
			$cover,
			(string) $this->settings->get( 'thumbnail_size' ),
			false,
			[
				'class'    => 'amg-card__img',
				'loading'  => ( $d['lazy_load'] && $index > 2 ) ? 'lazy' : 'eager',
				'decoding' => 'async',
				'sizes'    => $this->sizes_attr( $d ),
				'alt'      => '',
			]
		) : '<span class="amg-card__placeholder" aria-hidden="true"></span>';

		$html  = '<article class="amg-card amg-card--album">';
		$html .= '<a class="amg-card__media" href="' . esc_url( (string) $link ) . '" tabindex="-1" aria-hidden="true">' . $img;
		if ( $show_count && $count ) {
			$html .= '<span class="amg-badge amg-badge--count">' . $this->icon( 'image' ) . esc_html( number_format_i18n( $count ) ) . '</span>';
		}
		$html .= '</a><div class="amg-card__body">';

		$terms = get_the_terms( $post, Categories::TAXONOMY );
		if ( $show_meta && is_array( $terms ) && $terms ) {
			$html .= '<span class="amg-card__eyebrow">' . esc_html( $terms[0]->name ) . '</span>';
		}

		$html .= '<h3 class="amg-card__title"><a href="' . esc_url( (string) $link ) . '">' . esc_html( $title ) . '</a></h3>';

		if ( $show_meta && ( $date || $location ) ) {
			$html .= '<p class="amg-card__meta">';
			if ( $date ) {
				$html .= '<time datetime="' . esc_attr( $date ) . '">' . esc_html( (string) wp_date( (string) get_option( 'date_format' ), (int) strtotime( $date ) ) ) . '</time>';
			}
			if ( $location ) {
				$html .= '<span class="amg-card__location">' . esc_html( $location ) . '</span>';
			}
			$html .= '</p>';
		}

		if ( $show_exc && has_excerpt( $post ) ) {
			$html .= '<p class="amg-card__excerpt">' . esc_html( wp_trim_words( get_the_excerpt( $post ), 24 ) ) . '</p>';
		}

		$html .= '</div></article>';

		return $html;
	}

	/**
	 * Frontend search / filter form for album grids.
	 *
	 * @return string
	 */
	private function filters_form(): string {
		$f             = Query::request_filters();
		$photographers = Albums::get_photographers();
		$years         = Query::event_years();
		$uid           = 'amg-f' . $this->instance;
		$terms         = get_terms(
			[
				'taxonomy'   => Categories::TAXONOMY,
				'hide_empty' => true,
			]
		);

		$html  = '<form class="amg-filters" method="get" role="search" action="' . esc_url( (string) strtok( (string) add_query_arg( [] ), '?' ) ) . '">';
		$html .= '<div class="amg-filters__field amg-filters__field--search"><label for="' . esc_attr( $uid ) . '-s">' . esc_html__( 'Search albums', 'advercio-media-gallery' ) . '</label>';
		$html .= '<input type="search" id="' . esc_attr( $uid ) . '-s" name="amg_s" value="' . esc_attr( $f['search'] ) . '" placeholder="' . esc_attr__( 'Album title…', 'advercio-media-gallery' ) . '" /></div>';

		if ( is_array( $terms ) && $terms ) {
			$html .= '<div class="amg-filters__field"><label for="' . esc_attr( $uid ) . '-c">' . esc_html__( 'Category', 'advercio-media-gallery' ) . '</label><select id="' . esc_attr( $uid ) . '-c" name="amg_cat"><option value="">' . esc_html__( 'All categories', 'advercio-media-gallery' ) . '</option>';
			foreach ( $terms as $term ) {
				$html .= '<option value="' . esc_attr( $term->slug ) . '"' . selected( $f['category'], $term->slug, false ) . '>' . esc_html( $term->name ) . '</option>';
			}
			$html .= '</select></div>';
		}

		if ( $years ) {
			$html .= '<div class="amg-filters__field"><label for="' . esc_attr( $uid ) . '-y">' . esc_html__( 'Event year', 'advercio-media-gallery' ) . '</label><select id="' . esc_attr( $uid ) . '-y" name="amg_year"><option value="">' . esc_html__( 'Any year', 'advercio-media-gallery' ) . '</option>';
			foreach ( $years as $year ) {
				$html .= '<option value="' . esc_attr( (string) $year ) . '"' . selected( $f['year'], (string) $year, false ) . '>' . esc_html( (string) $year ) . '</option>';
			}
			$html .= '</select></div>';
		}

		if ( $photographers ) {
			$html .= '<div class="amg-filters__field"><label for="' . esc_attr( $uid ) . '-p">' . esc_html__( 'Photographer', 'advercio-media-gallery' ) . '</label><select id="' . esc_attr( $uid ) . '-p" name="amg_ph"><option value="">' . esc_html__( 'Any photographer', 'advercio-media-gallery' ) . '</option>';
			foreach ( $photographers as $name ) {
				$html .= '<option value="' . esc_attr( $name ) . '"' . selected( $f['photographer'], $name, false ) . '>' . esc_html( $name ) . '</option>';
			}
			$html .= '</select></div>';
		}

		$sorts = [
			''           => __( 'Newest', 'advercio-media-gallery' ),
			'oldest'     => __( 'Oldest', 'advercio-media-gallery' ),
			'title'      => __( 'Title', 'advercio-media-gallery' ),
			'event_date' => __( 'Event date', 'advercio-media-gallery' ),
		];

		$html .= '<div class="amg-filters__field"><label for="' . esc_attr( $uid ) . '-o">' . esc_html__( 'Sort by', 'advercio-media-gallery' ) . '</label><select id="' . esc_attr( $uid ) . '-o" name="amg_sort">';
		foreach ( $sorts as $value => $label ) {
			$html .= '<option value="' . esc_attr( $value ) . '"' . selected( $f['orderby'], $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$html .= '</select></div>';

		$html .= '<div class="amg-filters__actions"><button type="submit" class="amg-button">' . esc_html__( 'Filter', 'advercio-media-gallery' ) . '</button>';
		if ( array_filter( $f ) ) {
			$html .= '<a class="amg-filters__reset" href="' . esc_url( remove_query_arg( array_values( Query::FILTER_KEYS ) ) ) . '">' . esc_html__( 'Reset', 'advercio-media-gallery' ) . '</a>';
		}
		$html .= '</div></form>';

		return $html;
	}

	// --- Featured album ---

	/**
	 * Large featured album with a preview strip.
	 *
	 * @param array<string, mixed> $args Args: id (optional), preview (count), categories.
	 * @return string
	 */
	public function featured_album( array $args ): string {
		$album_id = absint( $args['id'] ?? 0 );

		if ( ! $album_id ) {
			$latest   = get_posts(
				Query::album_query_args(
					[
						'categories' => $args['categories'] ?? [],
						'per_page'   => 1,
						'orderby'    => $args['orderby'] ?? 'newest',
					]
				) + [
					'fields'        => 'ids',
					'no_found_rows' => true,
				]
			);
			$album_id = $latest ? (int) $latest[0] : 0;
		}

		if ( ! $album_id || ! self::is_viewable( $album_id, Albums::POST_TYPE ) ) {
			return current_user_can( 'edit_posts' ) ? $this->empty_state( __( 'No published album to feature yet.', 'advercio-media-gallery' ) ) : '';
		}

		Frontend::enqueue();

		$d       = $this->display_args( $args );
		$post    = get_post( $album_id );
		$cover   = Albums::get_cover_id( $album_id );
		$count   = (int) get_post_meta( $album_id, Albums::META_COUNT, true );
		$preview = Utils::clamp_int( $args['preview'] ?? '', 0, 12, 5 );
		$link    = (string) get_permalink( $album_id );

		$html  = '<div class="' . $this->classes( 'amg-featured-album', $d ) . '" style="' . $this->style_vars( $d ) . '" data-amg-gallery data-amg-lightbox="' . ( $d['lightbox'] ? '1' : '0' ) . '">';
		$html .= '<div class="amg-featured-album__hero">';
		$html .= $cover ? wp_get_attachment_image(
			$cover,
			'large',
			false,
			[
				'class'    => 'amg-featured-album__img',
				'loading'  => 'eager',
				'decoding' => 'async',
				'sizes'    => '(max-width: 900px) 100vw, 900px',
				'alt'      => '',
			]
		) : '<span class="amg-card__placeholder" aria-hidden="true"></span>';
		$html .= '<div class="amg-featured-album__overlay">';
		$html .= '<span class="amg-featured-album__label">' . esc_html__( 'Featured album', 'advercio-media-gallery' ) . '</span>';
		$html .= '<h2 class="amg-featured-album__title"><a href="' . esc_url( $link ) . '">' . esc_html( get_the_title( $album_id ) ) . '</a></h2>';
		$html .= $this->album_meta_html( $album_id, $count );

		if ( $post && has_excerpt( $post ) ) {
			$html .= '<p class="amg-featured-album__excerpt">' . esc_html( wp_trim_words( get_the_excerpt( $post ), 30 ) ) . '</p>';
		}

		$html .= '<a class="amg-button amg-button--light" href="' . esc_url( $link ) . '">' . esc_html__( 'View album', 'advercio-media-gallery' ) . '</a>';
		$html .= '</div></div>';

		if ( $preview > 0 ) {
			$strip_d = array_merge(
				$d,
				[
					'layout'        => 'grid',
					'pagination'    => 'none',
					'per_page'      => $preview,
					'show_captions' => false,
					'show_credits'  => false,
				]
			);
			$items   = array_slice( Albums::get_items( $album_id, false ), 0, $preview );
			if ( $items ) {
				_prime_post_caches( array_column( $items, 'id' ), false, true );
				$strip = '';
				foreach ( $items as $i => $item ) {
					$strip .= $this->image_item( $item, $strip_d, (int) $i );
				}
				$html .= '<ul class="amg-featured-album__strip amg-gallery__items" role="list" data-amg-items style="--amg-cols:' . esc_attr( (string) min( $preview, 6 ) ) . '">' . $strip . '</ul>';
			}
		}

		$html .= '</div>';

		return $html;
	}

	/**
	 * Album meta line: date, location, photographer, count.
	 *
	 * @param int $album_id Album ID.
	 * @param int $count    Image count.
	 * @return string
	 */
	public function album_meta_html( int $album_id, int $count ): string {
		$date         = (string) get_post_meta( $album_id, Albums::META_EVENT_DATE, true );
		$location     = (string) get_post_meta( $album_id, Albums::META_LOCATION, true );
		$photographer = (string) get_post_meta( $album_id, Albums::META_PHOTOGRAPHER, true );
		$parts        = [];

		if ( $date ) {
			$parts[] = $this->icon( 'calendar' ) . '<time datetime="' . esc_attr( $date ) . '">' . esc_html( (string) wp_date( (string) get_option( 'date_format' ), (int) strtotime( $date ) ) ) . '</time>';
		}
		if ( $location ) {
			$parts[] = $this->icon( 'pin' ) . '<span>' . esc_html( $location ) . '</span>';
		}
		if ( $photographer ) {
			$parts[] = $this->icon( 'camera' ) . '<span>' . esc_html( $photographer ) . '</span>';
		}
		if ( $count ) {
			/* translators: %s: number of photos. */
			$parts[] = $this->icon( 'image' ) . '<span>' . esc_html( sprintf( _n( '%s photo', '%s photos', $count, 'advercio-media-gallery' ), number_format_i18n( $count ) ) ) . '</span>';
		}

		if ( ! $parts ) {
			return '';
		}

		return '<ul class="amg-meta" role="list"><li>' . implode( '</li><li>', $parts ) . '</li></ul>';
	}

	// --- Videos ---

	/**
	 * Video gallery grid.
	 *
	 * @param array<string, mixed> $args Args.
	 * @return string
	 */
	public function video_gallery( array $args ): string {
		Frontend::enqueue();

		$args['per_page'] = $args['per_page'] ?? $this->settings->get( 'videos_per_page' );
		$d                = $this->display_args( $args + [ 'aspect_ratio' => '16:9' ] );
		$d['layout']      = 'grid';
		$instance         = $this->next_instance();
		$page_key         = 'amg_pg' . $instance;
		$input            = [];

		foreach ( [ 'ids', 'categories', 'collections', 'featured', 'search', 'orderby', 'exclude', 'show_excerpt' ] as $key ) {
			if ( isset( $args[ $key ] ) && '' !== $args[ $key ] && [] !== $args[ $key ] ) {
				$input[ $key ] = $args[ $key ];
			}
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public pagination.
		$page  = 'numbers' === $d['pagination'] && isset( $_GET[ $page_key ] ) ? max( 1, absint( $_GET[ $page_key ] ) ) : 1;
		$chunk = $this->video_cards_html( $input + [ 'page' => $page ], $d );

		if ( 0 === $chunk['total'] ) {
			return current_user_can( 'edit_posts' ) ? $this->empty_state( __( 'No published videos match these settings.', 'advercio-media-gallery' ) ) : '';
		}

		$html  = '<div class="' . $this->classes( 'amg-video-gallery', $d ) . '" style="' . $this->style_vars( $d ) . '" data-amg-video-gallery data-amg-lightbox="' . ( $d['lightbox'] ? '1' : '0' ) . '">';
		$html .= '<ul class="amg-cards" role="list" data-amg-items>' . $chunk['html'] . '</ul>';
		$html .= $this->pagination_html( $d, $chunk, $page_key, 'videos', array_merge( $d, $input ) );
		$html .= '</div>';

		return $html;
	}

	/**
	 * A page of video cards.
	 *
	 * @param array<string, mixed> $input Query input incl. page.
	 * @param array<string, mixed> $d     Display args.
	 * @return array{html: string, total: int, pages: int, page: int, has_more: bool}
	 */
	public function video_cards_html( array $input, array $d ): array {
		$query = new \WP_Query( Query::video_query_args( $input + [ 'per_page' => $d['per_page'] ] ) );
		$html  = '';

		$thumbs = array_filter( array_map( static fn( $p ) => (int) get_post_thumbnail_id( $p ), $query->posts ) );
		if ( $thumbs ) {
			_prime_post_caches( $thumbs, false, true );
		}

		$excerpt = true === Utils::to_bool_or_null( $input['show_excerpt'] ?? false );

		foreach ( $query->posts as $index => $post ) {
			$html .= '<li class="amg-cards__item">' . $this->video_card( $post, $d, $excerpt, (int) $index ) . '</li>';
		}

		$page = max( 1, (int) ( $input['page'] ?? 1 ) );

		return [
			'html'     => $html,
			'total'    => (int) $query->found_posts,
			'pages'    => (int) $query->max_num_pages,
			'page'     => $page,
			'has_more' => $page < (int) $query->max_num_pages,
		];
	}

	/**
	 * Video data passed to the frontend modal player.
	 *
	 * @param int $post_id Video ID.
	 * @return array<string, string>|null
	 */
	public function video_player_data( int $post_id ): ?array {
		$video   = Videos::get_video( $post_id );
		$privacy = (bool) $this->settings->get( 'youtube_privacy' );

		if ( 'youtube' === $video['source'] && $video['youtube_id'] ) {
			return [
				'type'  => 'youtube',
				'src'   => Videos::embed_url( $video, $privacy, true ),
				'title' => get_the_title( $post_id ),
				'short' => $video['is_short'] ? '1' : '0',
			];
		}

		if ( $video['src'] ) {
			return [
				'type'   => 'video',
				'src'    => $video['src'],
				'mime'   => $video['mime'],
				'title'  => get_the_title( $post_id ),
				'poster' => Videos::get_thumbnail_url( $post_id, 'large' ),
			];
		}

		return null;
	}

	/**
	 * Video card.
	 *
	 * @param \WP_Post             $post         Video.
	 * @param array<string, mixed> $d            Display args.
	 * @param bool                 $show_excerpt Show excerpt.
	 * @param int                  $index        Position.
	 * @return string
	 */
	public function video_card( \WP_Post $post, array $d, bool $show_excerpt = false, int $index = 0 ): string {
		$thumb    = Videos::get_thumbnail_url( $post->ID, (string) $this->settings->get( 'thumbnail_size' ) );
		$duration = (string) get_post_meta( $post->ID, Videos::META_DURATION, true );
		$title    = get_the_title( $post );
		$link     = (string) get_permalink( $post );
		$data     = $d['lightbox'] ? $this->video_player_data( $post->ID ) : null;
		$loading  = ( $d['lazy_load'] && $index > 2 ) ? 'lazy' : 'eager';

		$media  = $thumb ? '<img class="amg-card__img" src="' . esc_url( $thumb ) . '" alt="" loading="' . esc_attr( $loading ) . '" decoding="async" />' : '<span class="amg-card__placeholder" aria-hidden="true"></span>';
		$media .= '<span class="amg-play" aria-hidden="true">' . $this->icon( 'play' ) . '</span>';
		$media .= $duration ? '<span class="amg-badge amg-badge--duration">' . esc_html( $duration ) . '</span>' : '';

		$html = '<article class="amg-card amg-card--video">';

		if ( $data ) {
			$html .= sprintf(
				'<button type="button" class="amg-card__media" data-amg-video="%1$s" aria-label="%2$s">%3$s</button>',
				esc_attr( (string) wp_json_encode( $data ) ),
				/* translators: %s: video title. */
				esc_attr( sprintf( __( 'Play video: %s', 'advercio-media-gallery' ), $title ) ),
				$media
			);
		} else {
			$html .= '<a class="amg-card__media" href="' . esc_url( $link ) . '" tabindex="-1" aria-hidden="true">' . $media . '</a>';
		}

		$html .= '<div class="amg-card__body"><h3 class="amg-card__title"><a href="' . esc_url( $link ) . '">' . esc_html( $title ) . '</a></h3>';

		if ( $show_excerpt && has_excerpt( $post ) ) {
			$html .= '<p class="amg-card__excerpt">' . esc_html( wp_trim_words( get_the_excerpt( $post ), 20 ) ) . '</p>';
		}

		$html .= '</div></article>';

		return $html;
	}

	/**
	 * Featured video player.
	 *
	 * @param array<string, mixed> $args Args: id (optional), collections, categories, show_description.
	 * @return string
	 */
	public function featured_video( array $args ): string {
		$video_id = absint( $args['id'] ?? 0 );

		if ( ! $video_id ) {
			$base = [
				'categories'  => $args['categories'] ?? [],
				'collections' => $args['collections'] ?? [],
				'per_page'    => 1,
			];
			$ids  = get_posts(
				Query::video_query_args( $base + [ 'featured' => true ] ) + [
					'fields'        => 'ids',
					'no_found_rows' => true,
				]
			);
			if ( ! $ids ) {
				$ids = get_posts(
					Query::video_query_args( $base ) + [
						'fields'        => 'ids',
						'no_found_rows' => true,
					]
				);
			}
			$video_id = $ids ? (int) $ids[0] : 0;
		}

		if ( ! $video_id || ! self::is_viewable( $video_id, Videos::POST_TYPE ) ) {
			return current_user_can( 'edit_posts' ) ? $this->empty_state( __( 'No published video to feature yet.', 'advercio-media-gallery' ) ) : '';
		}

		Frontend::enqueue();

		$show_desc = false !== Utils::to_bool_or_null( $args['show_description'] ?? true );
		$show_head = false !== Utils::to_bool_or_null( $args['show_title'] ?? true );
		$post      = get_post( $video_id );
		$duration  = (string) get_post_meta( $video_id, Videos::META_DURATION, true );

		$html  = '<div class="amg amg-featured-video">';
		$html .= $this->player( $video_id );

		if ( $show_head || $show_desc ) {
			$html .= '<div class="amg-featured-video__body">';
			if ( $show_head ) {
				$html .= '<h2 class="amg-featured-video__title"><a href="' . esc_url( (string) get_permalink( $video_id ) ) . '">' . esc_html( get_the_title( $video_id ) ) . '</a></h2>';
			}
			if ( $duration ) {
				$html .= '<ul class="amg-meta" role="list"><li>' . $this->icon( 'clock' ) . '<span>' . esc_html( $duration ) . '</span></li></ul>';
			}
			if ( $show_desc && $post ) {
				$desc  = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 40 );
				$html .= $desc ? '<p class="amg-featured-video__desc">' . esc_html( $desc ) . '</p>' : '';
			}
			$html .= '</div>';
		}

		$html .= '</div>';

		return $html;
	}

	/**
	 * Responsive player: click-to-load YouTube facade or native HTML5 video.
	 *
	 * @param int $video_id Video ID.
	 * @return string
	 */
	public function player( int $video_id ): string {
		Frontend::enqueue();

		$video   = Videos::get_video( $video_id );
		$title   = get_the_title( $video_id );
		$thumb   = Videos::get_thumbnail_url( $video_id, 'large' );
		$privacy = (bool) $this->settings->get( 'youtube_privacy' );
		$class   = 'amg-player' . ( $video['is_short'] ? ' amg-player--portrait' : '' );

		if ( 'youtube' === $video['source'] && $video['youtube_id'] ) {
			if ( ! $privacy ) {
				return sprintf(
					'<div class="%1$s"><iframe src="%2$s" title="%3$s" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>',
					esc_attr( $class ),
					esc_url( Videos::embed_url( $video, false, false ) ),
					esc_attr( $title )
				);
			}

			return sprintf(
				'<div class="%1$s" data-amg-player data-amg-embed="%2$s" data-amg-title="%3$s"><button type="button" class="amg-player__facade" aria-label="%4$s">%5$s<span class="amg-play amg-play--large" aria-hidden="true">%6$s</span><span class="amg-player__notice">%7$s</span></button></div>',
				esc_attr( $class ),
				esc_url( Videos::embed_url( $video, true, true ) ),
				esc_attr( $title ),
				/* translators: %s: video title. */
				esc_attr( sprintf( __( 'Play video: %s', 'advercio-media-gallery' ), $title ) ),
				$thumb ? '<img src="' . esc_url( $thumb ) . '" alt="" loading="lazy" decoding="async" />' : '',
				$this->icon( 'play' ),
				esc_html__( 'Plays from YouTube (privacy-enhanced mode)', 'advercio-media-gallery' )
			);
		}

		if ( $video['src'] ) {
			return sprintf(
				'<div class="%1$s amg-player--native"><video controls playsinline preload="none"%2$s title="%3$s"><source src="%4$s"%5$s />%6$s</video></div>',
				esc_attr( $class ),
				$thumb ? ' poster="' . esc_url( $thumb ) . '"' : '',
				esc_attr( $title ),
				esc_url( $video['src'] ),
				$video['mime'] ? ' type="' . esc_attr( $video['mime'] ) . '"' : '',
				esc_html__( 'Your browser does not support HTML5 video.', 'advercio-media-gallery' )
			);
		}

		return current_user_can( 'edit_post', $video_id ) ? $this->empty_state( __( 'This video has no valid source yet.', 'advercio-media-gallery' ) ) : '';
	}

	/**
	 * Related videos (same collection, then same category).
	 *
	 * @param int $video_id Video ID.
	 * @param int $limit    Number.
	 * @return string
	 */
	public function related_videos( int $video_id, int $limit ): string {
		if ( $limit < 1 ) {
			return '';
		}

		$collections = wp_get_post_terms( $video_id, Videos::COLLECTION_TAXONOMY, [ 'fields' => 'ids' ] );
		$categories  = wp_get_post_terms( $video_id, Categories::TAXONOMY, [ 'fields' => 'ids' ] );
		$input       = [
			'exclude'  => [ $video_id ],
			'per_page' => $limit,
		];

		if ( is_array( $collections ) && $collections ) {
			$input['collections'] = $collections;
		} elseif ( is_array( $categories ) && $categories ) {
			$input['categories'] = $categories;
		}

		$d     = $this->display_args(
			[
				'aspect_ratio' => '16:9',
				'columns'      => min( 3, $limit ),
				'pagination'   => 'none',
				'per_page'     => $limit,
			]
		);
		$chunk = $this->video_cards_html( $input, $d );

		if ( ! $chunk['total'] ) {
			return '';
		}

		return '<section class="' . $this->classes( 'amg-related', $d ) . '" style="' . $this->style_vars( $d ) . '" data-amg-video-gallery data-amg-lightbox="' . ( $d['lightbox'] ? '1' : '0' ) . '"><h2 class="amg-section-title">' . esc_html__( 'Related videos', 'advercio-media-gallery' ) . '</h2><ul class="amg-cards" role="list">' . $chunk['html'] . '</ul></section>';
	}

	// --- Carousel ---

	/**
	 * Media carousel: images from an album, album covers, or videos.
	 *
	 * @param array<string, mixed> $args Args: source (images|albums|videos), id, limit, + query/display args.
	 * @return string
	 */
	public function media_carousel( array $args ): string {
		$source = Utils::pick( $args['source'] ?? '', [ 'images', 'albums', 'videos' ], 'albums' );
		$limit  = Utils::clamp_int( $args['limit'] ?? '', 1, 50, 12 );
		$d      = $this->display_args( $args + [ 'columns' => 4 ] );

		$d['layout']     = 'horizontal';
		$d['pagination'] = 'none';
		$d['per_page']   = $limit;

		$slides = '';

		if ( 'images' === $source ) {
			$album_id = absint( $args['id'] ?? 0 );
			if ( ! $album_id || ! self::is_viewable( $album_id, Albums::POST_TYPE ) ) {
				return current_user_can( 'edit_posts' ) ? $this->empty_state( __( 'Select a published album for the image carousel.', 'advercio-media-gallery' ) ) : '';
			}
			$d['layout'] = 'grid';
			$chunk       = $this->gallery_items_html( $album_id, $d, 1 );
			$slides      = $chunk['html'];
		} elseif ( 'videos' === $source ) {
			$chunk  = $this->video_cards_html(
				[
					'categories'  => $args['categories'] ?? [],
					'collections' => $args['collections'] ?? [],
					'featured'    => $args['featured'] ?? '',
					'ids'         => $args['ids'] ?? [],
				],
				array_merge( $d, [ 'aspect_ratio' => '' === ( $args['aspect_ratio'] ?? '' ) ? '16:9' : $d['aspect_ratio'] ] )
			);
			$slides = $chunk['html'];
		} else {
			$chunk  = $this->album_cards_html(
				[
					'categories' => $args['categories'] ?? [],
					'ids'        => $args['ids'] ?? [],
					'orderby'    => $args['orderby'] ?? 'newest',
				],
				$d
			);
			$slides = $chunk['html'];
		}

		if ( '' === $slides ) {
			return current_user_can( 'edit_posts' ) ? $this->empty_state( __( 'Nothing to show in this carousel yet.', 'advercio-media-gallery' ) ) : '';
		}

		Frontend::enqueue();

		$instance = $this->next_instance();
		$label    = ! empty( $args['label'] ) ? sanitize_text_field( (string) $args['label'] ) : __( 'Media carousel', 'advercio-media-gallery' );
		$data     = 'images' === $source ? ' data-amg-gallery data-amg-lightbox="' . ( $d['lightbox'] ? '1' : '0' ) . '"' : ( 'videos' === $source ? ' data-amg-video-gallery data-amg-lightbox="' . ( $d['lightbox'] ? '1' : '0' ) . '"' : '' );
		$list     = 'images' === $source ? 'amg-gallery__items' : 'amg-cards';

		$html  = '<div class="' . $this->classes( 'amg-carousel', $d, [ 'amg-carousel--' . $source ] ) . '" style="' . $this->style_vars( $d ) . '" data-amg-carousel' . $data . ' role="region" aria-roledescription="' . esc_attr__( 'carousel', 'advercio-media-gallery' ) . '" aria-label="' . esc_attr( $label ) . '">';
		$html .= '<div class="amg-carousel__controls">';
		$html .= '<button type="button" class="amg-carousel__btn" data-amg-prev aria-controls="amg-track-' . $instance . '" aria-label="' . esc_attr__( 'Previous slides', 'advercio-media-gallery' ) . '">' . $this->icon( 'chevron-left' ) . '</button>';
		$html .= '<button type="button" class="amg-carousel__btn" data-amg-next aria-controls="amg-track-' . $instance . '" aria-label="' . esc_attr__( 'Next slides', 'advercio-media-gallery' ) . '">' . $this->icon( 'chevron-right' ) . '</button>';
		$html .= '</div>';
		$html .= '<ul id="amg-track-' . $instance . '" class="amg-carousel__track ' . esc_attr( $list ) . '" role="list" tabindex="0" data-amg-items>' . str_replace( 'class="amg-cards__item"', 'class="amg-cards__item amg-carousel__slide"', str_replace( '<li class="amg-item"', '<li class="amg-item amg-carousel__slide"', $slides ) ) . '</ul>';
		$html .= '</div>';

		return $html;
	}

	// --- Categories ---

	/**
	 * Category cards.
	 *
	 * @param array<string, mixed> $args Args: ids, parent, hide_empty, show_count, link_to (archive|filter), filter_url, display (cards|list).
	 * @return string
	 */
	public function gallery_categories( array $args ): string {
		$d          = $this->display_args( $args + [ 'columns' => 4 ] );
		$ids        = Utils::parse_id_list( $args['ids'] ?? [] );
		$hide_empty = false !== Utils::to_bool_or_null( $args['hide_empty'] ?? true );
		$show_count = false !== Utils::to_bool_or_null( $args['show_count'] ?? true );
		$link_to    = Utils::pick( $args['link_to'] ?? '', [ 'archive', 'filter' ], 'archive' );
		$filter_url = isset( $args['filter_url'] ) ? esc_url_raw( (string) $args['filter_url'] ) : '';
		$display    = Utils::pick( $args['display'] ?? '', [ 'cards', 'list' ], 'cards' );

		$query = [
			'taxonomy'   => Categories::TAXONOMY,
			'hide_empty' => $hide_empty,
			'orderby'    => $ids ? 'include' : 'name',
		];

		if ( $ids ) {
			$query['include'] = $ids;
		} elseif ( isset( $args['parent'] ) && '' !== $args['parent'] ) {
			$query['parent'] = absint( $args['parent'] );
		}

		$terms = get_terms( $query );

		if ( ! is_array( $terms ) || ! $terms ) {
			return current_user_can( 'edit_posts' ) ? $this->empty_state( __( 'No gallery categories found.', 'advercio-media-gallery' ) ) : '';
		}

		Frontend::enqueue();

		$d['layout'] = 'grid';
		$html        = '<div class="' . $this->classes( 'amg-categories', $d, [ 'amg-categories--' . $display ] ) . '" style="' . $this->style_vars( $d ) . '"><ul class="amg-cards" role="list">';

		foreach ( $terms as $index => $term ) {
			$url = 'filter' === $link_to && $filter_url ? add_query_arg( 'amg_cat', $term->slug, $filter_url ) : get_term_link( $term );
			if ( is_wp_error( $url ) ) {
				continue;
			}

			$html .= '<li class="amg-cards__item"><a class="amg-category" href="' . esc_url( (string) $url ) . '">';

			if ( 'cards' === $display ) {
				$cover = Categories::get_cover_id( (int) $term->term_id );
				$html .= $cover ? wp_get_attachment_image(
					$cover,
					(string) $this->settings->get( 'thumbnail_size' ),
					false,
					[
						'class'   => 'amg-category__img',
						'loading' => ( $d['lazy_load'] && $index > 3 ) ? 'lazy' : 'eager',
						'sizes'   => $this->sizes_attr( $d ),
						'alt'     => '',
					]
				) : '<span class="amg-card__placeholder" aria-hidden="true"></span>';
			}

			$html .= '<span class="amg-category__body"><span class="amg-category__name">' . esc_html( $term->name ) . '</span>';
			if ( $show_count ) {
				/* translators: %s: number of items. */
				$html .= '<span class="amg-category__count">' . esc_html( sprintf( _n( '%s item', '%s items', (int) $term->count, 'advercio-media-gallery' ), number_format_i18n( (int) $term->count ) ) ) . '</span>';
			}
			$html .= '</span></a></li>';
		}

		$html .= '</ul></div>';

		return $html;
	}

	// --- Single templates (auto display) ---

	/**
	 * Content for a single album page.
	 *
	 * @param int $album_id Album ID.
	 * @return string
	 */
	public function single_album( int $album_id ): string {
		$count = (int) get_post_meta( $album_id, Albums::META_COUNT, true );
		$track = $this->settings->get( 'view_tracking' ) ? ' data-amg-track="' . esc_attr( 'albums/' . $album_id ) . '"' : '';

		return '<div class="amg amg-single amg-single--album"' . $track . '>' . $this->album_meta_html( $album_id, $count ) . $this->photo_gallery( [ 'id' => $album_id ] ) . '</div>';
	}

	/**
	 * Content for a single video page.
	 *
	 * @param int $video_id Video ID.
	 * @return array{before: string, after: string}
	 */
	public function single_video( int $video_id ): array {
		$duration = (string) get_post_meta( $video_id, Videos::META_DURATION, true );
		$track    = $this->settings->get( 'view_tracking' ) ? ' data-amg-track="' . esc_attr( 'videos/' . $video_id ) . '"' : '';
		$before   = '<div class="amg amg-single amg-single--video"' . $track . '>' . $this->player( $video_id );

		if ( $duration ) {
			$before .= '<ul class="amg-meta" role="list"><li>' . $this->icon( 'clock' ) . '<span>' . esc_html( $duration ) . '</span></li></ul>';
		}

		$before .= $this->video_schema( $video_id ) . '</div>';

		return [
			'before' => $before,
			'after'  => $this->related_videos( $video_id, (int) $this->settings->get( 'related_videos' ) ),
		];
	}

	/**
	 * VideoObject structured data.
	 *
	 * @param int $video_id Video ID.
	 * @return string
	 */
	private function video_schema( int $video_id ): string {
		$video = Videos::get_video( $video_id );
		$post  = get_post( $video_id );

		if ( ! $post ) {
			return '';
		}

		$schema = [
			'@context'     => 'https://schema.org',
			'@type'        => 'VideoObject',
			'name'         => get_the_title( $video_id ),
			'description'  => wp_strip_all_tags( has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( $post->post_content, 40 ) ),
			'thumbnailUrl' => Videos::get_thumbnail_url( $video_id, 'large' ),
			'uploadDate'   => get_post_time( 'c', true, $post ),
		];

		$iso = Utils::iso_duration( $video['duration'] );
		if ( $iso ) {
			$schema['duration'] = $iso;
		}

		if ( 'youtube' === $video['source'] && $video['youtube_id'] ) {
			$schema['embedUrl'] = Videos::embed_url( $video, true, false );
		} elseif ( $video['src'] ) {
			$schema['contentUrl'] = $video['src'];
		}

		return '<script type="application/ld+json">' . wp_json_encode( array_filter( $schema ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>';
	}

	// --- Icons ---

	/**
	 * Inline SVG icon (decorative).
	 *
	 * @param string $name Icon name.
	 * @return string
	 */
	public function icon( string $name ): string {
		$paths = [
			'play'          => '<path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11-6.86a1 1 0 0 0 0-1.72l-11-6.86A1 1 0 0 0 8 5.14z"/>',
			'image'         => '<path d="M19 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2zm0 16H5V5h14v14zm-5.04-6.71-2.75 3.54-1.96-2.36L6.5 17h11l-3.54-4.71z"/>',
			'calendar'      => '<path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V10h14v10zm0-12H5V6h14v2z"/>',
			'pin'           => '<path d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/>',
			'camera'        => '<path d="M9 3 7.17 5H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-3.17L15 3H9zm3 15a5 5 0 1 1 0-10 5 5 0 0 1 0 10zm0-2a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/>',
			'clock'         => '<path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z"/>',
			'chevron-left'  => '<path d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z"/>',
			'chevron-right' => '<path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/>',
		];

		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}

		return '<svg class="amg-icon amg-icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}
}
