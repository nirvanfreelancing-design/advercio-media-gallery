/**
 * Video Gallery block editor.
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
import { VIDEO_ORDER_OPTIONS } from '../../utils/options';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes } ) {
	const { ids, categories, collections, featured, orderby, showExcerpt } =
		attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Videos', 'advercio-media-gallery' ) }>
					<PostTokens
						postType="advercio_video"
						label={ __(
							'Specific videos (optional)',
							'advercio-media-gallery'
						) }
						value={ ids }
						onChange={ ( value ) =>
							setAttributes( { ids: value } )
						}
					/>
					<TermTokens
						taxonomy="advercio_video_collection"
						label={ __(
							'Video collections',
							'advercio-media-gallery'
						) }
						value={ collections }
						onChange={ ( value ) =>
							setAttributes( { collections: value } )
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
						options={ VIDEO_ORDER_OPTIONS }
						onChange={ ( value ) =>
							setAttributes( { orderby: value } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __(
							'Featured videos only',
							'advercio-media-gallery'
						) }
						checked={ !! featured }
						onChange={ ( value ) =>
							setAttributes( { featured: value } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __(
							'Show description excerpt',
							'advercio-media-gallery'
						) }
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
						'lightbox',
						'pagination',
					] }
				/>
				<ShortcodePanel
					tag="advercio_video_gallery"
					attributes={ attributes }
				/>
			</InspectorControls>
			<BlockPreview
				block={ metadata.name }
				attributes={ attributes }
				icon="video-alt3"
				label={ metadata.title }
			/>
		</>
	);
}
