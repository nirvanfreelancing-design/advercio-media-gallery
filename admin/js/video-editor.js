/**
 * Video editor: source switching, YouTube URL validation and preview, Media Library video selection.
 *
 * @package
 */

/* global amgVideoEditor */
( function ( $ ) {
	'use strict';

	const i18n = ( window.amgVideoEditor && amgVideoEditor.i18n ) || {};
	const VIDEO_EXT = /\.(mp4|m4v|webm|ogv|ogg|mov)$/i;

	/**
	 * Extracts a YouTube ID (mirrors Utils::parse_youtube_id in PHP).
	 *
	 * @param {string} value URL or ID.
	 * @return {string} ID or empty string.
	 */
	function parseYouTubeId( value ) {
		const raw = String( value || '' ).trim();

		if ( /^[A-Za-z0-9_-]{11}$/.test( raw ) ) {
			return raw;
		}

		let url;
		try {
			url = new URL( raw );
		} catch {
			return '';
		}

		if ( url.protocol !== 'https:' && url.protocol !== 'http:' ) {
			return '';
		}

		const host = url.hostname
			.replace( /^(www\.|m\.|music\.)/, '' )
			.toLowerCase();
		let id = '';

		if ( host === 'youtu.be' ) {
			id = url.pathname.replace( /^\//, '' ).split( '/' )[ 0 ];
		} else if (
			host === 'youtube.com' ||
			host === 'youtube-nocookie.com'
		) {
			const match = url.pathname.match(
				/^\/(?:embed|shorts|live|v|e)\/([^/?]+)/
			);
			if ( match ) {
				id = match[ 1 ];
			} else if ( url.pathname.replace( /\/$/, '' ) === '/watch' ) {
				id = url.searchParams.get( 'v' ) || '';
			}
		}

		return /^[A-Za-z0-9_-]{11}$/.test( id ) ? id : '';
	}

	$( function () {
		const $editor = $( '[data-amg-video-editor]' );

		if ( ! $editor.length ) {
			return;
		}

		const $url = $editor.find( '#amg-video-url' );
		const $feedback = $editor.find( '[data-amg-url-feedback]' );
		const $preview = $editor.find( '[data-amg-preview]' );
		const $videoId = $editor.find( '[data-amg-video-id]' );
		const $videoFile = $editor.find( '[data-amg-video-file]' );
		const $videoName = $editor.find( '[data-amg-video-name]' );
		const $clear = $editor.find( '[data-amg-clear-video]' );
		const $duration = $( '#amg-duration' );
		let frame = null;

		function source() {
			return (
				$editor
					.find( 'input[name="amg_video_source"]:checked' )
					.val() || 'youtube'
			);
		}

		function validate() {
			const value = String( $url.val() || '' ).trim();
			const current = source();

			$feedback.removeClass( 'is-ok is-error' ).text( '' );
			$preview.prop( 'hidden', true ).empty();

			if ( ! value || current === 'attachment' ) {
				return;
			}

			if ( current === 'youtube' ) {
				const id = parseYouTubeId( value );

				if ( ! id ) {
					$feedback.addClass( 'is-error' ).text( i18n.invalid );
					return;
				}

				const isShort = /youtube\.com\/shorts\//i.test( value );
				$feedback
					.addClass( 'is-ok' )
					.text(
						( isShort ? i18n.shorts : i18n.detected ) + ' ' + id
					);

				$( '<img>', {
					src:
						'https://i.ytimg.com/vi/' +
						encodeURIComponent( id ) +
						'/hqdefault.jpg',
					alt: '',
					loading: 'lazy',
				} ).appendTo( $preview );
				$preview.prop( 'hidden', false );
				return;
			}

			let valid = false;
			try {
				const parsed = new URL( value );
				valid =
					( parsed.protocol === 'https:' ||
						parsed.protocol === 'http:' ) &&
					VIDEO_EXT.test( parsed.pathname );
			} catch {
				valid = false;
			}

			$feedback
				.addClass( valid ? 'is-ok' : 'is-error' )
				.text( valid ? i18n.okUrl : i18n.badUrl );
		}

		function switchPanels() {
			const current = source();

			$editor.find( '[data-amg-panel]' ).each( function () {
				const panels = String(
					$( this ).attr( 'data-amg-panel' )
				).split( ' ' );
				$( this ).prop( 'hidden', panels.indexOf( current ) === -1 );
			} );

			const isYouTube = current === 'youtube';
			$editor
				.find( '[data-amg-url-label-youtube], [data-amg-help-youtube]' )
				.prop( 'hidden', ! isYouTube );
			$editor
				.find( '[data-amg-url-label-url], [data-amg-help-url]' )
				.prop( 'hidden', isYouTube );
			$url.attr(
				'placeholder',
				isYouTube
					? 'https://www.youtube.com/watch?v=…'
					: 'https://example.com/video.mp4'
			);

			validate();
		}

		$editor.on( 'change', 'input[name="amg_video_source"]', switchPanels );
		$url.on( 'input change', validate );

		$editor.on( 'click', '[data-amg-select-video]', function ( event ) {
			event.preventDefault();

			if ( ! window.wp || ! wp.media ) {
				return;
			}

			if ( ! frame ) {
				frame = wp.media( {
					title: i18n.frameTitle,
					button: { text: i18n.frameButton },
					library: { type: 'video' },
					multiple: false,
				} );

				frame.on( 'select', function () {
					const attachment = frame
						.state()
						.get( 'selection' )
						.first()
						.toJSON();

					if ( attachment.type !== 'video' ) {
						return;
					}

					$videoId.val( attachment.id );
					$videoName.text(
						attachment.title || attachment.filename || ''
					);
					$videoFile.prop( 'hidden', false );
					$clear.prop( 'hidden', false );

					if ( ! $duration.val() && attachment.fileLength ) {
						$duration.val( attachment.fileLength );
					}
				} );
			}

			frame.open();
		} );

		$clear.on( 'click', function ( event ) {
			event.preventDefault();
			$videoId.val( '' );
			$videoName.text( '' );
			$videoFile.prop( 'hidden', true );
			$clear.prop( 'hidden', true );
		} );

		switchPanels();
	} );
} )( jQuery );
