<?php
/**
 * Photo album custom post type and editor.
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Album post type, meta storage, admin editor and list table.
 */
final class Albums {

	public const POST_TYPE = 'advercio_album';

	public const TAG_TAXONOMY = 'advercio_gallery_tag';

	public const META_ITEMS = '_amg_items';

	public const META_COUNT = '_amg_image_count';

	public const META_EVENT_DATE = '_amg_event_date';

	public const META_LOCATION = '_amg_event_location';

	public const META_PHOTOGRAPHER = '_amg_photographer';

	public const META_VIEWS = '_amg_views';

	/**
	 * Attachment meta (one row per album) used as reverse index: image => albums.
	 */
	public const META_IN_ALBUM = '_amg_in_album';

	/**
	 * Attachment meta storing a default photo credit.
	 */
	public const META_CREDIT = '_amg_credit';

	/**
	 * Hooks.
	 */
	public function register_hooks(): void {
		add_action( 'init', [ self::class, 'register_post_type' ], 6 );
		add_filter( 'use_block_editor_for_post_type', [ $this, 'disable_block_editor' ], 10, 2 );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, [ $this, 'add_meta_boxes' ] );
		add_action( 'save_post_' . self::POST_TYPE, [ $this, 'save' ] );
		add_action( 'before_delete_post', [ $this, 'before_delete' ] );
		add_action( 'delete_attachment', [ $this, 'on_attachment_deleted' ] );
		add_filter( 'attachment_fields_to_edit', [ $this, 'attachment_credit_field' ], 10, 2 );
		add_filter( 'attachment_fields_to_save', [ $this, 'save_attachment_credit' ], 10, 2 );

		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', [ $this, 'columns' ] );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', [ $this, 'column_content' ], 10, 2 );
		add_filter( 'manage_edit-' . self::POST_TYPE . '_sortable_columns', [ $this, 'sortable_columns' ] );
		add_action( 'restrict_manage_posts', [ $this, 'list_filters' ] );
		add_action( 'pre_get_posts', [ $this, 'admin_query' ] );
		add_filter( 'bulk_actions-edit-' . self::POST_TYPE, [ $this, 'bulk_actions' ] );
		add_filter( 'handle_bulk_actions-edit-' . self::POST_TYPE, [ $this, 'handle_bulk_actions' ], 10, 3 );
		add_action( 'admin_notices', [ $this, 'bulk_notice' ] );
		add_filter( 'post_updated_messages', [ $this, 'updated_messages' ] );
	}

	/**
	 * Registers the album post type and the album tag taxonomy.
	 */
	public static function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			[
				'labels'          => [
					'name'               => __( 'Photo Albums', 'advercio-media-gallery' ),
					'singular_name'      => __( 'Photo Album', 'advercio-media-gallery' ),
					'add_new'            => __( 'Add New Album', 'advercio-media-gallery' ),
					'add_new_item'       => __( 'Add New Photo Album', 'advercio-media-gallery' ),
					'edit_item'          => __( 'Edit Photo Album', 'advercio-media-gallery' ),
					'new_item'           => __( 'New Photo Album', 'advercio-media-gallery' ),
					'view_item'          => __( 'View Album', 'advercio-media-gallery' ),
					'view_items'         => __( 'View Albums', 'advercio-media-gallery' ),
					'search_items'       => __( 'Search Albums', 'advercio-media-gallery' ),
					'not_found'          => __( 'No albums found.', 'advercio-media-gallery' ),
					'not_found_in_trash' => __( 'No albums found in Trash.', 'advercio-media-gallery' ),
					'all_items'          => __( 'Photo Albums', 'advercio-media-gallery' ),
					'menu_name'          => __( 'Photo Albums', 'advercio-media-gallery' ),
					'featured_image'     => __( 'Album cover', 'advercio-media-gallery' ),
				],
				'public'          => true,
				'show_ui'         => true,
				'show_in_menu'    => false,
				'show_in_rest'    => true,
				'rest_base'       => 'advercio-albums',
				'has_archive'     => true,
				'rewrite'         => [ 'slug' => 'photo-albums' ],
				'menu_icon'       => 'dashicons-format-gallery',
				'supports'        => [ 'title', 'editor', 'excerpt', 'thumbnail', 'author', 'revisions' ],
				'capability_type' => 'post',
				'map_meta_cap'    => true,
			]
		);

		register_taxonomy(
			self::TAG_TAXONOMY,
			[ self::POST_TYPE ],
			[
				'labels'            => [
					'name'          => __( 'Album Tags', 'advercio-media-gallery' ),
					'singular_name' => __( 'Album Tag', 'advercio-media-gallery' ),
					'add_new_item'  => __( 'Add New Tag', 'advercio-media-gallery' ),
					'edit_item'     => __( 'Edit Tag', 'advercio-media-gallery' ),
					'search_items'  => __( 'Search Tags', 'advercio-media-gallery' ),
					'menu_name'     => __( 'Album Tags', 'advercio-media-gallery' ),
				],
				'hierarchical'      => false,
				'public'            => true,
				'show_ui'           => true,
				'show_in_menu'      => false,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => [ 'slug' => 'album-tag' ],
			]
		);

		$auth = static fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', (int) $post_id );

		foreach ( [ self::META_EVENT_DATE, self::META_LOCATION, self::META_PHOTOGRAPHER ] as $key ) {
			register_post_meta(
				self::POST_TYPE,
				$key,
				[
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'sanitize_text_field',
					'auth_callback'     => $auth,
				]
			);
		}

		register_post_meta(
			self::POST_TYPE,
			self::META_COUNT,
			[
				'type'          => 'integer',
				'single'        => true,
				'show_in_rest'  => true,
				'auth_callback' => '__return_false',
			]
		);
	}

	/**
	 * Albums use the classic edit screen for a dedicated media management experience.
	 *
	 * @param bool   $use_block_editor Current value.
	 * @param string $post_type        Post type.
	 * @return bool
	 */
	public function disable_block_editor( $use_block_editor, $post_type ) {
		return self::POST_TYPE === $post_type ? false : $use_block_editor;
	}

	/**
	 * Meta boxes.
	 */
	public function add_meta_boxes(): void {
		remove_meta_box( 'postimagediv', self::POST_TYPE, 'side' );

		add_meta_box( 'amg-album-images', __( 'Album Images', 'advercio-media-gallery' ), [ $this, 'render_images_box' ], self::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'amg-album-details', __( 'Event Details', 'advercio-media-gallery' ), [ $this, 'render_details_box' ], self::POST_TYPE, 'side', 'high' );
	}

	/**
	 * Images meta box: sortable tiles enhanced by admin/js/album-editor.js.
	 *
	 * @param \WP_Post $post Post.
	 */
	public function render_images_box( \WP_Post $post ): void {
		wp_nonce_field( 'amg_save_album', 'amg_album_nonce' );

		$items    = self::get_items( $post->ID, false );
		$cover_id = (int) get_post_thumbnail_id( $post );

		include ADVERCIO_MEDIA_GALLERY_DIR . 'admin/views/album-images.php';
	}

	/**
	 * Event details meta box.
	 *
	 * @param \WP_Post $post Post.
	 */
	public function render_details_box( \WP_Post $post ): void {
		$event_date   = (string) get_post_meta( $post->ID, self::META_EVENT_DATE, true );
		$location     = (string) get_post_meta( $post->ID, self::META_LOCATION, true );
		$photographer = (string) get_post_meta( $post->ID, self::META_PHOTOGRAPHER, true );
		$views        = (int) get_post_meta( $post->ID, self::META_VIEWS, true );
		?>
		<p>
			<label for="amg-event-date"><strong><?php esc_html_e( 'Event date', 'advercio-media-gallery' ); ?></strong></label><br />
			<input type="date" id="amg-event-date" name="amg_event_date" class="widefat" value="<?php echo esc_attr( $event_date ); ?>" />
		</p>
		<p>
			<label for="amg-event-location"><strong><?php esc_html_e( 'Event location', 'advercio-media-gallery' ); ?></strong></label><br />
			<input type="text" id="amg-event-location" name="amg_event_location" class="widefat" value="<?php echo esc_attr( $location ); ?>" />
		</p>
		<p>
			<label for="amg-photographer"><strong><?php esc_html_e( 'Photographer', 'advercio-media-gallery' ); ?></strong></label><br />
			<input type="text" id="amg-photographer" name="amg_photographer" class="widefat" list="amg-photographers" value="<?php echo esc_attr( $photographer ); ?>" />
			<datalist id="amg-photographers">
				<?php foreach ( self::get_photographers() as $name ) : ?>
					<option value="<?php echo esc_attr( $name ); ?>"></option>
				<?php endforeach; ?>
			</datalist>
		</p>
		<?php if ( Plugin::instance()->settings->get( 'view_tracking' ) ) : ?>
			<p class="amg-muted">
				<?php
				/* translators: %s: number of views. */
				echo esc_html( sprintf( _n( '%s view', '%s views', $views, 'advercio-media-gallery' ), number_format_i18n( $views ) ) );
				?>
			</p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Saves album meta.
	 *
	 * @param int $post_id Post ID.
	 */
	public function save( int $post_id ): void {
		if ( ! isset( $_POST['amg_album_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['amg_album_nonce'] ) ), 'amg_save_album' ) ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Items arrive as amg_items[n][id|caption|credit]; values are sanitised in Utils::sanitize_items().
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_items = isset( $_POST['amg_items'] ) && is_array( $_POST['amg_items'] ) ? wp_unslash( $_POST['amg_items'] ) : [];
		$items     = array_values(
			array_filter(
				Utils::sanitize_items( $raw_items ),
				static fn( array $item ): bool => wp_attachment_is_image( $item['id'] )
			)
		);

		self::update_items( $post_id, $items );

		$cover_id = isset( $_POST['amg_cover_id'] ) ? absint( $_POST['amg_cover_id'] ) : 0;
		if ( $cover_id && wp_attachment_is_image( $cover_id ) ) {
			set_post_thumbnail( $post_id, $cover_id );
		} elseif ( $items ) {
			set_post_thumbnail( $post_id, $items[0]['id'] );
		} else {
			delete_post_thumbnail( $post_id );
		}

		$date = isset( $_POST['amg_event_date'] ) ? Utils::sanitize_date( sanitize_text_field( wp_unslash( $_POST['amg_event_date'] ) ) ) : '';
		$this->update_or_delete( $post_id, self::META_EVENT_DATE, $date );
		$this->update_or_delete( $post_id, self::META_LOCATION, isset( $_POST['amg_event_location'] ) ? sanitize_text_field( wp_unslash( $_POST['amg_event_location'] ) ) : '' );
		$this->update_or_delete( $post_id, self::META_PHOTOGRAPHER, isset( $_POST['amg_photographer'] ) ? sanitize_text_field( wp_unslash( $_POST['amg_photographer'] ) ) : '' );

		delete_transient( 'amg_photographers' );
		Dashboard::flush_cache();
	}

	/**
	 * Updates a meta value, or deletes it when empty.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @param string $value   Value.
	 */
	private function update_or_delete( int $post_id, string $key, string $value ): void {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}

	/**
	 * Stores album items and keeps the reverse index (attachment => albums) in sync.
	 *
	 * @param int                                                      $album_id Album ID.
	 * @param array<int, array{id:int, caption:string, credit:string}> $items    Items.
	 */
	public static function update_items( int $album_id, array $items ): void {
		$old_ids = array_column( self::get_items( $album_id, false ), 'id' );
		$new_ids = array_column( $items, 'id' );

		update_post_meta( $album_id, self::META_ITEMS, $items );
		update_post_meta( $album_id, self::META_COUNT, count( $items ) );

		foreach ( array_diff( $old_ids, $new_ids ) as $removed ) {
			delete_post_meta( (int) $removed, self::META_IN_ALBUM, $album_id );
		}

		foreach ( array_diff( $new_ids, $old_ids ) as $added ) {
			add_post_meta( (int) $added, self::META_IN_ALBUM, $album_id );
		}
	}

	/**
	 * Returns album items.
	 *
	 * @param int  $album_id      Album ID.
	 * @param bool $only_existing Drop items whose attachment no longer exists.
	 * @return array<int, array{id:int, caption:string, credit:string}>
	 */
	public static function get_items( int $album_id, bool $only_existing = true ): array {
		$items = Utils::sanitize_items( get_post_meta( $album_id, self::META_ITEMS, true ) );

		if ( $only_existing && $items ) {
			$ids = array_column( $items, 'id' );
			_prime_post_caches( $ids, false, true );
			$items = array_values( array_filter( $items, static fn( array $item ): bool => 'attachment' === get_post_type( $item['id'] ) ) );
		}

		return $items;
	}

	/**
	 * Album cover: featured image, falling back to the first image.
	 *
	 * @param int $album_id Album ID.
	 * @return int
	 */
	public static function get_cover_id( int $album_id ): int {
		$thumb = (int) get_post_thumbnail_id( $album_id );
		if ( $thumb ) {
			return $thumb;
		}

		$items = self::get_items( $album_id, false );

		return $items ? $items[0]['id'] : 0;
	}

	/**
	 * Distinct photographer names (cached), for filters and autocomplete.
	 *
	 * @return array<int, string>
	 */
	public static function get_photographers(): array {
		$cached = get_transient( 'amg_photographers' );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- cached in a transient.
		$names = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status NOT IN ('trash', 'auto-draft') AND pm.meta_value <> ''
				ORDER BY pm.meta_value ASC LIMIT 500",
				self::META_PHOTOGRAPHER,
				self::POST_TYPE
			)
		);

		$names = array_map( 'strval', (array) $names );
		set_transient( 'amg_photographers', $names, DAY_IN_SECONDS );

		return $names;
	}

	/**
	 * Cleans the reverse index when an album is permanently deleted.
	 *
	 * @param int $post_id Post ID.
	 */
	public function before_delete( int $post_id ): void {
		if ( self::POST_TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		foreach ( self::get_items( $post_id, false ) as $item ) {
			delete_post_meta( $item['id'], self::META_IN_ALBUM, $post_id );
		}

		Dashboard::flush_cache();
		delete_transient( 'amg_photographers' );
	}

	/**
	 * Removes a deleted attachment from every album that used it.
	 *
	 * @param int $attachment_id Attachment ID.
	 */
	public function on_attachment_deleted( int $attachment_id ): void {
		$album_ids = array_map( 'intval', (array) get_post_meta( $attachment_id, self::META_IN_ALBUM, false ) );

		foreach ( array_unique( $album_ids ) as $album_id ) {
			$items = array_values( array_filter( self::get_items( $album_id, false ), static fn( array $item ): bool => $item['id'] !== $attachment_id ) );
			update_post_meta( $album_id, self::META_ITEMS, $items );
			update_post_meta( $album_id, self::META_COUNT, count( $items ) );

			if ( (int) get_post_thumbnail_id( $album_id ) === $attachment_id ) {
				if ( $items ) {
					set_post_thumbnail( $album_id, $items[0]['id'] );
				} else {
					delete_post_thumbnail( $album_id );
				}
			}
		}

		Dashboard::flush_cache();
	}

	/**
	 * Adds a "Credit" field to the attachment details screen.
	 *
	 * @param array<string, mixed> $fields Fields.
	 * @param \WP_Post             $post   Attachment.
	 * @return array<string, mixed>
	 */
	public function attachment_credit_field( $fields, $post ) {
		if ( ! wp_attachment_is_image( $post->ID ) && ! wp_attachment_is( 'video', $post->ID ) ) {
			return $fields;
		}

		$fields['amg_credit'] = [
			'label' => __( 'Credit', 'advercio-media-gallery' ),
			'input' => 'text',
			'value' => (string) get_post_meta( $post->ID, self::META_CREDIT, true ),
			'helps' => __( 'Photographer or agency credit shown in Advercio galleries.', 'advercio-media-gallery' ),
		];

		return $fields;
	}

	/**
	 * Saves the attachment credit field (core verifies the nonce and edit capability).
	 *
	 * @param array<string, mixed> $post       Post data.
	 * @param array<string, mixed> $attachment Attachment fields.
	 * @return array<string, mixed>
	 */
	public function save_attachment_credit( $post, $attachment ) {
		if ( isset( $attachment['amg_credit'] ) && ! empty( $post['ID'] ) && current_user_can( 'edit_post', (int) $post['ID'] ) ) {
			$credit = sanitize_text_field( (string) $attachment['amg_credit'] );
			if ( '' === $credit ) {
				delete_post_meta( (int) $post['ID'], self::META_CREDIT );
			} else {
				update_post_meta( (int) $post['ID'], self::META_CREDIT, $credit );
			}
		}

		return $post;
	}

	/**
	 * List table columns.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public function columns( array $columns ): array {
		$new = [];
		foreach ( $columns as $key => $label ) {
			if ( 'title' === $key ) {
				$new['amg_cover'] = '<span class="screen-reader-text">' . esc_html__( 'Cover', 'advercio-media-gallery' ) . '</span>';
			}
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['amg_images']       = esc_html__( 'Images', 'advercio-media-gallery' );
				$new['amg_event_date']   = esc_html__( 'Event date', 'advercio-media-gallery' );
				$new['amg_photographer'] = esc_html__( 'Photographer', 'advercio-media-gallery' );
			}
		}

		if ( Plugin::instance()->settings->get( 'view_tracking' ) ) {
			$new['amg_views'] = esc_html__( 'Views', 'advercio-media-gallery' );
		}

		return $new;
	}

	/**
	 * Renders custom columns.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post ID.
	 */
	public function column_content( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'amg_cover':
				$cover = self::get_cover_id( $post_id );
				echo $cover ? wp_get_attachment_image( $cover, [ 64, 64 ], false, [ 'class' => 'amg-list-thumb' ] ) : '<span class="amg-list-thumb amg-list-thumb--empty" aria-hidden="true"></span>';
				break;
			case 'amg_images':
				echo esc_html( number_format_i18n( (int) get_post_meta( $post_id, self::META_COUNT, true ) ) );
				break;
			case 'amg_event_date':
				$date = (string) get_post_meta( $post_id, self::META_EVENT_DATE, true );
				echo $date ? esc_html( (string) wp_date( (string) get_option( 'date_format' ), (int) strtotime( $date ) ) ) : '&mdash;';
				break;
			case 'amg_photographer':
				$name = (string) get_post_meta( $post_id, self::META_PHOTOGRAPHER, true );
				if ( $name ) {
					$url = add_query_arg(
						[
							'post_type'        => self::POST_TYPE,
							'amg_photographer' => rawurlencode( $name ),
						],
						admin_url( 'edit.php' )
					);
					printf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $name ) );
				} else {
					echo '&mdash;';
				}
				break;
			case 'amg_views':
				echo esc_html( number_format_i18n( (int) get_post_meta( $post_id, self::META_VIEWS, true ) ) );
				break;
		}
	}

	/**
	 * Sortable columns.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public function sortable_columns( array $columns ): array {
		$columns['amg_event_date'] = 'amg_event_date';
		$columns['amg_images']     = 'amg_images';
		$columns['amg_views']      = 'amg_views';

		return $columns;
	}

	/**
	 * Category and photographer filter dropdowns above the list table.
	 *
	 * @param string $post_type Post type.
	 */
	public function list_filters( $post_type ): void {
		if ( self::POST_TYPE !== $post_type ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only list filters.
		$selected_cat = isset( $_GET[ Categories::TAXONOMY ] ) ? sanitize_title( wp_unslash( $_GET[ Categories::TAXONOMY ] ) ) : '';
		$selected_ph  = isset( $_GET['amg_photographer'] ) ? sanitize_text_field( wp_unslash( $_GET['amg_photographer'] ) ) : '';
		// phpcs:enable

		wp_dropdown_categories(
			[
				'taxonomy'        => Categories::TAXONOMY,
				'name'            => Categories::TAXONOMY,
				'value_field'     => 'slug',
				'selected'        => $selected_cat,
				'show_option_all' => __( 'All categories', 'advercio-media-gallery' ),
				'hide_empty'      => false,
				'hierarchical'    => true,
				'show_count'      => true,
			]
		);

		$photographers = self::get_photographers();
		if ( $photographers ) {
			echo '<label class="screen-reader-text" for="amg-filter-photographer">' . esc_html__( 'Filter by photographer', 'advercio-media-gallery' ) . '</label>';
			echo '<select name="amg_photographer" id="amg-filter-photographer"><option value="">' . esc_html__( 'All photographers', 'advercio-media-gallery' ) . '</option>';
			foreach ( $photographers as $name ) {
				printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $name ), selected( $selected_ph, $name, false ), esc_html( $name ) );
			}
			echo '</select>';
		}
	}

	/**
	 * Applies admin list filters and sorting.
	 *
	 * @param \WP_Query $query Query.
	 */
	public function admin_query( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || self::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
		$photographer = isset( $_GET['amg_photographer'] ) ? sanitize_text_field( wp_unslash( $_GET['amg_photographer'] ) ) : '';
		if ( '' !== $photographer ) {
			$meta_query   = (array) $query->get( 'meta_query' );
			$meta_query[] = [
				'key'   => self::META_PHOTOGRAPHER,
				'value' => $photographer,
			];
			$query->set( 'meta_query', $meta_query );
		}

		$map = [
			'amg_event_date' => [ self::META_EVENT_DATE, 'meta_value' ],
			'amg_images'     => [ self::META_COUNT, 'meta_value_num' ],
			'amg_views'      => [ self::META_VIEWS, 'meta_value_num' ],
		];

		$orderby = (string) $query->get( 'orderby' );
		if ( isset( $map[ $orderby ] ) ) {
			$query->set( 'meta_key', $map[ $orderby ][0] );
			$query->set( 'orderby', $map[ $orderby ][1] );
		}
	}

	/**
	 * Adds publish / draft bulk actions.
	 *
	 * @param array<string, string> $actions Actions.
	 * @return array<string, string>
	 */
	public function bulk_actions( array $actions ): array {
		$actions['amg_publish'] = __( 'Publish', 'advercio-media-gallery' );
		$actions['amg_draft']   = __( 'Move to draft', 'advercio-media-gallery' );

		return $actions;
	}

	/**
	 * Handles custom bulk actions (core verifies the bulk-posts nonce).
	 *
	 * @param string          $redirect Redirect URL.
	 * @param string          $action   Action.
	 * @param array<int, int> $ids      Post IDs.
	 * @return string
	 */
	public function handle_bulk_actions( $redirect, $action, $ids ) {
		if ( ! in_array( $action, [ 'amg_publish', 'amg_draft' ], true ) ) {
			return $redirect;
		}

		$status  = 'amg_publish' === $action ? 'publish' : 'draft';
		$changed = 0;

		foreach ( array_map( 'intval', (array) $ids ) as $id ) {
			$cap = 'publish' === $status ? 'publish_post' : 'edit_post';
			if ( self::POST_TYPE !== get_post_type( $id ) || ! current_user_can( $cap, $id ) ) {
				continue;
			}

			$result = wp_update_post(
				[
					'ID'          => $id,
					'post_status' => $status,
				],
				true
			);

			if ( ! is_wp_error( $result ) ) {
				++$changed;
			}
		}

		Dashboard::flush_cache();

		return add_query_arg(
			[
				'amg_bulk'    => $status,
				'amg_changed' => $changed,
			],
			$redirect
		);
	}

	/**
	 * Bulk action result notice.
	 */
	public function bulk_notice(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display-only notice.
		if ( ! isset( $_GET['amg_bulk'], $_GET['amg_changed'] ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, [ self::POST_TYPE, Videos::POST_TYPE ], true ) ) {
			return;
		}

		$count = absint( $_GET['amg_changed'] );
		$type  = sanitize_key( wp_unslash( $_GET['amg_bulk'] ) );
		// phpcs:enable

		$messages = [
			/* translators: %s: number of items. */
			'publish'    => _n( '%s item published.', '%s items published.', $count, 'advercio-media-gallery' ),
			/* translators: %s: number of items. */
			'draft'      => _n( '%s item moved to draft.', '%s items moved to draft.', $count, 'advercio-media-gallery' ),
			/* translators: %s: number of items. */
			'featured'   => _n( '%s video marked as featured.', '%s videos marked as featured.', $count, 'advercio-media-gallery' ),
			/* translators: %s: number of items. */
			'unfeatured' => _n( '%s video removed from featured.', '%s videos removed from featured.', $count, 'advercio-media-gallery' ),
		];

		if ( isset( $messages[ $type ] ) ) {
			printf( '<div class="notice notice-success is-dismissible"><p>%s</p></div>', esc_html( sprintf( $messages[ $type ], number_format_i18n( $count ) ) ) );
		}
	}

	/**
	 * Album-specific update messages.
	 *
	 * @param array<string, array<int, string>> $messages Messages.
	 * @return array<string, array<int, string>>
	 */
	public function updated_messages( array $messages ): array {
		$messages[ self::POST_TYPE ] = [
			0  => '',
			1  => __( 'Album updated.', 'advercio-media-gallery' ),
			4  => __( 'Album updated.', 'advercio-media-gallery' ),
			6  => __( 'Album published.', 'advercio-media-gallery' ),
			7  => __( 'Album saved.', 'advercio-media-gallery' ),
			8  => __( 'Album submitted.', 'advercio-media-gallery' ),
			9  => __( 'Album scheduled.', 'advercio-media-gallery' ),
			10 => __( 'Album draft updated.', 'advercio-media-gallery' ),
		];

		$messages[ Videos::POST_TYPE ] = [
			0  => '',
			1  => __( 'Video updated.', 'advercio-media-gallery' ),
			4  => __( 'Video updated.', 'advercio-media-gallery' ),
			6  => __( 'Video published.', 'advercio-media-gallery' ),
			7  => __( 'Video saved.', 'advercio-media-gallery' ),
			8  => __( 'Video submitted.', 'advercio-media-gallery' ),
			9  => __( 'Video scheduled.', 'advercio-media-gallery' ),
			10 => __( 'Video draft updated.', 'advercio-media-gallery' ),
		];

		return $messages;
	}
}
