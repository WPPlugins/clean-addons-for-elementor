/**
 * Document viewer: PDF.js, fetched when a viewer comes near the screen, draws pages one at a time
 * or one under another, sharp at the screen's density, with its text layer (to select and search)
 * and the PDF's links over them. If anything fails, the server's link to the file takes its place.
 * Elementor announces its frontend with a jQuery event; our own code never needs jQuery.
 */
( function () {
	// The largest canvas iPhones will draw, in pixels.
	var MAX_PIXELS = 16777216;
	var SWIPE = 50;
	var THUMB = 96;
	var library = null;
	var observer = null;
	var live = [];

	function editing() {
		return !! ( window.elementorFrontend && window.elementorFrontend.isEditMode && window.elementorFrontend.isEditMode() );
	}

	// Fills a translated phrase: %s, %1$s and %%.
	function fill( text, values ) {
		var next = 0;
		return text.replace( /%(?:(\d)\$)?s|%%/g, function ( found, position ) {
			if ( found === '%%' ) {
				return '%';
			}
			return String( values[ position ? position - 1 : next++ ] );
		} );
	}

	function make( tag, className ) {
		var node = document.createElement( tag );
		node.className = className || '';
		return node;
	}

	// Web addresses from a PDF open in a new tab; other kinds are refused.
	function outside( link, url ) {
		if ( ! /^(https?|mailto|tel):/i.test( url || '' ) ) {
			return false;
		}
		link.href = url;
		link.target = '_blank';
		link.rel = 'noopener noreferrer';
		return true;
	}

	// A page drawn at the screen's density.
	function paint( pdfPage, scale ) {
		var viewport = pdfPage.getViewport( { scale: scale } );
		var ratio = Math.min( window.devicePixelRatio || 1, Math.sqrt( MAX_PIXELS / ( viewport.width * viewport.height ) ) );
		var canvas = make( 'canvas' );
		canvas.width = Math.floor( viewport.width * ratio );
		canvas.height = Math.floor( viewport.height * ratio );
		return { canvas: canvas, viewport: viewport, ratio: ratio, task: pdfPage.render( { canvasContext: canvas.getContext( '2d' ), viewport: viewport, transform: [ ratio, 0, 0, ratio, 0, 0 ] } ) };
	}

	// The library and one worker, shared by every viewer on the page.
	function load( config ) {
		if ( ! library ) {
			library = import( config.lib ).then( function ( pdfjs ) {
				pdfjs.GlobalWorkerOptions.workerSrc = config.worker;
				return { pdfjs: pdfjs, worker: new pdfjs.PDFWorker() };
			} );
		}
		return library;
	}

	// Prints with the browser's PDF viewer, or opens the file where there's none.
	function printFile( url ) {
		if ( ! navigator.pdfViewerEnabled ) {
			window.open( url, '_blank', 'noopener' );
			return;
		}
		var frame = make( 'iframe', 'clad-document__sr' );
		frame.setAttribute( 'aria-hidden', 'true' );
		frame.tabIndex = -1;
		frame.addEventListener( 'load', function () {
			try {
				frame.contentWindow.focus();
				frame.contentWindow.print();
			} catch ( error ) {
				window.open( url, '_blank', 'noopener' );
			}
		} );
		frame.src = url;
		document.body.appendChild( frame );
	}

	// A page's text in lower case, and where each item starts (case changes that alter length are
	// skipped, so positions match the text layer).
	function joined( content ) {
		var text = '';
		var starts = [];
		var words = [];
		content.items.forEach( function ( item ) {
			if ( item.str === undefined ) {
				return;
			}
			var low = item.str.toLowerCase();
			starts.push( text.length );
			words.push( item.str );
			text += low.length === item.str.length ? low : item.str;
			text += item.hasEOL ? ' ' : '';
		} );
		return { text: text, starts: starts, words: words };
	}

	function viewer( root ) {
		var config = JSON.parse( root.getAttribute( 'data-config' ) );
		var one = function ( selector ) {
			return root.querySelector( selector );
		};
		var area = one( '.clad-document__area' );
		var sheet = one( '.clad-document__sheet' );
		var numbers = root.querySelectorAll( '.clad-document__number' );
		var counts = root.querySelectorAll( '.clad-document__count' );
		var select = one( '.clad-document__zoom' );
		var status = one( '.clad-document__status' );
		var find = one( '.clad-document__find' );
		var query = one( '.clad-document__query' );
		var found = one( '.clad-document__found' );
		var side = one( '.clad-document__side' );
		var scroll = config.layout === 'scroll';
		var zoom = config.zoom;
		var page = 1;
		var scale = 1;
		var acts = {};
		var slots = [];
		var texts = [];
		var touches = new Map();
		var search = { query: '', matches: [], at: -1, ticket: 0 };
		var pdfjs, doc, first, shown, seen, skip, gesture;

		root.querySelectorAll( '[data-act]' ).forEach( function ( button ) {
			var act = button.getAttribute( 'data-act' );
			( acts[ act ] = acts[ act ] || [] ).push( button );
		} );

		function each( act, callback ) {
			( acts[ act ] || [] ).forEach( callback );
		}

		function on( act, callback ) {
			each( act, function ( button ) {
				button.addEventListener( 'click', callback );
			} );
		}

		function fail() {
			root.classList.add( 'is-failed' );
			if ( editing() && ! one( '.clad-document__error' ) ) {
				var note = make( 'p', 'clad-empty clad-document__error' );
				note.textContent = config.text.failed;
				root.insertBefore( note, root.firstChild );
			}
		}

		function rtl() {
			return getComputedStyle( root ).direction === 'rtl';
		}

		// The zoom step past the current scale, up or down, if there is one.
		function step( up ) {
			var steps = up ? config.steps : config.steps.slice().reverse();
			for ( var i = 0; i < steps.length; i++ ) {
				if ( up ? steps[ i ] > scale + 0.001 : steps[ i ] < scale - 0.001 ) {
					return steps[ i ];
				}
			}
			return null;
		}

		function update() {
			numbers.forEach( function ( number ) {
				number.value = page;
			} );
			counts.forEach( function ( count ) {
				count.textContent = '/ ' + doc.numPages;
			} );
			[ [ 'prev', page <= 1 ], [ 'next', page >= doc.numPages ], [ 'out', step( false ) === null ], [ 'in', step( true ) === null ] ].forEach( function ( set ) {
				each( set[ 0 ], function ( button ) {
					button.disabled = set[ 1 ];
				} );
			} );
			if ( select ) {
				select.value = String( zoom );
				if ( select.value !== String( zoom ) ) {
					select.querySelector( 'option[value=""]' ).textContent = fill( config.text.zoom, [ Math.round( zoom * 100 ) ] );
					select.value = '';
				}
			}
			if ( side ) {
				var thumb = side.querySelector( '[aria-current]' );
				if ( thumb ) {
					thumb.removeAttribute( 'aria-current' );
				}
				thumb = side.querySelector( '[data-page="' + page + '"]' );
				if ( thumb ) {
					thumb.setAttribute( 'aria-current', 'page' );
					if ( ! side.hidden && ( thumb.offsetTop < side.scrollTop || thumb.offsetTop + thumb.offsetHeight > side.scrollTop + side.clientHeight ) ) {
						side.scrollTop = thumb.offsetTop - side.clientHeight / 3;
					}
				}
			}
		}

		function fit( natural ) {
			var gap = parseFloat( getComputedStyle( sheet ).paddingLeft ) * 2;
			var wide = ( area.clientWidth - gap ) / natural.width;
			if ( zoom === 'width' ) {
				return wide;
			}
			if ( zoom === 'page' ) {
				return Math.min( wide, ( area.clientHeight - gap ) / natural.height );
			}
			return zoom;
		}

		// A page's box, sized from its own size once known, else the first page's.
		function slot( number ) {
			if ( ! slots[ number ] ) {
				slots[ number ] = { el: make( 'div', 'clad-document__page' ), n: number, ticket: 0 };
				slots[ number ].el.cladSlot = slots[ number ];
			}
			return slots[ number ];
		}

		function size( place ) {
			var natural = place.natural || first;
			place.scale = Math.max( 0.1, fit( natural ) );
			place.el.style.width = Math.floor( natural.width * place.scale ) + 'px';
			place.el.style.height = Math.floor( natural.height * place.scale ) + 'px';
			if ( place.n === page ) {
				scale = place.scale;
			}
		}

		function text( number ) {
			if ( ! texts[ number ] ) {
				texts[ number ] = doc.getPage( number ).then( function ( pdfPage ) {
					return pdfPage.getTextContent();
				} );
			}
			return texts[ number ];
		}

		// The page a destination in the PDF points to, or 0.
		function target( dest ) {
			return Promise.resolve( typeof dest === 'string' ? doc.getDestination( dest ) : dest ).then( function ( explicit ) {
				if ( ! Array.isArray( explicit ) ) {
					return -1;
				}
				return typeof explicit[ 0 ] === 'number' ? explicit[ 0 ] : doc.getPageIndex( explicit[ 0 ] );
			} ).then( function ( index ) {
				return index + 1;
			}, function () {
				return 0;
			} );
		}

		// The PDF's own links, as real links over the page.
		function links( box, notes, viewport ) {
			notes.forEach( function ( note ) {
				if ( note.subtype !== 'Link' ) {
					return;
				}
				var link = make( 'a' );
				var a = viewport.convertToViewportPoint( note.rect[ 0 ], note.rect[ 1 ] );
				var b = viewport.convertToViewportPoint( note.rect[ 2 ], note.rect[ 3 ] );
				link.style.cssText = 'left:' + Math.min( a[ 0 ], b[ 0 ] ) + 'px;top:' + Math.min( a[ 1 ], b[ 1 ] ) + 'px;width:' + Math.abs( a[ 0 ] - b[ 0 ] ) + 'px;height:' + Math.abs( a[ 1 ] - b[ 1 ] ) + 'px';
				if ( note.url ) {
					if ( outside( link, note.url ) ) {
						link.setAttribute( 'aria-label', note.url );
						box.appendChild( link );
					}
					return;
				}
				if ( ! note.dest ) {
					return;
				}
				link.href = '#';
				link.addEventListener( 'click', function ( event ) {
					event.preventDefault();
					if ( link.cladPage ) {
						go( link.cladPage );
						area.focus( { preventScroll: true } );
					}
				} );
				box.appendChild( link );
				target( note.dest ).then( function ( number ) {
					link.cladPage = number;
					return number ? link.setAttribute( 'aria-label', fill( config.text.link, [ number ] ) ) : link.remove();
				} );
			} );
		}

		function draw( place ) {
			var mine = ++place.ticket;
			doc.getPage( place.n ).then( function ( pdfPage ) {
				if ( mine !== place.ticket ) {
					return;
				}
				place.natural = pdfPage.getViewport( { scale: 1 } );
				size( place );
				if ( place.task ) {
					place.task.cancel();
				}
				var drawing = paint( pdfPage, place.scale );
				var viewport = drawing.viewport;
				var canvas = drawing.canvas;
				var layer = make( 'div', 'clad-document__text' );
				var box = make( 'div', 'clad-document__links' );
				place.task = drawing.task;
				canvas.setAttribute( 'role', 'img' );
				canvas.setAttribute( 'aria-label', fill( config.text.page, [ place.n, doc.numPages ] ) );
				if ( place.n === page ) {
					update();
				}
				var words = text( place.n ).then( function ( content ) {
					var textLayer = new pdfjs.TextLayer( { textContentSource: content, container: layer, viewport: viewport } );
					return textLayer.render().then( function () {
						return textLayer;
					} );
				} ).catch( function () {
					return null;
				} );
				var notes = pdfPage.getAnnotations( { intent: 'display' } ).catch( function () {
					return [];
				} );
				return Promise.all( [ place.task.promise, words, notes ] ).then( function ( done ) {
					if ( mine !== place.ticket ) {
						return;
					}
					if ( ! scroll && place.n !== page ) {
						// Turned past before it was drawn.
						place.drawn = 0;
						return;
					}
					place.el.style.setProperty( '--total-scale-factor', viewport.scale * ( viewport.userUnit || 1 ) );
					place.el.replaceChildren( canvas, layer, box );
					place.layer = done[ 1 ];
					place.marked = [];
					place.drawn = place.scale;
					links( box, done[ 2 ], viewport );
					if ( ! scroll && place.n === page ) {
						if ( shown && shown !== place ) {
							shown.el.replaceChildren();
							shown.drawn = 0;
						}
						shown = place;
						sheet.replaceChildren( place.el );
						sheet.style.transform = '';
						// A page that fits sideways leaves sideways swipes to turning pages.
						area.classList.toggle( 'is-fitted', area.scrollWidth <= area.clientWidth + 1 );
					}
					if ( place.n === page ) {
						root.cladDrawn = { page: page, scale: place.scale, ratio: drawing.ratio, width: canvas.width };
					}
					mark( place );
				} );
			} ).catch( function ( error ) {
				if ( ! error || error.name !== 'RenderingCancelledException' ) {
					fail();
				}
			} );
		}

		// One under another: every page has a box, drawn as it comes near.
		function layout() {
			var top = slots[ page ] ? ( area.scrollTop - slots[ page ].el.offsetTop ) / slots[ page ].el.offsetHeight : 0;
			for ( var number = 1; number <= doc.numPages; number++ ) {
				size( slot( number ) );
			}
			if ( ! sheet.firstChild ) {
				sheet.replaceChildren.apply( sheet, slots.slice( 1 ).map( function ( place ) {
					seen.observe( place.el );
					return place.el;
				} ) );
			}
			sheet.style.transform = '';
			skip = true;
			area.scrollTop = slots[ page ].el.offsetTop + top * slots[ page ].el.offsetHeight;
			slots.forEach( function ( place ) {
				if ( place.near && place.drawn !== place.scale ) {
					draw( place );
				}
			} );
			update();
		}

		function redraw() {
			return scroll ? layout() : draw( slot( page ) );
		}

		function go( wanted, quiet ) {
			var number = Math.min( Math.max( 1, wanted ), doc.numPages );
			if ( number === page && ! scroll ) {
				update();
				return;
			}
			page = number;
			if ( ! quiet ) {
				status.textContent = fill( config.text.page, [ page, doc.numPages ] );
			}
			if ( scroll ) {
				skip = true;
				area.scrollTop = slots[ page ].el.offsetTop - parseFloat( getComputedStyle( sheet ).paddingTop );
				scale = slots[ page ].scale;
				update();
				return;
			}
			area.scrollTop = 0;
			area.scrollLeft = rtl() ? area.scrollWidth : 0;
			draw( slot( page ) );
		}

		function setZoom( value ) {
			zoom = value;
			redraw();
		}

		// Search reads every page's text once, on the first search.
		function marks( place ) {
			( place.marked || [] ).forEach( function ( done ) {
				done[ 0 ].textContent = done[ 1 ];
			} );
			place.marked = [];
		}

		function mark( place ) {
			if ( ! place.layer ) {
				return;
			}
			marks( place );
			var mine = search.ticket;
			text( place.n ).then( function ( content ) {
				if ( mine !== search.ticket || ! place.layer ) {
					return;
				}
				var info = joined( content );
				var spans = place.layer.textDivs;
				var ranges = {};
				var current = null;
				search.matches.forEach( function ( match, index ) {
					if ( match.page !== place.n ) {
						return;
					}
					info.starts.forEach( function ( start, item ) {
						var end = start + info.words[ item ].length;
						if ( start < match.end && end > match.start ) {
							( ranges[ item ] = ranges[ item ] || [] ).push( [ Math.max( match.start, start ) - start, Math.min( match.end, end ) - start, index === search.at ] );
						}
					} );
				} );
				Object.keys( ranges ).forEach( function ( item ) {
					var span = spans[ item ];
					var words = info.words[ item ];
					var from = 0;
					if ( ! span ) {
						return;
					}
					place.marked.push( [ span, words ] );
					span.textContent = '';
					ranges[ item ].forEach( function ( range ) {
						var highlight = make( 'mark', range[ 2 ] ? 'is-current' : '' );
						span.append( words.slice( from, range[ 0 ] ) );
						highlight.textContent = words.slice( range[ 0 ], range[ 1 ] );
						span.appendChild( highlight );
						current = range[ 2 ] && ! current ? highlight : current;
						from = range[ 1 ];
					} );
					span.append( words.slice( from ) );
				} );
				if ( current && search.reveal ) {
					search.reveal = false;
					current.scrollIntoView( { block: 'nearest', inline: 'nearest' } );
				}
			} );
		}

		function show( index ) {
			var match = search.matches[ index ];
			search.at = index;
			search.reveal = true;
			found.textContent = match ? fill( config.text.match, [ index + 1, search.matches.length ] ) : config.text.none;
			if ( match && match.page !== page ) {
				go( match.page, true );
			}
			slots.forEach( mark );
		}

		function seek( direction ) {
			var wanted = query.value.trim().toLowerCase();
			var count = search.matches.length;
			if ( wanted === search.query ) {
				return count ? show( ( search.at + direction + count ) % count ) : null;
			}
			var mine = ++search.ticket;
			search.query = wanted;
			search.matches = [];
			search.at = -1;
			slots.forEach( marks );
			found.textContent = wanted ? config.text.wait : '';
			if ( ! wanted ) {
				return null;
			}
			if ( ! search.index ) {
				var pages = [];
				for ( var number = 1; number <= doc.numPages; number++ ) {
					pages.push( text( number ).then( joined, function () {
						return { text: '' };
					} ) );
				}
				search.index = Promise.all( pages );
			}
			return search.index.then( function ( pages ) {
				if ( mine !== search.ticket ) {
					return;
				}
				pages.forEach( function ( content, index ) {
					for ( var at = content.text.indexOf( wanted ); at > -1; at = content.text.indexOf( wanted, at + wanted.length ) ) {
						search.matches.push( { page: index + 1, start: at, end: at + wanted.length } );
					}
				} );
				var next = search.matches.findIndex( function ( match ) {
					return match.page >= page;
				} );
				show( search.matches.length ? Math.max( 0, next ) : -1 );
			} );
		}

		function searching( open ) {
			find.hidden = ! open;
			acts.search[ 0 ].setAttribute( 'aria-expanded', open );
			if ( open ) {
				query.focus();
				query.select();
				return;
			}
			query.value = '';
			seek( 1 );
			acts.search[ 0 ].focus();
		}

		// The side panel: thumbnails drawn as they come into view, and the PDF's contents.
		function panel() {
			var list = side.querySelector( '.clad-document__thumbs' );
			var outline = side.querySelector( '.clad-document__outline' );
			var tabs = side.querySelector( '.clad-document__tabs' );
			var shots = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( ! entry.isIntersecting ) {
						return;
					}
					var shot = entry.target;
					shots.unobserve( shot );
					doc.getPage( +shot.parentNode.getAttribute( 'data-page' ) ).then( function ( pdfPage ) {
						var drawing = paint( pdfPage, THUMB / pdfPage.getViewport( { scale: 1 } ).width );
						shot.style.height = Math.floor( drawing.viewport.height ) + 'px';
						return drawing.task.promise.then( function () {
							shot.replaceChildren( drawing.canvas );
						} );
					} ).catch( function () {} );
				} );
			}, { root: side, rootMargin: '200px 0px' } );
			for ( var number = 1; number <= doc.numPages; number++ ) {
				var item = make( 'li' );
				var thumb = make( 'button', 'clad-document__thumb' );
				var shot = make( 'span', 'clad-document__shot' );
				thumb.type = 'button';
				thumb.setAttribute( 'data-page', number );
				thumb.setAttribute( 'aria-label', fill( config.text.page, [ number, doc.numPages ] ) );
				shot.style.height = Math.round( THUMB * first.height / first.width ) + 'px';
				thumb.append( shot, String( number ) );
				item.appendChild( thumb );
				list.appendChild( item );
				shots.observe( shot );
			}
			list.addEventListener( 'click', function ( event ) {
				var thumb = event.target.closest( '[data-page]' );
				if ( thumb ) {
					go( +thumb.getAttribute( 'data-page' ) );
				}
			} );
			doc.getOutline().then( function ( items ) {
				if ( ! items || ! items.length ) {
					return;
				}
				outline.appendChild( ( function tree( entries ) {
					var level = make( 'ul' );
					entries.forEach( function ( entry ) {
						var item = make( 'li' );
						var link = make( 'a' );
						link.textContent = entry.title;
						if ( ! outside( link, entry.url ) ) {
							link.href = '#';
							link.addEventListener( 'click', function ( event ) {
								event.preventDefault();
								target( entry.dest ).then( function ( number ) {
									return number && go( number );
								} );
							} );
						}
						item.appendChild( link );
						if ( entry.items && entry.items.length ) {
							item.appendChild( tree( entry.items ) );
						}
						level.appendChild( item );
					} );
					return level;
				} )( items ) );
				tabs.hidden = false;
				tabs.addEventListener( 'click', function ( event ) {
					var tab = event.target.closest( '[data-tab]' );
					if ( ! tab ) {
						return;
					}
					tabs.querySelectorAll( '[data-tab]' ).forEach( function ( other ) {
						other.setAttribute( 'aria-pressed', String( other === tab ) );
					} );
					list.hidden = tab.getAttribute( 'data-tab' ) !== 'thumbs';
					outline.hidden = ! list.hidden;
				} );
			} ).catch( function () {} );
			update();
		}

		function spread() {
			var points = Array.from( touches.values() );
			return Math.hypot( points[ 0 ].x - points[ 1 ].x, points[ 0 ].y - points[ 1 ].y ) || 1;
		}

		function bind() {
			on( 'prev', function () {
				go( page - 1 );
			} );
			on( 'next', function () {
				go( page + 1 );
			} );
			on( 'out', function () {
				setZoom( step( false ) || scale );
			} );
			on( 'in', function () {
				setZoom( step( true ) || scale );
			} );
			numbers.forEach( function ( number ) {
				number.addEventListener( 'change', function () {
					var wanted = parseInt( number.value, 10 );
					return isNaN( wanted ) ? update() : go( wanted );
				} );
			} );
			if ( select ) {
				select.addEventListener( 'change', function () {
					if ( select.value ) {
						setZoom( select.value === 'width' || select.value === 'page' ? select.value : parseFloat( select.value ) );
					}
				} );
			}
			on( 'print', printFile.bind( null, config.url ) );
			if ( document.fullscreenEnabled ) {
				each( 'fullscreen', function ( button ) {
					button.hidden = false;
					button.addEventListener( 'click', function () {
						return document.fullscreenElement === root ? document.exitFullscreen() : root.requestFullscreen();
					} );
					document.addEventListener( 'fullscreenchange', function () {
						button.setAttribute( 'aria-pressed', String( document.fullscreenElement === root ) );
					} );
				} );
			}
			if ( side ) {
				on( 'side', function () {
					if ( ! side.cladFilled ) {
						side.cladFilled = true;
						panel();
					}
					side.hidden = ! side.hidden;
					this.setAttribute( 'aria-expanded', String( ! side.hidden ) );
					update();
				} );
			}
			if ( find ) {
				var typing = 0;
				on( 'search', function () {
					searching( find.hidden );
				} );
				on( 'up', seek.bind( null, -1 ) );
				on( 'down', seek.bind( null, 1 ) );
				on( 'close', searching.bind( null, false ) );
				query.addEventListener( 'input', function () {
					clearTimeout( typing );
					typing = setTimeout( seek, 300, 1 );
				} );
				query.addEventListener( 'keydown', function ( event ) {
					if ( event.key === 'Enter' ) {
						event.preventDefault();
						clearTimeout( typing );
						seek( event.shiftKey ? -1 : 1 );
					} else if ( event.key === 'Escape' ) {
						searching( false );
					}
				} );
				// Ctrl+F inside the viewer searches the whole document, not just the page shown.
				root.addEventListener( 'keydown', function ( event ) {
					if ( ( event.ctrlKey || event.metaKey ) && event.key === 'f' ) {
						event.preventDefault();
						searching( true );
					}
				} );
			}
			// Arrow keys turn pages while a page fits sideways; otherwise they scroll it.
			area.addEventListener( 'keydown', function ( event ) {
				var forward = { ArrowRight: 1, ArrowLeft: -1 }[ event.key ];
				if ( forward && area.classList.contains( 'is-fitted' ) ) {
					event.preventDefault();
					go( page + ( rtl() ? -forward : forward ) );
				}
			} );
			if ( scroll ) {
				// The page a third of the way down the frame is the current one.
				area.addEventListener( 'scroll', function () {
					var line = area.scrollTop + area.clientHeight / 3;
					var number = 1;
					while ( number < doc.numPages && slots[ number + 1 ].el.offsetTop <= line ) {
						number++;
					}
					if ( ! skip && number !== page ) {
						page = number;
						scale = slots[ page ].scale;
						update();
					}
					skip = false;
				} );
			}
			if ( window.ResizeObserver ) {
				var width = area.clientWidth;
				var height = area.clientHeight;
				new window.ResizeObserver( function () {
					if ( typeof zoom === 'string' && ( area.clientWidth !== width || area.clientHeight !== height ) ) {
						width = area.clientWidth;
						height = area.clientHeight;
						redraw();
					}
				} ).observe( area );
			}

			area.addEventListener( 'pointerdown', function ( event ) {
				if ( event.pointerType !== 'touch' ) {
					return;
				}
				touches.set( event.pointerId, { x: event.clientX, y: event.clientY } );
				if ( touches.size === 2 ) {
					gesture = { pinch: spread(), scale: scale, factor: 1 };
				} else if ( touches.size === 1 ) {
					gesture = { x: event.clientX, y: event.clientY };
				}
			} );
			area.addEventListener( 'pointermove', function ( event ) {
				if ( ! touches.has( event.pointerId ) ) {
					return;
				}
				touches.set( event.pointerId, { x: event.clientX, y: event.clientY } );
				if ( gesture && gesture.pinch && touches.size === 2 ) {
					gesture.factor = spread() / gesture.pinch;
					sheet.style.transform = 'scale(' + gesture.factor + ')';
				}
			} );
			function lift( event ) {
				if ( ! touches.has( event.pointerId ) ) {
					return;
				}
				touches.delete( event.pointerId );
				if ( gesture && gesture.pinch ) {
					if ( touches.size === 0 ) {
						setZoom( Math.min( Math.max( gesture.scale * gesture.factor, config.steps[ 0 ] ), config.steps[ config.steps.length - 1 ] ) );
						gesture = null;
					}
					return;
				}
				var across = event.clientX - ( gesture ? gesture.x : event.clientX );
				var down = event.clientY - ( gesture ? gesture.y : event.clientY );
				gesture = null;
				if ( event.type === 'pointerup' && area.classList.contains( 'is-fitted' ) && Math.abs( across ) > SWIPE && Math.abs( across ) > 2 * Math.abs( down ) ) {
					go( page + ( ( across < 0 ) !== rtl() ? 1 : -1 ) );
				}
			}
			area.addEventListener( 'pointerup', lift );
			area.addEventListener( 'pointercancel', lift );
		}

		return function start() {
			load( config ).then( function ( shared ) {
				pdfjs = shared.pdfjs;
				var loading = pdfjs.getDocument( {
					worker: shared.worker,
					url: config.url,
					cMapUrl: config.assets + 'cmaps/',
					cMapPacked: true,
					standardFontDataUrl: config.assets + 'standard_fonts/',
					wasmUrl: config.assets + 'wasm/',
					iccUrl: config.assets + 'iccs/',
					enableXfa: false,
				} );
				live.push( { root: root, loading: loading } );
				return loading.promise;
			} ).then( function ( pdf ) {
				doc = pdf;
				page = Math.min( Math.max( 1, config.start ), pdf.numPages );
				return pdf.getPage( page );
			} ).then( function ( pdfPage ) {
				first = pdfPage.getViewport( { scale: 1 } );
				root.querySelectorAll( ':disabled' ).forEach( function ( control ) {
					control.disabled = false;
				} );
				bind();
				root.classList.add( 'is-ready' );
				if ( ! scroll ) {
					draw( slot( page ) );
					return;
				}
				seen = new IntersectionObserver( function ( entries ) {
					entries.forEach( function ( entry ) {
						var place = entry.target.cladSlot;
						place.near = entry.isIntersecting;
						if ( place.near && place.drawn !== place.scale ) {
							draw( place );
						} else if ( ! place.near ) {
							// Pages far away give their memory back.
							place.ticket++;
							place.drawn = 0;
							place.layer = null;
							place.el.replaceChildren();
						}
					} );
				}, { root: area, rootMargin: '100% 0px' } );
				layout();
				go( page, true );
			} ).catch( fail );
		};
	}

	// In the editor a change replaces the widget; its old document goes too.
	function sweep() {
		live = live.filter( function ( entry ) {
			if ( entry.root.isConnected ) {
				return true;
			}
			entry.loading.destroy();
			return false;
		} );
	}

	function setup( root ) {
		if ( root.cladDocumentSeen ) {
			return;
		}
		root.cladDocumentSeen = true;
		sweep();
		var start;
		try {
			start = viewer( root );
		} catch ( error ) {
			root.classList.add( 'is-failed' );
			return;
		}
		if ( ! window.IntersectionObserver ) {
			start();
			return;
		}
		if ( ! observer ) {
			observer = new IntersectionObserver( function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( entry.isIntersecting ) {
						observer.unobserve( entry.target );
						entry.target.cladDocumentStart();
					}
				} );
			}, { rootMargin: '300px 0px' } );
		}
		root.cladDocumentStart = start;
		observer.observe( root );
	}

	function init( scope ) {
		var root = scope || document;
		if ( root.matches && root.matches( '.clad-document' ) ) {
			setup( root );
		}
		root.querySelectorAll( '.clad-document' ).forEach( setup );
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
