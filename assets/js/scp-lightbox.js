/**
 * Simple Custom Portfolio – lightweight, dependency-free lightbox.
 *
 * Progressive enhancement: every portfolio link already points at a real
 * image (or the project page). If this file fails to load or throws, the
 * browser simply follows that link – nothing breaks.
 *
 * Security: no server data is ever written with innerHTML. Titles and
 * captions use textContent; the description is cloned from markup that PHP
 * already filtered with wp_kses_post(); external links must be http(s).
 */
( function () {
	'use strict';

	var l10n = window.scpLightboxL10n || {};
	var SWIPE_THRESHOLD = 50; // px
	var ui = null;
	var state = { images: [], index: 0, trigger: null };

	function t( key, fallback ) {
		return typeof l10n[ key ] === 'string' ? l10n[ key ] : fallback;
	}

	function isSafeUrl( url ) {
		return typeof url === 'string' && /^https?:\/\//i.test( url );
	}

	/* ------------------------------------------------------------------
	 * Build the dialog once, lazily, on first open.
	 * ---------------------------------------------------------------- */
	function build() {
		if ( ui ) {
			return ui;
		}

		var root = document.createElement( 'div' );
		root.className = 'scp-lightbox';
		root.hidden = true;
		root.setAttribute( 'role', 'dialog' );
		root.setAttribute( 'aria-modal', 'true' );
		root.setAttribute( 'aria-labelledby', 'scp-lightbox-title' );

		// Static markup only – contains no user data.
		root.innerHTML =
			'<div class="scp-lightbox__backdrop" data-scp-close></div>' +
			'<div class="scp-lightbox__dialog">' +
				'<button type="button" class="scp-lightbox__close" data-scp-close><span aria-hidden="true">&times;</span></button>' +
				'<div class="scp-lightbox__stage">' +
					'<button type="button" class="scp-lightbox__nav scp-lightbox__nav--prev"><span aria-hidden="true">&#8249;</span></button>' +
					'<figure class="scp-lightbox__figure">' +
						'<img class="scp-lightbox__img" alt="" decoding="async">' +
						'<figcaption class="scp-lightbox__caption">' +
							'<span class="scp-lightbox__caption-text"></span> ' +
							'<a class="scp-lightbox__ext" target="_blank" rel="noopener noreferrer"></a>' +
						'</figcaption>' +
					'</figure>' +
					'<button type="button" class="scp-lightbox__nav scp-lightbox__nav--next"><span aria-hidden="true">&#8250;</span></button>' +
					'<div class="scp-lightbox__counter" aria-live="polite"></div>' +
				'</div>' +
				'<aside class="scp-lightbox__panel">' +
					'<p class="scp-lightbox__types"></p>' +
					'<h2 class="scp-lightbox__title" id="scp-lightbox-title"></h2>' +
					'<div class="scp-lightbox__desc"></div>' +
				'</aside>' +
			'</div>';

		document.body.appendChild( root );

		function q( sel ) {
			return root.querySelector( sel );
		}

		ui = {
			root: root,
			stage: q( '.scp-lightbox__stage' ),
			img: q( '.scp-lightbox__img' ),
			caption: q( '.scp-lightbox__caption' ),
			captionText: q( '.scp-lightbox__caption-text' ),
			ext: q( '.scp-lightbox__ext' ),
			prev: q( '.scp-lightbox__nav--prev' ),
			next: q( '.scp-lightbox__nav--next' ),
			counter: q( '.scp-lightbox__counter' ),
			panel: q( '.scp-lightbox__panel' ),
			types: q( '.scp-lightbox__types' ),
			title: q( '.scp-lightbox__title' ),
			desc: q( '.scp-lightbox__desc' ),
			close: q( '.scp-lightbox__close' )
		};

		// Translatable labels, set as attributes/text (never HTML).
		ui.close.setAttribute( 'aria-label', t( 'close', 'Close' ) );
		ui.prev.setAttribute( 'aria-label', t( 'prev', 'Previous image' ) );
		ui.next.setAttribute( 'aria-label', t( 'next', 'Next image' ) );
		ui.ext.textContent = t( 'visit', 'Visit link' );

		root.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-scp-close]' ) ) {
				close();
			}
		} );
		ui.prev.addEventListener( 'click', function () {
			go( -1 );
		} );
		ui.next.addEventListener( 'click', function () {
			go( 1 );
		} );

		function loaded() {
			ui.stage.classList.remove( 'is-loading' );
		}
		ui.img.addEventListener( 'load', loaded );
		ui.img.addEventListener( 'error', loaded );

		// Touch swipe: horizontal movement beyond the threshold changes image.
		var startX = 0;
		var startY = 0;
		var tracking = false;

		ui.stage.addEventListener( 'touchstart', function ( e ) {
			tracking = e.touches.length === 1;
			if ( tracking ) {
				startX = e.touches[ 0 ].clientX;
				startY = e.touches[ 0 ].clientY;
			}
		}, { passive: true } );

		ui.stage.addEventListener( 'touchend', function ( e ) {
			if ( ! tracking ) {
				return;
			}
			tracking = false;
			var dx = e.changedTouches[ 0 ].clientX - startX;
			var dy = e.changedTouches[ 0 ].clientY - startY;
			if ( Math.abs( dx ) > SWIPE_THRESHOLD && Math.abs( dx ) > Math.abs( dy ) ) {
				go( dx < 0 ? 1 : -1 );
			}
		}, { passive: true } );

		return ui;
	}

	/* ------------------------------------------------------------------
	 * Open / show / close
	 * ---------------------------------------------------------------- */
	function open( item, trigger ) {
		var images;
		try {
			images = JSON.parse( item.getAttribute( 'data-scp-images' ) || '[]' );
		} catch ( err ) {
			return false; // Bad data → let the link work normally.
		}
		if ( ! Array.isArray( images ) || ! images.length ) {
			return false; // No images → link goes to the project page.
		}

		build();

		state.images = images;
		state.index = 0;
		state.trigger = trigger;

		ui.title.textContent = item.getAttribute( 'data-scp-title' ) || '';

		var types = item.getAttribute( 'data-scp-types' ) || '';
		ui.types.textContent = types;
		ui.types.hidden = ! types;

		// Clone the server-rendered, kses-filtered description node by node.
		ui.desc.textContent = '';
		var source = item.querySelector( '.scp-item__description' );
		if ( source ) {
			Array.prototype.forEach.call( source.childNodes, function ( node ) {
				ui.desc.appendChild( node.cloneNode( true ) );
			} );
		}

		var multiple = images.length > 1;
		ui.prev.hidden = ! multiple;
		ui.next.hidden = ! multiple;
		ui.counter.hidden = ! multiple;

		show( 0 );

		ui.root.hidden = false;
		ui.panel.scrollTop = 0;
		document.documentElement.classList.add( 'scp-lightbox-open' );
		document.addEventListener( 'keydown', onKeydown );
		ui.close.focus();

		return true;
	}

	function show( index ) {
		var total = state.images.length;
		state.index = ( ( index % total ) + total ) % total;

		var img = state.images[ state.index ] || {};

		ui.stage.classList.add( 'is-loading' );
		ui.img.src = img.src || '';
		ui.img.alt = img.alt || '';
		if ( ui.img.complete ) {
			ui.stage.classList.remove( 'is-loading' );
		}

		ui.captionText.textContent = img.caption || '';

		if ( isSafeUrl( img.link ) ) {
			ui.ext.href = img.link;
			ui.ext.hidden = false;
		} else {
			ui.ext.removeAttribute( 'href' );
			ui.ext.hidden = true;
		}
		ui.caption.hidden = ! img.caption && ui.ext.hidden;

		ui.counter.textContent = t( 'counter', '%1$s of %2$s' )
			.replace( '%1$s', String( state.index + 1 ) )
			.replace( '%2$s', String( total ) );

		preload( state.index + 1 );
		preload( state.index - 1 );
	}

	function preload( index ) {
		var total = state.images.length;
		if ( total < 2 ) {
			return;
		}
		var next = state.images[ ( ( index % total ) + total ) % total ];
		if ( next && next.src ) {
			( new Image() ).src = next.src;
		}
	}

	function go( step ) {
		if ( state.images.length > 1 ) {
			show( state.index + step );
		}
	}

	function close() {
		if ( ! ui || ui.root.hidden ) {
			return;
		}
		ui.root.hidden = true;
		ui.img.removeAttribute( 'src' );
		document.documentElement.classList.remove( 'scp-lightbox-open' );
		document.removeEventListener( 'keydown', onKeydown );
		if ( state.trigger && typeof state.trigger.focus === 'function' ) {
			state.trigger.focus(); // Return focus for keyboard users.
		}
	}

	/* ------------------------------------------------------------------
	 * Keyboard: Esc, arrows, and a focus trap for Tab.
	 * ---------------------------------------------------------------- */
	function onKeydown( e ) {
		switch ( e.key ) {
			case 'Escape':
				e.preventDefault();
				close();
				break;
			case 'ArrowLeft':
				go( -1 );
				break;
			case 'ArrowRight':
				go( 1 );
				break;
			case 'Tab':
				trapFocus( e );
				break;
		}
	}

	function trapFocus( e ) {
		var nodes = Array.prototype.filter.call(
			ui.root.querySelectorAll( 'a[href], button, [tabindex]:not([tabindex="-1"])' ),
			function ( el ) {
				return ! el.hidden && el.offsetParent !== null;
			}
		);
		if ( ! nodes.length ) {
			return;
		}
		var first = nodes[ 0 ];
		var last = nodes[ nodes.length - 1 ];
		if ( e.shiftKey && document.activeElement === first ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && document.activeElement === last ) {
			e.preventDefault();
			first.focus();
		}
	}

	/* ------------------------------------------------------------------
	 * One delegated click listener for every portfolio on the page.
	 * ---------------------------------------------------------------- */
	document.addEventListener( 'click', function ( e ) {
		// Respect "open in new tab" and similar modified clicks.
		if ( e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) {
			return;
		}
		var trigger = e.target.closest ? e.target.closest( '[data-scp-open]' ) : null;
		var item = trigger ? trigger.closest( '.scp-item' ) : null;
		if ( ! item ) {
			return;
		}
		try {
			if ( open( item, trigger ) ) {
				e.preventDefault();
			}
		} catch ( err ) {
			// Any failure → fall back to the plain link.
			if ( window.console ) {
				window.console.error( '[Simple Custom Portfolio]', err );
			}
		}
	} );
}() );
