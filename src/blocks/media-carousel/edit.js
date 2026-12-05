/**
 * Media Carousel block editor.
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
} from '@wordpress/components';

import {
	BlockPreview,
	DisplayControls,
	PostSelect,
	PostTokens,
	ShortcodePanel,
	TermTokens,
} from '../../components';
import metadata from './block.json';

const SOURCES = [
	{ label: __( 'Album covers', 'advercio-media-gallery' ), value: 'albums' },
	{
		label: __( 'Images from one album', 'advercio-media-gallery' ),
		value: 'images',
	},
	{ label: __( 'Videos', 'advercio-media-gallery' ), value: 'videos' },
];

export default function Edit( { attributes, setAttributes } ) {
	const { source, albumId, ids, categories, collections, limit, label } =
		attributes;
	const needsAlbum = source === 'images' && ! albumId;

	const albumPicker = (
		<PostSelect
			postType="advercio_album"
			label={ __( 'Album', 'advercio-media-gallery' ) }
			value={ albumId }
			onChange={ ( id ) => setAttributes( { albumId: id } ) }
		/>
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Content', 'advercio-media-gallery' ) }>
					<SelectControl
						label={ __( 'Show', 'advercio-media-gallery' ) }
						value={ source }
						options={ SOURCES }
						onChange={ ( value ) =>
							setAttributes( { source: value, ids: [] } )
						}
						__nextHasNoMarginBottom
					/>
					{ source === 'images' && albumPicker }
					{ source !== 'images' && (
						<PostTokens
							postType={
								source === 'videos'
									? 'advercio_video'
									: 'advercio_album'
							}
							label={ __(
								'Specific items (optional)',
								'advercio-media-gallery'
							) }
							value={ ids }
							onChange={ ( value ) =>
								setAttributes( { ids: value } )
							}
						/>
					) }
					{ source !== 'images' && (
						<TermTokens
							taxonomy="advercio_gallery_category"
							label={ __(
								'Categories',
								'advercio-media-gallery'
							) }
							value={ categories }
							onChange={ ( value ) =>
								setAttributes( { categories: value } )
							}
						/>
					) }
					{ source === 'videos' && (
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
					) }
					<RangeControl
						label={ __(
							'Number of slides',
							'advercio-media-gallery'
						) }
						value={ limit }
						onChange={ ( value ) =>
							setAttributes( {
								limit: value === undefined ? 12 : value,
							} )
						}
						min={ 1 }
						max={ 50 }
						__nextHasNoMarginBottom
					/>
					<TextControl
						label={ __(
							'Accessible label',
							'advercio-media-gallery'
						) }
						help={ __(
							'Announced by screen readers, e.g. "Latest event photos".',
							'advercio-media-gallery'
						) }
						value={ label }
						onChange={ ( value ) =>
							setAttributes( { label: value } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
				<DisplayControls
					attributes={ attributes }
					setAttributes={ setAttributes }
					features={ [
						'columns',
						'aspect',
						'gap',
						'captions',
						'lightbox',
					] }
				/>
				<ShortcodePanel
					tag="advercio_media_carousel"
					attributes={ attributes }
				/>
			</InspectorControls>
			<BlockPreview
				block={ metadata.name }
				attributes={ attributes }
				icon="slides"
				label={ metadata.title }
				instruction={
					needsAlbum
						? __(
								'Choose the album whose images should appear in the carousel.',
								'advercio-media-gallery'
							)
						: ''
				}
			>
				{ albumPicker }
			</BlockPreview>
		</>
	);
}
