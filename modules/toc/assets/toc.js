/**
 * Table of contents: reads the page's headings, gives those without an id a readable one, builds
 * the lists and shows the `nav` the server rendered hidden. Links scroll to their heading (with
 * the widget's offset, smoothly unless reduced motion is asked for), update the address and move
 * focus to the heading; the current section is highlighted while scrolling. In the editor the
 * list follows the page as it changes.
 *
 * Elementor announces its frontend with a jQuery event, so we listen through jQuery when it's
 * there. Our own code never needs jQuery.
 */
( function () {
	// Never listed: navigation (this one included), the header, footer and sidebars.
	var SKIP = 'nav, header, footer, aside, [role="navigation"], [role="banner"], [role="contentinfo"], [role="complementary"], .elementor-location-header, .elementor-location-footer, .clad-toc-skip';
	var ROMAN = [ [ 1000, 'm' ], [ 900, 'cm' ], [ 500, 'd' ], [ 400, 'cd' ], [ 100, 'c' ], [ 90, 'xc' ], [ 50, 'l' ], [ 40, 'xl' ], [ 10, 'x' ], [ 9, 'ix' ], [ 5, 'v' ], [ 4, 'iv' ], [ 1, 'i' ] ];

	function editing() {
		return document.body.classList.contains( 'elementor-editor-active' );
	}

	function roman( n ) {
		var out = '';
		ROMAN.forEach( function ( pair ) {
			while ( n >= pair[ 0 ] ) {
				out += pair[ 1 ];
				n -= pair[ 0 ];
			}
		} );
		return out;
	}

	// Readable anchors: lower case, accents dropped, any script kept, words joined by hyphens.
	function slug( text ) {
		var s = text.toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' ).normalize( 'NFC' );
		s = s.replace( /[^\p{L}\p{M}\p{N}]+/gu, '-' ).replace( /^-+|-+$/g, '' );
		return s || 'section';
	}

	function unique( base, heading ) {
		var id = base;
		var n = 2;
		var other;
		while ( ( other = document.getElementById( id ) ) && other !== heading ) {
			id = base + '-' + n++;
		}
		return id;
	}

	// "Step *" matches "Step 1" and "Step two"; letter case doesn't matter.
	function patterns( text ) {
		return text.split( '\n' ).map( function ( line ) {
			return line.trim();
		} ).filter( Boolean ).map( function ( line ) {
			var parts = line.split( '*' ).map( function ( part ) {
				return part.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
			} );
			return new RegExp( '^' + parts.join( '.*' ) + '$', 'i' );
		} );
	}

	// The page's main content, or the elements the "Look in" selector names.
	function scopes( root ) {
		if ( root.dataset.container ) {
			try {
				var found = document.querySelectorAll( root.dataset.container );
				if ( found.length ) {
					return Array.prototype.slice.call( found );
				}
			} catch ( e ) {}
		}
		return [ document.querySelector( 'main, [role="main"]' ) || document.body ];
	}

	function matches( node, selector ) {
		try {
			return !! ( selector && node.closest( selector ) );
		} catch ( e ) {
			return false;
		}
	}

	function collect( root ) {
		var from = Number( root.dataset.from ) || 2;
		var to = Number( root.dataset.to ) || 4;
		var levels = [];
		for ( var l = from; l <= to; l++ ) {
			levels.push( 'h' + l );
		}
		var within = scopes( root );
		var skipText = patterns( root.dataset.exclude || '' );
		var items = [];
		document.querySelectorAll( levels.join( ',' ) ).forEach( function ( heading ) {
			var text = heading.textContent.replace( /\s+/g, ' ' ).trim();
			if (
				! text ||
				! within.some( function ( scope ) {
					return scope.contains( heading );
				} ) ||
				heading.closest( SKIP ) ||
				matches( heading, root.dataset.excludeSelector ) ||
				// Not shown (on this screen size, or in a closed panel): nothing to scroll to.
				! heading.getClientRects().length ||
				skipText.some( function ( re ) {
					return re.test( text );
				} )
			) {
				return;
			}
			items.push( { el: heading, level: Number( heading.tagName.charAt( 1 ) ), text: text } );
		} );
		return items;
	}

	function list() {
		var ol = document.createElement( 'ol' );
		ol.className = 'clad-toc__list';
		// Safari drops list semantics when the markers are removed.
		ol.setAttribute( 'role', 'list' );
		return ol;
	}

	function number( style, path, suffix ) {
		var n = path[ path.length - 1 ];
		var text = String( n );
		if ( style === 'nested' ) {
			text = path.join( '.' );
		} else if ( style === 'roman' ) {
			text = path.length > 1 ? roman( n ) : roman( n ).toUpperCase();
		}
		return text + suffix;
	}

	// Nested lists follow the heading levels; a skipped level (H2 then H4) nests one step, and a
	// heading between two levels (H2, H4, then H3) joins the deeper list.
	function build( root, items ) {
		var nested = root.dataset.hierarchy !== '0';
		var style = root.dataset.numbering || 'none';
		var suffix = root.dataset.suffix || '';
		var top = list();
		var stack = [ { level: 0, list: top, li: null, count: 0 } ];

		items.forEach( function ( item ) {
			var cur = stack[ stack.length - 1 ];
			if ( nested && ! cur.level ) {
				cur.level = item.level;
			} else if ( nested && item.level > cur.level ) {
				var sub = list();
				cur.li.appendChild( sub );
				cur = { level: item.level, list: sub, li: null, count: 0 };
				stack.push( cur );
			} else if ( nested ) {
				while ( stack.length > 1 && item.level < cur.level ) {
					var popped = stack.pop();
					cur = stack[ stack.length - 1 ];
					if ( item.level > cur.level ) {
						popped.level = item.level;
						stack.push( popped );
						cur = popped;
						break;
					}
				}
			}
			cur.count++;

			var li = document.createElement( 'li' );
			li.className = 'clad-toc__item';
			var link = document.createElement( 'a' );
			link.className = 'clad-toc__link';
			link.setAttribute( 'href', '#' + item.el.id );
			if ( style !== 'none' ) {
				var span = document.createElement( 'span' );
				span.className = 'clad-toc__number';
				span.textContent = number(
					style,
					stack.map( function ( entry ) {
						return entry.count;
					} ),
					suffix
				);
				link.appendChild( span );
				link.appendChild( document.createTextNode( ' ' ) );
			}
			link.appendChild( document.createTextNode( item.text ) );
			li.appendChild( link );
			cur.list.appendChild( li );
			cur.li = li;
			item.link = link;
		} );
		return top;
	}

	function setup( root ) {
		var body = root.querySelector( ':scope > .clad-toc__body' );
		if ( ! body || root.dataset.cladReady ) {
			return;
		}
		root.dataset.cladReady = '1';

		var items = [];
		var current = null;
		var offset = 0;
		var padding = 0;
		var ticking = false;
		var probe = document.createElement( 'span' );
		probe.className = 'clad-toc__probe';
		probe.setAttribute( 'aria-hidden', 'true' );

		// The offset setting in pixels, whatever its unit and the screen size. Headings land below
		// the page's own scroll padding too (WordPress sets it for its toolbar; some themes for a
		// sticky header), so the highlight line counts it.
		function measure() {
			root.appendChild( probe );
			offset = probe.offsetHeight;
			probe.remove();
			padding = parseFloat( getComputedStyle( document.documentElement ).scrollPaddingTop ) || 0;
			items.forEach( function ( item ) {
				item.el.style.scrollMarginTop = offset ? offset + 'px' : '';
			} );
		}

		function activate( item ) {
			if ( item === current ) {
				return;
			}
			if ( current ) {
				current.link.classList.remove( 'is-active' );
				current.link.removeAttribute( 'aria-current' );
			}
			current = item;
			if ( ! item ) {
				return;
			}
			item.link.classList.add( 'is-active' );
			item.link.setAttribute( 'aria-current', 'location' );
			// A sticky list taller than the screen scrolls itself to keep the current link in view.
			if ( root.scrollHeight > root.clientHeight ) {
				var box = root.getBoundingClientRect();
				var at = item.link.getBoundingClientRect();
				if ( at.top < box.top ) {
					root.scrollTop -= box.top - at.top;
				} else if ( at.bottom > box.bottom ) {
					root.scrollTop += at.bottom - box.bottom;
				}
			}
		}

		// The current section: the last heading scrolled past the offset line, or at the end of
		// the page the last one in view.
		function update() {
			ticking = false;
			if ( root.dataset.highlight === '0' ) {
				return;
			}
			var line = offset + padding + 8;
			var end = window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;
			var found = null;
			items.forEach( function ( item ) {
				var top = item.el.getBoundingClientRect().top;
				if ( top <= line || ( end && top < window.innerHeight ) ) {
					found = item;
				}
			} );
			activate( found );
		}

		function rebuild() {
			var found = collect( root );
			body.textContent = '';
			current = null;
			if ( found.length < Math.max( 1, Number( root.dataset.min ) || 1 ) ) {
				items = [];
				if ( editing() ) {
					var hint = document.createElement( 'p' );
					hint.className = 'clad-empty';
					hint.textContent = root.dataset.empty || '';
					body.appendChild( hint );
				}
				root.hidden = ! editing();
				return;
			}
			var created = [];
			found.forEach( function ( item ) {
				if ( ! item.el.id ) {
					item.el.id = unique( slug( item.text ), item.el );
					created.push( item.el );
				}
			} );
			items = found;
			body.appendChild( build( root, items ) );
			root.hidden = false;
			measure();
			update();

			// An address with an anchor we've just created: the browser couldn't find it on load.
			var target = location.hash && document.getElementById( decodeURIComponent( location.hash.slice( 1 ) ) );
			if ( target && created.indexOf( target ) !== -1 ) {
				land( target );
			}
		}

		// Jumps to a heading once the page has loaded, instantly whatever the theme's
		// scroll-behavior, and once more a moment later, since the page can still shift right
		// after loading (found by E2E). Not if the visitor has scrolled or pressed a key meanwhile.
		function land( target ) {
			var moved = false;
			var stop = function () {
				moved = true;
			};
			var jump = function () {
				if ( ! moved ) {
					measure();
					target.scrollIntoView( { behavior: 'instant', block: 'start' } );
				}
			};
			var settle = function () {
				jump();
				[ 'wheel', 'touchstart', 'keydown', 'pointerdown' ].forEach( function ( type ) {
					window.addEventListener( type, stop, { once: true, passive: true } );
				} );
				setTimeout( jump, 400 );
			};
			if ( document.readyState === 'complete' ) {
				settle();
			} else {
				window.addEventListener( 'load', settle, { once: true } );
			}
		}

		// Taken on the way down and kept here: themes that scroll smoothly to anchors (Kadence by
		// default, among others) bind every link with a #, and their scroll would fight this one.
		root.addEventListener( 'click', function ( event ) {
			var link = event.target.closest( '.clad-toc__link' );
			if ( ! link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
				return;
			}
			var heading = document.getElementById( link.getAttribute( 'href' ).slice( 1 ) );
			if ( ! heading ) {
				return;
			}
			event.preventDefault();
			event.stopPropagation();
			measure();
			var smooth = root.dataset.smooth !== '0' && ! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
			// "instant", not "auto", which would follow a theme's `scroll-behavior: smooth`.
			heading.scrollIntoView( { behavior: smooth ? 'smooth' : 'instant', block: 'start' } );
			if ( root.dataset.url !== '0' && ! editing() ) {
				history.pushState( null, '', '#' + heading.id );
			}
			// Keyboard and screen-reader users go on reading from the heading.
			if ( ! heading.hasAttribute( 'tabindex' ) ) {
				heading.setAttribute( 'tabindex', '-1' );
			}
			heading.classList.add( 'clad-toc-target' );
			heading.focus( { preventScroll: true } );
		}, true );

		var toggle = root.querySelector( '.clad-toc__toggle' );
		if ( toggle ) {
			var set = function ( open ) {
				toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				body.hidden = ! open;
			};
			toggle.addEventListener( 'click', function () {
				set( toggle.getAttribute( 'aria-expanded' ) !== 'true' );
			} );
			var config = window.elementorFrontend && window.elementorFrontend.config;
			var mobile = config && config.responsive && config.responsive.activeBreakpoints && config.responsive.activeBreakpoints.mobile;
			var phone = window.matchMedia( '(max-width: ' + ( ( mobile && mobile.value ) || 767 ) + 'px)' ).matches;
			set( root.dataset.initial === 'open' || ( root.dataset.initial === 'mobile' && ! phone ) );
		}

		// Removed from the page (in the editor): stop listening.
		function stopListening() {
			window.removeEventListener( 'scroll', onScroll );
			window.removeEventListener( 'resize', onResize );
		}

		function onScroll() {
			if ( ! root.isConnected ) {
				stopListening();
				return;
			}
			if ( ! ticking ) {
				ticking = true;
				window.requestAnimationFrame( update );
			}
		}
		var resizing;
		function onResize() {
			clearTimeout( resizing );
			resizing = setTimeout( function () {
				measure();
				update();
			}, 150 );
		}
		window.addEventListener( 'scroll', onScroll, { passive: true } );
		window.addEventListener( 'resize', onResize );

		rebuild();

		// In the editor, the list follows the page as headings are added, edited or removed.
		// Changes inside any table of contents are ignored: two of them would otherwise rebuild
		// each other forever, and a third would wait forever for the page to settle (found by E2E).
		if ( editing() && window.MutationObserver ) {
			var timer;
			var observer = new MutationObserver( function ( records ) {
				if ( ! root.isConnected ) {
					observer.disconnect();
					stopListening();
					return;
				}
				var outside = records.some( function ( record ) {
					var node = record.target.nodeType === 1 ? record.target : record.target.parentElement;
					return ! ( node && node.closest( '.clad-toc' ) );
				} );
				if ( outside ) {
					clearTimeout( timer );
					timer = setTimeout( rebuild, 300 );
				}
			} );
			observer.observe( document.body, { childList: true, subtree: true, characterData: true } );
		}
	}

	function init( scope ) {
		var root = scope || document;
		if ( root.matches && root.matches( '.clad-toc' ) ) {
			setup( root );
		}
		root.querySelectorAll( '.clad-toc' ).forEach( setup );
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
