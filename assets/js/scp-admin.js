/**
 * Simple Custom Portfolio – "Project Images" meta box.
 * Media modal (multi-select), sortable rows, remove buttons.
 */
jQuery( function ( $ ) {
	'use strict';

	var $list = $( '#scp-gallery-list' );
	var $empty = $( '.scp-gallery-empty' );
	var template = $( '#tmpl-scp-gallery-row' ).html() || '';
	var counter = Date.now(); // Unique keys for new rows.
	var frame = null;
	var l10n = window.scpAdmin || {};

	if ( ! $list.length ) {
		return;
	}

	function toggleEmpty() {
		$empty.prop( 'hidden', $list.children().length > 0 );
	}

	// Drag-and-drop ordering. DOM order = saved order.
	$list.sortable( {
		handle: '.scp-gallery-handle',
		placeholder: 'scp-gallery-placeholder',
		forcePlaceholderSize: true
	} );

	$( '#scp-gallery-add' ).on( 'click', function ( e ) {
		e.preventDefault();

		if ( ! frame ) {
			frame = wp.media( {
				title: l10n.frameTitle || 'Select images',
				button: { text: l10n.frameButton || 'Add' },
				library: { type: 'image' },
				multiple: 'add'
			} );

			// Start each visit with an empty selection to avoid duplicates.
			frame.on( 'open', function () {
				frame.state().get( 'selection' ).reset();
			} );

			frame.on( 'select', function () {
				frame.state().get( 'selection' ).each( function ( attachment ) {
					var data = attachment.toJSON();
					var thumb = ( data.sizes && data.sizes.thumbnail ) ? data.sizes.thumbnail.url : data.url;
					var $row = $( $.parseHTML( template.replace( /__INDEX__/g, String( counter++ ) ).trim() ) );

					$row.find( '.scp-gallery-id' ).val( data.id );
					$( '<img>', { src: thumb, alt: '' } ).appendTo( $row.find( '.scp-gallery-thumb' ) );
					// Pre-fill with the Media Library caption (editable).
					$row.find( '.scp-gallery-desc' ).val( data.caption || '' );

					$list.append( $row );
				} );
				toggleEmpty();
			} );
		}

		frame.open();
	} );

	$list.on( 'click', '.scp-gallery-remove', function ( e ) {
		e.preventDefault();
		$( this ).closest( '.scp-gallery-row' ).remove();
		toggleEmpty();
	} );
} );
