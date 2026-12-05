<?php
/**
 * Album / video category taxonomy.
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and manages the shared gallery category taxonomy.
 */
final class Categories {

	public const TAXONOMY = 'advercio_gallery_category';

	public const COVER_META = '_amg_cover_id';

	/**
	 * Hooks.
	 */
	public function register_hooks(): void {
		add_action( 'init', [ self::class, 'register_taxonomy' ], 5 );
		add_action( self::TAXONOMY . '_add_form_fields', [ $this, 'add_form_fields' ] );
		add_action( self::TAXONOMY . '_edit_form_fields', [ $this, 'edit_form_fields' ] );
		add_action( 'created_' . self::TAXONOMY, [ $this, 'save_term_meta' ] );
		add_action( 'edited_' . self::TAXONOMY, [ $this, 'save_term_meta' ] );
		add_filter( 'manage_edit-' . self::TAXONOMY . '_columns', [ $this, 'columns' ] );
		add_filter( 'manage_' . self::TAXONOMY . '_custom_column', [ $this, 'column_content' ], 10, 3 );
	}

	/**
	 * Registers the taxonomy for albums and videos.
	 */
	public static function register_taxonomy(): void {
		register_taxonomy(
			self::TAXONOMY,
			[ Albums::POST_TYPE, Videos::POST_TYPE ],
			[
				'labels'            => [
					'name'          => __( 'Gallery Categories', 'advercio-media-gallery' ),
					'singular_name' => __( 'Gallery Category', 'advercio-media-gallery' ),
					'search_items'  => __( 'Search Categories', 'advercio-media-gallery' ),
					'all_items'     => __( 'All Categories', 'advercio-media-gallery' ),
					'parent_item'   => __( 'Parent Category', 'advercio-media-gallery' ),
					'edit_item'     => __( 'Edit Category', 'advercio-media-gallery' ),
					'update_item'   => __( 'Update Category', 'advercio-media-gallery' ),
					'add_new_item'  => __( 'Add New Category', 'advercio-media-gallery' ),
					'new_item_name' => __( 'New Category Name', 'advercio-media-gallery' ),
					'menu_name'     => __( 'Categories', 'advercio-media-gallery' ),
					'not_found'     => __( 'No categories found.', 'advercio-media-gallery' ),
				],
				'hierarchical'      => true,
				'public'            => true,
				'show_ui'           => true,
				'show_in_menu'      => false,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => [ 'slug' => 'gallery-category' ],
				'capabilities'      => [
					'manage_terms' => 'manage_categories',
					'edit_terms'   => 'manage_categories',
					'delete_terms' => 'manage_categories',
					'assign_terms' => 'edit_posts',
				],
			]
		);

		register_term_meta(
			self::TAXONOMY,
			self::COVER_META,
			[
				'type'              => 'integer',
				'single'            => true,
				'sanitize_callback' => 'absint',
				'show_in_rest'      => true,
				'auth_callback'     => static fn() => current_user_can( 'manage_categories' ),
			]
		);
	}

	/**
	 * Default editorial categories (Hindi) seeded once on first install.
	 *
	 * @return array<string, string> slug => name.
	 */
	public static function default_terms(): array {
		return [
			'karyakram'                   => 'कार्यक्रम',
			'samajik-gatividhiyan'        => 'सामाजिक गतिविधियां',
			'sanskritik-karyakram'        => 'सांस्कृतिक कार्यक्रम',
			'pramukh-vyaktitva'           => 'प्रमुख व्यक्तित्व',
			'sangathanatmak-gatividhiyan' => 'संगठनात्मक गतिविधियां',
			'vishesh-aayojan'             => 'विशेष आयोजन',
			'samachar-chitra'             => 'समाचार चित्र',
		];
	}

	/**
	 * Inserts default terms that do not already exist.
	 */
	public static function seed_default_terms(): void {
		/**
		 * Filters the default categories created on first activation.
		 *
		 * @param array<string, string> $terms slug => name.
		 */
		$terms = (array) apply_filters( 'advercio_media_gallery_default_categories', self::default_terms() );

		foreach ( $terms as $slug => $name ) {
			if ( ! term_exists( (string) $slug, self::TAXONOMY ) ) {
				wp_insert_term( (string) $name, self::TAXONOMY, [ 'slug' => sanitize_title( (string) $slug ) ] );
			}
		}
	}

