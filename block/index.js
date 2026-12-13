/* global wp, cokamaTkBlock */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var SelectControl = components.SelectControl;

	var THEMES = ( cokamaTkBlock && cokamaTkBlock.themes ) || [];
	var LAYOUTS = ( cokamaTkBlock && cokamaTkBlock.layouts ) || [];

	function selects( props ) {
		var a = props.attributes;
		var set = props.setAttributes;

		return el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Cokama Stock Ticker', 'cokama-stock-ticker' ), initialOpen: true },
				el( SelectControl, {
					label: __( 'Theme', 'cokama-stock-ticker' ),
					value: a.theme,
					options: THEMES,
					onChange: function ( value ) {
						set( { theme: value } );
					}
				} ),
				el( SelectControl, {
					label: __( 'Layout', 'cokama-stock-ticker' ),
					value: a.layout,
					options: LAYOUTS,
					onChange: function ( value ) {
						set( { layout: value } );
					}
				} ),
				el( SelectControl, {
					label: __( 'Size', 'cokama-stock-ticker' ),
					value: a.size,
					options: [
						{ label: __( 'Use the ticker setting', 'cokama-stock-ticker' ), value: '' },
						{ label: __( 'Small', 'cokama-stock-ticker' ), value: 'small' },
						{ label: __( 'Medium', 'cokama-stock-ticker' ), value: 'medium' },
						{ label: __( 'Large', 'cokama-stock-ticker' ), value: 'large' }
					],
					onChange: function ( value ) {
						set( { size: value } );
					}
				} ),
				el( SelectControl, {
					label: __( 'Alignment', 'cokama-stock-ticker' ),
					value: a.align,
					options: [
						{ label: __( 'Use the theme', 'cokama-stock-ticker' ), value: '' },
						{ label: __( 'Left', 'cokama-stock-ticker' ), value: 'left' },
						{ label: __( 'Centre', 'cokama-stock-ticker' ), value: 'center' },
						{ label: __( 'Right', 'cokama-stock-ticker' ), value: 'right' }
					],
					onChange: function ( value ) {
						set( { align: value } );
					}
				} ),
				el( SelectControl, {
					label: __( 'Change', 'cokama-stock-ticker' ),
					value: a.showChange,
					options: [
						{ label: __( 'Use the ticker setting', 'cokama-stock-ticker' ), value: '' },
						{ label: __( 'Show', 'cokama-stock-ticker' ), value: '1' },
						{ label: __( 'Hide', 'cokama-stock-ticker' ), value: '0' }
					],
					onChange: function ( value ) {
						set( { showChange: value } );
					}
				} ),
				el( SelectControl, {
					label: __( 'Last updated', 'cokama-stock-ticker' ),
					value: a.showUpdated,
					options: [
						{ label: __( 'Use the ticker setting', 'cokama-stock-ticker' ), value: '' },
						{ label: __( 'Show', 'cokama-stock-ticker' ), value: '1' },
						{ label: __( 'Hide', 'cokama-stock-ticker' ), value: '0' }
					],
					onChange: function ( value ) {
						set( { showUpdated: value } );
					}
				} )
			)
		);
	}

	blocks.registerBlockType( 'cokama/stock-ticker', {
		edit: function ( props ) {
			return el(
				'div',
				useBlockProps(),
				selects( props ),
				el(
					'div',
					{ className: 'cokama-ticker cokama-ticker--layout-card cokama-ticker--theme-clean' },
					el( 'p', { className: 'cokama-ticker__label' }, __( 'Cokama Stock Ticker', 'cokama-stock-ticker' ) ),
					el( 'p', { className: 'cokama-ticker__value' }, __( 'The live value appears here on the front end.', 'cokama-stock-ticker' ) )
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n );
