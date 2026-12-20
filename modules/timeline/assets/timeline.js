/**
 * Timeline: the arrows and keys of the horizontal layout, and the optional reveal on scroll. Scrolling
 * and swiping are the browser's own, and without this script every item shows.
 *
 * Elementor announces its frontend with a jQuery event, so we listen through jQuery when it's
 * there. Our own code never needs jQuery.
 */
( function () {
	function calm() {
		return window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}

	function scroller( root, list ) {
		var nav = root.querySelector( ':scope > .clad-timeline__nav' );
		var prev = nav.querySelector( '.clad-timeline__arrow--prev' );
		var next = nav.querySelector( '.clad-timeline__arrow--next' );

		function rtl() {
			return getComputedStyle( list ).direction === 'rtl';
		}

		function scrollable() {
			return getComputedStyle( list ).overflowX !== 'visible' && list.scrollWidth > list.clientWidth + 1;
		}

		// Whether an item is wholly in view. Scroll snapping can stop a few pixels short of the very end
		// at some widths, with the last item already in view: that end counts as reached.
		function seen( item ) {
			var box = list.getBoundingClientRect();
			var edge = item ? item.getBoundingClientRect() : box;
			return edge.left >= box.left - 1 && edge.right <= box.right + 1;
		}

		// The arrows stay focusable at either end, so the keyboard isn't thrown out when one runs out.
		function update() {
			var can = scrollable();
			var along = Math.abs( list.scrollLeft );
			nav.hidden = ! can;
			if ( can ) {
				list.tabIndex = 0;
			} else {
				list.removeAttribute( 'tabindex' );
			}
			prev.setAttribute( 'aria-disabled', String( along <= 1 || seen( list.firstElementChild ) ) );
			next.setAttribute( 'aria-disabled', String( along + list.clientWidth >= list.scrollWidth - 1 || seen( list.lastElementChild ) ) );
		}

		// One item's width and gap, towards the end of the list (forward) or its start.
		function move( forward ) {
			var items = list.children;
			var step = items.length > 1 ? Math.abs( items[ 1 ].getBoundingClientRect().left - items[ 0 ].getBoundingClientRect().left ) : list.clientWidth;
			var sign = forward !== rtl() ? 1 : -1;
			list.scrollBy( { left: sign * step, behavior: calm() ? 'auto' : 'smooth' } );
		}

		function jump( toEnd ) {
			var far = list.scrollWidth - list.clientWidth;
			list.scrollTo( { left: toEnd ? ( rtl() ? -far : far ) : 0, behavior: calm() ? 'auto' : 'smooth' } );
		}

		prev.addEventListener( 'click', function () {
			move( false );
		} );
		next.addEventListener( 'click', function () {
			move( true );
		} );

		list.addEventListener( 'keydown', function ( event ) {
			var key = event.key;
			if ( ! scrollable() || ( key !== 'ArrowLeft' && key !== 'ArrowRight' && key !== 'Home' && key !== 'End' ) ) {
				return;
			}
			event.preventDefault();
			if ( key === 'Home' || key === 'End' ) {
				jump( key === 'End' );
			} else {
				move( ( key === 'ArrowRight' ) !== rtl() );
			}
		} );

		list.addEventListener( 'scroll', update, { passive: true } );
		if ( window.ResizeObserver ) {
			new ResizeObserver( update ).observe( list );
		} else {
			window.addEventListener( 'resize', update );
		}
		update();
	}

	// Hidden only once the script runs, and shown a little before an item is fully in view.
	function reveal( root, list ) {
		var editing = document.body.classList.contains( 'elementor-editor-active' );
		if ( ! root.dataset.reveal || editing || calm() || ! window.IntersectionObserver ) {
			return;
		}
		var watcher = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					entry.target.classList.add( 'is-seen' );
					watcher.unobserve( entry.target );
				}
			} );
		}, { rootMargin: '0px 0px -10% 0px' } );
		root.classList.add( 'is-revealing' );
		Array.prototype.forEach.call( list.children, function ( item ) {
			watcher.observe( item );
		} );
	}

	function setup( root ) {
		var list = root.querySelector( ':scope > .clad-timeline__items' );
		if ( ! list || root.dataset.cladReady ) {
			return;
		}
		root.dataset.cladReady = '1';
		scroller( root, list );
		reveal( root, list );
	}

	function init( scope ) {
		var root = scope || document;
		if ( root.matches && root.matches( '.clad-timeline' ) ) {
			setup( root );
		}
		root.querySelectorAll( '.clad-timeline' ).forEach( setup );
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
