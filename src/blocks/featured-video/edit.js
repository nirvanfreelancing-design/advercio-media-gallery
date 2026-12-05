/**
 * Featured Video block editor.
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, ToggleControl } from '@wordpress/components';

import {
	BlockPreview,
	PostSelect,
	ShortcodePanel,
	TermTokens,
} from '../../components';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes } ) {
	const { videoId, collections, categories, showTitle, showDescription } =
		attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Video', 'advercio-media-gallery' ) }>
					<PostSelect
						postType="advercio_video"
						label={ __( 'Video', 'advercio-media-gallery' ) }
						value={ videoId }
						onChange={ ( id ) => setAttributes( { videoId: id } ) }
						help={ __(
							'Leave empty to show the newest featured video.',
							'advercio-media-gallery'
						) }
					/>
					{ ! videoId && (
						<>
							<TermTokens
								taxonomy="advercio_video_collection"
								label={ __(
									'Limit to collections',
									'advercio-media-gallery'
								) }
								value={ collections }
								onChange={ ( value ) =>
									setAttributes( { collections: value } )
								}
							/>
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
						</>
					) }
					<ToggleControl
						label={ __( 'Show title', 'advercio-media-gallery' ) }
						checked={ !! showTitle }
						onChange={ ( value ) =>
							setAttributes( { showTitle: value } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __(
							'Show description',
							'advercio-media-gallery'
						) }
						checked={ !! showDescription }
						onChange={ ( value ) =>
							setAttributes( { showDescription: value } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
				<ShortcodePanel
					tag="advercio_featured_video"
					attributes={ attributes }
				/>
			</InspectorControls>
			<BlockPreview
				block={ metadata.name }
				attributes={ attributes }
				icon="format-video"
				label={ metadata.title }
			/>
		</>
	);
}
