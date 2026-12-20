/**
 * Gallery: the filters, the "Show more" button, masonry where the browser doesn't lay it out
 * itself, and the viewer. Without this script every image shows and each link opens its file.
 *
 * The viewer is the browser's own modal dialog, so focus stays in it, Escape closes it and focus
 * goes back to the image it was opened from. Arrows, keys and swipes move through the images the
 * gallery is showing.
 *
 * Elementor announces its frontend with a jQuery event, so we listen through jQuery when it's
 * there. Our own code never needs jQuery.
 */
( function () {
	var lanes = !! ( window.CSS && CSS.supports && CSS.supports( 'display', 'grid-lanes' ) );

	function editing() {
		return document.body.classList.contains( 'elementor-editor-active' );
	}

	function number( n ) {
		try {
			return n.toLocaleString( document.documentElement.lang || undefined );
		} catch ( e ) {
			return String( n );
		}
	}

	function setup( root ) {
		var list = root.querySelector( ':scope > .clad-gallery__items' );
		if ( ! list || root.dataset.cladReady ) {
			return;
		}
		root.dataset.cladReady = '1';

		var items = Array.prototype.slice.call( list.children );
		var limit = parseInt( root.dataset.limit, 10 ) || 0;
		var allowed = limit;
		var more = root.querySelector( ':scope > .clad-gallery__more' );
		var filters = Array.prototype.slice.call( root.querySelectorAll( ':scope > .clad-gallery__filters > .clad-gallery__filter' ) );
		var group = 0;
		var masonry = root.classList.contains( 'clad-gallery--masonry' ) && ! lanes;
		var justified = root.classList.contains( 'clad-gallery--justified' );
		var fill = root.classList.contains( 'clad-gallery--fill' );
		var frame = 0;

		filters.forEach( function ( button ) {
			if ( button.getAttribute( 'aria-pressed' ) === 'true' ) {
				group = parseInt( button.dataset.group, 10 ) || 0;
			}
		} );

		function inside( item ) {
			return ! group || ( ' ' + item.dataset.groups + ' ' ).indexOf( ' ' + group + ' ' ) !== -1;
		}

		function shown( item ) {
			return ! item.classList.contains( 'is-out' ) && ! item.classList.contains( 'is-later' );
		}

		// Justified rows, each ended where its height comes closest to the row height asked for,
		// whether that stretches the row or shrinks it. Without the script, rows only stretch.
		function justify() {
			var width = list.clientWidth - 0.5;
			var gap = parseFloat( getComputedStyle( list ).columnGap ) || 0;
			var target = parseFloat( getComputedStyle( root ).getPropertyValue( '--clad-gallery-row' ) ) || 240;
			var rows = [];
			var row = { items: [], sum: 0 };
			if ( width <= 0 ) {
				return;
			}
			function height( r ) {
				return ( width - ( r.items.length - 1 ) * gap ) / r.sum;
			}
			items.filter( shown ).forEach( function ( item ) {
				var ratio = ( item.cladRatio = parseFloat( item.style.getPropertyValue( '--clad-gallery-r' ) ) || 1 );
				var taller = ( width - row.items.length * gap ) / ( row.sum + ratio );
				if ( taller <= target && row.items.length && Math.abs( Math.log( height( row ) / target ) ) < Math.abs( Math.log( taller / target ) ) ) {
					rows.push( row );
					row = { items: [], sum: 0 };
				}
				row.items.push( item );
				row.sum += ratio;
				if ( taller <= target && row.items.length > 0 && height( row ) <= target ) {
					rows.push( row );
					row = { items: [], sum: 0 };
				}
			} );
			if ( row.items.length ) {
				// Filling, a last row that would grow by more than half joins the row before it.
				var previous = rows[ rows.length - 1 ];
				if ( fill && previous && height( row ) > 1.5 * target ) {
					previous.items = previous.items.concat( row.items );
					previous.sum += row.sum;
				} else {
					row.last = true;
					rows.push( row );
				}
			}
			rows.forEach( function ( r ) {
				var h = r.last ? Math.min( height( r ), fill ? 1.5 * target : target ) : height( r );
				r.items.forEach( function ( item ) {
					item.style.setProperty( '--clad-gallery-w', ( item.cladRatio * h ).toFixed( 3 ) + 'px' );
				} );
			} );
			root.classList.add( 'is-justified' );
		}

		// Each image over as many one-pixel rows as it's tall, plus the gap below it.
		function pack() {
			if ( justified ) {
				justify();
				return;
			}
			if ( ! masonry ) {
				return;
			}
			root.classList.add( 'is-packed' );
			var gap = parseFloat( getComputedStyle( list ).columnGap ) || 0;
			items.forEach( function ( item ) {
				if ( shown( item ) && item.firstElementChild ) {
					item.style.setProperty( '--clad-gallery-span', String( Math.max( 1, Math.ceil( item.firstElementChild.getBoundingClientRect().height + gap ) ) ) );
				}
			} );
		}

		function repack() {
			cancelAnimationFrame( frame );
			frame = requestAnimationFrame( pack );
		}

		function apply() {
			var n = 0;
			items.forEach( function ( item ) {
				var within = inside( item );
				if ( within ) {
					n++;
				}
				item.classList.toggle( 'is-out', ! within );
				item.classList.toggle( 'is-later', within && limit > 0 && n > allowed );
			} );
			if ( more ) {
				more.hidden = ! ( limit > 0 && n > allowed );
			}
			pack();
		}

		filters.forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				group = parseInt( button.dataset.group, 10 ) || 0;
				allowed = limit;
				filters.forEach( function ( other ) {
					other.setAttribute( 'aria-pressed', other === button ? 'true' : 'false' );
				} );
				apply();
			} );
		} );

		if ( more ) {
			more.addEventListener( 'click', function () {
				var before = items.filter( shown ).length;
				allowed += limit;
				apply();
				// The first image just shown takes the focus, so keyboard and screen reader users
				// carry on from there.
				var first = items.filter( shown )[ before ];
				var target = first && first.querySelector( '.clad-gallery__frame' );
				if ( target ) {
					if ( ! target.matches( 'a' ) ) {
						target.setAttribute( 'tabindex', '-1' );
					}
					target.focus();
				}
			} );
		}

		root.classList.add( 'is-ready' );
		apply();
		if ( masonry || justified ) {
			if ( window.ResizeObserver ) {
				new ResizeObserver( repack ).observe( list );
			} else {
				window.addEventListener( 'resize', repack );
			}
			if ( document.fonts && document.fonts.ready ) {
				document.fonts.ready.then( repack );
			}
		}

		viewer( root, list, items, shown );
	}

	function viewer( root, list, items, shown ) {
		var dialog = root.querySelector( ':scope > .clad-gallery__viewer' );
		if ( ! dialog || typeof dialog.showModal !== 'function' ) {
			return;
		}
		var full = dialog.querySelector( '.clad-gallery__full' );
		var note = dialog.querySelector( '.clad-gallery__note' );
		var count = dialog.querySelector( '.clad-gallery__count' );
		var prev = dialog.querySelector( '.clad-gallery__nav--prev' );
		var next = dialog.querySelector( '.clad-gallery__nav--next' );
		var links = [];
		var at = 0;
		var overflow = '';
		var touch = null;

		function preload( link ) {
			if ( link ) {
				var image = new Image();
				if ( link.dataset.srcset ) {
					image.sizes = '100vw';
					image.srcset = link.dataset.srcset;
				}
				image.src = link.href;
			}
		}

		function show( index ) {
			var total = links.length;
			at = ( index + total ) % total;
			var link = links[ at ];
			var thumb = link.querySelector( 'img' );
			// The tile's image, already loaded, stands in until the full one arrives.
			full.removeAttribute( 'srcset' );
			full.removeAttribute( 'src' );
			full.style.backgroundImage = thumb && thumb.currentSrc ? 'url("' + thumb.currentSrc.replace( /"/g, '%22' ) + '")' : '';
			if ( +link.dataset.width > 0 && +link.dataset.height > 0 ) {
				full.width = +link.dataset.width;
				full.height = +link.dataset.height;
			} else {
				full.removeAttribute( 'width' );
				full.removeAttribute( 'height' );
			}
			if ( link.dataset.srcset ) {
				full.sizes = '100vw';
				full.srcset = link.dataset.srcset;
			}
			full.src = link.href;
			full.alt = thumb ? thumb.alt : '';
			if ( note ) {
				note.textContent = link.dataset.note || '';
				note.hidden = ! link.dataset.note;
			}
			if ( count ) {
				count.textContent = ( count.dataset.format || '%1$s / %2$s' ).replace( '%1$s', number( at + 1 ) ).replace( '%2$s', number( total ) );
			}
			prev.hidden = next.hidden = total < 2;
			if ( total > 1 ) {
				preload( links[ ( at + 1 ) % total ] );
				preload( links[ ( at - 1 + total ) % total ] );
			}
		}

		function open( link ) {
			links = items.filter( shown ).map( function ( item ) {
				return item.querySelector( 'a.clad-gallery__frame' );
			} ).filter( Boolean );
			var index = links.indexOf( link );
			if ( index === -1 ) {
				return;
			}
			show( index );
			overflow = document.documentElement.style.overflow;
			document.documentElement.style.overflow = 'hidden';
			dialog.showModal();
		}

		function turn( forward ) {
			if ( links.length > 1 ) {
				show( at + ( forward ? 1 : -1 ) );
			}
		}

		function rtl() {
			return getComputedStyle( dialog ).direction === 'rtl';
		}

		full.addEventListener( 'load', function () {
			full.style.backgroundImage = '';
		} );

		list.addEventListener( 'click', function ( event ) {
			var link = event.target.closest && event.target.closest( 'a.clad-gallery__frame' );
			if ( ! link || ! list.contains( link ) || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) {
				return;
			}
			event.preventDefault();
			// In the editor a click selects the widget.
			if ( ! editing() ) {
				open( link );
			}
		} );

		prev.addEventListener( 'click', function () {
			turn( false );
		} );
		next.addEventListener( 'click', function () {
			turn( true );
		} );
		dialog.querySelector( '.clad-gallery__close' ).addEventListener( 'click', function () {
			dialog.close();
		} );

		dialog.addEventListener( 'keydown', function ( event ) {
			var key = event.key;
			if ( key === 'ArrowRight' || key === 'ArrowLeft' ) {
				event.preventDefault();
				turn( ( key === 'ArrowRight' ) !== rtl() );
			} else if ( key === 'Home' || key === 'End' ) {
				event.preventDefault();
				show( key === 'Home' ? 0 : links.length - 1 );
			}
		} );

		// A click around the image, not on it or a button, closes the viewer.
		dialog.addEventListener( 'click', function ( event ) {
			if ( event.target === dialog ) {
				dialog.close();
			}
		} );

		dialog.addEventListener( 'pointerdown', function ( event ) {
			touch = event.pointerType === 'mouse' ? null : { x: event.clientX, y: event.clientY };
		} );
		dialog.addEventListener( 'pointerup', function ( event ) {
			if ( ! touch ) {
				return;
			}
			var dx = event.clientX - touch.x;
			var dy = event.clientY - touch.y;
			touch = null;
			if ( Math.abs( dx ) > 40 && Math.abs( dx ) > Math.abs( dy ) * 1.5 ) {
				turn( ( dx < 0 ) !== rtl() );
			}
		} );
		dialog.addEventListener( 'pointercancel', function () {
			touch = null;
		} );

		dialog.addEventListener( 'close', function () {
			document.documentElement.style.overflow = overflow;
			full.removeAttribute( 'srcset' );
			full.removeAttribute( 'src' );
		} );
	}

	function init( scope ) {
		var root = scope || document;
		if ( root.matches && root.matches( '.clad-gallery' ) ) {
			setup( root );
		}
		root.querySelectorAll( '.clad-gallery' ).forEach( setup );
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
