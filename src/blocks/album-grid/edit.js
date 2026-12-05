/**
 * Album Grid block editor.
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, ToggleControl } from '@wordpress/components';

import {
	BlockPreview,
	DisplayControls,
	PostTokens,
	ShortcodePanel,
	TermTokens,
} from '../../components';
import { ALBUM_ORDER_OPTIONS } from '../../utils/options';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes } ) {
	const {
		ids,
		categories,
		orderby,
		showFilters,
		showMeta,
		showExcerpt,
		showCount,
	} = attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Albums', 'advercio-media-gallery' ) }>
					<PostTokens
						postType="advercio_album"
						label={ __(
							'Specific albums (optional)',
							'advercio-media-gallery'
						) }
						value={ ids }
						onChange={ ( value ) =>
							setAttributes( { ids: value } )
						}
					/>
					<TermTokens
						taxonomy="advercio_gallery_category"
						label={ __( 'Categories', 'advercio-media-gallery' ) }
						value={ categories }
						onChange={ ( value ) =>
							setAttributes( { categories: value } )
						}
					/>
					<SelectControl
						label={ __( 'Order', 'advercio-media-gallery' ) }
						value={ orderby }
						options={ ALBUM_ORDER_OPTIONS }
						onChange={ ( value ) =>
							setAttributes( { orderby: value } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __(
							'Show search and filters',
							'advercio-media-gallery'
						) }
						help={ __(
							'Visitors can search by title and filter by category, event year and photographer.',
							'advercio-media-gallery'
						) }
						checked={ !! showFilters }
						onChange={ ( value ) =>
							setAttributes( { showFilters: value } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __(
							'Show category, date and location',
							'advercio-media-gallery'
						) }
						checked={ !! showMeta }
						onChange={ ( value ) =>
							setAttributes( { showMeta: value } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __(
							'Show photo count',
							'advercio-media-gallery'
						) }
						checked={ !! showCount }
						onChange={ ( value ) =>
							setAttributes( { showCount: value } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __( 'Show excerpt', 'advercio-media-gallery' ) }
						checked={ !! showExcerpt }
						onChange={ ( value ) =>
							setAttributes( { showExcerpt: value } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
				<DisplayControls
					attributes={ attributes }
					setAttributes={ setAttributes }
					features={ [
						'columns',
						'mobile',
						'aspect',
						'gap',
						'pagination',
					] }
				/>
				<ShortcodePanel
					tag="advercio_album_grid"
					attributes={ attributes }
				/>
			</InspectorControls>
			<BlockPreview
				block={ metadata.name }
				attributes={ attributes }
				icon="grid-view"
				label={ metadata.title }
			/>
		</>
	);
}
