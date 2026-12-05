/**
 * Data hooks for albums, videos and taxonomy terms.
 */
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';

const POST_QUERY = {
	per_page: 100,
	status: 'publish',
	orderby: 'date',
	order: 'desc',
	_fields: 'id,title,date',
	context: 'view',
};

/**
 * Published posts of a plugin post type (latest 100, plus any selected IDs).
 *
 * @param {string}        postType Post type.
 * @param {Array<number>} include  IDs that must be present.
 * @return {{records: Array<Object>, isLoading: boolean}} Records.
 */
export function usePosts( postType, include = [] ) {
	return useSelect(
		( select ) => {
			const store = select( coreStore );
			const latest = store.getEntityRecords(
				'postType',
				postType,
				POST_QUERY
			);
			const selected = include.length
				? store.getEntityRecords( 'postType', postType, {
						...POST_QUERY,
						include,
					} )
				: [];
			const merged = [ ...( latest || [] ) ];

			( selected || [] ).forEach( ( record ) => {
				if ( ! merged.some( ( item ) => item.id === record.id ) ) {
					merged.push( record );
				}
			} );

			return {
				records: merged,
				isLoading: ! store.hasFinishedResolution( 'getEntityRecords', [
					'postType',
					postType,
					POST_QUERY,
				] ),
			};
		},
		// eslint-disable-next-line react-hooks/exhaustive-deps
		[ postType, include.join( ',' ) ]
	);
}

/**
 * All terms of a taxonomy (up to 100).
 *
 * @param {string} taxonomy Taxonomy.
 * @return {{records: Array<Object>, isLoading: boolean}} Terms.
 */
export function useTerms( taxonomy ) {
	return useSelect(
		( select ) => {
			const store = select( coreStore );
			const query = {
				per_page: 100,
				hide_empty: false,
				_fields: 'id,name,slug,count,parent',
				context: 'view',
			};

			return {
				records:
					store.getEntityRecords( 'taxonomy', taxonomy, query ) || [],
				isLoading: ! store.hasFinishedResolution( 'getEntityRecords', [
					'taxonomy',
					taxonomy,
					query,
				] ),
			};
		},
		[ taxonomy ]
	);
}
