/* global cokamaTkAdmin, jQuery */
( function ( $ ) {
	'use strict';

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
			box.text( cokamaTkAdmin.i18n.busy );

			$.post( cokamaTkAdmin.ajax, {
				action: 'cokama_tk_fields',
				nonce: cokamaTkAdmin.nonce,
				url: $( '#cokama-tk-url' ).val()
			} )
				.done( function ( response ) {
					if ( ! response || ! response.success ) {
						box.text( response && response.data && response.data.message ? response.data.message : cokamaTkAdmin.i18n.failed );
						return;
					}
					var fields = response.data.fields || [];
					if ( ! fields.length ) {
						box.text( cokamaTkAdmin.i18n.none );
						return;
					}
					var list = $( '<div>' ).append( $( '<p>' ).text( cokamaTkAdmin.i18n.found ) );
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
					box.text( cokamaTkAdmin.i18n.failed );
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
} )( window.jQuery );
