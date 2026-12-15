/* global cokamaTkAdmin, jQuery, wp */
( function ( $, i18n ) {
	'use strict';

	var __ = i18n.__;

	function formatChanged() {
		var format = $( '#cokama-tk-format' ).val();
		$( '[data-format]' ).each( function () {
			$( this ).prop( 'hidden', $( this ).data( 'format' ) !== format );
		} );
	}

	$( function () {
		formatChanged();
		$( '#cokama-tk-format' ).on( 'change', formatChanged );

		$( '#cokama-tk-find' ).on( 'click', function () {
			var button = $( this );
			var box = $( '#cokama-tk-fields' );
			button.prop( 'disabled', true );
			box.text( __( 'Looking…', 'cokama-stock-ticker' ) );

			$.post( cokamaTkAdmin.ajax, {
				action: 'cokama_tk_fields',
				nonce: cokamaTkAdmin.nonce,
				url: $( '#cokama-tk-url' ).val()
			} )
				.done( function ( response ) {
					if ( ! response || ! response.success ) {
						box.text( response && response.data && response.data.message ? response.data.message : __( 'That request did not work. Try again.', 'cokama-stock-ticker' ) );
						return;
					}
					var fields = response.data.fields || [];
					if ( ! fields.length ) {
						box.text( __( 'No numeric fields were found. Check the address and the format.', 'cokama-stock-ticker' ) );
						return;
					}
					var list = $( '<div>' ).append( $( '<p>' ).text( __( 'Numeric fields found. Choose one below.', 'cokama-stock-ticker' ) ) );
					fields.forEach( function ( field ) {
						list.append(
							$( '<button type="button" class="button cokama-tk-field">' )
								.text( field )
								.on( 'click', function () {
									$( '#cokama-tk-json-path' ).val( field ).trigger( 'focus' );
								} )
						);
						list.append( ' ' );
					} );
					box.empty().append( list );
				} )
				.fail( function () {
					box.text( __( 'That request did not work. Try again.', 'cokama-stock-ticker' ) );
				} )
				.always( function () {
					button.prop( 'disabled', false );
				} );
		} );

		$( '[data-cokama-tk-dismiss]' ).on( 'click', function () {
			$.post( cokamaTkAdmin.ajax, {
				action: 'cokama_tk_dismiss_pro',
				nonce: cokamaTkAdmin.nonce
			} );
			$( this ).closest( '.cokama-tk-pro' ).remove();
		} );
	} );
} )( window.jQuery, window.wp.i18n );
