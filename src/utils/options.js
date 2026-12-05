/**
 * Shared option lists and pure helpers for block settings.
 */
import { __ } from '@wordpress/i18n';

export const DEFAULT_OPTION = {
	label: __( 'Default (global setting)', 'advercio-media-gallery' ),
	value: '',
};

export const LAYOUT_OPTIONS = [
	DEFAULT_OPTION,
	{ label: __( 'Grid', 'advercio-media-gallery' ), value: 'grid' },
	{ label: __( 'Masonry', 'advercio-media-gallery' ), value: 'masonry' },
	{ label: __( 'Justified', 'advercio-media-gallery' ), value: 'justified' },
	{
		label: __( 'Horizontal strip', 'advercio-media-gallery' ),
		value: 'horizontal',
	},
];

export const ASPECT_OPTIONS = [
	DEFAULT_OPTION,
	{ label: __( 'Original', 'advercio-media-gallery' ), value: 'original' },
	{ label: __( 'Square (1:1)', 'advercio-media-gallery' ), value: '1:1' },
	{ label: __( 'Standard (4:3)', 'advercio-media-gallery' ), value: '4:3' },
	{ label: __( 'Classic (3:2)', 'advercio-media-gallery' ), value: '3:2' },
	{ label: __( 'Wide (16:9)', 'advercio-media-gallery' ), value: '16:9' },
	{ label: __( 'Portrait (3:4)', 'advercio-media-gallery' ), value: '3:4' },
	{ label: __( 'Tall (2:3)', 'advercio-media-gallery' ), value: '2:3' },
];

export const PAGINATION_OPTIONS = [
	DEFAULT_OPTION,
	{
		label: __( 'Load more button', 'advercio-media-gallery' ),
		value: 'load_more',
	},
	{
		label: __( 'Numbered pages', 'advercio-media-gallery' ),
		value: 'numbers',
	},
	{ label: __( 'None (show all)', 'advercio-media-gallery' ), value: 'none' },
];

export const MOBILE_OPTIONS = [
	DEFAULT_OPTION,
	{
		label: __( 'Stack into mobile columns', 'advercio-media-gallery' ),
		value: 'stack',
	},
	{
		label: __( 'Horizontal swipe strip', 'advercio-media-gallery' ),
		value: 'swipe',
	},
];

export const TOGGLE_OPTIONS = [
	DEFAULT_OPTION,
	{ label: __( 'Show', 'advercio-media-gallery' ), value: 'show' },
	{ label: __( 'Hide', 'advercio-media-gallery' ), value: 'hide' },
];

export const LIGHTBOX_OPTIONS = [
	DEFAULT_OPTION,
	{ label: __( 'Enabled', 'advercio-media-gallery' ), value: 'yes' },
	{ label: __( 'Disabled', 'advercio-media-gallery' ), value: 'no' },
];

export const ALBUM_ORDER_OPTIONS = [
	{ label: __( 'Newest first', 'advercio-media-gallery' ), value: '' },
	{ label: __( 'Oldest first', 'advercio-media-gallery' ), value: 'oldest' },
	{ label: __( 'Title (A–Z)', 'advercio-media-gallery' ), value: 'title' },
	{
		label: __( 'Event date', 'advercio-media-gallery' ),
		value: 'event_date',
	},
	{ label: __( 'Most viewed', 'advercio-media-gallery' ), value: 'views' },
];

export const VIDEO_ORDER_OPTIONS = [
	{ label: __( 'Newest first', 'advercio-media-gallery' ), value: '' },
	{ label: __( 'Oldest first', 'advercio-media-gallery' ), value: 'oldest' },
	{ label: __( 'Title (A–Z)', 'advercio-media-gallery' ), value: 'title' },
	{
		label: __( 'Manual order', 'advercio-media-gallery' ),
		value: 'menu_order',
	},
	{ label: __( 'Most viewed', 'advercio-media-gallery' ), value: 'views' },
];

/**
 * Clamps a number into a range; returns undefined for empty values (= inherit).
 *
 * @param {number|string|undefined|null} value Value.
 * @param {number}                       min   Minimum.
 * @param {number}                       max   Maximum.
 * @return {number|undefined} Clamped value.
 */
