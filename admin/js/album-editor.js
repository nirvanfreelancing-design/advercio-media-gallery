/**
 * Album editor: multi-select from the Media Library, drag-and-drop ordering,
 * cover selection, per-image captions and credits, bulk removal.
 *
 * @package
 */

/* global amgAlbumEditor, amgAdmin */
( function ( $ ) {
	'use strict';

	const i18n = ( window.amgAlbumEditor && amgAlbumEditor.i18n ) || {};
	const adminI18n = ( window.amgAdmin && amgAdmin.i18n ) || {};

	$( function () {
		const $editor = $( '[data-amg-album-editor]' );

		if ( ! $editor.length ) {
			return;
		}

		const $tiles = $editor.find( '[data-amg-tiles]' );
		const $empty = $editor.find( '[data-amg-empty]' );
		const $count = $editor.find( '[data-amg-count]' );
		const $cover = $editor.find( '[data-amg-cover-input]' );
		const $removeSelected = $editor.find( '[data-amg-remove-selected]' );
		const $selectAll = $editor.find( '[data-amg-select-all]' );
		const template = $editor.find( '[data-amg-tile-template]' ).get( 0 );
		let frame = null;

		/**
		 * Rewrites input names so the submitted order matches the visual order.
		 */
		function reindex() {
			$tiles.children( '[data-amg-tile]' ).each( function ( index ) {
				$( this )
					.find( '[data-amg-field]' )
					.each( function () {
						const field = $( this ).attr( 'data-amg-field' );
						$( this ).attr(
							'name',
							'amg_items[' + index + '][' + field + ']'
						);
					} );
			} );
		}

		function updateCover() {
			const coverId = String( $cover.val() || '' );
			$tiles.children( '[data-amg-tile]' ).each( function () {
				const isCover =
					String( $( this ).attr( 'data-id' ) ) === coverId;
				$( this ).toggleClass( 'is-cover', isCover );
				$( this )
					.find( '[data-amg-set-cover]' )
					.attr( 'aria-pressed', isCover ? 'true' : 'false' );
			} );
		}

		function updateState() {
			const total = $tiles.children( '[data-amg-tile]' ).length;
			const selected = $tiles.find(
				'[data-amg-tile-check]:checked'
			).length;

			$empty.prop( 'hidden', total > 0 );
			$tiles.prop( 'hidden', total === 0 );
			$count.text(
				total === 1
					? i18n.countOne
					: ( i18n.count || '%d' ).replace( '%d', String( total ) )
			);
			$removeSelected.prop( 'disabled', selected === 0 );
			$selectAll.prop( 'checked', total > 0 && selected === total );

			// If the cover was removed, fall back to the first image.
			const coverId = String( $cover.val() || '' );
			if (
				coverId &&
				! $tiles.children( '[data-id="' + coverId + '"]' ).length
			) {
				const first = $tiles.children( '[data-amg-tile]' ).first();
				$cover.val( first.length ? first.attr( 'data-id' ) : '' );
			}

			updateCover();
			reindex();
		}

		function existingIds() {
			const ids = {};
			$tiles.children( '[data-amg-tile]' ).each( function () {
				ids[ String( $( this ).attr( 'data-id' ) ) ] = true;
			} );
			return ids;
		}

		/**
		 * Builds a tile from a Media Library attachment model.
		 *
		 * @param {Object} attachment Attachment JSON.
		 * @return {jQuery} Tile element.
		 */
		function buildTile( attachment ) {
			const node = template.content
				? template.content.firstElementChild.cloneNode( true )
				: $( template.innerHTML ).get( 0 );
			const $tile = $( node );
			const sizes = attachment.sizes || {};
			const thumb = (
				sizes.medium ||
				sizes.thumbnail ||
				sizes.full ||
				{}
			).url;

			$tile.attr( 'data-id', attachment.id );
			$tile.find( '[data-amg-field="id"]' ).val( attachment.id );
			$tile.find( 'img' ).attr( 'src', thumb || attachment.url || '' );
			$tile
				.find( '[data-amg-field="caption"]' )
				.attr( 'placeholder', attachment.caption || '' );

			return $tile;
		}

		function openFrame() {
			if ( ! window.wp || ! wp.media ) {
				return;
			}

			if ( frame ) {
				frame.open();
				return;
			}

			frame = wp.media( {
				title: i18n.frameTitle,
				button: { text: i18n.frameButton },
				library: { type: 'image' },
				multiple: 'add',
			} );

			frame.on( 'select', function () {
				const ids = existingIds();
				let skipped = false;

				frame
					.state()
					.get( 'selection' )
					.each( function ( model ) {
						const attachment = model.toJSON();

						if ( attachment.type !== 'image' ) {
							return;
						}

						if ( ids[ String( attachment.id ) ] ) {
							skipped = true;
							return;
						}

						ids[ String( attachment.id ) ] = true;
						$tiles.append( buildTile( attachment ) );
					} );

				if ( ! $cover.val() ) {
					$cover.val(
						$tiles
							.children( '[data-amg-tile]' )
							.first()
							.attr( 'data-id' ) || ''
					);
				}

				// Clear the selection so the next open starts fresh.
				frame.state().get( 'selection' ).reset();
				updateState();

				if ( skipped && window.wp && wp.a11y ) {
					wp.a11y.speak( i18n.duplicates );
				}
			} );

			frame.open();
		}

		$editor.on( 'click', '[data-amg-add-images]', function ( event ) {
			event.preventDefault();
			openFrame();
		} );

		$editor.on( 'click', '[data-amg-remove]', function ( event ) {
			event.preventDefault();
			// eslint-disable-next-line no-alert
			if ( ! window.confirm( adminI18n.confirmRemove1 ) ) {
				return;
			}
			$( this ).closest( '[data-amg-tile]' ).remove();
			updateState();
		} );

		$editor.on( 'click', '[data-amg-set-cover]', function ( event ) {
			event.preventDefault();
			$cover.val(
				$( this ).closest( '[data-amg-tile]' ).attr( 'data-id' )
			);
			updateCover();
		} );

		$editor.on( 'change', '[data-amg-tile-check]', function () {
			$( this )
				.closest( '[data-amg-tile]' )
				.toggleClass( 'is-selected', this.checked );
			updateState();
		} );

		$selectAll.on( 'change', function () {
			const checked = this.checked;
			$tiles.find( '[data-amg-tile-check]' ).each( function () {
				this.checked = checked;
				$( this )
					.closest( '[data-amg-tile]' )
					.toggleClass( 'is-selected', checked );
			} );
			updateState();
		} );

		$removeSelected.on( 'click', function ( event ) {
			event.preventDefault();
			const $selected = $tiles
				.find( '[data-amg-tile-check]:checked' )
				.closest( '[data-amg-tile]' );

			if ( ! $selected.length ) {
				return;
			}

			// eslint-disable-next-line no-alert
			if ( ! window.confirm( adminI18n.confirmRemove ) ) {
				return;
			}

			$selected.remove();
			updateState();
		} );

		$editor.on( 'click', '[data-amg-toggle-details]', function () {
			const pressed = $( this ).attr( 'aria-pressed' ) === 'true';
			$( this ).attr( 'aria-pressed', pressed ? 'false' : 'true' );
			$editor.toggleClass( 'show-details', ! pressed );
		} );

		// Keyboard reordering: Alt + Arrow keys on a focused tile control.
		$editor.on(
			'keydown',
			'[data-amg-tile] button, [data-amg-tile] input[type=checkbox]',
			function ( event ) {
				if (
					! event.altKey ||
					( event.key !== 'ArrowLeft' && event.key !== 'ArrowRight' )
				) {
					return;
				}

				const $tile = $( this ).closest( '[data-amg-tile]' );
				const $target =
					event.key === 'ArrowLeft' ? $tile.prev() : $tile.next();

				if ( ! $target.length ) {
					return;
				}

				event.preventDefault();

				if ( event.key === 'ArrowLeft' ) {
					$tile.insertBefore( $target );
				} else {
					$tile.insertAfter( $target );
				}

				$( this ).trigger( 'focus' );
				updateState();

				if ( window.wp && wp.a11y ) {
					wp.a11y.speak( i18n.moved );
				}
			}
		);

		$tiles.sortable( {
			items: '> [data-amg-tile]',
			handle: '.amg-tile__media',
			cancel: 'button, input, textarea, label',
			placeholder: 'amg-tile amg-tile--placeholder',
			tolerance: 'pointer',
			forcePlaceholderSize: true,
			update: updateState,
		} );

		updateState();
	} );
} )( jQuery );
