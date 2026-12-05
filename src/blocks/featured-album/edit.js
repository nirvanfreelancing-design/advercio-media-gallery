/**
 * Featured Album block editor.
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, RangeControl, SelectControl } from '@wordpress/components';

import {
	BlockPreview,
	DisplayControls,
	PostSelect,
	ShortcodePanel,
	TermTokens,
} from '../../components';
import { ALBUM_ORDER_OPTIONS } from '../../utils/options';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes } ) {
	const { albumId, categories, orderby, preview } = attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Album', 'advercio-media-gallery' ) }>
					<PostSelect
						postType="advercio_album"
						label={ __( 'Album', 'advercio-media-gallery' ) }
						value={ albumId }
						onChange={ ( id ) => setAttributes( { albumId: id } ) }
						help={ __(
							'Leave empty to feature the newest album automatically.',
							'advercio-media-gallery'
						) }
					/>
					{ ! albumId && (
						<>
							<TermTokens
								taxonomy="advercio_gallery_category"
								label={ __(
									'Limit to categories',
									'advercio-media-gallery'
								) }
								value={ categories }
								onChange={ ( value ) =>
									setAttributes( { categories: value } )
								}
							/>
							<SelectControl
								label={ __(
									'Automatic choice',
									'advercio-media-gallery'
								) }
								value={ orderby }
								options={ ALBUM_ORDER_OPTIONS }
								onChange={ ( value ) =>
									setAttributes( { orderby: value } )
								}
								__nextHasNoMarginBottom
							/>
						</>
					) }
					<RangeControl
						label={ __(
							'Preview images',
							'advercio-media-gallery'
						) }
						value={ preview }
						onChange={ ( value ) =>
							setAttributes( {
								preview: value === undefined ? 5 : value,
							} )
						}
						min={ 0 }
						max={ 12 }
						__nextHasNoMarginBottom
					/>
				</PanelBody>
				<DisplayControls
					attributes={ attributes }
					setAttributes={ setAttributes }
					features={ [ 'aspect', 'gap', 'lightbox' ] }
				/>
				<ShortcodePanel
					tag="advercio_featured_album"
					attributes={ attributes }
				/>
			</InspectorControls>
			<BlockPreview
				block={ metadata.name }
				attributes={ attributes }
				icon="cover-image"
				label={ metadata.title }
			/>
		</>
	);
}
