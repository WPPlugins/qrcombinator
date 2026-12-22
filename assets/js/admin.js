/* QRCombinator — admin dashboard interactions. */
( function ( $ ) {
	'use strict';

	var cfg = window.qrcmbConfig || {};

	function api( action, data, method ) {
		data = data || {};
		data.action = action;
		data._wpnonce = cfg.nonce;

		return $.ajax( {
			url: cfg.ajaxUrl,
			method: method || 'POST',
			data: data,
			dataType: 'json'
		} );
	}

	function esc( str ) {
		return $( '<div>' ).text( str == null ? '' : str ).html();
	}

	function showNotice( el, message, type ) {
		el.removeClass( 'qrcmb-notice--error qrcmb-notice--success' )
			.addClass( 'qrcmb-notice--' + ( type || 'error' ) )
			.text( message )
			.prop( 'hidden', false );
	}

	function setLoading( btn, loading ) {
		btn.toggleClass( 'is-loading', loading ).prop( 'disabled', loading );
	}

	function refreshCodes() {
		var btn = $( '#qrcmb-refresh' );
		setLoading( btn, true );

		api( 'qrcmb_refresh', {}, 'GET' )
			.done( function ( res ) {
				if ( res && res.success ) {
					renderCodes( res.data );
				}
			} )
			.fail( function ( xhr ) {
				var msg = ( xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ) || 'Request failed.';
				showNotice( $( '#qrcmb-create-notice' ), msg, 'error' );
			} )
			.always( function () {
				setLoading( btn, false );
			} );
	}

	function renderCodes( payload ) {
		var grid = $( '#qrcmb-codes-grid' ).empty();
		var codes = payload.codes || [];

		if ( ! codes.length ) {
			grid.append( '<p class="qrcmb-meta">No QR codes yet. Create your first one above.</p>' );
			return;
		}

		codes.forEach( function ( c ) {
			var card = $( '<div>' ).addClass( 'qrcmb-code-card' );

			var head = $( '<div>' ).addClass( 'qrcmb-code-card__head' );
			head.append( $( '<h4>' ).addClass( 'qrcmb-code-card__name' ).text( c.name ) );
			card.append( head );

			if ( c.qr ) {
				card.append( $( '<img>' ).addClass( 'qrcmb-code-card__qr' ).attr( 'src', c.qr ).attr( 'alt', c.name ) );
			}

			card.append( $( '<div>' ).addClass( 'qrcmb-code-card__slug' ).text( c.target_url ) );

			var actions = $( '<div>' ).addClass( 'qrcmb-code-card__actions' );

			var dl = $( '<div>' ).addClass( 'qrcmb-dropdown' );
			dl.append( $( '<button>' ).addClass( 'qrcmb-btn qrcmb-btn--secondary' ).text( 'Download' ) );
			var dlMenu = $( '<div>' ).addClass( 'qrcmb-dropdown__menu' );
			dlMenu.append( $( '<button>' ).text( 'SVG' ).on( 'click', function () { downloadQr( c.id, 'svg' ); } ) );
			dlMenu.append( $( '<button>' ).text( 'PNG' ).on( 'click', function () { downloadQr( c.id, 'png' ); } ) );
			dl.append( dlMenu );
			actions.append( dl );

			var edit = $( '<button>' )
				.addClass( 'qrcmb-btn qrcmb-btn--secondary' )
				.text( 'Edit' )
				.on( 'click', function () { editCode( c ); } );
			actions.append( edit );

			var del = $( '<button>' )
				.addClass( 'qrcmb-btn qrcmb-btn--danger' )
				.text( 'Delete' )
				.on( 'click', function () {
					if ( window.confirm( 'Delete this QR code?' ) ) {
						api( 'qrcmb_delete_code', { id: c.id } ).done( function () { refreshCodes(); } );
					}
				} );
			actions.append( del );

			card.append( actions );
			grid.append( card );
		} );
	}

	function editCode( c ) {
		$( '#qrcmb-edit-id' ).val( c.id );
		$( '#qrcmb-name' ).val( c.name );
		$( '#qrcmb-url' ).val( c.target_url );

		var o = c.options || {};
		$( '#qrcmb-fg' ).val( o.fg_color || '#000000' );
		$( '#qrcmb-bg' ).val( o.bg_color || '#ffffff' );
		$( '#qrcmb-shape' ).val( o.shape || 'square' );
		$( '#qrcmb-margin' ).val( o.margin != null ? o.margin : 4 );
		$( '#qrcmb-scale' ).val( o.scale != null ? o.scale : 8 );
		$( '#qrcmb-ecc' ).val( o.ecc || 'M' );
		$( '#qrcmb-dot-scale' ).val( o.dot_scale != null ? o.dot_scale : 0.7 );
		$( '#qrcmb-frame' ).prop( 'checked', !! o.frame );
		$( '#qrcmb-frame-color' ).val( o.frame_color || '#000000' );
		$( '#qrcmb-frame-width' ).val( o.frame_width != null ? o.frame_width : 3 );
		$( '#qrcmb-frame-radius' ).val( o.frame_radius != null ? o.frame_radius : 16 );
		$( '#qrcmb-frame-label' ).val( o.frame_label || '' );
		$( '#qrcmb-logo-url' ).val( o.logo || '' );

		if ( o.logo ) {
			$( '#qrcmb-logo-thumb' ).attr( 'src', o.logo );
			$( '#qrcmb-logo-preview' ).prop( 'hidden', false );
		} else {
			$( '#qrcmb-logo-preview' ).prop( 'hidden', true );
		}

		$( '#qrcmb-create-form button[type="submit"]' ).text( 'Update QR code' );
		renderPreview();
	}

	function collectStyleOptions() {
		return {
			fg_color: $( '#qrcmb-fg' ).val(),
			bg_color: $( '#qrcmb-bg' ).val(),
			shape: $( '#qrcmb-shape' ).val(),
			margin: $( '#qrcmb-margin' ).val(),
			scale: $( '#qrcmb-scale' ).val(),
			ecc: $( '#qrcmb-ecc' ).val(),
			dot_scale: $( '#qrcmb-dot-scale' ).val(),
			logo: $( '#qrcmb-logo-url' ).val() || '',
			frame: $( '#qrcmb-frame' ).is( ':checked' ) ? '1' : '',
			frame_color: $( '#qrcmb-frame-color' ).val(),
			frame_width: $( '#qrcmb-frame-width' ).val(),
			frame_radius: $( '#qrcmb-frame-radius' ).val(),
			frame_label: $( '#qrcmb-frame-label' ).val()
		};
	}

	function resetStyle() {
		var d = cfg.defaults || {};

		$( '#qrcmb-fg' ).val( d.fg_color || '#000000' );
		$( '#qrcmb-bg' ).val( d.bg_color || '#ffffff' );
		$( '#qrcmb-shape' ).val( d.shape || 'square' );
		$( '#qrcmb-margin' ).val( d.margin || 4 );
		$( '#qrcmb-scale' ).val( d.scale || 8 );
		$( '#qrcmb-ecc' ).val( d.ecc || 'M' );
		$( '#qrcmb-dot-scale' ).val( d.dot_scale || 0.7 );
		$( '#qrcmb-logo-url' ).val( '' );
		$( '#qrcmb-logo-file' ).val( '' );
		$( '#qrcmb-logo-preview' ).prop( 'hidden', true );
		$( '#qrcmb-frame' ).prop( 'checked', !! d.frame );
		$( '#qrcmb-frame-color' ).val( d.frame_color || '#000000' );
		$( '#qrcmb-frame-width' ).val( d.frame_width || 3 );
		$( '#qrcmb-frame-radius' ).val( d.frame_radius || 16 );
		$( '#qrcmb-frame-label' ).val( d.frame_label || '' );

		renderPreview();
	}

	var previewTimer;
	function renderPreview() {
		var data = collectStyleOptions();
		data.action = 'qrcmb_preview';
		data._wpnonce = cfg.nonce;

		$.post( cfg.ajaxUrl, data, function ( res ) {
			if ( res && res.success ) {
				$( '#qrcmb-preview-img' ).attr( 'src', res.data.qr ).show();
			} else {
				$( '#qrcmb-preview-img' ).hide();
			}
		} ).fail( function () {
			$( '#qrcmb-preview-img' ).hide();
		} );
	}

	function downloadQr( id, format ) {
		$.post( cfg.ajaxUrl, { action: 'qrcmb_download', _wpnonce: cfg.nonce, id: id, format: format }, function ( res ) {
			if ( ! res || ! res.success ) { return; }
			var a = document.createElement( 'a' );
			a.href = res.data.data;
			a.download = res.data.filename;
			document.body.appendChild( a );
			a.click();
			a.remove();
		} );
	}

	$( function () {
		$( '#qrcmb-refresh' ).on( 'click', refreshCodes );

		$( '#qrcmb-asset-id' ).on( 'change', function () {
			var url = $( this ).find( 'option:selected' ).data( 'url' );
			if ( url ) {
				$( '#qrcmb-url' ).val( url );
			}
		} );

		$( '#qrcmb-create-form' ).on( 'submit', function ( e ) {
			e.preventDefault();
			var btn = $( this ).find( 'button[type="submit"]' );
			var id = $( '#qrcmb-edit-id' ).val();
			setLoading( btn, true );

			var payload = {
				name: $( '#qrcmb-name' ).val(),
				target_url: $( '#qrcmb-url' ).val(),
				fg_color: $( '#qrcmb-fg' ).val(),
				bg_color: $( '#qrcmb-bg' ).val(),
				shape: $( '#qrcmb-shape' ).val(),
				margin: $( '#qrcmb-margin' ).val(),
				scale: $( '#qrcmb-scale' ).val(),
				ecc: $( '#qrcmb-ecc' ).val(),
				dot_scale: $( '#qrcmb-dot-scale' ).val(),
				logo: $( '#qrcmb-logo-url' ).val() || '',
				frame: $( '#qrcmb-frame' ).is( ':checked' ) ? '1' : '',
				frame_color: $( '#qrcmb-frame-color' ).val(),
				frame_width: $( '#qrcmb-frame-width' ).val(),
				frame_radius: $( '#qrcmb-frame-radius' ).val(),
				frame_label: $( '#qrcmb-frame-label' ).val()
			};

			var action = id ? 'qrcmb_update_code' : 'qrcmb_create_code';
			if ( id ) { payload.id = id; }

			api( action, payload )
				.done( function ( res ) {
					if ( res.success ) {
						showNotice( $( '#qrcmb-create-notice' ), id ? 'QR code updated.' : 'QR code created.', 'success' );
						$( '#qrcmb-create-form' )[ 0 ].reset();
						$( '#qrcmb-edit-id' ).val( '' );
						$( '#qrcmb-create-form button[type="submit"]' ).text( 'Create QR code' );
						refreshCodes();
					} else {
						showNotice( $( '#qrcmb-create-notice' ), res.data && res.data.message, 'error' );
					}
				} )
				.fail( function ( xhr ) {
					showNotice( $( '#qrcmb-create-notice' ), ( xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ) || 'Request failed.', 'error' );
				} )
				.always( function () { setLoading( btn, false ); } );
		} );

		$( '.qrcmb-builder__tools' ).on( 'input change', function () {
			clearTimeout( previewTimer );
			previewTimer = setTimeout( renderPreview, 250 );
		} );

		$( '.qrcmb-tool' ).on( 'click', function ( e ) {
			e.stopPropagation();
			var tool = $( this ).data( 'tool' );
			var isActive = $( this ).hasClass( 'is-active' );

			$( '.qrcmb-tool' ).removeClass( 'is-active' );
			$( '.qrcmb-popover' ).prop( 'hidden', true );

			if ( ! isActive ) {
				$( this ).addClass( 'is-active' );
				$( '.qrcmb-popover[data-popover="' + tool + '"]' ).prop( 'hidden', false );
			}
		} );

		$( '#qrcmb-reset' ).on( 'click', function () {
			resetStyle();
		} );

		$( '#qrcmb-logo-file' ).on( 'change', function () {
			var file = this.files[ 0 ];
			if ( ! file ) { return; }

			var fd = new FormData();
			fd.append( 'action', 'qrcmb_upload_logo' );
			fd.append( '_wpnonce', cfg.nonce );
			fd.append( 'logo', file );

			$.ajax( {
				url: cfg.ajaxUrl,
				method: 'POST',
				data: fd,
				processData: false,
				contentType: false,
				dataType: 'json'
			} ).done( function ( res ) {
				if ( res && res.success ) {
					$( '#qrcmb-logo-url' ).val( res.data.url );
					$( '#qrcmb-logo-thumb' ).attr( 'src', res.data.url );
					$( '#qrcmb-logo-preview' ).prop( 'hidden', false );
					if ( $( '#qrcmb-ecc' ).val() === 'L' || $( '#qrcmb-ecc' ).val() === 'M' ) {
						$( '#qrcmb-ecc' ).val( 'Q' );
					}
					renderPreview();
				} else if ( res && res.data && res.data.message ) {
					window.alert( res.data.message );
				}
			} ).fail( function ( xhr ) {
				var msg = ( xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message ) || 'Upload failed.';
				window.alert( msg );
			} );
		} );

		$( '#qrcmb-logo-remove' ).on( 'click', function () {
			$( '#qrcmb-logo-url' ).val( '' );
			$( '#qrcmb-logo-file' ).val( '' );
			$( '#qrcmb-logo-preview' ).prop( 'hidden', true );
			renderPreview();
		} );

		$( document ).on( 'click', function ( e ) {
			if ( $( e.target ).closest( '.qrcmb-builder__tools' ).length ) {
				return;
			}

			$( '.qrcmb-tool' ).removeClass( 'is-active' );
			$( '.qrcmb-popover' ).prop( 'hidden', true );
		} );

		$( document ).on( 'click', '.qrcmb-dropdown > button', function ( e ) {
			e.stopPropagation();
			var dd = $( this ).parent();
			$( '.qrcmb-dropdown.is-open' ).not( dd ).removeClass( 'is-open' );
			dd.toggleClass( 'is-open' );
		} );

		$( document ).on( 'click', function () {
			$( '.qrcmb-dropdown.is-open' ).removeClass( 'is-open' );
		} );

		renderPreview();
		refreshCodes();
	} );
} )( jQuery );
