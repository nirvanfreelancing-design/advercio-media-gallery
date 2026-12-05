/**
 * Shared editor components.
 */
import { __ } from '@wordpress/i18n';
import {
	PanelBody,
	SelectControl,
	RangeControl,
	ComboboxControl,
	FormTokenField,
	Disabled,
	Placeholder,
	Spinner,
	TextControl,
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import { useBlockProps } from '@wordpress/block-editor';

import {
	LAYOUT_OPTIONS,
	ASPECT_OPTIONS,
	PAGINATION_OPTIONS,
	MOBILE_OPTIONS,
	TOGGLE_OPTIONS,
	LIGHTBOX_OPTIONS,
	clampNumber,
	idsToNames,
	namesToIds,
	recordLabel,
	toShortcode,
} from '../utils/options';
import { usePosts, useTerms } from '../hooks/use-records';

/**
 * Responsive layout and display settings shared by all blocks.
 *
 * Every control can be left on "Default" to inherit the global Settings value.
 *
 * @param {Object}                  props               Props.
 * @param {Object}                  props.attributes    Attributes.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 * @param {Array<string>}           props.features      Enabled controls.
 * @return {Element} Panels.
 */
export function DisplayControls( { attributes, setAttributes, features } ) {
	const has = ( feature ) => features.includes( feature );
	const number = ( key, min, max ) => ( value ) =>
		setAttributes( { [ key ]: clampNumber( value, min, max ) } );

	return (
		<>
			<PanelBody
				title={ __( 'Layout', 'advercio-media-gallery' ) }
				initialOpen={ true }
			>
				{ has( 'layout' ) && (
					<SelectControl
						label={ __(
							'Desktop layout',
							'advercio-media-gallery'
						) }
						value={ attributes.layout || '' }
						options={ LAYOUT_OPTIONS }
						onChange={ ( layout ) => setAttributes( { layout } ) }
						__nextHasNoMarginBottom
					/>
				) }
				{ has( 'columns' ) && (
					<>
						<RangeControl
							label={ __(
								'Desktop columns',
								'advercio-media-gallery'
							) }
							value={ attributes.columns }
							onChange={ number( 'columns', 1, 8 ) }
							min={ 1 }
							max={ 8 }
							allowReset
							help={
								attributes.columns
									? undefined
									: __(
											'Using the global setting.',
											'advercio-media-gallery'
										)
							}
							__nextHasNoMarginBottom
						/>
						<RangeControl
							label={ __(
								'Tablet columns',
								'advercio-media-gallery'
							) }
							value={ attributes.columnsTablet }
							onChange={ number( 'columnsTablet', 1, 6 ) }
							min={ 1 }
							max={ 6 }
							allowReset
							__nextHasNoMarginBottom
						/>
						<RangeControl
							label={ __(
								'Mobile columns',
								'advercio-media-gallery'
							) }
							value={ attributes.columnsMobile }
							onChange={ number( 'columnsMobile', 1, 4 ) }
							min={ 1 }
							max={ 4 }
							allowReset
							__nextHasNoMarginBottom
						/>
					</>
				) }
				{ has( 'mobile' ) && (
					<SelectControl
						label={ __(
							'Mobile layout',
							'advercio-media-gallery'
						) }
						value={ attributes.mobileBehavior || '' }
						options={ MOBILE_OPTIONS }
						onChange={ ( mobileBehavior ) =>
							setAttributes( { mobileBehavior } )
						}
						__nextHasNoMarginBottom
					/>
				) }
				{ has( 'aspect' ) && (
					<SelectControl
						label={ __(
							'Image aspect ratio',
							'advercio-media-gallery'
						) }
						value={ attributes.aspectRatio || '' }
						options={ ASPECT_OPTIONS }
						onChange={ ( aspectRatio ) =>
							setAttributes( { aspectRatio } )
						}
						__nextHasNoMarginBottom
					/>
				) }
				{ has( 'gap' ) && (
					<RangeControl
						label={ __(
							'Image spacing (px)',
							'advercio-media-gallery'
						) }
						value={ attributes.gap }
						onChange={ number( 'gap', 0, 64 ) }
						min={ 0 }
						max={ 64 }
						allowReset
						__nextHasNoMarginBottom
					/>
				) }
				{ has( 'rowHeight' ) &&
					( attributes.layout === 'justified' ||
						attributes.layout === 'horizontal' ) && (
						<RangeControl
							label={ __(
								'Row height (px)',
								'advercio-media-gallery'
							) }
							value={ attributes.rowHeight }
							onChange={ number( 'rowHeight', 80, 600 ) }
							min={ 80 }
							max={ 600 }
							step={ 10 }
							allowReset
							__nextHasNoMarginBottom
						/>
					) }
			</PanelBody>

			{ ( has( 'captions' ) || has( 'lightbox' ) ) && (
				<PanelBody
					title={ __(
						'Captions & lightbox',
						'advercio-media-gallery'
					) }
					initialOpen={ false }
				>
					{ has( 'captions' ) && (
						<>
							<SelectControl
								label={ __(
									'Captions',
									'advercio-media-gallery'
								) }
								value={ attributes.showCaptions || '' }
								options={ TOGGLE_OPTIONS }
								onChange={ ( showCaptions ) =>
									setAttributes( { showCaptions } )
								}
								__nextHasNoMarginBottom
							/>
							<SelectControl
								label={ __(
									'Credits',
									'advercio-media-gallery'
								) }
								value={ attributes.showCredits || '' }
								options={ TOGGLE_OPTIONS }
								onChange={ ( showCredits ) =>
									setAttributes( { showCredits } )
								}
								__nextHasNoMarginBottom
							/>
						</>
					) }
					{ has( 'lightbox' ) && (
						<SelectControl
							label={ __(
								'Fullscreen lightbox',
								'advercio-media-gallery'
							) }
							value={ attributes.lightbox || '' }
							options={ LIGHTBOX_OPTIONS }
							onChange={ ( lightbox ) =>
								setAttributes( { lightbox } )
							}
							__nextHasNoMarginBottom
						/>
					) }
				</PanelBody>
			) }

			{ has( 'pagination' ) && (
				<PanelBody
					title={ __(
						'Pagination & loading',
						'advercio-media-gallery'
					) }
					initialOpen={ false }
				>
					<SelectControl
						label={ __( 'Pagination', 'advercio-media-gallery' ) }
						value={ attributes.pagination || '' }
						options={ PAGINATION_OPTIONS }
						onChange={ ( pagination ) =>
							setAttributes( { pagination } )
						}
						__nextHasNoMarginBottom
					/>
					<RangeControl
						label={ __(
							'Items per page',
							'advercio-media-gallery'
						) }
						value={ attributes.perPage }
						onChange={ number( 'perPage', 1, 100 ) }
						min={ 1 }
						max={ 100 }
						allowReset
						__nextHasNoMarginBottom
					/>
					<SelectControl
						label={ __(
							'Lazy-load images',
							'advercio-media-gallery'
						) }
						value={ attributes.lazyLoad || '' }
						options={ LIGHTBOX_OPTIONS }
						onChange={ ( lazyLoad ) =>
							setAttributes( { lazyLoad } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			) }
		</>
	);
}

/**
 * Single post picker (searchable).
 *
 * @param {Object}               props          Props.
 * @param {string}               props.postType Post type.
 * @param {string}               props.label    Label.
 * @param {number}               props.value    Selected ID.
 * @param {(id: number) => void} props.onChange Change handler (receives ID or 0).
 * @param {string}               props.help     Help text.
 * @return {Element} Control.
 */
export function PostSelect( { postType, label, value, onChange, help } ) {
	const { records, isLoading } = usePosts( postType, value ? [ value ] : [] );

	if ( isLoading && ! records.length ) {
		return <Spinner />;
	}

	return (
		<ComboboxControl
			label={ label }
			value={ value || null }
			options={ records.map( ( record ) => ( {
				value: record.id,
				label: recordLabel( record ),
			} ) ) }
			onChange={ ( id ) => onChange( id ? Number( id ) : 0 ) }
			help={ help }
			__nextHasNoMarginBottom
		/>
	);
}

/**
 * Multiple post picker.
 *
 * @param {Object}                  props          Props.
 * @param {string}                  props.postType Post type.
 * @param {string}                  props.label    Label.
 * @param {Array<number>}           props.value    Selected IDs.
 * @param {(ids: number[]) => void} props.onChange Change handler.
 * @return {Element} Control.
 */
export function PostTokens( { postType, label, value, onChange } ) {
	const { records } = usePosts( postType, value || [] );

	return (
		<FormTokenField
			label={ label }
			value={ idsToNames( value, records ) }
			suggestions={ records.map( recordLabel ) }
			onChange={ ( tokens ) => onChange( namesToIds( tokens, records ) ) }
			__experimentalExpandOnFocus
			__experimentalShowHowTo={ false }
			__nextHasNoMarginBottom
		/>
	);
}

/**
 * Taxonomy term picker.
 *
 * @param {Object}                  props          Props.
 * @param {string}                  props.taxonomy Taxonomy.
 * @param {string}                  props.label    Label.
 * @param {Array<number>}           props.value    Selected term IDs.
 * @param {(ids: number[]) => void} props.onChange Change handler.
 * @return {Element} Control.
 */
export function TermTokens( { taxonomy, label, value, onChange } ) {
	const { records } = useTerms( taxonomy );

	return (
		<FormTokenField
			label={ label }
			value={ idsToNames( value, records ) }
			suggestions={ records.map( recordLabel ) }
			onChange={ ( tokens ) => onChange( namesToIds( tokens, records ) ) }
			__experimentalExpandOnFocus
			__experimentalShowHowTo={ false }
			__nextHasNoMarginBottom
		/>
	);
}

/**
 * Read-only equivalent shortcode, handy for classic editors and widgets.
 *
 * @param {Object} props            Props.
 * @param {string} props.tag        Shortcode tag.
 * @param {Object} props.attributes Attributes.
 * @return {Element} Panel.
 */
export function ShortcodePanel( { tag, attributes } ) {
	return (
		<PanelBody
			title={ __( 'Shortcode', 'advercio-media-gallery' ) }
			initialOpen={ false }
		>
			<TextControl
				label={ __( 'Equivalent shortcode', 'advercio-media-gallery' ) }
				value={ toShortcode( tag, attributes ) }
				readOnly
				onChange={ () => {} }
				onFocus={ ( event ) => event.target.select() }
				__nextHasNoMarginBottom
			/>
		</PanelBody>
	);
}

/**
 * Server-rendered preview (non-interactive in the editor).
 *
 * @param {Object}  props             Props.
 * @param {string}  props.block       Block name.
 * @param {Object}  props.attributes  Attributes.
 * @param {string}  props.icon        Placeholder icon.
 * @param {string}  props.label       Placeholder label.
 * @param {string}  props.instruction Shown instead of the preview when set.
 * @param {Element} props.children    Placeholder content.
 * @return {Element} Preview.
 */
export function BlockPreview( {
	block,
	attributes,
	icon,
	label,
	instruction,
	children,
} ) {
	const blockProps = useBlockProps();

	if ( instruction ) {
		return (
			<div { ...blockProps }>
				<Placeholder
					icon={ icon }
					label={ label }
					instructions={ instruction }
				>
					{ children }
				</Placeholder>
			</div>
		);
	}

	return (
		<div { ...blockProps }>
			<Disabled>
				<ServerSideRender
					block={ block }
					attributes={ attributes }
					skipBlockSupportAttributes
					EmptyResponsePlaceholder={ () => (
						<Placeholder
							icon={ icon }
							label={ label }
							instructions={ __(
								'Nothing to display yet. Publish some content or adjust the block settings.',
								'advercio-media-gallery'
							) }
						/>
					) }
				/>
			</Disabled>
		</div>
	);
}
