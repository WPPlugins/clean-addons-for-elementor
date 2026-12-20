/**
 * Post Grid (docs/widgets/post-grid.md): more posts in place (decisions.md, 2026-11-17).
 *
 * - Linkless: the page numbers and "Load more" are buttons, hidden until this script shows them.
 *   A page number swaps the cards in place: no new address, no scrolling; the focus stays on the
 *   numbers and the status line says which page it is.
 * - With links: the page numbers are WordPress's own links and load their page as any link does;
 *   this script leaves them alone. "Load more" is a link too, for search engines and without the
 *   script.
 * - "Load more", either way, adds the next page's cards, points itself at the page after (or goes
 *   on the last), gives the first new card's link the focus and says how many were added.
 *
 * A page is fetched as soon as a pointer or the focus reaches its button, so it's often there by
 * the click, and the grid with the same id is taken from it. Nothing runs in Elementor's editor.
 */
( function () {
	'use strict';

	var pages = {};

	// A page's markup, fetched once.
	function get( href ) {
		if ( ! pages[ href ] ) {
			pages[ href ] = fetch( href, { credentials: 'same-origin' } ).then( function ( response ) {
				if ( ! response.ok ) {
					throw new Error( String( response.status ) );
				}
				return response.text();
			} );
			// A failed fetch is tried again next time.
			pages[ href ].catch( function () {
				delete pages[ href ];
			} );
		}
		return pages[ href ];
	}

	// This grid as it is on the fetched page.
	function grid( html, root ) {
		var other = new DOMParser().parseFromString( html, 'text/html' ).getElementById( root.id );
		if ( ! other ) {
			throw new Error( 'missing' );
		}
		return other;
	}

	// Where a button or link leads.
	function target( el ) {
		return el.dataset.href || el.href;
	}

	// What the status line says, translated, from its data attributes. "shown" holds a phrase per
	// plural form, keyed by the count it starts at.
	function say( root, key, a, b ) {
		var status = root.querySelector( '.clad-posts__status' );
		if ( status ) {
			var text = status.dataset[ key ] || '';
			if ( key === 'shown' ) {
				var forms = JSON.parse( text || '{}' );
				text = forms[ Object.keys( forms ).filter( function ( from ) {
					return Number( from ) <= a;
				} ).pop() ] || '';
			}
			status.textContent = text.replace( '%d', String( a ) ).replace( '%1$s', String( a ) ).replace( '%2$s', String( b ) );
		}
	}

	// A plain click: not one that opens a new tab or window.
	function plain( event ) {
		return ! ( event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey );
	}

	// Linkless page numbers: the cards and numbers of the page asked for, in place.
	function numbers( root ) {
		function early( event ) {
			var button = event.target.closest && event.target.closest( '.clad-posts__pages [data-href]' );
			if ( button ) {
				get( button.dataset.href );
			}
		}
		root.addEventListener( 'pointerover', early );
		root.addEventListener( 'focusin', early );
		root.addEventListener( 'click', function ( event ) {
			var button = event.target.closest && event.target.closest( '.clad-posts__pages [data-href]' );
			if ( ! button || root.classList.contains( 'is-loading' ) ) {
				return;
			}
			var kind = button.dataset.kind;
			root.classList.add( 'is-loading' );
			get( button.dataset.href )
				.then( function ( html ) {
					var other = grid( html, root );
					[ '.clad-posts__items', '.clad-posts__pages' ].forEach( function ( selector ) {
						var mine = root.querySelector( selector );
						var theirs = other.querySelector( selector );
						if ( mine && theirs ) {
							theirs = document.importNode( theirs, true );
							theirs.hidden = false;
							mine.replaceWith( theirs );
						}
					} );
					root.dataset.page = other.dataset.page;
					root.dataset.pages = other.dataset.pages;
					root.classList.remove( 'is-loading' );
					// The focus stays where it was: on the same arrow if it's still there, else on the
					// page now shown.
					var nav = root.querySelector( '.clad-posts__pages' );
					var focus = nav.querySelector( '[data-kind="' + kind + '"]:not([data-kind="page"])' ) || nav.querySelector( '[aria-current]' );
					if ( focus ) {
						focus.focus( { preventScroll: true } );
					}
					say( root, 'at', root.dataset.page, root.dataset.pages );
				} )
				.catch( function () {
					root.classList.remove( 'is-loading' );
				} );
		} );
	}

	function more( root ) {
		var list = root.querySelector( '.clad-posts__items' );
		var button = root.querySelector( '.clad-posts__load' );
		var link = button.tagName === 'A';
		if ( link ) {
			button.setAttribute( 'role', 'button' );
		}

		function ask() {
			get( target( button ) );
		}

		function load( event ) {
			if ( event.type === 'keydown' && ( ! link || event.key !== ' ' ) ) {
				return;
			}
			if ( event.type === 'click' && ! plain( event ) ) {
				return;
			}
			event.preventDefault();
			if ( root.classList.contains( 'is-loading' ) ) {
				return;
			}
			var href = target( button );
			root.classList.add( 'is-loading' );
			button.setAttribute( 'aria-disabled', 'true' );
			get( href )
				.then( function ( html ) {
					var other = grid( html, root );
					var known = {};
					list.querySelectorAll( '.clad-posts__item' ).forEach( function ( item ) {
						known[ item.dataset.post ] = true;
					} );
					var added = [];
					other.querySelectorAll( '.clad-posts__item' ).forEach( function ( item ) {
						// A post published meanwhile shifts the pages; never show one twice.
						if ( ! known[ item.dataset.post ] ) {
							added.push( list.appendChild( document.importNode( item, true ) ) );
						}
					} );
					var next = other.querySelector( '.clad-posts__load' );
					root.classList.remove( 'is-loading' );
					button.removeAttribute( 'aria-disabled' );
					if ( next && link ) {
						button.href = next.href;
					} else if ( next ) {
						button.dataset.href = next.dataset.href;
					} else {
						button.parentNode.remove();
					}
					say( root, 'shown', added.length );
					if ( ! next ) {
						var status = root.querySelector( '.clad-posts__status' );
						status.textContent += ' ' + ( status.dataset.all || '' );
					}
					var first = added.length ? added[ 0 ].querySelector( '.clad-posts__link' ) : null;
					if ( first ) {
						first.focus();
					}
				} )
				.catch( function () {
					root.classList.remove( 'is-loading' );
					button.removeAttribute( 'aria-disabled' );
					// A link still leads to its page; a button just stays.
					if ( link ) {
						window.location.href = href;
					}
				} );
		}

		button.addEventListener( 'click', load );
		button.addEventListener( 'keydown', load );
		button.addEventListener( 'pointerenter', ask );
		button.addEventListener( 'focus', ask );
	}

	function setup( root ) {
		if ( root.cladPostGrid ) {
			return;
		}
		root.cladPostGrid = true;
		root.querySelectorAll( '.clad-posts__pages[hidden], .clad-posts__load-row[hidden]' ).forEach( function ( el ) {
			el.hidden = false;
		} );
		if ( root.querySelector( '.clad-posts__pages [data-href]' ) ) {
			numbers( root );
		}
		if ( root.querySelector( '.clad-posts__load' ) ) {
			more( root );
		}
	}

	function start() {
		if ( document.body.classList.contains( 'elementor-editor-active' ) || ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() ) ) {
			return;
		}
		document.querySelectorAll( '.clad-posts' ).forEach( setup );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
