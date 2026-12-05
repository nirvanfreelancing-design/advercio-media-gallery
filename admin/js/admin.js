/**
 * Shared admin behaviour: image pickers, confirmation dialogs, media library selection.
 *
 * @package
 */

/* global amgAdmin */
( function ( $ ) {
	'use strict';

	const i18n = ( window.amgAdmin && amgAdmin.i18n ) || {};

	/**
	 * Single image picker (category cover).
	 */
	function initImagePickers() {
		$( '[data-amg-image-picker]' ).each( function () {
			const $picker = $( this );
			const $input = $picker.find( '[data-amg-picker-input]' );
			const $preview = $picker.find( '[data-amg-picker-preview]' );
			const $remove = $picker.find( '[data-amg-picker-remove]' );
			let frame = null;

			$picker.on(
				'click',
				'[data-amg-picker-select]',
				function ( event ) {
					event.preventDefault();

					if ( ! window.wp || ! wp.media ) {
						return;
					}

					if ( ! frame ) {
						frame = wp.media( {
							title: i18n.selectImage,
							button: { text: i18n.useImage },
							library: { type: 'image' },
							multiple: false,
						} );

						frame.on( 'select', function () {
							const attachment = frame
								.state()
								.get( 'selection' )
								.first()
								.toJSON();
							const sizes = attachment.sizes || {};
							const thumb = (
								sizes.thumbnail ||
								sizes.full ||
								{}
							).url;

							$input.val( attachment.id ).trigger( 'change' );
							$preview.empty();

							if ( thumb ) {
								$( '<img>', { src: thumb, alt: '' } ).appendTo(
									$preview
								);
							}

							$remove.prop( 'hidden', false );
						} );
					}

					frame.open();
				}
			);

			$remove.on( 'click', function ( event ) {
				event.preventDefault();
				$input.val( '' ).trigger( 'change' );
				$preview.empty();
				$remove.prop( 'hidden', true );
			} );
		} );

		// Reset the "add term" form picker after the AJAX term creation.
		$( document ).ajaxComplete( function ( event, xhr, settings ) {
			if (
				settings &&
				typeof settings.data === 'string' &&
				settings.data.indexOf( 'action=add-tag' ) !== -1
			) {
				$( '#addtag [data-amg-picker-input]' ).val( '' );
				$( '#addtag [data-amg-picker-preview]' ).empty();
				$( '#addtag [data-amg-picker-remove]' ).prop( 'hidden', true );
			}
		} );
	}

	/**
	 * Confirmation for destructive bulk actions on plugin list tables.
	 */
	function initBulkConfirm() {
		$( '#posts-filter' ).on( 'submit', function ( event ) {
			const $form = $( this );
			const top = $form.find( 'select[name="action"]' ).val();
			const bottom = $form.find( 'select[name="action2"]' ).val();
			const action = top && top !== '-1' ? top : bottom;
			const checked = $form.find( 'input[name="post[]"]:checked' ).length;

			if ( ! checked ) {
				return;
			}

			let message = '';

			if ( action === 'trash' ) {
				message = i18n.confirmTrash;
			} else if ( action === 'delete' ) {
				message = i18n.confirmDelete;
			}

			// eslint-disable-next-line no-alert
			if ( message && ! window.confirm( message ) ) {
				event.preventDefault();
			}
		} );
	}

	/**
	 * Gallery media library: select all + submit state.
	 */
	function initMediaLibrary() {
		const $form = $( '[data-amg-media-form]' );

		if ( ! $form.length ) {
			return;
		}

		const $checks = $form.find( '[data-amg-media-check]' );
		const $submit = $form.find( '[data-amg-media-submit]' );
		const $count = $form.find( '[data-amg-media-count]' );

		function update() {
			const n = $checks.filter( ':checked' ).length;
			$submit.prop( 'disabled', n === 0 );
			$count.text( n ? String( n ) : '' );
		}

		$form.on( 'change', '[data-amg-media-all]', function () {
			$checks.prop( 'checked', this.checked );
			update();
		} );

		$form.on( 'change', '[data-amg-media-check]', update );
		update();
	}

	/**
	 * Select the full shortcode on focus in the documentation screen.
	 */
	function initCopyFields() {
		$( document ).on( 'focus click', '.amg-copy', function () {
			this.select();
		} );
	}

	$( function () {
		initImagePickers();
		initBulkConfirm();
		initMediaLibrary();
		initCopyFields();
	} );
} )( jQuery );
