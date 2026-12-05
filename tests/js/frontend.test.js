/**
 * Tests for the frontend lightbox, load more and player facade (jsdom).
 */
import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';

function galleryMarkup( { total = 3, loadMore = false } = {} ) {
	let items = '';
	for ( let i = 1; i <= total; i++ ) {
		items += `<li class="amg-item"><figure class="amg-item__figure"><a class="amg-item__link" href="/img-${ i }.jpg" data-amg-lightbox-item data-amg-full="/full-${ i }.jpg" data-amg-caption="Caption ${ i }" data-amg-credit="Credit ${ i }" data-amg-alt="Alt ${ i }"><img src="/thumb-${ i }.jpg" alt="Alt ${ i }"></a></figure></li>`;
	}

	const more = loadMore
		? `<div class="amg-load-more-wrap"><button type="button" class="amg-button amg-load-more" data-amg-load-more data-amg-endpoint="https://example.test/wp-json/advercio-media-gallery/v1/gallery/5/items" data-amg-next="2" data-amg-params='{"per_page":3}'>Load more</button><span class="amg-load-more-status" role="status"></span></div>`
		: '';

	return `<div class="amg amg-gallery" data-amg-gallery data-amg-lightbox="1" data-amg-total="${ loadMore ? 5 : total }"><ul class="amg-gallery__items" data-amg-items>${ items }</ul>${ more }</div>`;
}

function key( name, extra = {} ) {
	document.dispatchEvent(
		new window.KeyboardEvent( 'keydown', {
			key: name,
			bubbles: true,
			cancelable: true,
			...extra,
		} )
	);
}

