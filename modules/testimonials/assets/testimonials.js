/**
 * Testimonials: the carousel's arrows, dots, keys and mouse dragging. Scrolling, swiping and
 * snapping are the browser's own, and without this script every card can still be swiped to and
 * read; its controls stay hidden. The carousel moves only when the visitor moves it.
 *
 * Elementor announces its frontend with a jQuery event, so we listen through jQuery when it's
 * there. Our own code never needs jQuery.
 */
( function () {
	function calm() {
		return window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	}

	function setup( root ) {
		var list = root.querySelector( ':scope > .clad-tst__items' );
		if ( ! list || root.dataset.cladReady || ! root.classList.contains( 'clad-tst--carousel' ) ) {
			return;
		}
		root.dataset.cladReady = '1';
		root.classList.add( 'is-ready' );

		var nav = root.querySelector( ':scope > .clad-tst__nav' );
		var prev = root.querySelector( '.clad-tst__arrow--prev' );
		var next = root.querySelector( '.clad-tst__arrow--next' );
		var box = root.querySelector( ':scope > .clad-tst__dots' );
		var dots = box ? box.children : [];
		var items = list.children;
		// Where a click on an arrow, a dot or a key is taking the carousel. Its dot is the current
		// one until the scrolling stops, so the dots in between don't light up one after another.
		var aim = -1;
		var settle = 0;
		var ends = 'onscrollend' in window;
		var sent = 0;
		var drag = null;
		var dragged = false;

		function rtl() {
			return getComputedStyle( list ).direction === 'rtl';
		}

		function room() {
			return list.scrollWidth - list.clientWidth;
		}

		// One card and its gap.
		function step() {
			return items.length > 1 ? Math.abs( items[ 1 ].getBoundingClientRect().left - items[ 0 ].getBoundingClientRect().left ) : list.clientWidth;
		}

		// The first card in view, and the last card that can be first. That one comes from the room
		// to scroll, never from the cards wholly in view: those drop by one while a card is cut in
		// half mid-scroll, which would add a dot and then take it away.
		function first() {
			return Math.round( Math.abs( list.scrollLeft ) / ( step() || 1 ) );
		}

		function last() {
			return Math.max( 0, Math.round( room() / ( step() || 1 ) ) );
		}

		// Where it is, or where it's going: a second click while it moves goes on from there.
		function at() {
			return aim >= 0 ? aim : first();
		}

		// Whether it had to move.
		function go( index ) {
			var to = Math.min( last(), Math.max( 0, index ) );
			var left = to * step();
			var moves = Math.abs( Math.abs( list.scrollLeft ) - left ) > 1;
			if ( moves ) {
				aim = to;
				sent = Date.now();
				window.setTimeout( settled, 1050 );
				list.scrollTo( { left: rtl() ? -left : left, behavior: calm() ? 'auto' : 'smooth' } );
			}
			update();
			return moves;
		}

		// The arrows stay focusable at either end, so the keyboard isn't thrown out when one runs out.
		function update() {
			var can = room() > 1;
			var along = Math.abs( list.scrollLeft );
			var now = aim >= 0 ? aim : Math.min( first(), last() );
			if ( nav ) {
				nav.hidden = ! can;
			}
			if ( box ) {
				box.hidden = ! can;
			}
			if ( can ) {
				list.tabIndex = 0;
			} else {
				list.removeAttribute( 'tabindex' );
			}
			if ( prev ) {
				prev.setAttribute( 'aria-disabled', String( along <= 1 ) );
				next.setAttribute( 'aria-disabled', String( along >= room() - 1 ) );
			}
			// Only what changes is written, since this runs on every frame of a scroll.
			var end = last();
			Array.prototype.forEach.call( dots, function ( dot, i ) {
				if ( dot.hidden !== i > end ) {
					dot.hidden = i > end;
				}
				if ( i === now && ! dot.hasAttribute( 'aria-current' ) ) {
					dot.setAttribute( 'aria-current', 'true' );
				} else if ( i !== now && dot.hasAttribute( 'aria-current' ) ) {
					dot.removeAttribute( 'aria-current' );
				}
			} );
		}

		// Scrolling has stopped: snapping comes back after a drag, and the dots follow the cards again.
		// Browsers without the scrollend event take a pause in the scroll events for it.
		// A scrollend from before the move (the end of a drag, say) can arrive after it has begun: for
		// a second, only arriving counts.
		function settled() {
			if ( aim >= 0 && Math.abs( Math.abs( list.scrollLeft ) - aim * step() ) > 1 && Date.now() - sent < 1000 ) {
				return;
			}
			aim = -1;
			if ( ! drag ) {
				list.style.scrollSnapType = '';
			}
			update();
		}

		if ( prev ) {
			prev.addEventListener( 'click', function () {
				go( at() - 1 );
			} );
			next.addEventListener( 'click', function () {
				go( at() + 1 );
			} );
		}
		Array.prototype.forEach.call( dots, function ( dot, i ) {
			dot.addEventListener( 'click', function () {
				go( i );
			} );
		} );

		list.addEventListener( 'keydown', function ( event ) {
			var key = event.key;
			if ( event.target !== list || room() <= 1 || ( key !== 'ArrowLeft' && key !== 'ArrowRight' && key !== 'Home' && key !== 'End' ) ) {
				return;
			}
			event.preventDefault();
			if ( key === 'Home' || key === 'End' ) {
				go( key === 'End' ? last() : 0 );
			} else {
				go( at() + ( ( key === 'ArrowRight' ) !== rtl() ? 1 : -1 ) );
			}
		} );

		// A mouse drags the cards, as a finger swipes them. It starts only once the pointer has moved
		// a few pixels, so a plain click still selects text or follows a link. On letting go, the
		// carousel settles on the nearest card, or on the next one in the drag's direction once the
		// drag has gone a sixth of a card.
		list.addEventListener( 'pointerdown', function ( event ) {
			if ( event.pointerType !== 'mouse' || event.button !== 0 || room() <= 1 ) {
				return;
			}
			drag = { id: event.pointerId, x: event.clientX, left: list.scrollLeft, from: first(), on: false };
			dragged = false;
		} );

		list.addEventListener( 'pointermove', function ( event ) {
			if ( ! drag || event.pointerId !== drag.id ) {
				return;
			}
			var moved = event.clientX - drag.x;
			if ( ! drag.on && Math.abs( moved ) > 5 ) {
				drag.on = true;
				dragged = true;
				list.setPointerCapture( drag.id );
				list.style.scrollSnapType = 'none';
				root.classList.add( 'is-dragging' );
				window.getSelection().removeAllRanges();
			}
			if ( drag.on ) {
				list.scrollLeft = drag.left - moved;
			}
		} );

		function drop( event ) {
			if ( ! drag || event.pointerId !== drag.id ) {
				return;
			}
			var was = drag;
			drag = null;
			if ( ! was.on ) {
				return;
			}
			root.classList.remove( 'is-dragging' );
			var gone = Math.abs( list.scrollLeft ) - Math.abs( was.left );
			var to = first();
			if ( to === was.from && Math.abs( gone ) > step() / 6 ) {
				to += gone > 0 ? 1 : -1;
			}
			if ( ! go( to ) ) {
				settled();
			}
			// The click that follows this release, if any, comes before this runs.
			window.setTimeout( function () {
				dragged = false;
			} );
		}

		list.addEventListener( 'pointerup', drop );
		list.addEventListener( 'pointercancel', drop );

		// A drag that ends on a link doesn't follow it, and photos and links aren't dragged out.
		list.addEventListener(
			'click',
			function ( event ) {
				if ( dragged ) {
					dragged = false;
					event.preventDefault();
					event.stopPropagation();
				}
			},
			true
		);
		list.addEventListener( 'dragstart', function ( event ) {
			event.preventDefault();
		} );

		list.addEventListener(
			'scroll',
			function () {
				update();
				if ( ! ends ) {
					window.clearTimeout( settle );
					settle = window.setTimeout( settled, 150 );
				}
			},
			{ passive: true }
		);
		// The list reaches past the cards by its side padding, so their shadows aren't cut. Where the
		// carousel meets the edge of the page, that room would let the page scroll sideways: there
		// the carousel is clipped at its own edges, which cuts only what's off the screen anyway.
		function edge() {
			var bounds = root.getBoundingClientRect();
			var spare = parseFloat( getComputedStyle( list ).paddingLeft ) || 0;
			var page = document.documentElement.clientWidth;
			root.classList.toggle( 'is-flush', bounds.left < spare || page - bounds.right < spare );
		}

		function resized() {
			edge();
			update();
		}

		list.addEventListener( 'scrollend', settled );
		if ( window.ResizeObserver ) {
			new ResizeObserver( resized ).observe( list );
		} else {
			window.addEventListener( 'resize', resized );
		}
		resized();
	}

	function init( scope ) {
		var root = scope || document;
		if ( root.matches && root.matches( '.clad-tst' ) ) {
			setup( root );
		}
		root.querySelectorAll( '.clad-tst' ).forEach( setup );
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