	/**
	 * Cover image field on the "add term" form.
	 */
	public function add_form_fields(): void {
		wp_nonce_field( 'amg_term_meta', 'amg_term_meta_nonce' );
		?>
		<div class="form-field amg-term-cover">
			<label for="amg-term-cover-id"><?php esc_html_e( 'Cover image', 'advercio-media-gallery' ); ?></label>
			<?php $this->cover_picker( 0 ); ?>
			<p><?php esc_html_e( 'Optional. When empty, the cover of the most recent album in this category is used.', 'advercio-media-gallery' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Cover image field on the "edit term" form.
	 *
	 * @param \WP_Term $term Term being edited.
	 */
	public function edit_form_fields( \WP_Term $term ): void {
		$cover_id = (int) get_term_meta( $term->term_id, self::COVER_META, true );
		?>
		<tr class="form-field amg-term-cover">
			<th scope="row"><label for="amg-term-cover-id"><?php esc_html_e( 'Cover image', 'advercio-media-gallery' ); ?></label></th>
			<td>
				<?php wp_nonce_field( 'amg_term_meta', 'amg_term_meta_nonce' ); ?>
				<?php $this->cover_picker( $cover_id ); ?>
				<p class="description"><?php esc_html_e( 'Optional. When empty, the cover of the most recent album in this category is used.', 'advercio-media-gallery' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Outputs the cover image picker markup (enhanced by admin.js).
	 *
	 * @param int $cover_id Current attachment ID.
	 */
	private function cover_picker( int $cover_id ): void {
		$preview = $cover_id ? wp_get_attachment_image( $cover_id, 'thumbnail' ) : '';
		?>
		<div class="amg-image-picker" data-amg-image-picker>
			<input type="hidden" id="amg-term-cover-id" name="amg_cover_id" value="<?php echo esc_attr( (string) $cover_id ); ?>" data-amg-picker-input />
			<div class="amg-image-picker__preview" data-amg-picker-preview><?php echo wp_kses_post( $preview ); ?></div>
			<?php if ( current_user_can( 'upload_files' ) ) : ?>
				<button type="button" class="button" data-amg-picker-select><?php esc_html_e( 'Select image', 'advercio-media-gallery' ); ?></button>
			<?php endif; ?>
			<button type="button" class="button-link amg-link-danger" data-amg-picker-remove <?php echo $cover_id ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'advercio-media-gallery' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Saves term meta.
	 *
	 * @param int $term_id Term ID.
	 */
	public function save_term_meta( int $term_id ): void {
		if ( ! isset( $_POST['amg_term_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['amg_term_meta_nonce'] ) ), 'amg_term_meta' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_categories' ) ) {
			return;
		}

		$cover_id = isset( $_POST['amg_cover_id'] ) ? absint( $_POST['amg_cover_id'] ) : 0;

		if ( $cover_id && wp_attachment_is_image( $cover_id ) ) {
			update_term_meta( $term_id, self::COVER_META, $cover_id );
		} else {
			delete_term_meta( $term_id, self::COVER_META );
		}
	}

	/**
	 * Adds a cover column to the terms list table.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public function columns( array $columns ): array {
		$new = [];
		foreach ( $columns as $key => $label ) {
			if ( 'name' === $key ) {
				$new['amg_cover'] = '<span class="screen-reader-text">' . esc_html__( 'Cover', 'advercio-media-gallery' ) . '</span>';
			}
			$new[ $key ] = $label;
		}
		return $new;
	}

	/**
	 * Renders the cover column.
	 *
	 * @param string $content Existing content.
	 * @param string $column  Column name.
	 * @param int    $term_id Term ID.
	 * @return string
	 */
	public function column_content( $content, $column, $term_id ) {
		if ( 'amg_cover' !== $column ) {
			return $content;
		}

		$cover = self::get_cover_id( (int) $term_id );

		return $cover ? wp_get_attachment_image( $cover, [ 48, 48 ], false, [ 'class' => 'amg-term-thumb' ] ) : '<span class="amg-term-thumb amg-term-thumb--empty" aria-hidden="true"></span>';
	}

	/**
	 * Resolves a category cover: explicit meta, then newest album cover in the category.
	 *
	 * @param int $term_id Term ID.
	 * @return int Attachment ID or 0.
	 */
	public static function get_cover_id( int $term_id ): int {
		$cover = (int) get_term_meta( $term_id, self::COVER_META, true );
		if ( $cover ) {
			return $cover;
		}

		$albums = get_posts(
			[
				'post_type'              => Albums::POST_TYPE,
				'post_status'            => 'publish',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'tax_query'              => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					[
						'taxonomy' => self::TAXONOMY,
						'field'    => 'term_id',
						'terms'    => $term_id,
					],
				],
			]
		);

		return $albums ? Albums::get_cover_id( (int) $albums[0] ) : 0;
	}
}