describe( 'frontend', () => {
	let api;

	beforeAll( async () => {
		window.advercioMediaGallery = {
			restUrl: 'https://example.test/wp-json/advercio-media-gallery/v1/',
			zoom: true,
			counter: true,
			track: false,
			i18n: { counter: '%1$s of %2$s', loadMore: 'Load more' },
		};
		await import( '../../assets/js/frontend.js' );
		api = window.AdvercioMediaGallery;
	} );

	beforeEach( () => {
		if ( api.lightbox.isOpen() ) {
			api.lightbox.close();
		}
		document.documentElement.className = '';
		document.body.innerHTML = '';
	} );

	it( 'collects lightbox items with captions and credits', () => {
		document.body.innerHTML = galleryMarkup();
		const items = api.collectItems(
			document.querySelector( '[data-amg-gallery]' )
		);

		expect( items ).toHaveLength( 3 );
		expect( items[ 1 ] ).toMatchObject( {
			type: 'image',
			src: '/img-2.jpg',
			full: '/full-2.jpg',
			caption: 'Caption 2',
			credit: 'Credit 2',
		} );
	} );

	it( 'opens on click, shows counter and caption, and navigates with the keyboard', () => {
		document.body.innerHTML = galleryMarkup();
		const links = document.querySelectorAll( '[data-amg-lightbox-item]' );

		links[ 1 ].click();

		const dialog = document.querySelector( '.amg-lightbox' );
		expect( dialog.hidden ).toBe( false );
		expect( dialog.getAttribute( 'role' ) ).toBe( 'dialog' );
		expect( dialog.getAttribute( 'aria-modal' ) ).toBe( 'true' );
		expect(
			document.documentElement.classList.contains( 'amg-lightbox-open' )
		).toBe( true );
		expect(
			dialog.querySelector( '.amg-lightbox__img' ).getAttribute( 'src' )
		).toBe( '/img-2.jpg' );
		expect(
			dialog.querySelector( '.amg-lightbox__counter' ).textContent
		).toBe( '2 of 3' );
		expect(
			dialog.querySelector( '.amg-lightbox__caption-text' ).textContent
		).toBe( 'Caption 2' );
		expect(
			dialog.querySelector( '.amg-lightbox__credit' ).textContent
		).toBe( 'Credit 2' );
		expect( document.activeElement ).toBe(
			dialog.querySelector( '.amg-lightbox__close' )
		);

		key( 'ArrowRight' );
		expect(
			dialog.querySelector( '.amg-lightbox__counter' ).textContent
		).toBe( '3 of 3' );

		key( 'ArrowRight' );
		expect(
			dialog.querySelector( '.amg-lightbox__counter' ).textContent
		).toBe( '1 of 3' );

		key( 'ArrowLeft' );
		expect(
			dialog.querySelector( '.amg-lightbox__img' ).getAttribute( 'src' )
		).toBe( '/img-3.jpg' );

		key( 'Escape' );
		expect( dialog.hidden ).toBe( true );
		expect(
			document.documentElement.classList.contains( 'amg-lightbox-open' )
		).toBe( false );
		// Focus returns to the item that was being viewed.
		expect( document.activeElement ).toBe( links[ 2 ] );
	} );

	it( 'zooms into the full-size image and resets on Escape', () => {
		document.body.innerHTML = galleryMarkup();
		document.querySelector( '[data-amg-lightbox-item]' ).click();

		const dialog = document.querySelector( '.amg-lightbox' );
		dialog.querySelector( '[data-action="zoom"]' ).click();

		expect( dialog.classList.contains( 'is-zoomed' ) ).toBe( true );
		expect(
			dialog.querySelector( '.amg-lightbox__img' ).getAttribute( 'src' )
		).toBe( '/full-1.jpg' );
		expect(
			dialog
				.querySelector( '[data-action="zoom"]' )
				.getAttribute( 'aria-pressed' )
		).toBe( 'true' );

		key( 'Escape' );
		expect( dialog.classList.contains( 'is-zoomed' ) ).toBe( false );
		expect( dialog.hidden ).toBe( false );
	} );

	it( 'traps focus inside the dialog', () => {
		document.body.innerHTML = galleryMarkup();
		document.querySelector( '[data-amg-lightbox-item]' ).click();
		const dialog = document.querySelector( '.amg-lightbox' );

		// jsdom has no layout; make every control count as visible.
		dialog.querySelectorAll( 'button' ).forEach( ( button ) => {
			Object.defineProperty( button, 'offsetParent', {
				get: () => dialog,
			} );
		} );

		const buttons = Array.from(
			dialog.querySelectorAll( 'button' )
		).filter( ( b ) => ! b.hidden );
		buttons[ buttons.length - 1 ].focus();
		key( 'Tab' );
		expect( document.activeElement ).toBe( buttons[ 0 ] );

		key( 'Tab', { shiftKey: true } );
		expect( document.activeElement ).toBe( buttons[ buttons.length - 1 ] );
	} );

	it( 'does not open when the gallery lightbox is disabled', () => {
		document.body.innerHTML = galleryMarkup().replace(
			'data-amg-lightbox="1"',
			'data-amg-lightbox="0"'
		);
		const link = document.querySelector( '[data-amg-lightbox-item]' );
		const event = new window.MouseEvent( 'click', {
			bubbles: true,
			cancelable: true,
		} );
		// Stop jsdom from attempting a real navigation after our handler ran.
		const stop = ( e ) => e.preventDefault();
		window.addEventListener( 'click', stop );

		link.dispatchEvent( event );
		window.removeEventListener( 'click', stop );

		const dialog = document.querySelector( '.amg-lightbox' );
		expect( dialog === null || dialog.hidden ).toBe( true );
		expect( api.lightbox.isOpen() ).toBe( false );
	} );

	it( 'loads more items over REST and hides the button on the last page', async () => {
		document.body.innerHTML = galleryMarkup( { loadMore: true } );
		window.fetch = vi.fn( () =>
			Promise.resolve( {
				ok: true,
				json: () =>
					Promise.resolve( {
						html: '<li class="amg-item"><a href="/img-4.jpg" data-amg-lightbox-item>4</a></li><li class="amg-item"><a href="/img-5.jpg" data-amg-lightbox-item>5</a></li>',
						has_more: false,
					} ),
			} )
		);

		const button = document.querySelector( '[data-amg-load-more]' );
		await api.loadMore( button );

		const url = window.fetch.mock.calls[ 0 ][ 0 ];
		expect( url ).toContain( '/gallery/5/items?page=2&params=' );
		expect( decodeURIComponent( url.split( 'params=' )[ 1 ] ) ).toBe(
			'{"per_page":3}'
		);
		expect(
			document.querySelectorAll( '[data-amg-lightbox-item]' )
		).toHaveLength( 5 );
		expect( button.hidden ).toBe( true );
		expect( document.activeElement.getAttribute( 'href' ) ).toBe(
			'/img-4.jpg'
		);
	} );

	it( 'resets the button state when the last page arrives', async () => {
		document.body.innerHTML = galleryMarkup( { loadMore: true } );
		window.fetch = vi.fn( () =>
			Promise.resolve( {
				ok: true,
				json: () => Promise.resolve( { html: '', has_more: false } ),
			} )
		);

		const button = document.querySelector( '[data-amg-load-more]' );
		await api.loadMore( button );

		expect( button.hidden ).toBe( true );
		expect( button.disabled ).toBe( false );
		expect( button.textContent ).toBe( 'Load more' );
	} );

	it( 'does not wrap backwards to the last loaded item while more pages exist', () => {
		document.body.innerHTML = galleryMarkup( { loadMore: true } );
		document.querySelector( '[data-amg-lightbox-item]' ).click();
		const counter = document.querySelector( '.amg-lightbox__counter' );

		expect( counter.textContent ).toBe( '1 of 5' );
		expect( document.querySelector( '.amg-lightbox__prev' ).disabled ).toBe(
			true
		);

		key( 'ArrowLeft' );
		expect( counter.textContent ).toBe( '1 of 5' );
	} );

	it( 'ignores navigation while the next page is loading, then advances', async () => {
		document.body.innerHTML = galleryMarkup( { loadMore: true } );
		let resolveFetch;
		window.fetch = vi.fn(
			() =>
				new Promise( ( resolve ) => {
					resolveFetch = resolve;
				} )
		);

		document.querySelectorAll( '[data-amg-lightbox-item]' )[ 2 ].click();
		const counter = document.querySelector( '.amg-lightbox__counter' );
		expect( counter.textContent ).toBe( '3 of 5' );

		key( 'ArrowRight' ); // Starts loading page 2.
		key( 'ArrowRight' ); // Must be ignored, not wrap to item 1.
		key( 'ArrowLeft' );
		expect( counter.textContent ).toBe( '3 of 5' );
		expect( window.fetch ).toHaveBeenCalledTimes( 1 );

		resolveFetch( {
			ok: true,
			json: () =>
				Promise.resolve( {
					html: '<li class="amg-item"><a href="/img-4.jpg" data-amg-lightbox-item data-amg-caption="Caption 4">4</a></li><li class="amg-item"><a href="/img-5.jpg" data-amg-lightbox-item>5</a></li>',
					has_more: false,
				} ),
		} );
		await vi.waitFor( () =>
			expect( counter.textContent ).toBe( '4 of 5' )
		);

		key( 'ArrowRight' );
		expect( counter.textContent ).toBe( '5 of 5' );
		key( 'ArrowRight' );
		expect( counter.textContent ).toBe( '1 of 5' ); // Wraps once everything is loaded.
	} );

	it( 'restores the button and reports an error when loading fails', async () => {
		document.body.innerHTML = galleryMarkup( { loadMore: true } );
		window.fetch = vi.fn( () =>
			Promise.resolve( { ok: false, status: 500 } )
		);

		const button = document.querySelector( '[data-amg-load-more]' );
		await api.loadMore( button );

		expect( button.disabled ).toBe( false );
		expect( button.hidden ).toBe( false );
		expect(
			document.querySelector( '.amg-load-more-status' ).textContent
		).not.toBe( '' );
	} );

	it( 'replaces the YouTube facade with an iframe only after a click', () => {
		document.body.innerHTML =
			'<div class="amg-player" data-amg-player data-amg-embed="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1" data-amg-title="Demo"><button type="button" class="amg-player__facade">Play</button></div>';

		expect( document.querySelector( 'iframe' ) ).toBeNull();

		document.querySelector( '.amg-player__facade' ).click();

		const frame = document.querySelector( 'iframe' );
		expect( frame ).not.toBeNull();
		expect( frame.getAttribute( 'src' ) ).toContain(
			'youtube-nocookie.com/embed/dQw4w9WgXcQ'
		);
		expect( frame.getAttribute( 'title' ) ).toBe( 'Demo' );
		expect( frame.hasAttribute( 'allowfullscreen' ) ).toBe( true );
	} );

	it( 'opens video cards in the lightbox with an embedded player', () => {
		const data = JSON.stringify( {
			type: 'youtube',
			src: 'https://www.youtube-nocookie.com/embed/abcDEF12345',
			title: 'Clip',
			short: '1',
		} );
		document.body.innerHTML = `<div class="amg" data-amg-video-gallery data-amg-lightbox="1"><ul data-amg-items><li><button type="button" class="amg-card__media" data-amg-video='${ data }'>Play</button></li></ul></div>`;

		document.querySelector( '[data-amg-video]' ).click();

		const dialog = document.querySelector( '.amg-lightbox' );
		expect( dialog.classList.contains( 'is-video' ) ).toBe( true );
		expect( dialog.classList.contains( 'is-portrait' ) ).toBe( true );
		expect( dialog.querySelector( 'iframe' ).getAttribute( 'src' ) ).toBe(
			'https://www.youtube-nocookie.com/embed/abcDEF12345'
		);

		dialog.querySelector( '[data-action="close"]' ).click();
		expect( dialog.querySelector( 'iframe' ) ).toBeNull();
	} );

	it( 'formats the counter', () => {
		expect( api.formatCounter( 3, 10 ) ).toBe( '3 of 10' );
	} );
} );
