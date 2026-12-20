/**
 * Accordion and FAQ. The items are <details>, which the browser opens and closes, with no script;
 * this adds what it doesn't do:
 * - the arrow keys, Home and End move between titles (the WAI accordion pattern);
 * - a link to an item (#shipping), or to something inside one, opens it, on load and on a click;
 * - printing opens every item, and closes again those it opened;
 * - one open at a time, in browsers too old for the <details name> grouping.
 *
 * Elementor announces its frontend with a jQuery event, so we listen through jQuery when it's
 * there. Our own code never needs jQuery.
 */
( function () {
	var grouped = 'name' in document.createElement( 'details' );

	function titles( root ) {
		return root.querySelectorAll( ':scope > .clad-acc__item > .clad-acc__title' );
	}

	function setup( root ) {
		if ( root.dataset.cladReady ) {
			return;
		}
		root.dataset.cladReady = '1';

		root.addEventListener( 'keydown', function ( event ) {
			var list = Array.prototype.slice.call( titles( root ) );
			var at = list.indexOf( event.target );
			if ( at < 0 || event.altKey || event.ctrlKey || event.metaKey ) {
				return;
			}
			var to = { ArrowDown: at + 1, ArrowUp: at - 1, Home: 0, End: list.length - 1 }[ event.key ];
			if ( to === undefined ) {
				return;
			}
			event.preventDefault();
			list[ ( to + list.length ) % list.length ].focus();
		} );

		// The search box keeps the items whose title or text holds every word typed.
		var box = root.querySelector( ':scope > .clad-acc__search' );
		if ( box ) {
			var input = box.querySelector( 'input' );
			var status = box.querySelector( '.clad-acc__found' );
			var items = root.querySelectorAll( ':scope > .clad-acc__item' );
			box.hidden = false;
			input.addEventListener( 'input', function () {
				var words = input.value.toLowerCase().split( /\s+/ ).filter( Boolean );
				var count = 0;
				items.forEach( function ( item ) {
					var text = item.textContent.toLowerCase();
					var match = words.every( function ( word ) {
						return text.indexOf( word ) !== -1;
					} );
					item.hidden = ! match;
					count += match ? 1 : 0;
				} );
				status.textContent = ! words.length ? '' : ( count ? box.dataset.found.replace( '%1$s', count ).replace( '%2$s', items.length ) : box.dataset.none );
			} );
		}

		if ( ! grouped ) {
			// The toggle event doesn't bubble: listen in the capture phase.
			root.addEventListener( 'toggle', function ( event ) {
				var item = event.target;
				var name = item.getAttribute( 'name' );
				if ( ! item.open || ! name || item.parentNode !== root ) {
					return;
				}
				root.querySelectorAll( ':scope > .clad-acc__item[open]' ).forEach( function ( other ) {
					if ( other !== item && other.getAttribute( 'name' ) === name ) {
						other.open = false;
					}
				} );
			}, true );
		}
	}

	// Opens the item a link points to, or the one holding what it points to, then shows it.
	function follow() {
		var id = decodeURIComponent( location.hash.slice( 1 ) );
		var target = id && document.getElementById( id );
		var item = target && target.closest( '.clad-acc__item' );
		if ( ! item ) {
			return;
		}
		for ( var at = item; at; at = at.parentElement && at.parentElement.closest( '.clad-acc__item' ) ) {
			at.open = true;
		}
		target.scrollIntoView( { block: 'start' } );
	}

	// Each item's state before printing: grouped items would close each other as they open, so
	// they print ungrouped, then get their group back.
	var printed = [];
	window.addEventListener( 'beforeprint', function () {
		document.querySelectorAll( '.clad-acc__item' ).forEach( function ( item ) {
			printed.push( { item: item, open: item.open, name: item.getAttribute( 'name' ) } );
			item.removeAttribute( 'name' );
			item.open = true;
		} );
	} );
	window.addEventListener( 'afterprint', function () {
		printed.forEach( function ( was ) {
			was.item.open = was.open;
		} );
		printed.forEach( function ( was ) {
			if ( was.name ) {
				was.item.setAttribute( 'name', was.name );
			}
		} );
		printed = [];
	} );
	window.addEventListener( 'hashchange', follow );

	function init( scope ) {
		var root = scope || document;
		if ( root.matches && root.matches( '.clad-acc' ) ) {
			setup( root );
		}
		root.querySelectorAll( '.clad-acc' ).forEach( setup );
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

	function start() {
		init();
		follow();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
