/**
 * Specs list: "Show more". The server renders every row with the button hidden, so the whole
 * list shows without JavaScript. Here the list collapses and the button appears.
 *
 * Elementor announces its frontend with a jQuery event, so we listen through jQuery when it's
 * there. Our own code never needs jQuery.
 */
( function () {
	function setup( list ) {
		var button = list.querySelector( ':scope > .clad-specs__more' );
		if ( ! button || list.dataset.cladReady ) {
			return;
		}
		list.dataset.cladReady = '1';

		function set( expanded ) {
			list.classList.toggle( 'is-collapsed', ! expanded );
			button.setAttribute( 'aria-expanded', expanded ? 'true' : 'false' );
			button.textContent = expanded ? button.dataset.less : button.dataset.more;
		}

		button.addEventListener( 'click', function () {
			set( button.getAttribute( 'aria-expanded' ) !== 'true' );
		} );
		set( false );
		button.hidden = false;
	}

	function init( root ) {
		var scope = root || document;
		if ( scope.matches && scope.matches( '.clad-specs' ) ) {
			setup( scope );
		}
		scope.querySelectorAll( '.clad-specs' ).forEach( setup );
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
