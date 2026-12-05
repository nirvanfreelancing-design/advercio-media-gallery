/**
 * Advercio Media Gallery — frontend behaviour.
 *
 * Fullscreen lightbox (images and videos) with keyboard, touch swipe, zoom and focus management;
 * load-more pagination; carousel controls; click-to-load YouTube player; anonymous view tracking.
 * No dependencies.
 *
 * @package
 */

/**
 * UMD-style wrapper: browser global plus CommonJS export for unit tests.
 *
 * @param {Object}                   root    Global object.
 * @param {(root: Object) => Object} factory Module factory.
 */
( function ( root, factory ) {
	const api = factory( root );

	if ( typeof module === 'object' && module.exports ) {
		module.exports = api;
	}

	root.AdvercioMediaGallery = api;
} )( typeof window !== 'undefined' ? window : this, function ( window ) {
	'use strict';

	const document = window.document;
	const config = window.advercioMediaGallery || {};
	const i18n = Object.assign(
		{
			close: 'Close viewer',
			prev: 'Previous image',
			next: 'Next image',
			zoomIn: 'Zoom in',
			zoomOut: 'Zoom out',
			dialog: 'Image viewer',
			video: 'Video player',
			counter: '%1$s of %2$s',
			loading: 'Loading…',
			loaded: 'More items loaded.',
			error: 'Could not load more items. Please try again.',
			loadMore: 'Load more',
		},
		config.i18n || {}
	);
	const SWIPE_THRESHOLD = 50;
	const FOCUSABLE =
		'a[href], button:not([disabled]), iframe, video, [tabindex]:not([tabindex="-1"])';

	/**
	 * Whether the user prefers reduced motion.
	 *
	 * @return {boolean} Preference.
	 */
	function reducedMotion() {
		return !! (
			window.matchMedia &&
			window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches
		);
	}

	/**
	 * Formats "%1$s of %2$s".
	 *
	 * @param {number} current Current (1-based).
	 * @param {number} total   Total.
	 * @return {string} Text.
	 */
	function formatCounter( current, total ) {
		return i18n.counter
			.replace( '%1$s', String( current ) )
			.replace( '%2$s', String( total ) );
	}

	/**
	 * Creates an element with attributes.
	 *
	 * @param {string} tag   Tag name.
	 * @param {Object} attrs Attributes.
	 * @param {string} html  Inner HTML (trusted static markup only).
	 * @return {HTMLElement} Element.
	 */
	function el( tag, attrs, html ) {
		const node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			node.setAttribute( key, attrs[ key ] );
		} );
		if ( html ) {
			node.innerHTML = html;
		}
		return node;
	}

	const ICONS = {
		close: '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>',
		prev: '<svg viewBox="0 0 24 24" width="32" height="32" aria-hidden="true" focusable="false"><path fill="currentColor" d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>',
		next: '<svg viewBox="0 0 24 24" width="32" height="32" aria-hidden="true" focusable="false"><path fill="currentColor" d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>',
		zoom: '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="currentColor" d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14zm.5-7H9v2H7v1h2v2h1v-2h2V9h-2z"/></svg>',
	};

	/**
	 * Reads lightbox items from a gallery container.
	 *
	 * @param {Element} container Gallery element.
	 * @return {Array<Object>} Items.
	 */
	function collectItems( container ) {
		const nodes = container.querySelectorAll(
			'[data-amg-lightbox-item], [data-amg-video]'
		);

		return Array.prototype.map.call( nodes, function ( node ) {
			if ( node.hasAttribute( 'data-amg-video' ) ) {
				let data = {};
				try {
					data =
						JSON.parse( node.getAttribute( 'data-amg-video' ) ) ||
						{};
				} catch {
					data = {};
				}
				return {
					node,
					type: data.type === 'youtube' ? 'youtube' : 'video',
					src: data.src || '',
					mime: data.mime || '',
					poster: data.poster || '',
					title: data.title || '',
					short: data.short === '1',
					caption: data.title || '',
					credit: '',
				};
			}

			return {
				node,
				type: 'image',
				src: node.getAttribute( 'href' ) || '',
				full: node.getAttribute( 'data-amg-full' ) || '',
				width:
					parseInt( node.getAttribute( 'data-amg-width' ), 10 ) || 0,
				height:
					parseInt( node.getAttribute( 'data-amg-height' ), 10 ) || 0,
				caption: node.getAttribute( 'data-amg-caption' ) || '',
				credit: node.getAttribute( 'data-amg-credit' ) || '',
				alt: node.getAttribute( 'data-amg-alt' ) || '',
			};
		} );
	}

	/**
	 * Fullscreen lightbox (singleton).
	 *
	 * @class
	 */
	function Lightbox() {
		this.items = [];
		this.index = 0;
		this.container = null;
		this.opener = null;
		this.zoomed = false;
		this.loading = false;
		this.pan = { x: 0, y: 0 };
		this.pointer = null;
		this.root = null;
		this.onKeydown = this.handleKeydown.bind( this );
	}

	Lightbox.prototype.build = function () {
		// Rebuild if a page builder or script replaced the document body.
		if ( this.root && document.body.contains( this.root ) ) {
			return;
		}

		const root = el( 'div', {
			class: 'amg-lightbox',
			role: 'dialog',
			'aria-modal': 'true',
			'aria-label': i18n.dialog,
			hidden: '',
		} );

		root.innerHTML =
			'<div class="amg-lightbox__toolbar">' +
			'<span class="amg-lightbox__counter" aria-live="polite"></span>' +
			'<span class="amg-lightbox__spacer"></span>' +
			'<button type="button" class="amg-lightbox__btn amg-lightbox__zoom" data-action="zoom">' +
			ICONS.zoom +
			'<span class="amg-sr"></span></button>' +
			'<button type="button" class="amg-lightbox__btn amg-lightbox__close" data-action="close">' +
			ICONS.close +
			'<span class="amg-sr"></span></button>' +
			'</div>' +
			'<button type="button" class="amg-lightbox__nav amg-lightbox__prev" data-action="prev">' +
			ICONS.prev +
			'<span class="amg-sr"></span></button>' +
			'<div class="amg-lightbox__stage"></div>' +
			'<button type="button" class="amg-lightbox__nav amg-lightbox__next" data-action="next">' +
			ICONS.next +
			'<span class="amg-sr"></span></button>' +
			'<div class="amg-lightbox__caption"><p class="amg-lightbox__caption-text"></p><p class="amg-lightbox__credit"></p></div>';

		root.querySelector( '.amg-lightbox__close .amg-sr' ).textContent =
			i18n.close;
		root.querySelector( '.amg-lightbox__prev .amg-sr' ).textContent =
			i18n.prev;
		root.querySelector( '.amg-lightbox__next .amg-sr' ).textContent =
			i18n.next;
		root.querySelector( '.amg-lightbox__zoom .amg-sr' ).textContent =
			i18n.zoomIn;

		this.root = root;
		this.stage = root.querySelector( '.amg-lightbox__stage' );
		this.counter = root.querySelector( '.amg-lightbox__counter' );
		this.captionText = root.querySelector( '.amg-lightbox__caption-text' );
		this.creditText = root.querySelector( '.amg-lightbox__credit' );
		this.zoomButton = root.querySelector( '.amg-lightbox__zoom' );
		this.prevButton = root.querySelector( '.amg-lightbox__prev' );
		this.nextButton = root.querySelector( '.amg-lightbox__next' );

		const self = this;

		root.addEventListener( 'click', function ( event ) {
			const button = event.target.closest( '[data-action]' );

			if ( button ) {
				const action = button.getAttribute( 'data-action' );
				if ( action === 'close' ) {
					self.close();
				} else if ( action === 'prev' ) {
					self.prev();
				} else if ( action === 'next' ) {
					self.next();
				} else if ( action === 'zoom' ) {
					self.toggleZoom();
				}
				return;
			}

			// Click on the backdrop (outside media and caption) closes.
			if ( event.target === root || event.target === self.stage ) {
				self.close();
			}
		} );

		this.stage.addEventListener( 'dblclick', function ( event ) {
			if ( event.target.tagName === 'IMG' ) {
				self.toggleZoom();
			}
		} );

		this.stage.addEventListener(
			'pointerdown',
			this.pointerDown.bind( this )
		);
		this.stage.addEventListener(
			'pointermove',
			this.pointerMove.bind( this )
		);
		this.stage.addEventListener( 'pointerup', this.pointerUp.bind( this ) );
		this.stage.addEventListener(
			'pointercancel',
			this.pointerUp.bind( this )
		);

		document.body.appendChild( root );
	};

	/**
	 * Opens the viewer.
	 *
	 * @param {Element} container Gallery container.
	 * @param {Element} trigger   Clicked item.
	 */
	Lightbox.prototype.open = function ( container, trigger ) {
		this.build();
		this.container = container;
		this.items = collectItems( container );
		this.index = Math.max(
			0,
			this.items.findIndex( function ( item ) {
				return item.node === trigger;
			} )
		);
		this.opener = trigger;

		this.root.hidden = false;
		document.documentElement.classList.add( 'amg-lightbox-open' );
		document.addEventListener( 'keydown', this.onKeydown, true );

		this.show( this.index );
		this.root.querySelector( '.amg-lightbox__close' ).focus();
	};

	Lightbox.prototype.isOpen = function () {
		return !! this.root && ! this.root.hidden;
	};

	Lightbox.prototype.close = function () {
		if ( ! this.isOpen() ) {
			return;
		}

		this.stage.innerHTML = '';
		this.root.hidden = true;
		document.documentElement.classList.remove( 'amg-lightbox-open' );
		document.removeEventListener( 'keydown', this.onKeydown, true );

		const target =
			this.items[ this.index ] &&
			document.contains( this.items[ this.index ].node )
				? this.items[ this.index ].node
				: this.opener;

		if ( target && typeof target.focus === 'function' ) {
			target.focus();
		}
	};

	/**
	 * Renders an item.
	 *
	 * @param {number} index Index.
	 */
	Lightbox.prototype.show = function ( index ) {
		const total = this.items.length;

		if ( ! total ) {
			return;
		}

		this.index = ( index + total ) % total;
		this.resetZoom();

		const item = this.items[ this.index ];
		const isImage = item.type === 'image';

		this.stage.innerHTML = '';
		this.root.setAttribute(
			'aria-label',
			isImage ? i18n.dialog : i18n.video
		);
		this.root.classList.toggle( 'is-video', ! isImage );
		this.root.classList.toggle( 'is-portrait', !! item.short );

		if ( isImage ) {
			const img = el( 'img', {
				class: 'amg-lightbox__img',
				src: item.src,
				alt: item.alt || item.caption || '',
				decoding: 'async',
				draggable: 'false',
			} );
			this.stage.appendChild( img );
			this.preload( this.index + 1 );
			this.preload( this.index - 1 );
		} else if ( item.type === 'youtube' ) {
			const frame = el( 'iframe', {
				class: 'amg-lightbox__frame',
				src: item.src,
				title: item.title || i18n.video,
				allow: 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share',
				referrerpolicy: 'strict-origin-when-cross-origin',
				allowfullscreen: '',
			} );
			this.stage.appendChild( frame );
		} else {
			const video = el( 'video', {
				class: 'amg-lightbox__video',
				controls: '',
				autoplay: '',
				playsinline: '',
				preload: 'metadata',
			} );
			if ( item.poster ) {
				video.setAttribute( 'poster', item.poster );
			}
			const source = el( 'source', { src: item.src } );
			if ( item.mime ) {
				source.setAttribute( 'type', item.mime );
			}
			video.appendChild( source );
			this.stage.appendChild( video );
		}

		const showCounter = config.counter !== false && total > 1;
		this.counter.textContent = showCounter
			? formatCounter( this.index + 1, this.totalLabel() )
			: '';
		this.captionText.textContent = item.caption || '';
		this.creditText.textContent = item.credit || '';
		this.root.classList.toggle(
			'has-caption',
			!! ( item.caption || item.credit )
		);
		this.zoomButton.hidden = ! isImage || config.zoom === false;
		this.prevButton.hidden = total < 2;
		this.prevButton.disabled = this.index === 0 && this.canLoadMore();
		this.nextButton.hidden = total < 2 && ! this.canLoadMore();
	};

	/**
	 * Total for the counter: the gallery's full size when known.
	 *
	 * @return {number} Total.
	 */
	Lightbox.prototype.totalLabel = function () {
		const declared = this.container
			? parseInt( this.container.getAttribute( 'data-amg-total' ), 10 )
			: 0;
		return declared > this.items.length ? declared : this.items.length;
	};

	Lightbox.prototype.preload = function ( index ) {
		const total = this.items.length;
		const item = this.items[ ( index + total ) % total ];
		if ( item && item.type === 'image' && item.src ) {
			const img = new window.Image();
			img.src = item.src;
		}
	};

	Lightbox.prototype.canLoadMore = function () {
		const button = this.container
			? this.container.querySelector(
					'[data-amg-load-more]:not([hidden])'
				)
			: null;
		return !! button;
	};

	Lightbox.prototype.next = function () {
		const self = this;

		// Ignore presses while the next page is loading, otherwise the index would wrap to the start.
		if ( this.loading ) {
			return;
		}

		if ( this.index === this.items.length - 1 && this.canLoadMore() ) {
			const button = this.container.querySelector(
				'[data-amg-load-more]'
			);
			const container = this.container;
			this.loading = true;
			loadMore( button, { focus: false } )
				.then( function () {
					if ( ! self.isOpen() || self.container !== container ) {
						return;
					}
					const current = self.index;
					self.items = collectItems( self.container );
					self.show( current + 1 );
				} )
				.finally( function () {
					self.loading = false;
				} );
			return;
		}

		this.show( this.index + 1 );
	};

	Lightbox.prototype.prev = function () {
		// Don't wrap backwards to the last *loaded* item while more pages exist:
		// the counter would claim e.g. "4 of 10".
		if ( this.loading || ( this.index === 0 && this.canLoadMore() ) ) {
			return;
		}

		this.show( this.index - 1 );
	};

	Lightbox.prototype.toggleZoom = function () {
		const item = this.items[ this.index ];
		const img = this.stage.querySelector( 'img' );

		if (
			! img ||
			! item ||
			item.type !== 'image' ||
			config.zoom === false
		) {
			return;
		}

		this.zoomed = ! this.zoomed;
		this.pan = { x: 0, y: 0 };

		if (
			this.zoomed &&
			item.full &&
			img.getAttribute( 'src' ) !== item.full
		) {
			img.setAttribute( 'src', item.full );
		}

		this.applyTransform();
		this.root.classList.toggle( 'is-zoomed', this.zoomed );
		this.zoomButton.querySelector( '.amg-sr' ).textContent = this.zoomed
			? i18n.zoomOut
			: i18n.zoomIn;
		this.zoomButton.setAttribute(
			'aria-pressed',
			this.zoomed ? 'true' : 'false'
		);
	};

	Lightbox.prototype.resetZoom = function () {
		this.zoomed = false;
		this.pan = { x: 0, y: 0 };
		if ( this.root ) {
			this.root.classList.remove( 'is-zoomed' );
			this.zoomButton.setAttribute( 'aria-pressed', 'false' );
			this.zoomButton.querySelector( '.amg-sr' ).textContent =
				i18n.zoomIn;
		}
	};

	Lightbox.prototype.applyTransform = function () {
		const img = this.stage.querySelector( 'img' );
		if ( img ) {
			img.style.transform = this.zoomed
				? 'translate(' +
					this.pan.x +
					'px, ' +
					this.pan.y +
					'px) scale(2)'
				: '';
		}
	};

	Lightbox.prototype.pointerDown = function ( event ) {
		if ( event.pointerType === 'mouse' && event.button !== 0 ) {
			return;
		}
		this.pointer = {
			id: event.pointerId,
			startX: event.clientX,
			startY: event.clientY,
			panX: this.pan.x,
			panY: this.pan.y,
		};
	};

	Lightbox.prototype.pointerMove = function ( event ) {
		if (
			! this.pointer ||
			this.pointer.id !== event.pointerId ||
			! this.zoomed
		) {
			return;
		}
		event.preventDefault();
		this.pan.x =
			this.pointer.panX + ( event.clientX - this.pointer.startX ) / 2;
		this.pan.y =
			this.pointer.panY + ( event.clientY - this.pointer.startY ) / 2;
		this.applyTransform();
	};

	Lightbox.prototype.pointerUp = function ( event ) {
		if ( ! this.pointer || this.pointer.id !== event.pointerId ) {
			return;
		}

		const dx = event.clientX - this.pointer.startX;
		const dy = event.clientY - this.pointer.startY;
		this.pointer = null;

		if ( this.zoomed ) {
			return;
		}

		if (
			Math.abs( dx ) > SWIPE_THRESHOLD &&
			Math.abs( dx ) > Math.abs( dy )
		) {
			if ( dx < 0 ) {
				this.next();
			} else {
				this.prev();
			}
		} else if (
			dy > SWIPE_THRESHOLD * 2 &&
			Math.abs( dy ) > Math.abs( dx )
		) {
			// Swipe down to close on touch devices.
			this.close();
		}
	};

	Lightbox.prototype.handleKeydown = function ( event ) {
		if ( ! this.isOpen() ) {
			return;
		}

		const doc = this.root.ownerDocument;

		switch ( event.key ) {
			case 'Escape':
				event.preventDefault();
				if ( this.zoomed ) {
					this.toggleZoom();
				} else {
					this.close();
				}
				break;
			case 'ArrowRight':
				if (
					this.items[ this.index ] &&
					this.items[ this.index ].type !== 'image' &&
					doc.activeElement &&
					doc.activeElement.tagName === 'VIDEO'
				) {
					return;
				}
				event.preventDefault();
				this.next();
				break;
			case 'ArrowLeft':
				if (
					this.items[ this.index ] &&
					this.items[ this.index ].type !== 'image' &&
					doc.activeElement &&
					doc.activeElement.tagName === 'VIDEO'
				) {
					return;
				}
				event.preventDefault();
				this.prev();
				break;
			case '+':
			case '=':
				if ( ! this.zoomed ) {
					event.preventDefault();
					this.toggleZoom();
				}
				break;
			case '-':
				if ( this.zoomed ) {
					event.preventDefault();
					this.toggleZoom();
				}
				break;
			case 'Tab':
				this.trapFocus( event );
				break;
		}
	};

	Lightbox.prototype.trapFocus = function ( event ) {
		const doc = this.root.ownerDocument;
		const focusable = Array.prototype.filter.call(
			this.root.querySelectorAll( FOCUSABLE ),
			function ( node ) {
				return (
					! node.hidden &&
					! node.closest( '[hidden]' ) &&
					node.offsetParent !== null
				);
			}
		);

		if ( ! focusable.length ) {
			event.preventDefault();
			return;
		}

		const first = focusable[ 0 ];
		const last = focusable[ focusable.length - 1 ];

		if ( event.shiftKey && doc.activeElement === first ) {
			event.preventDefault();
			last.focus();
		} else if ( ! event.shiftKey && doc.activeElement === last ) {
			event.preventDefault();
			first.focus();
		} else if ( ! this.root.contains( doc.activeElement ) ) {
			event.preventDefault();
			first.focus();
		}
	};

	const lightbox = new Lightbox();

	/**
	 * Fetches and appends the next page for a load-more button.
	 *
	 * @param {HTMLButtonElement} button  Button.
	 * @param {Object}            options Options: focus (move focus to the first new item).
	 * @return {Promise} Resolves when appended.
	 */
	function loadMore( button, options ) {
		if ( ! button || button.getAttribute( 'aria-busy' ) === 'true' ) {
			return Promise.resolve();
		}

		const container = button.closest( '.amg' );
		const list = container
			? container.querySelector( '[data-amg-items]' )
			: null;
		const endpoint = button.getAttribute( 'data-amg-endpoint' );

		if ( ! list || ! endpoint ) {
			return Promise.resolve();
		}

		const opts = Object.assign( { focus: true }, options || {} );
		const status = button.parentNode.querySelector(
			'.amg-load-more-status'
		);
		const next =
			parseInt( button.getAttribute( 'data-amg-next' ), 10 ) || 2;
		const params = button.getAttribute( 'data-amg-params' ) || '{}';
		const separator = endpoint.indexOf( '?' ) === -1 ? '?' : '&';
		const url =
			endpoint +
			separator +
			'page=' +
			next +
			'&params=' +
			encodeURIComponent( params );

		button.setAttribute( 'aria-busy', 'true' );
		button.disabled = true;
		button.textContent = i18n.loading;

		return window
			.fetch( url, {
				credentials: 'same-origin',
				headers: { Accept: 'application/json' },
			} )
			.then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( String( response.status ) );
				}
				return response.json();
			} )
			.then( function ( data ) {
				const before = list.children.length;
				const template = document.createElement( 'template' );
				template.innerHTML = String( data.html || '' );
				list.appendChild( template.content );

				if ( data.has_more ) {
					button.setAttribute( 'data-amg-next', String( next + 1 ) );
					button.disabled = false;
					button.textContent = i18n.loadMore;
				} else {
					button.hidden = true;
					button.disabled = false;
					button.textContent = i18n.loadMore;
				}

				if ( status ) {
					status.textContent = i18n.loaded;
				}

				const first = list.children[ before ];
				const focusTarget = first
					? first.querySelector( 'a, button' )
					: null;
				if ( opts.focus && focusTarget ) {
					focusTarget.focus();
				}
			} )
			.catch( function () {
				button.disabled = false;
				button.textContent = i18n.loadMore;
				if ( status ) {
					status.textContent = i18n.error;
				}
			} )
			.finally( function () {
				button.removeAttribute( 'aria-busy' );
			} );
	}

	/**
	 * Updates carousel button states.
	 *
	 * @param {Element} carousel Carousel.
	 */
	function updateCarousel( carousel ) {
		const track = carousel.querySelector( '.amg-carousel__track' );
		const prev = carousel.querySelector( '[data-amg-prev]' );
		const next = carousel.querySelector( '[data-amg-next]' );

		if ( ! track || ! prev || ! next ) {
			return;
		}

		const max = track.scrollWidth - track.clientWidth - 2;
		const pos = Math.abs( track.scrollLeft );
		prev.disabled = pos <= 2;
		next.disabled = pos >= max;
		carousel.classList.toggle( 'is-static', max <= 0 );
	}

	/**
	 * Scrolls a carousel by one viewport.
	 *
	 * @param {Element} carousel  Carousel.
	 * @param {number}  direction -1 or 1.
	 */
	function scrollCarousel( carousel, direction ) {
		const track = carousel.querySelector( '.amg-carousel__track' );
		if ( ! track ) {
			return;
		}
		const rtl =
			window.getComputedStyle( track ).direction === 'rtl' ? -1 : 1;
		const amount = track.clientWidth * 0.9 * direction * rtl;

		if ( typeof track.scrollBy === 'function' ) {
			track.scrollBy( {
				left: amount,
				behavior: reducedMotion() ? 'auto' : 'smooth',
			} );
		} else {
			track.scrollLeft += amount;
		}
	}

	/**
	 * Replaces a click-to-load facade with the YouTube iframe.
	 *
	 * @param {Element} player Player element.
	 */
	function activatePlayer( player ) {
		const src = player.getAttribute( 'data-amg-embed' );

		if ( ! src || player.classList.contains( 'is-active' ) ) {
			return;
		}

		const frame = el( 'iframe', {
			src,
			title: player.getAttribute( 'data-amg-title' ) || i18n.video,
			allow: 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share',
			referrerpolicy: 'strict-origin-when-cross-origin',
			allowfullscreen: '',
		} );

		player.innerHTML = '';
		player.appendChild( frame );
		player.classList.add( 'is-active' );
		frame.focus();
	}

	/**
	 * Sends anonymous view pings for tracked items on the page.
	 */
	function trackViews() {
		if (
			! config.track ||
			! config.restUrl ||
			typeof window.fetch !== 'function'
		) {
			return;
		}

		document
			.querySelectorAll( '[data-amg-track]' )
			.forEach( function ( node ) {
				const path = node.getAttribute( 'data-amg-track' );
				if ( ! /^(albums|videos)\/\d+$/.test( path ) ) {
					return;
				}
				window
					.fetch( config.restUrl + path + '/view', {
						method: 'POST',
						credentials: 'omit',
						keepalive: true,
					} )
					.catch( function () {} );
			} );
	}

	/**
	 * Delegated click handler.
	 *
	 * @param {MouseEvent} event Event.
	 */
	function onClick( event ) {
		if (
			event.defaultPrevented ||
			event.button > 0 ||
			event.metaKey ||
			event.ctrlKey ||
			event.shiftKey ||
			event.altKey
		) {
			return;
		}

		const target = event.target;

		const item = target.closest(
			'[data-amg-lightbox-item], [data-amg-video]'
		);
		if ( item ) {
			const container = item.closest(
				'[data-amg-gallery], [data-amg-video-gallery]'
			);
			if (
				container &&
				container.getAttribute( 'data-amg-lightbox' ) !== '0'
			) {
				event.preventDefault();
				lightbox.open( container, item );
				return;
			}
		}

		const more = target.closest( '[data-amg-load-more]' );
		if ( more ) {
			event.preventDefault();
			loadMore( more );
			return;
		}

		const carouselButton = target.closest(
			'[data-amg-prev], [data-amg-next]'
		);
		if ( carouselButton ) {
			const carousel = carouselButton.closest( '[data-amg-carousel]' );
			if ( carousel ) {
				event.preventDefault();
				scrollCarousel(
					carousel,
					carouselButton.hasAttribute( 'data-amg-prev' ) ? -1 : 1
				);
			}
			return;
		}

		const facade = target.closest( '.amg-player__facade' );
		if ( facade ) {
			event.preventDefault();
			activatePlayer( facade.closest( '[data-amg-player]' ) );
		}
	}

	/**
	 * Initialises carousels within a root element.
	 *
	 * @param {Element|Document} scope Scope.
	 */
	function initCarousels( scope ) {
		( scope || document )
			.querySelectorAll( '[data-amg-carousel]' )
			.forEach( function ( carousel ) {
				if ( carousel.getAttribute( 'data-amg-ready' ) ) {
					return;
				}
				carousel.setAttribute( 'data-amg-ready', '1' );

				const track = carousel.querySelector( '.amg-carousel__track' );
				if ( ! track ) {
					return;
				}

				track.addEventListener(
					'scroll',
					function () {
						window.requestAnimationFrame( function () {
							updateCarousel( carousel );
						} );
					},
					{ passive: true }
				);

				track.addEventListener( 'keydown', function ( event ) {
					if ( event.target !== track ) {
						return;
					}
					if (
						event.key === 'ArrowRight' ||
						event.key === 'ArrowLeft'
					) {
						event.preventDefault();
						scrollCarousel(
							carousel,
							event.key === 'ArrowRight' ? 1 : -1
						);
					}
				} );

				updateCarousel( carousel );
			} );
	}

	let initialised = false;

	/**
	 * Boots all behaviour (idempotent).
	 */
	function init() {
		initCarousels( document );

		if ( initialised ) {
			return;
		}
		initialised = true;

		document.addEventListener( 'click', onClick );
		window.addEventListener( 'resize', function () {
			document
				.querySelectorAll( '[data-amg-carousel]' )
				.forEach( updateCarousel );
		} );
		trackViews();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}

	return {
		init,
		lightbox,
		loadMore,
		collectItems,
		formatCounter,
		activatePlayer,
	};
} );
