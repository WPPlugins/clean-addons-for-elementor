/**
 * Tabs. Each panel is a <details> in one `name` group and each tab a link to its panel, so the
 * browser already opens a panel from its tab, its title (as an accordion) or its search. This adds:
 * - where the tabs show, the WAI tabs pattern: tab roles and states, one stop for the tab list,
 *   the arrow keys, Home and End choosing a tab, a click choosing it without scrolling;
 * - a tab's link name in the address once it's chosen, and a link to it opening it, on load and
 *   on a click, with the tabs in view;
 * - printing shows every panel, then puts them back;
 * - one open at a time, in browsers too old for the <details name> grouping.
 *
 * Whether tabs or an accordion show is the stylesheet's call, per device: this reads it from the
 * tab list's display. Elementor announces its frontend with a jQuery event, so we listen through
 * jQuery when it's there. Our own code never needs jQuery.
 */
( function () {
	var grouped = 'name' in document.createElement( 'details' );

	function isOpen( item ) {
		return item.open;
	}

	function setup( root ) {
		if ( root.cladTabs ) {
			return;
		}
		var list = root.querySelector( ':scope > .clad-tabs__list' );
		var tabs = Array.prototype.slice.call( list.children );
		var items = Array.prototype.slice.call( root.querySelectorAll( ':scope > .clad-tabs__panels > .clad-tabs__item' ) );
		var panels = items.map( function ( item ) {
			return item.querySelector( ':scope > .clad-tabs__panel' );
		} );
		var vertical = ! root.classList.contains( 'clad-tabs--top' );
		var current = Math.max( 0, items.findIndex( isOpen ) );
		var asTabs = null;

		// Roles and states where the tabs show; none where the widget is an accordion, whose
		// titles are the browser's own disclosures.
		function apply() {
			var tabbed = getComputedStyle( list ).display !== 'none';
			// Tabs always show a panel: back from an accordion with every panel closed, the last one.
			if ( tabbed && ! items.some( isOpen ) ) {
				items[ current ].open = true;
			}
			root.classList.toggle( 'is-accordion', ! tabbed );
			if ( tabbed ) {
				list.setAttribute( 'role', 'tablist' );
				list.setAttribute( 'aria-orientation', vertical ? 'vertical' : 'horizontal' );
			} else {
				list.removeAttribute( 'role' );
				list.removeAttribute( 'aria-orientation' );
			}
			tabs.forEach( function ( tab, i ) {
				var on = i === current;
				if ( tabbed ) {
					tab.setAttribute( 'role', 'tab' );
					tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
					tab.setAttribute( 'aria-controls', panels[ i ].id );
					tab.tabIndex = on ? 0 : -1;
					panels[ i ].setAttribute( 'role', 'tabpanel' );
					panels[ i ].setAttribute( 'aria-labelledby', tab.id );
					panels[ i ].tabIndex = 0;
				} else {
					[ 'role', 'aria-selected', 'aria-controls', 'tabindex' ].forEach( function ( name ) {
						tab.removeAttribute( name );
					} );
					[ 'role', 'aria-labelledby', 'tabindex' ].forEach( function ( name ) {
						panels[ i ].removeAttribute( name );
					} );
				}
			} );
			asTabs = tabbed;
		}

		function choose( i, focus ) {
			if ( i !== current || ! items[ i ].open ) {
				items[ i ].classList.add( 'is-entering' );
				items[ i ].open = true;
			}
			current = i;
			if ( ! grouped ) {
				items.forEach( function ( item, n ) {
					item.open = n === i;
				} );
			}
			apply();
			if ( focus ) {
				tabs[ i ].focus();
			}
			// Shares the tab: its link name in the address, without a jump or a history entry.
			if ( tabs[ i ].hasAttribute( 'data-link' ) && window.history.replaceState ) {
				window.history.replaceState( null, '', '#' + panels[ i ].id );
			}
		}

		// Taken on the way down and kept here: themes that scroll smoothly to anchors (Kadence by
		// default, among others) bind every link with a #, and would scroll the page to the panel.
		list.addEventListener(
			'click',
			function ( event ) {
				var at = tabs.indexOf( event.target.closest( '.clad-tabs__tab' ) );
				if ( at < 0 ) {
					return;
				}
				event.preventDefault();
				event.stopPropagation();
				choose( at, false );
			},
			true
		);

		list.addEventListener( 'keydown', function ( event ) {
			var at = tabs.indexOf( event.target );
			if ( at < 0 || event.altKey || event.ctrlKey || event.metaKey ) {
				return;
			}
			var back = getComputedStyle( root ).direction === 'rtl' && ! vertical ? 1 : -1;
			var keys = vertical ? { ArrowDown: at + 1, ArrowUp: at - 1 } : { ArrowRight: at - back, ArrowLeft: at + back };
			keys.Home = 0;
			keys.End = tabs.length - 1;
			var to = keys[ event.key ];
			if ( to === undefined ) {
				// Space chooses a tab, as on a button; Enter follows the link, which the click handles.
				if ( event.key === ' ' ) {
					event.preventDefault();
					choose( at, true );
				}
				return;
			}
			event.preventDefault();
			choose( ( to + tabs.length ) % tabs.length, true );
		} );

		// A panel the browser opened (from its title, its search or a link inside it) becomes the
		// chosen tab. The toggle event doesn't bubble: listen in the capture phase.
		// Opening one closes the other first, and the events come later, so this reads which is open
		// now rather than trusting the event's order.
		root.addEventListener( 'toggle', function ( event ) {
			var at = items.indexOf( event.target );
			if ( at < 0 ) {
				return;
			}
			if ( ! grouped && event.target.open ) {
				items.forEach( function ( item, n ) {
					item.open = n === at;
				} );
			}
			var open = items.findIndex( isOpen );
			if ( open >= 0 ) {
				current = open;
			}
			apply();
		}, true );

		items.forEach( function ( item ) {
			item.addEventListener( 'animationend', function () {
				item.classList.remove( 'is-entering' );
			} );
		} );

		// The tabs or the accordion, as the stylesheet decides per device.
		var pending = false;
		window.addEventListener( 'resize', function () {
			if ( pending ) {
				return;
			}
			pending = true;
			window.requestAnimationFrame( function () {
				pending = false;
				if ( ( getComputedStyle( list ).display !== 'none' ) !== asTabs ) {
					apply();
				}
			} );
		} );

		root.cladTabs = { choose: choose, items: items };
		apply();
	}

	// Opens the tab a link points to, or the one holding what it points to, with its tabs in view.
	function follow() {
		var id = decodeURIComponent( location.hash.slice( 1 ) );
		var target = id && document.getElementById( id );
		var item = target && target.closest( '.clad-tabs__item' );
		if ( ! item ) {
			return;
		}
		var top = null;
		for ( var at = item; at; at = at.parentElement && at.parentElement.closest( '.clad-tabs__item' ) ) {
			var root = at.closest( '.clad-tabs' );
			setup( root );
			root.cladTabs.choose( root.cladTabs.items.indexOf( at ), false );
			top = root;
		}
		// The panel itself: show the tabs above it. Something inside it: show that.
		( target.classList.contains( 'clad-tabs__panel' ) && ! top.classList.contains( 'is-accordion' ) ? top : target ).scrollIntoView( { block: 'start' } );
	}

	var printed = [];
	window.addEventListener( 'beforeprint', function () {
		document.querySelectorAll( '.clad-tabs__item' ).forEach( function ( item ) {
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
		if ( root.matches && root.matches( '.clad-tabs' ) ) {
			setup( root );
		}
		root.querySelectorAll( '.clad-tabs' ).forEach( setup );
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
