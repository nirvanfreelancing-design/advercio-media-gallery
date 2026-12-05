/**
 * Gallery Categories block editor.
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';

import {
	BlockPreview,
	DisplayControls,
	ShortcodePanel,
	TermTokens,
} from '../../components';
import metadata from './block.json';

export default function Edit( { attributes, setAttributes } ) {
	const { ids, hideEmpty, showCount, display, linkTo, filterUrl } =
		attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Categories', 'advercio-media-gallery' ) }
				>
					<TermTokens
						taxonomy="advercio_gallery_category"
						label={ __(
							'Specific categories (optional)',
							'advercio-media-gallery'
						) }
						value={ ids }
						onChange={ ( value ) =>
							setAttributes( { ids: value } )
						}
					/>
					<SelectControl
						label={ __( 'Style', 'advercio-media-gallery' ) }
						value={ display }
						options={ [
							{
								label: __(
									'Cards with cover image',
									'advercio-media-gallery'
								),
								value: 'cards',
							},
							{
								label: __(
									'Compact list',
									'advercio-media-gallery'
								),
								value: 'list',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { display: value } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __(
							'Hide empty categories',
							'advercio-media-gallery'
						) }
						checked={ !! hideEmpty }
						onChange={ ( value ) =>
							setAttributes( { hideEmpty: value } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __(
							'Show item count',
							'advercio-media-gallery'
						) }
						checked={ !! showCount }
						onChange={ ( value ) =>
							setAttributes( { showCount: value } )
						}
						__nextHasNoMarginBottom
					/>
					<SelectControl
						label={ __( 'Link to', 'advercio-media-gallery' ) }
						value={ linkTo }
						options={ [
							{
								label: __(
									'Category archive page',
									'advercio-media-gallery'
								),
								value: 'archive',
							},
							{
								label: __(
									'A page with a filtered Album Grid',
									'advercio-media-gallery'
								),
								value: 'filter',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { linkTo: value } )
						}
						__nextHasNoMarginBottom
					/>
					{ linkTo === 'filter' && (
						<TextControl
							label={ __(
								'Album Grid page URL',
								'advercio-media-gallery'
							) }
							help={ __(
								'The page must contain an Album Grid with "Show search and filters" enabled.',
								'advercio-media-gallery'
							) }
							type="url"
							value={ filterUrl }
							onChange={ ( value ) =>
								setAttributes( { filterUrl: value } )
							}
							__nextHasNoMarginBottom
						/>
					) }
				</PanelBody>
				<DisplayControls
					attributes={ attributes }
					setAttributes={ setAttributes }
					features={ [ 'columns', 'aspect', 'gap' ] }
				/>
				<ShortcodePanel
					tag="advercio_gallery_categories"
					attributes={ attributes }
				/>
			</InspectorControls>
			<BlockPreview
				block={ metadata.name }
				attributes={ attributes }
				icon="category"
				label={ metadata.title }
			/>
		</>
	);
}
