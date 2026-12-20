/**
 * Table: adds sorting, search, pagination and a row count on top of the full table the server
 * rendered, and a scroll hint. Rows linked by a row span move together as one block. Rows on other
 * pages leave the DOM, so striping stays right and a long table stays fast; every row comes back
 * for printing.
 *
 * Elementor announces its frontend with a jQuery event, so we listen through jQuery when it's
 * there. Our own code never needs jQuery.
 */
( function () {
	// Plain text for matching: lower case, accents dropped.
	function fold( text ) {
		return text.toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' );
	}

	function format( template, values ) {
		var i = 0;
		return template.replace( /%(?:(\d)\$)?s/g, function ( match, position ) {
			return values[ position ? position - 1 : i++ ];
		} );
	}

	function cellText( cell ) {
		return ( cell.getAttribute( 'data-sort' ) || cell.textContent ).replace( /\s+/g, ' ' ).trim();
	}

	// "1,234.50", "1.234,50", "1 234", "$12", "40%": a number, or NaN.
	function toNumber( text ) {
		var s = text.replace( /[\s  ]/g, '' ).replace( /^[^\d.,+-]+|[^\d.,]+$/g, '' );
		if ( ! /^[+-]?[\d.,]*\d[\d.,]*$/.test( s ) ) {
			return NaN;
		}
		var comma = s.lastIndexOf( ',' );
		var dot = s.lastIndexOf( '.' );
		var decimal = '';
		if ( comma !== -1 && dot !== -1 ) {
			decimal = comma > dot ? ',' : '.';
		} else if ( comma !== -1 && ! /,\d{3}$/.test( s ) ) {
			decimal = ',';
		} else if ( dot !== -1 && ! /\.\d{3}\./.test( s ) ) {
			decimal = '.';
		}
		var parts = decimal ? s.split( decimal ) : [ s ];
		var whole = parts.slice( 0, parts.length > 1 ? -1 : 1 ).join( '' ).replace( /[.,]/g, '' );
		return Number( whole + ( parts.length > 1 ? '.' + parts[ parts.length - 1 ] : '' ) );
	}

	// A date as a timestamp, or NaN. "3/4/2026" reads month first unless asked for day first.
	function toDate( text, dayFirst ) {
		var parts = text.match( /^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$/ );
		if ( parts ) {
			var first = Number( parts[ 1 ] );
			var second = Number( parts[ 2 ] );
			var swap = dayFirst || first > 12;
			return Date.UTC( Number( parts[ 3 ] ), ( swap ? second : first ) - 1, swap ? first : second );
		}
		// An ISO date, or a year with a month name. Browsers read far more as dates ("Team 5").
		return /^\d{4}-\d{2}-\d{2}/.test( text ) || ( /\b\d{4}\b/.test( text ) && /[a-z]{3}/i.test( text ) ) ? Date.parse( text ) : NaN;
	}

	function setupScroll( root ) {
		var frame = root.querySelector( '.clad-table__frame' );
		var scroll = root.querySelector( '.clad-table__scroll' );
		function update() {
			var room = scroll.scrollWidth - scroll.clientWidth;
			// The start edge is at 0 either way; in RTL scrollLeft runs negative.
			var at = Math.abs( scroll.scrollLeft );
			var fits = room <= 1;
			scroll.classList.toggle( 'is-fits', fits );
			frame.classList.toggle( 'has-more-start', at > 1 );
			frame.classList.toggle( 'has-more-end', at < room - 1 );
			if ( fits ) {
				scroll.removeAttribute( 'tabindex' );
			} else {
				scroll.setAttribute( 'tabindex', '0' );
			}
		}
		scroll.addEventListener( 'scroll', update, { passive: true } );
		if ( window.ResizeObserver ) {
			new ResizeObserver( update ).observe( scroll );
		} else {
			window.addEventListener( 'resize', update );
		}
		update();
		return update;
	}

	function setup( root ) {
		if ( root.cladReady ) {
			return;
		}
		root.cladReady = true;
		var updateScroll = setupScroll( root );
		if ( ! root.dataset.phrases ) {
			return;
		}

		var phrases = JSON.parse( root.dataset.phrases );
		var perPage = Number( root.dataset.perPage ) || 0;
		var table = root.querySelector( '.clad-table__table' );
		var tbody = table.tBodies[ 0 ];
		var tools = root.querySelector( '.clad-table__tools' );
		var input = root.querySelector( '.clad-table__search' );
		var sizes = root.querySelector( '.clad-table__sizes' );
		var footer = root.querySelector( '.clad-table__footer' );
		var count = root.querySelector( '.clad-table__count' );
		var pager = root.querySelector( '.clad-table__pages' );

		// Blocks: rows joined by a row span stay together when sorted, filtered or paged.
		var blocks = [];
		var rows = Array.prototype.slice.call( tbody.rows );
		for ( var i = 0; i < rows.length; ) {
			var end = i;
			for ( var r = i; r <= end; r++ ) {
				for ( var c = 0; c < rows[ r ].cells.length; c++ ) {
					end = Math.max( end, r + rows[ r ].cells[ c ].rowSpan - 1 );
				}
			}
			blocks.push( { rows: rows.slice( i, end + 1 ), index: blocks.length, text: null } );
			i = end + 1;
		}

		var shown = blocks;
		var order = blocks;
		var page = 0;
		var query = '';

		function render() {
			shown = order;
			if ( query ) {
				shown = order.filter( function ( block ) {
					if ( block.text === null ) {
						block.text = fold(
							block.rows.map( function ( row ) {
								return Array.prototype.map.call( row.cells, cellText ).join( ' ' );
							} ).join( ' ' )
						);
					}
					return block.text.indexOf( query ) !== -1;
				} );
			}
			var pages = perPage ? Math.max( 1, Math.ceil( shown.length / perPage ) ) : 1;
			page = Math.min( page, pages - 1 );
			var first = perPage ? page * perPage : 0;
			var last = perPage ? Math.min( first + perPage, shown.length ) : shown.length;

			var fragment = document.createDocumentFragment();
			for ( var b = first; b < last; b++ ) {
				shown[ b ].rows.forEach( function ( row ) {
					fragment.appendChild( row );
				} );
			}
			tbody.textContent = '';
			tbody.appendChild( fragment );

			var wantCount = root.dataset.count === '1';
			if ( ! shown.length ) {
				count.textContent = phrases.none;
			} else if ( wantCount ) {
				count.textContent = format( phrases.count, [ first + 1, last, shown.length ] );
			} else {
				count.textContent = '';
			}
			renderPager( pages );
			footer.hidden = ! count.textContent && pager.hidden;
			updateScroll();
		}

		function pageButton( label, target, options ) {
			var button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'clad-table__page';
			button.textContent = label;
			button.disabled = !! options.disabled;
			if ( options.name ) {
				button.setAttribute( 'aria-label', options.name );
			}
			if ( options.current ) {
				button.setAttribute( 'aria-current', 'page' );
			}
			button.addEventListener( 'click', function () {
				page = target;
				render();
				var again = pager.querySelector( '[aria-current="page"]' );
				if ( again ) {
					again.focus();
				}
			} );
			return button;
		}

		function renderPager( pages ) {
			pager.textContent = '';
			pager.hidden = pages < 2;
			if ( pager.hidden ) {
				return;
			}
			pager.setAttribute( 'aria-label', format( phrases.page, [ page + 1 ] ) );
			pager.appendChild( pageButton( phrases.prev, page - 1, { disabled: page === 0 } ) );
			var last = -1;
			for ( var n = 0; n < pages; n++ ) {
				// The first, the last and the current page's neighbours.
				if ( n === 0 || n === pages - 1 || Math.abs( n - page ) <= 1 ) {
					if ( n - last > 1 ) {
						var gap = document.createElement( 'span' );
						gap.setAttribute( 'aria-hidden', 'true' );
						gap.textContent = '…';
						pager.appendChild( gap );
					}
					pager.appendChild( pageButton( String( n + 1 ), n, { name: format( phrases.page, [ n + 1 ] ), current: n === page } ) );
					last = n;
				}
			}
			pager.appendChild( pageButton( phrases.next, page + 1, { disabled: page === pages - 1 } ) );
		}

		// A block's value in a column: the first row has no cells pushed along by a row span above.
		function value( block, column ) {
			var cells = block.rows[ 0 ].cells;
			var at = 0;
			for ( var n = 0; n < cells.length; n++ ) {
				at += cells[ n ].colSpan;
				if ( at > column ) {
					return cellText( cells[ n ] );
				}
			}
			return '';
		}

		// A click turns the order around; `start` ('asc' or 'desc') sets it, quietly, as the table opens.
		function sortBy( th, column, type, name, start ) {
			var descending = start ? start === 'desc' : th.getAttribute( 'aria-sort' ) === 'ascending';
			var values = blocks.map( function ( block ) {
				return value( block, column );
			} );
			var filled = values.filter( Boolean );
			var kind = type;
			var every = function ( parse ) {
				return filled.length > 0 && filled.every( function ( text ) {
					return ! isNaN( parse( text ) );
				} );
			};
			if ( kind === 'auto' ) {
				kind = every( toNumber ) ? 'number' : every( toDate ) ? 'date' : 'text';
			}
			var parse = kind === 'number' ? toNumber : kind === 'text' ? null : function ( text ) {
				return toDate( text, kind === 'date-dmy' );
			};
			var collator = new Intl.Collator( document.documentElement.lang || undefined, { numeric: true, sensitivity: 'base' } );
			var keys = values.map( function ( text ) {
				var key = parse ? parse( text ) : text;
				return text === '' || ( parse && isNaN( key ) ) ? null : key;
			} );

			order = blocks.slice().sort( function ( a, b ) {
				var x = keys[ a.index ];
				var y = keys[ b.index ];
				// Empty cells stay last either way; equal rows keep their order.
				if ( x === null || y === null ) {
					return x === y ? a.index - b.index : x === null ? 1 : -1;
				}
				var diff = parse ? x - y : collator.compare( x, y );
				return ( descending ? -diff : diff ) || a.index - b.index;
			} );

			Array.prototype.forEach.call( table.tHead.rows[ 0 ].cells, function ( other ) {
				other.removeAttribute( 'aria-sort' );
			} );
			th.setAttribute( 'aria-sort', descending ? 'descending' : 'ascending' );
			page = 0;
			render();
			if ( ! start ) {
				root.querySelector( '.clad-table__announce' ).textContent = format( descending ? phrases.desc : phrases.asc, [ name ] );
			}
		}

		if ( root.dataset.sorting === '1' && table.tHead ) {
			var column = 0;
			Array.prototype.forEach.call( table.tHead.rows[ 0 ].cells, function ( th ) {
				var at = column;
				var type = th.getAttribute( 'data-sort-type' ) || 'auto';
				column += th.colSpan;
				if ( type === 'none' || ! th.textContent.trim() ) {
					return;
				}
				var name = th.textContent.trim();
				var button = document.createElement( 'button' );
				button.type = 'button';
				button.className = 'clad-table__sort';
				while ( th.firstChild ) {
					button.appendChild( th.firstChild );
				}
				th.appendChild( button );
				button.addEventListener( 'click', function () {
					sortBy( th, at, type, name );
				} );
				// The column the table opens sorted by (the widget's setting), counted from 0.
				if ( String( at ) === root.dataset.sortFirst ) {
					sortBy( th, at, type, name, root.dataset.sortOrder === 'desc' ? 'desc' : 'asc' );
				}
			} );
		}

		if ( input ) {
			tools.hidden = false;
			var timer;
			input.addEventListener( 'input', function () {
				clearTimeout( timer );
				timer = setTimeout( function () {
					query = fold( input.value.trim() );
					page = 0;
					render();
				}, 150 );
			} );
		}

		if ( sizes ) {
			var menu = sizes.querySelector( 'select' );
			if ( blocks.length <= Number( menu.options[ 0 ].value ) ) {
				// Every choice would show the whole table.
				sizes.hidden = true;
			} else {
				tools.hidden = false;
				// One choice that shows every row is enough, and the widget's own number always stays.
				var enough = false;
				Array.prototype.slice.call( menu.options ).forEach( function ( option ) {
					var number = Number( option.value );
					if ( enough && number !== perPage ) {
						menu.removeChild( option );
					}
					enough = enough || number >= blocks.length;
				} );
				menu.addEventListener( 'change', function () {
					// The row at the top of the page stays in view.
					var top = page * perPage;
					perPage = Number( menu.value );
					page = Math.floor( top / perPage );
					render();
				} );
			}
		}

		// Every row prints, in the current order.
		window.addEventListener( 'beforeprint', function () {
			if ( ! root.isConnected ) {
				return;
			}
			var fragment = document.createDocumentFragment();
			order.forEach( function ( block ) {
				block.rows.forEach( function ( row ) {
					fragment.appendChild( row );
				} );
			} );
			tbody.textContent = '';
			tbody.appendChild( fragment );
		} );
		window.addEventListener( 'afterprint', function () {
			if ( root.isConnected ) {
				render();
			}
		} );

		render();
	}

	function init( scope ) {
		var root = scope || document;
		if ( root.matches && root.matches( '.clad-table' ) ) {
			setup( root );
		}
		root.querySelectorAll( '.clad-table' ).forEach( setup );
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
