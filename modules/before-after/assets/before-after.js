/**
 * Before/after: the range input holds the position (arrow keys, screen readers); pointer input
 * moves it by dragging, by following the mouse, or by clicking, as the widget's setting says.
 * Without this script the comparison shows, still, at its starting position.
 *
 * Elementor announces its frontend with a jQuery event, so we listen through jQuery when it's
 * there. Our own code never needs jQuery.
 */
( function () {
	function setup( root ) {
		var range = root.querySelector( ':scope > .clad-ba__range' );
		if ( ! range || root.dataset.cladReady ) {
			return;
		}
		root.dataset.cladReady = '1';

		var vertical = root.classList.contains( 'clad-ba--vertical' );
		var move = root.dataset.move || 'drag';
		var dragging = false;

		function set( value ) {
			var v = Math.round( Math.min( 100, Math.max( 0, value ) ) );
			range.value = String( v );
			root.style.setProperty( '--clad-ba-pos', v + '%' );
			range.setAttribute( 'aria-valuetext', ( range.dataset.valuetext || '%d%' ).replace( '%d', String( v ) ) );
		}

		// Share of the before image at the pointer, from the start edge (mirrored in RTL) or the top.
		function at( event ) {
			var box = root.getBoundingClientRect();
			if ( vertical ) {
				return ( ( event.clientY - box.top ) / box.height ) * 100;
			}
			var share = ( event.clientX - box.left ) / box.width;
			return ( getComputedStyle( root ).direction === 'rtl' ? 1 - share : share ) * 100;
		}

		range.addEventListener( 'input', function () {
			set( Number( range.value ) );
		} );

		// Vertical: the down arrow moves the divider down, as it looks.
		range.addEventListener( 'keydown', function ( event ) {
			var step = { ArrowDown: 1, ArrowUp: -1, PageDown: 10, PageUp: -10 }[ event.key ];
			if ( vertical && step ) {
				event.preventDefault();
				set( Number( range.value ) + step );
			}
		} );

		root.addEventListener( 'pointerdown', function ( event ) {
			if ( event.button !== 0 ) {
				return;
			}
			// The default would move focus to the page; the range keeps it, so arrow keys go on.
			event.preventDefault();
			set( at( event ) );
			range.focus( { preventScroll: true } );
			if ( move !== 'click' ) {
				dragging = true;
				root.classList.add( 'is-dragging' );
				root.setPointerCapture( event.pointerId );
			}
		} );

		root.addEventListener( 'pointermove', function ( event ) {
			if ( dragging || ( move === 'hover' && event.pointerType === 'mouse' ) ) {
				set( at( event ) );
			}
		} );

		[ 'pointerup', 'pointercancel', 'lostpointercapture' ].forEach( function ( type ) {
			root.addEventListener( type, function () {
				dragging = false;
				root.classList.remove( 'is-dragging' );
			} );
		} );

		range.hidden = false;
		root.classList.add( 'is-ready' );
	}

	function init( scope ) {
		var root = scope || document;
		if ( root.matches && root.matches( '.clad-ba' ) ) {
			setup( root );
		}
		root.querySelectorAll( '.clad-ba' ).forEach( setup );
	}

	function hook() {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function ( $scope ) {
			init( $scope && $scope[ 0 ] );
		} );
	}

	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		hook();
	} else if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor/frontend/init', hook );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init();
		} );
	} else {
		init();
	}
} )();