export function clampNumber( value, min, max ) {
	if ( value === undefined || value === null || value === '' ) {
		return undefined;
	}

	const number = Number( value );

	if ( Number.isNaN( number ) ) {
		return undefined;
	}

	return Math.min( max, Math.max( min, Math.round( number ) ) );
}

/**
 * Maps IDs to display names using a list of records ({ id, name } or { id, title }).
 *
 * @param {Array<number>} ids     Selected IDs.
 * @param {Array<Object>} records Records.
 * @return {Array<string>} Names (unknown IDs are dropped).
 */
export function idsToNames( ids, records ) {
	const list = Array.isArray( records ) ? records : [];

	return ( Array.isArray( ids ) ? ids : [] )
		.map( ( id ) => list.find( ( record ) => record.id === id ) )
		.filter( Boolean )
		.map( recordLabel );
}

/**
 * Maps display names back to IDs, keeping order and ignoring unknown names.
 *
 * @param {Array<string|Object>} names   Token values.
 * @param {Array<Object>}        records Records.
 * @return {Array<number>} IDs.
 */
export function namesToIds( names, records ) {
	const list = Array.isArray( records ) ? records : [];
	const ids = [];

	( Array.isArray( names ) ? names : [] ).forEach( ( token ) => {
		const name = typeof token === 'string' ? token : token && token.value;
		const match = list.find( ( record ) => recordLabel( record ) === name );

		if ( match && ! ids.includes( match.id ) ) {
			ids.push( match.id );
		}
	} );

	return ids;
}

/**
 * Human label of a post or term record, disambiguated with its ID.
 *
 * @param {Object} record Record.
 * @return {string} Label.
 */
export function recordLabel( record ) {
	if ( ! record ) {
		return '';
	}

	if ( typeof record.name === 'string' ) {
		return decodeEntities( record.name );
	}

	const title =
		record.title && typeof record.title === 'object'
			? record.title.raw || record.title.rendered
			: record.title;

	return `${ decodeEntities( title || '' ) || '#' } (#${ record.id })`;
}

/**
 * Minimal HTML entity decoding for rendered titles (no DOM dependency).
 *
 * @param {string} text Text.
 * @return {string} Decoded text.
 */
export function decodeEntities( text ) {
	return String( text || '' )
		.replace( /&#(\d+);/g, ( m, code ) =>
			String.fromCharCode( Number( code ) )
		)
		.replace( /&#x([0-9a-f]+);/gi, ( m, code ) =>
			String.fromCharCode( parseInt( code, 16 ) )
		)
		.replace( /&quot;/g, '"' )
		.replace( /&#039;|&apos;/g, "'" )
		.replace( /&lt;/g, '<' )
		.replace( /&gt;/g, '>' )
		.replace( /&nbsp;/g, ' ' )
		.replace( /&amp;/g, '&' );
}

/**
 * Builds the equivalent shortcode for the current block attributes (shown in the sidebar).
 *
 * @param {string} tag   Shortcode tag.
 * @param {Object} attrs camelCase attributes.
 * @return {string} Shortcode.
 */
export function toShortcode( tag, attrs ) {
	const parts = [];

	Object.keys( attrs || {} ).forEach( ( key ) => {
		let value = attrs[ key ];

		if (
			value === undefined ||
			value === null ||
			value === '' ||
			key === 'className' ||
			key === 'align' ||
			key === 'style'
		) {
			return;
		}

		if ( Array.isArray( value ) ) {
			if ( ! value.length ) {
				return;
			}
			value = value.join( ',' );
		} else if ( typeof value === 'boolean' ) {
			value = value ? 'yes' : 'no';
		}

		let name = key.replace(
			/[A-Z]/g,
			( letter ) => '_' + letter.toLowerCase()
		);

		if ( name === 'album_id' || name === 'video_id' ) {
			if ( ! value ) {
				return;
			}
			name = 'id';
		}

		parts.push( `${ name }="${ String( value ).replace( /"/g, '' ) }"` );
	} );

	return `[${ tag }${ parts.length ? ' ' + parts.join( ' ' ) : '' }]`;
}
