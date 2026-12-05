/**
 * Tests for block option helpers.
 */
import { describe, expect, it, vi } from 'vitest';
import {
	clampNumber,
	decodeEntities,
	idsToNames,
	namesToIds,
	recordLabel,
	toShortcode,
} from '../../src/utils/options';

vi.mock( '@wordpress/i18n', () => ( { __: ( text ) => text } ) );

const albums = [
	{ id: 1, title: { rendered: 'Holi &amp; Colours' } },
	{ id: 2, title: { raw: 'Diwali Mela' } },
];

const terms = [
	{ id: 10, name: 'कार्यक्रम' },
	{ id: 11, name: 'समाचार चित्र' },
];

describe( 'clampNumber', () => {
	it( 'returns undefined for empty values so blocks inherit settings', () => {
		expect( clampNumber( undefined, 1, 8 ) ).toBeUndefined();
		expect( clampNumber( '', 1, 8 ) ).toBeUndefined();
		expect( clampNumber( 'abc', 1, 8 ) ).toBeUndefined();
	} );

	it( 'clamps and rounds', () => {
		expect( clampNumber( 12, 1, 8 ) ).toBe( 8 );
		expect( clampNumber( -3, 0, 64 ) ).toBe( 0 );
		expect( clampNumber( '3.6', 1, 8 ) ).toBe( 4 );
	} );
} );

describe( 'record labels', () => {
	it( 'labels posts with title and id, decoding entities', () => {
		expect( recordLabel( albums[ 0 ] ) ).toBe( 'Holi & Colours (#1)' );
		expect( recordLabel( albums[ 1 ] ) ).toBe( 'Diwali Mela (#2)' );
	} );

	it( 'labels terms by name', () => {
		expect( recordLabel( terms[ 0 ] ) ).toBe( 'कार्यक्रम' );
	} );

	it( 'round-trips ids and names', () => {
		const names = idsToNames( [ 2, 1, 99 ], albums );
		expect( names ).toEqual( [
			'Diwali Mela (#2)',
			'Holi & Colours (#1)',
		] );
		expect( namesToIds( names, albums ) ).toEqual( [ 2, 1 ] );
	} );

	it( 'ignores unknown tokens and duplicates', () => {
		expect(
			namesToIds(
				[ 'समाचार चित्र', 'Unknown', { value: 'समाचार चित्र' } ],
				terms
			)
		).toEqual( [ 11 ] );
	} );
} );

describe( 'decodeEntities', () => {
	it( 'decodes common entities', () => {
		expect(
			decodeEntities( '&lt;b&gt; &#8211; &#x27;x&#x27; &quot;y&quot;' )
		).toBe( '<b> – \'x\' "y"' );
	} );
} );

describe( 'toShortcode', () => {
	it( 'builds an equivalent shortcode from attributes', () => {
		expect(
			toShortcode( 'advercio_photo_gallery', {
				albumId: 12,
				layout: 'masonry',
				columnsTablet: 2,
				showCaptions: '',
				showTitle: true,
				categories: [],
				className: 'x',
			} )
		).toBe(
			'[advercio_photo_gallery id="12" layout="masonry" columns_tablet="2" show_title="yes"]'
		);
	} );

	it( 'joins arrays and strips quotes', () => {
		expect(
			toShortcode( 'advercio_album_grid', {
				categories: [ 3, 4 ],
				label: 'a"b',
				albumId: 0,
			} )
		).toBe( '[advercio_album_grid categories="3,4" label="ab"]' );
	} );
} );
