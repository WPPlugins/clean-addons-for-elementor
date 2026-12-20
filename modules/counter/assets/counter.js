/**
 * Counter. The page already holds the final number, formatted by the server, and the stylesheet
 * shows the first value in its place while a script can play. This plays the count once, when most
 * of the number is in view, slowing down at the end, then shows the server's number again. For
 * visitors who ask their device for less motion, and in browsers without IntersectionObserver, it
 * shows the number straight away.
 *
 * Elementor announces its frontend with a jQuery event, so we listen through jQuery when it's
 * there. Our own code never needs jQuery.
 */
( function () {
	var calm = window.matchMedia ? window.matchMedia( '(prefers-reduced-motion: reduce)' ) : null;
	var seen = 'IntersectionObserver' in window ? new window.IntersectionObserver( function ( entries ) {
		entries.forEach( function ( entry ) {
			if ( entry.isIntersecting ) {
				seen.unobserve( entry.target );
				play( entry.target );
			}
		} );
	}, { threshold: 0.6 } ) : null;

	// A step of the count, written as the server writes the number (Widget::format()).
	function write( n, decimals, group, point ) {
		var parts = Math.abs( n ).toFixed( decimals ).split( '.' );
		var text = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, group ) + ( parts[ 1 ] ? point + parts[ 1 ] : '' );
		return ( n < 0 && /[1-9]/.test( text ) ? '-' : '' ) + text;
	}

	function done( value ) {
		value.classList.add( 'is-done' );
	}

	function play( value ) {
		var data = value.dataset;
		var from = parseFloat( data.from ) || 0;
		var to = parseFloat( data.to ) || 0;
		var decimals = parseInt( data.decimals, 10 ) || 0;
		var duration = parseInt( data.duration, 10 ) || 2000;
		var count = value.querySelector( '.clad-counter__count' );
		// Each step changes the digits in the text that's there. Putting new text in its place would
		// change the page's elements, which Elementor answers by searching the whole page for anchor
		// links again: every frame, with every counter, it took seconds on a long page.
		var digits = count.firstChild && 3 === count.firstChild.nodeType ? count.firstChild : count.appendChild( document.createTextNode( '' ) );
		var start = null;

		function frame( now ) {
			start = start === null ? now : start;
			var progress = Math.min( 1, ( now - start ) / duration );
			var eased = 1 - Math.pow( 1 - progress, 3 );
			digits.data = write( from + ( to - from ) * eased, decimals, data.group || '', data.point || '.' );
			if ( progress < 1 ) {
				window.requestAnimationFrame( frame );
			} else {
				done( value );
			}
		}
		window.requestAnimationFrame( frame );
	}

	function setup( value ) {
		if ( value.cladCounter ) {
			return;
		}
		value.cladCounter = true;
		value.classList.add( 'is-ready' );
		if ( ! seen || ( calm && calm.matches ) ) {
			done( value );
			return;
		}
		seen.observe( value );
	}

	function init( scope ) {
		( scope || document ).querySelectorAll( '.clad-counter__value' ).forEach( setup );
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

	// The script is deferred: the counters are all in the page by now.
	init();
} )();
