/**
 * Photo Gallery block editor.
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, ToggleControl } from '@wordpress/components';

import {
	BlockPreview,
	DisplayControls,
	PostSelect,
	ShortcodePanel,
} from '../../components';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes } ) {
	const { albumId, showTitle } = attributes;

	const picker = (
		<PostSelect
			postType="advercio_album"
			label={ __( 'Photo album', 'advercio-media-gallery' ) }
			value={ albumId }
			onChange={ ( id ) => setAttributes( { albumId: id } ) }
			help={ __(
				'Search published albums by title.',
				'advercio-media-gallery'
			) }
		/>
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Album', 'advercio-media-gallery' ) }>
					{ picker }
					<ToggleControl
						label={ __(
							'Show album title',
							'advercio-media-gallery'
						) }
						checked={ !! showTitle }
						onChange={ ( value ) =>
							setAttributes( { showTitle: value } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
				<DisplayControls
					attributes={ attributes }
					setAttributes={ setAttributes }
					features={ [
						'layout',
						'columns',
						'mobile',
						'aspect',
						'gap',
						'rowHeight',
						'captions',
						'lightbox',
						'pagination',
					] }
				/>
				<ShortcodePanel
					tag="advercio_photo_gallery"
					attributes={ attributes }
				/>
			</InspectorControls>
			<BlockPreview
				block={ metadata.name }
				attributes={ attributes }
				icon="format-gallery"
				label={ metadata.title }
				instruction={
					albumId
						? ''
						: __(
								'Choose the photo album to display.',
								'advercio-media-gallery'
							)
				}
			>
				{ picker }
			</BlockPreview>
		</>
	);
}
