<?php
/**
 * REST API endpoints for progressive loading and view tracking.
 *
 * @package Advercio\MediaGallery
 */

namespace Advercio\MediaGallery;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Public, read-only fragment endpoints (published content only) plus a throttled view counter.
 * Album and video data for editors is served by the core wp/v2 endpoints (show_in_rest).
 */
final class Rest_Api {

	public const NAMESPACE = 'advercio-media-gallery/v1';

	/**
	 * Max length of the JSON "params" argument.
	 */
	private const MAX_PARAMS_LENGTH = 4000;

	/**
	 * Constructor.
	 *
	 * @param Settings         $settings Settings.
	 * @param Gallery_Renderer $renderer Renderer.
	 */
	public function __construct( private Settings $settings, private Gallery_Renderer $renderer ) {}

	/**
	 * Hooks.
	 */
	public function register_hooks(): void {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	/**
	 * Shared route args.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function fragment_args(): array {
		return [
			'page'   => [
				'type'              => 'integer',
				'default'           => 1,
				'minimum'           => 1,
				'maximum'           => 10000,
				'sanitize_callback' => 'absint',
			],
			'params' => [
				'type'              => 'string',
				'default'           => '{}',
				'validate_callback' => static fn( $value ) => is_string( $value ) && strlen( $value ) <= self::MAX_PARAMS_LENGTH,
			],
		];
	}

	/**
	 * Registers routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/gallery/(?P<id>\d+)/items',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ $this, 'gallery_items' ],
				'permission_callback' => '__return_true',
				'args'                => $this->fragment_args() + [
					'id' => [
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					],
				],
			]
		);

		register_rest_route(
			self::NAMESPACE,
			'/albums',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ $this, 'albums' ],
				'permission_callback' => '__return_true',
				'args'                => $this->fragment_args(),
			]
		);

		register_rest_route(
			self::NAMESPACE,
			'/videos',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ $this, 'videos' ],
				'permission_callback' => '__return_true',
				'args'                => $this->fragment_args(),
			]
		);

		register_rest_route(
			self::NAMESPACE,
			'/(?P<type>albums|videos)/(?P<id>\d+)/view',
			[
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'track_view' ],
				'permission_callback' => '__return_true',
				'args'                => [
					'id'   => [
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					],
					'type' => [
						'type' => 'string',
						'enum' => [ 'albums', 'videos' ],
					],
				],
			]
		);
	}

	/**
	 * Decodes the "params" JSON into an array of scalars / scalar lists only.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>
	 */
	private function params( WP_REST_Request $request ): array {
		$decoded = json_decode( (string) $request->get_param( 'params' ), true );

		if ( ! is_array( $decoded ) ) {
			return [];
		}

		$allowed = array_flip( $this->renderer->public_param_keys() );
		$clean   = [];

		foreach ( array_intersect_key( $decoded, $allowed ) as $key => $value ) {
			if ( is_bool( $value ) || is_int( $value ) ) {
				$clean[ $key ] = $value;
			} elseif ( is_string( $value ) ) {
				$clean[ $key ] = sanitize_text_field( $value );
			} elseif ( is_array( $value ) ) {
				$clean[ $key ] = array_slice( array_map( static fn( $v ) => sanitize_text_field( (string) $v ), array_filter( $value, 'is_scalar' ) ), 0, 50 );
			}
		}

		return $clean;
	}

	/**
	 * Fragment response.
	 *
	 * @param array<string, mixed> $chunk Chunk.
	 * @return WP_REST_Response
	 */
	private function fragment_response( array $chunk ): WP_REST_Response {
		$response = new WP_REST_Response(
			[
				'html'     => (string) $chunk['html'],
				'page'     => (int) $chunk['page'],
				'pages'    => (int) $chunk['pages'],
				'total'    => (int) $chunk['total'],
				'has_more' => (bool) $chunk['has_more'],
			]
		);

		$response->header( 'Cache-Control', 'public, max-age=300' );

		return $response;
	}

	/**
	 * GET gallery items page.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function gallery_items( WP_REST_Request $request ) {
		$album_id = (int) $request->get_param( 'id' );
		$post     = get_post( $album_id );

		if ( ! $post || Albums::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return new WP_Error( 'amg_not_found', __( 'Album not found.', 'advercio-media-gallery' ), [ 'status' => 404 ] );
		}

		$d = $this->renderer->display_args( $this->params( $request ) );
		if ( 'none' === $d['pagination'] ) {
			$d['pagination'] = 'load_more';
		}

		return $this->fragment_response( $this->renderer->gallery_items_html( $album_id, $d, (int) $request->get_param( 'page' ) ) );
	}

	/**
	 * GET album cards page.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function albums( WP_REST_Request $request ): WP_REST_Response {
		$params = $this->params( $request );
		$d      = $this->renderer->display_args( $params );

		return $this->fragment_response( $this->renderer->album_cards_html( $params + [ 'page' => (int) $request->get_param( 'page' ) ], $d ) );
	}

	/**
	 * GET video cards page.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function videos( WP_REST_Request $request ): WP_REST_Response {
		$params = $this->params( $request );
		$d      = $this->renderer->display_args( $params );

		return $this->fragment_response( $this->renderer->video_cards_html( $params + [ 'page' => (int) $request->get_param( 'page' ) ], $d ) );
	}

	/**
	 * POST view counter. Anonymous: one view per visitor hash per item per hour; no personal data stored.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function track_view( WP_REST_Request $request ) {
		if ( ! $this->settings->get( 'view_tracking' ) ) {
			return new WP_Error( 'amg_tracking_disabled', __( 'View tracking is disabled.', 'advercio-media-gallery' ), [ 'status' => 403 ] );
		}

		$id        = (int) $request->get_param( 'id' );
		$post_type = 'albums' === $request->get_param( 'type' ) ? Albums::POST_TYPE : Videos::POST_TYPE;
		$post      = get_post( $id );

		if ( ! $post || $post_type !== $post->post_type || 'publish' !== $post->post_status ) {
			return new WP_Error( 'amg_not_found', __( 'Item not found.', 'advercio-media-gallery' ), [ 'status' => 404 ] );
		}

		$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$agent    = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$throttle = 'amg_v_' . substr( hash_hmac( 'sha256', $ip . '|' . $agent . '|' . $id, wp_salt( 'nonce' ) ), 0, 32 );
		$meta_key = Albums::POST_TYPE === $post_type ? Albums::META_VIEWS : Videos::META_VIEWS;
		$views    = (int) get_post_meta( $id, $meta_key, true );

		if ( get_transient( $throttle ) ) {
			return new WP_REST_Response(
				[
					'counted' => false,
					'views'   => $views,
				]
			);
		}

		set_transient( $throttle, 1, HOUR_IN_SECONDS );
		update_post_meta( $id, $meta_key, ++$views );

		return new WP_REST_Response(
			[
				'counted' => true,
				'views'   => $views,
			]
		);
	}
}
