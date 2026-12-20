/**
 * The table's data editor, in Elementor's editor only: a spreadsheet-style grid that opens over the
 * page. The chart uses it too, in a plain mode: text cells only, no merging and no side panel.
 * Only the rows in view are drawn, so 1,000 rows stay quick. Changes reach the widget, as one
 * undo step, when the editor presses Apply.
 *
 * Also the browser's half of the import (spec §7): pasted text and files are read here, and no file
 * leaves the browser. `Parser.php` follows the same rules for the URL import, and
 * `tests/fixtures/table-import.json` holds the cases both must agree on.
 */
( function ( $ ) {
	var cfg = window.cladTableEditor;
	// wp_localize_script() turns numbers into strings.
	cfg.maxRows = Number( cfg.maxRows );
	cfg.maxCols = Number( cfg.maxCols );
	cfg.maxSize = Number( cfg.maxSize );
	var t = cfg.i18n;
	var ROW_HEIGHT = 34;
	var OVERSCAN = 8;

	function format( template, values ) {
		var i = 0;
		return template.replace( /%(?:(\d)\$)?s/g, function ( match, position ) {
			return values[ position ? position - 1 : i++ ];
		} );
	}

	// A, B … Z, AA.
	function letter( n ) {
		var out = '';
		for ( n = n + 1; n > 0; n = Math.floor( ( n - 1 ) / 26 ) ) {
			out = String.fromCharCode( 65 + ( ( n - 1 ) % 26 ) ) + out;
		}
		return out;
	}

	function el( tag, props, children ) {
		var node = document.createElement( tag );
		Object.keys( props || {} ).forEach( function ( key ) {
			if ( key === 'class' ) {
				node.className = props[ key ];
			} else if ( key.indexOf( 'on' ) === 0 ) {
				node.addEventListener( key.slice( 2 ), props[ key ] );
			} else if ( key in node && key !== 'list' ) {
				node[ key ] = props[ key ];
			} else {
				node.setAttribute( key, props[ key ] );
			}
		} );
		( children || [] ).forEach( function ( child ) {
			if ( child ) {
				node.appendChild( typeof child === 'string' ? document.createTextNode( child ) : child );
			}
		} );
		return node;
	}

	function button( label, onclick, extra ) {
		return el( 'button', Object.assign( { type: 'button', class: 'clad-te__button', onclick: onclick }, extra || {} ), [ label ] );
	}

	/* ---------- Reading CSV and JSON ---------- */

	function readDelimited( text, delimiter, limit ) {
		limit = limit || cfg.maxRows + 2;
		var lines = [];
		var line = [];
		var field = '';
		var quoted = false;
		var i = 0;
		var length = text.length;
		function end() {
			line.push( field );
			field = '';
			if ( line.length > 1 || line[ 0 ] !== '' ) {
				lines.push( line );
			}
			line = [];
		}
		while ( i < length && lines.length < limit ) {
			var char = text[ i ];
			if ( quoted ) {
				if ( char !== '"' ) {
					var next = text.indexOf( '"', i );
					next = next === -1 ? length : next;
					field += text.slice( i, next );
					i = next;
				} else if ( text[ i + 1 ] === '"' ) {
					field += '"';
					i += 2;
				} else {
					quoted = false;
					i++;
				}
			} else if ( char === '"' && field === '' ) {
				quoted = true;
				i++;
			} else if ( char === delimiter ) {
				line.push( field );
				field = '';
				i++;
			} else if ( char === '\n' || char === '\r' ) {
				end();
				i += char === '\r' && text[ i + 1 ] === '\n' ? 2 : 1;
			} else {
				field += char;
				i++;
			}
		}
		if ( lines.length < limit && ( field !== '' || line.length ) ) {
			end();
		}
		return lines;
	}

	function detectDelimiter( text ) {
		var best = ',';
		var score = 0;
		[ ',', ';', '\t' ].forEach( function ( candidate ) {
			var frequency = {};
			readDelimited( text, candidate, 20 ).forEach( function ( line ) {
				frequency[ line.length ] = ( frequency[ line.length ] || 0 ) + 1;
			} );
			Object.keys( frequency ).forEach( function ( fields ) {
				if ( Number( fields ) > 1 && fields * frequency[ fields ] > score ) {
					score = fields * frequency[ fields ];
					best = candidate;
				}
			} );
		} );
		return best;
	}

	function shape( lines ) {
		var truncated = lines.length > cfg.maxRows + 1;
		lines = lines.slice( 0, cfg.maxRows + 1 );
		var columns = 0;
		lines.forEach( function ( line ) {
			columns = Math.max( columns, line.length );
		} );
		if ( columns > cfg.maxCols ) {
			truncated = true;
			columns = cfg.maxCols;
		}
		return {
			rows: lines.map( function ( line ) {
				var out = line.slice( 0, columns );
				while ( out.length < columns ) {
					out.push( '' );
				}
				return out;
			} ),
			has_header: true,
			truncated: truncated,
		};
	}

	function scalar( value ) {
		if ( typeof value === 'boolean' ) {
			return value ? 'true' : 'false';
		}
		return typeof value === 'number' || typeof value === 'string' ? String( value ) : '';
	}

	function parseJson( text ) {
		var data;
		try {
			data = JSON.parse( text );
		} catch ( e ) {
			return null;
		}
		if ( data && ! Array.isArray( data ) && typeof data === 'object' ) {
			data = data.rows || data.data;
		}
		if ( ! Array.isArray( data ) ) {
			return null;
		}
		data = data.filter( function ( row ) {
			return row && typeof row === 'object';
		} );
		if ( ! data.length ) {
			return null;
		}
		if ( Array.isArray( data[ 0 ] ) ) {
			return shape(
				data.map( function ( row ) {
					return ( Array.isArray( row ) ? row : Object.values( row ) ).map( scalar );
				} )
			);
		}
		var keys = [];
		data.forEach( function ( row ) {
			Object.keys( row ).forEach( function ( key ) {
				if ( keys.indexOf( key ) === -1 ) {
					keys.push( key );
				}
			} );
		} );
		return shape(
			[ keys ].concat(
				data.map( function ( row ) {
					return keys.map( function ( key ) {
						return key in row ? scalar( row[ key ] ) : '';
					} );
				} )
			)
		);
	}

	function parse( text ) {
		text = text.replace( /^﻿/, '' );
		if ( /^\s*[[{]/.test( text ) ) {
			var json = parseJson( text );
			if ( json ) {
				return json;
			}
		}
		var lines = readDelimited( text, detectDelimiter( text ) );
		return lines.length ? shape( lines ) : null;
	}

	// For the shared parser test.
	cfg.parse = parse;

	/* ---------- Reading Excel files ---------- */

	// An .xlsx file is a ZIP of XML files, read here with what browsers already have: no library,
	// and nothing is uploaded. Formulas aren't worked out; a cell holds what Excel last saved for it.
	var EXCEL_MAX_FILE = 10 * 1024 * 1024;
	var EXCEL_MAX_UNPACKED = 64 * 1024 * 1024;

	// Excel's built-in number formats (the ones it doesn't write into the file). 14 follows the
	// reader's region in Excel, so it becomes a date that can't be misread.
	var EXCEL_FORMATS = {
		1: '0',
		2: '0.00',
		3: '#,##0',
		4: '#,##0.00',
		9: '0%',
		10: '0.00%',
		14: 'yyyy-mm-dd',
		15: 'd-mmm-yy',
		16: 'd-mmm',
		17: 'mmm-yy',
		18: 'h:mm AM/PM',
		19: 'h:mm:ss AM/PM',
		20: 'h:mm',
		21: 'h:mm:ss',
		22: 'yyyy-mm-dd h:mm',
		37: '#,##0',
		38: '#,##0',
		39: '#,##0.00',
		40: '#,##0.00',
		45: 'mm:ss',
		46: '[h]:mm:ss',
		47: 'mm:ss',
	};

	function zipEntries( buffer ) {
		var view = new DataView( buffer );
		var end = view.byteLength - 22;
		var oldest = Math.max( 0, end - 65535 );
		while ( end >= oldest && view.getUint32( end, true ) !== 0x06054b50 ) {
			end--;
		}
		if ( end < oldest ) {
			throw new Error( 'Not a ZIP file' );
		}
		var entries = Object.create( null );
		var count = view.getUint16( end + 10, true );
		var at = view.getUint32( end + 16, true );
		for ( var n = 0; n < count; n++ ) {
			var nameLength = view.getUint16( at + 28, true );
			var name = new TextDecoder().decode( new Uint8Array( buffer, at + 46, nameLength ) );
			entries[ name.toLowerCase() ] = {
				method: view.getUint16( at + 10, true ),
				size: view.getUint32( at + 20, true ),
				offset: view.getUint32( at + 42, true ),
			};
			at += 46 + nameLength + view.getUint16( at + 30, true ) + view.getUint16( at + 32, true );
		}
		return entries;
	}

	function unzip( buffer, entry ) {
		var view = new DataView( buffer );
		var start = entry.offset + 30 + view.getUint16( entry.offset + 26, true ) + view.getUint16( entry.offset + 28, true );
		var packed = new Uint8Array( buffer, start, entry.size );
		if ( entry.method === 0 ) {
			return Promise.resolve( new TextDecoder().decode( packed ) );
		}
		var reader = new Blob( [ packed ] ).stream().pipeThrough( new DecompressionStream( 'deflate-raw' ) ).getReader();
		var parts = [];
		var total = 0;
		function pump() {
			return reader.read().then( function ( chunk ) {
				if ( chunk.done ) {
					return new Blob( parts ).text();
				}
				// The size the file states can't be trusted: count what really comes out.
				total += chunk.value.length;
				if ( total > EXCEL_MAX_UNPACKED ) {
					reader.cancel();
					throw new Error( 'Too large when unpacked' );
				}
				parts.push( chunk.value );
				return pump();
			} );
		}
		return pump();
	}

	function parseXml( text ) {
		var doc = new DOMParser().parseFromString( text, 'application/xml' );
		if ( doc.getElementsByTagName( 'parsererror' ).length ) {
			throw new Error( 'Not XML' );
		}
		return doc;
	}

	// By local name: some programs write prefixed tags such as `x:row`.
	function tags( node, name ) {
		return node.getElementsByTagNameNS( '*', name );
	}

	function unescapeExcel( text ) {
		return text
			.replace( /_x([0-9A-Fa-f]{4})_/g, function ( all, code ) {
				return String.fromCharCode( parseInt( code, 16 ) );
			} )
			.replace( /\r\n?/g, '\n' );
	}

	function excelText( node ) {
		var text = '';
		var runs = tags( node, 't' );
		for ( var i = 0; i < runs.length; i++ ) {
			// Phonetic guides aren't part of the text.
			if ( runs[ i ].parentNode.localName !== 'rPh' ) {
				text += runs[ i ].textContent;
			}
		}
		return unescapeExcel( text );
	}

	function isDateFormat( code ) {
		return /[ymdhs]/i.test( code.replace( /"[^"]*"|\\.|_.|\*.|\[(?!h+\]|m+\]|s+\])[^\]]*\]/gi, '' ) );
	}

	function pad( number ) {
		return ( number < 10 ? '0' : '' ) + number;
	}

	// A date as its format shows it. Days count from 1899-12-30, which also absorbs Excel's
	// imaginary 29 February 1900 for every date after it.
	function excelDate( serial, code, date1904 ) {
		var date = new Date( Date.UTC( 1899, 11, 30 ) + Math.round( ( serial + ( date1904 ? 1462 : 0 ) ) * 86400 ) * 1000 );
		var parts = code.split( ';' )[ 0 ].match( /"[^"]*"|\\.|\[[^\]]*\]|_.|\*.|y+|m+|d+|h+|s+|AM\/PM|A\/P|\.0+|[\s\S]/gi ) || [];
		var kinds = parts.map( function ( part ) {
			if ( /^\[h/i.test( part ) ) {
				return 'H';
			}
			return /^[ymdhs]/i.test( part ) ? part.charAt( 0 ).toLowerCase() : '';
		} );
		var hours = date.getUTCHours();
		if ( /AM\/PM|A\/P/i.test( code ) ) {
			hours = hours % 12 || 12;
		}
		function neighbour( from, step ) {
			for ( var i = from + step; i >= 0 && i < kinds.length; i += step ) {
				if ( kinds[ i ] ) {
					return kinds[ i ].toLowerCase();
				}
			}
			return '';
		}
		function name( options ) {
			options.timeZone = 'UTC';
			return date.toLocaleString( undefined, options );
		}
		function sized( size, number ) {
			return size > 1 ? pad( number ) : String( number );
		}
		return parts
			.map( function ( part, i ) {
				var size = part.length;
				switch ( kinds[ i ] ) {
					case 'y':
						return size > 2 ? String( date.getUTCFullYear() ) : pad( date.getUTCFullYear() % 100 );
					case 'd':
						if ( size > 2 ) {
							return name( { weekday: size > 3 ? 'long' : 'short' } );
						}
						return sized( size, date.getUTCDate() );
					case 'm':
						// After hours or before seconds, "m" is minutes.
						if ( neighbour( i, -1 ) === 'h' || neighbour( i, 1 ) === 's' ) {
							return sized( size, date.getUTCMinutes() );
						}
						if ( size > 2 ) {
							return name( { month: size > 3 ? 'long' : 'short' } );
						}
						return sized( size, date.getUTCMonth() + 1 );
					case 'h':
						return sized( size, hours );
					case 'H':
						return String( Math.floor( serial * 24 ) );
					case 's':
						return sized( size, date.getUTCSeconds() );
				}
				if ( /^(AM\/PM|A\/P)$/i.test( part ) ) {
					return date.getUTCHours() < 12 ? 'AM' : 'PM';
				}
				if ( part.charAt( 0 ) === '"' ) {
					return part.slice( 1, -1 );
				}
				if ( part.charAt( 0 ) === '\\' ) {
					return part.charAt( 1 );
				}
				return /^(\[|_|\*|\.0)/.test( part ) ? '' : part;
			} )
			.join( '' );
	}

	// A number as its format shows it: prefix and suffix, decimals, thousands, percent. Anything
	// more exotic (fractions, scientific) stays the plain number.
	function excelNumber( value, code ) {
		var plain = String( parseFloat( value.toPrecision( 15 ) ) );
		var sections = code.split( ';' );
		var section = sections[ 0 ];
		var number = value;
		if ( value < 0 && sections[ 1 ] ) {
			section = sections[ 1 ];
			number = -value;
		} else if ( value === 0 && sections[ 2 ] ) {
			section = sections[ 2 ];
		}
		var pieces =
			section
				.replace( /\[\$([^\]-]*)[^\]]*\]/g, '"$1"' )
				.replace( /\[[^\]]*\]|_.|\*./g, '' )
				.match( /"[^"]*"|\\.|[#0?][#0?,.]*|[\s\S]/g ) || [];
		var prefix = '';
		var suffix = '';
		var pattern = '';
		for ( var i = 0; i < pieces.length; i++ ) {
			var piece = pieces[ i ];
			if ( /^[#0?]/.test( piece ) ) {
				if ( pattern ) {
					return plain;
				}
				pattern = piece;
			} else if ( /^[/Ee]$/.test( piece ) ) {
				return plain;
			} else if ( piece === '%' ) {
				number *= 100;
				suffix += '%';
			} else {
				var literal = piece.charAt( 0 ) === '"' ? piece.slice( 1, -1 ) : piece.replace( /^\\/, '' );
				if ( pattern ) {
					suffix += literal;
				} else {
					prefix += literal;
				}
			}
		}
		if ( ! pattern ) {
			return plain;
		}
		var fraction = pattern.split( '.' )[ 1 ] || '';
		var text = Math.abs( number ).toFixed( fraction.length ).split( '.' );
		var whole = pattern.indexOf( ',' ) >= 0 ? text[ 0 ].replace( /\B(?=(\d{3})+$)/g, ',' ) : text[ 0 ];
		// `#` decimals show only when they count.
		var digits = text[ 1 ] || '';
		var decimals = digits.slice( 0, Math.max( fraction.replace( /[#?]+$/, '' ).length, digits.replace( /0+$/, '' ).length ) );
		return ( number < 0 ? '-' : '' ) + prefix + whole + ( decimals ? '.' + decimals : '' ) + suffix;
	}

	function excelCell( cell, book ) {
		var type = cell.getAttribute( 't' );
		if ( type === 'inlineStr' ) {
			return excelText( cell );
		}
		var holder = tags( cell, 'v' )[ 0 ];
		var raw = holder ? holder.textContent : '';
		if ( type === 's' ) {
			return book.strings[ Number( raw ) ] || '';
		}
		if ( type === 'b' ) {
			return raw === '1' ? 'TRUE' : 'FALSE';
		}
		if ( type === 'str' || type === 'e' || raw === '' ) {
			return unescapeExcel( raw );
		}
		var value = Number( raw );
		if ( ! isFinite( value ) ) {
			return raw;
		}
		var code = book.formats[ Number( cell.getAttribute( 's' ) ) || 0 ] || 'General';
		if ( /^(General|@)$/i.test( code ) ) {
			return String( parseFloat( value.toPrecision( 15 ) ) );
		}
		return isDateFormat( code ) ? excelDate( value, code, book.date1904 ) : excelNumber( value, code );
	}

	function excelColumn( reference ) {
		var letters = /^[A-Za-z]+/.exec( reference );
		var column = 0;
		for ( var i = 0; letters && i < letters[ 0 ].length; i++ ) {
			column = column * 26 + letters[ 0 ].toUpperCase().charCodeAt( i ) - 64;
		}
		return column - 1;
	}

	function excelRowNumber( reference ) {
		return parseInt( reference.replace( /^[A-Za-z]+/, '' ), 10 ) - 1;
	}

	// The merged cells that land in what's kept, in its positions.
	function excelSpans( doc, found, first, parsed ) {
		var width = parsed.rows[ 0 ].length;
		var spans = [];
		Array.prototype.forEach.call( tags( doc, 'mergeCell' ), function ( merge ) {
			var ends = ( merge.getAttribute( 'ref' ) || '' ).split( ':' );
			if ( ends.length !== 2 ) {
				return;
			}
			var top = excelRowNumber( ends[ 0 ] );
			var bottom = excelRowNumber( ends[ 1 ] );
			var column = excelColumn( ends[ 0 ] ) - first;
			var colspan = Math.min( excelColumn( ends[ 1 ] ) - first + 1, width ) - column;
			var rowspan = found.filter( function ( row ) {
				return row.at >= top && row.at <= bottom;
			} ).length;
			var r = found.findIndex( function ( row ) {
				return row.at === top;
			} );
			if ( r >= 0 && r < parsed.rows.length && column >= 0 && colspan > 0 && ( colspan > 1 || rowspan > 1 ) ) {
				spans.push( { r: r, c: column, colspan: colspan, rowspan: rowspan } );
			}
		} );
		return spans;
	}

	// One sheet as rows of text and merged cells. Empty rows and the empty margins are left out.
	function excelSheet( doc, book ) {
		var found = [];
		var first = Infinity;
		var last = -1;
		var nextRow = 0;
		var rows = tags( doc, 'row' );
		for ( var i = 0; i < rows.length && found.length <= cfg.maxRows + 1; i++ ) {
			var number = parseInt( rows[ i ].getAttribute( 'r' ), 10 );
			var at = number ? number - 1 : nextRow;
			nextRow = at + 1;
			var cells = tags( rows[ i ], 'c' );
			var values = Object.create( null );
			var nextColumn = 0;
			var filled = false;
			for ( var j = 0; j < cells.length; j++ ) {
				var reference = cells[ j ].getAttribute( 'r' );
				var column = reference ? excelColumn( reference ) : nextColumn;
				nextColumn = column + 1;
				var text = excelCell( cells[ j ], book );
				if ( text !== '' ) {
					values[ column ] = text;
					filled = true;
					first = Math.min( first, column );
					last = Math.max( last, column );
				}
			}
			if ( filled ) {
				found.push( { at: at, values: values } );
			}
		}
		if ( ! found.length ) {
			return null;
		}
		// One past the limit, so that shape() says it was cut.
		last = Math.min( last, first + cfg.maxCols );
		var parsed = shape(
			found.map( function ( row ) {
				var line = [];
				for ( var c = first; c <= last; c++ ) {
					line.push( row.values[ c ] || '' );
				}
				return line;
			} )
		);
		parsed.spans = excelSpans( doc, found, first, parsed );
		return parsed;
	}

	function excelFormats( styles ) {
		var custom = Object.create( null );
		Array.prototype.forEach.call( tags( styles, 'numFmt' ), function ( item ) {
			custom[ item.getAttribute( 'numFmtId' ) ] = item.getAttribute( 'formatCode' );
		} );
		var cellStyles = tags( styles, 'cellXfs' )[ 0 ];
		return ! cellStyles ?
			[] :
			Array.prototype.map.call( tags( cellStyles, 'xf' ), function ( item ) {
				var id = item.getAttribute( 'numFmtId' );
				return custom[ id ] || EXCEL_FORMATS[ id ] || 'General';
			} );
	}

	// Opens a workbook: its visible sheets, each read when asked for.
	function openExcel( buffer ) {
		var entries = zipEntries( buffer );
		function file( path ) {
			var entry = entries[ path.toLowerCase() ];
			return entry ? unzip( buffer, entry ) : Promise.resolve( '' );
		}
		return Promise.all( [
			file( 'xl/workbook.xml' ),
			file( 'xl/_rels/workbook.xml.rels' ),
			file( 'xl/sharedStrings.xml' ),
			file( 'xl/styles.xml' ),
		] ).then( function ( files ) {
			var workbook = parseXml( files[ 0 ] );
			var targets = Object.create( null );
			Array.prototype.forEach.call( tags( parseXml( files[ 1 ] ), 'Relationship' ), function ( item ) {
				targets[ item.getAttribute( 'Id' ) ] = item.getAttribute( 'Target' );
			} );
			var properties = tags( workbook, 'workbookPr' )[ 0 ];
			var book = {
				strings: files[ 2 ] ? Array.prototype.map.call( tags( parseXml( files[ 2 ] ), 'si' ), excelText ) : [],
				formats: files[ 3 ] ? excelFormats( parseXml( files[ 3 ] ) ) : [],
				date1904: !! properties && /^(1|true)$/.test( properties.getAttribute( 'date1904' ) || '' ),
				sheets: [],
			};
			Array.prototype.forEach.call( tags( workbook, 'sheet' ), function ( sheet ) {
				if ( /hidden/i.test( sheet.getAttribute( 'state' ) || '' ) ) {
					return;
				}
				// `r:id`, whatever the prefix.
				var id = Array.prototype.filter.call( sheet.attributes, function ( attribute ) {
					return attribute.localName === 'id';
				} )[ 0 ];
				var target = id ? targets[ id.value ] : '';
				if ( target ) {
					book.sheets.push( {
						name: sheet.getAttribute( 'name' ) || '',
						path: target.charAt( 0 ) === '/' ? target.slice( 1 ) : 'xl/' + target,
					} );
				}
			} );
			if ( ! book.sheets.length ) {
				throw new Error( 'No sheets' );
			}
			book.read = function ( index ) {
				return file( book.sheets[ index ].path ).then( function ( text ) {
					return excelSheet( parseXml( text ), book );
				} );
			};
			return book;
		} );
	}

	/* ---------- Cells ---------- */

	function cellObject( cell ) {
		if ( cell && typeof cell === 'object' ) {
			return Object.assign( { type: 'text', text: '' }, cell );
		}
		return { type: 'text', text: cell === null || cell === undefined ? '' : String( cell ) };
	}

	// As stored: plain text stays a string, the smallest thing that holds it.
	function cellCompact( cell ) {
		var keep = { type: cell.type };
		[ 'text', 'url', 'alt' ].forEach( function ( key ) {
			if ( cell[ key ] ) {
				keep[ key ] = cell[ key ];
			}
		} );
		if ( cell.new_tab ) {
			keep.new_tab = true;
		}
		if ( cell.id ) {
			keep.id = cell.id;
		}
		if ( cell.icon && cell.icon.value ) {
			keep.icon = cell.icon;
		}
		if ( cell.colspan > 1 ) {
			keep.colspan = cell.colspan;
		}
		if ( cell.rowspan > 1 ) {
			keep.rowspan = cell.rowspan;
		}
		return keep.type === 'text' && Object.keys( keep ).length <= 2 ? keep.text || '' : keep;
	}

	function span( cell, key ) {
		return cell && typeof cell === 'object' && cell[ key ] > 1 ? cell[ key ] : 1;
	}

	// What a grid cell shows. Icons and images have no text to edit there.
	function cellDisplay( cell ) {
		if ( cell.type === 'icon' ) {
			return t.types.icon + ( cell.text ? ': ' + cell.text : '' );
		}
		if ( cell.type === 'image' ) {
			return t.types.image + ( cell.alt ? ': ' + cell.alt : '' );
		}
		return cell.text || '';
	}

	/* ---------- The editor ---------- */

	function Editor( control, plain ) {
		this.control = control;
		this.plain = !! plain;
		this.dirty = false;
		this.active = { r: 0, c: 0 };
		this.anchor = { r: 0, c: 0 };
		this.window = null;
		this.load( control.getControlValue() );
		this.build();
		// What Elementor's icon control does when drawn, or the icon library's first tab stays empty.
		if ( elementor.iconManager && elementor.iconManager.loadIconLibraries ) {
			elementor.iconManager.loadIconLibraries();
		}
	}

	Editor.prototype.load = function ( raw ) {
		raw = JSON.parse( JSON.stringify( raw || {} ) );
		var head = Array.isArray( raw.head ) ? raw.head : [];
		var rows = Array.isArray( raw.rows ) ? raw.rows.filter( Array.isArray ) : [];
		if ( this.plain ) {
			// An import can bring merged cells, and a chart has no use for them.
			head = head.map( csvText );
			rows = rows.map( function ( row ) {
				return row.map( csvText );
			} );
		}
		var count = head.length;
		rows.forEach( function ( row ) {
			count = Math.max( count, row.length );
		} );
		if ( ! count ) {
			count = 3;
			rows = [ [ '', '', '' ], [ '', '', '' ] ];
		}
		function pad( row ) {
			while ( row.length < count ) {
				row.push( '' );
			}
			return row;
		}
		this.head = pad( head );
		this.rows = rows.map( pad );
		if ( ! this.rows.length ) {
			this.rows = [ pad( [] ) ];
		}
		var columns = Array.isArray( raw.columns ) ? raw.columns : [];
		this.columns = this.head.map( function ( x, c ) {
			// An empty object comes back from PHP as an empty array, which can't hold settings.
			return columns[ c ] && typeof columns[ c ] === 'object' && ! Array.isArray( columns[ c ] ) ? columns[ c ] : {};
		} );
		this.computeOwners();
	};

	// A phrase, in the chart's words when it has its own.
	Editor.prototype.word = function ( key ) {
		return this.plain && t.chart[ key ] ? t.chart[ key ] : t[ key ];
	};

	Editor.prototype.row = function ( r ) {
		return r < 0 ? this.head : this.rows[ r ];
	};

	// Positions covered by a span: "r,c" => the cell that covers them.
	Editor.prototype.computeOwners = function () {
		var owners = new Map();
		function note( r, c, cell, rows ) {
			var rowspan = span( cell, 'rowspan' );
			var colspan = span( cell, 'colspan' );
			if ( rowspan === 1 && colspan === 1 ) {
				return;
			}
			for ( var y = 0; y < rowspan && r + y < rows; y++ ) {
				for ( var x = 0; x < colspan; x++ ) {
					if ( x || y ) {
						owners.set( ( r + y ) + ',' + ( c + x ), { r: r, c: c } );
					}
				}
			}
		}
		var total = this.rows.length;
		this.head.forEach( function ( cell, c ) {
			note( -1, c, cell, 0 );
		} );
		this.rows.forEach( function ( row, r ) {
			row.forEach( function ( cell, c ) {
				note( r, c, cell, total );
			} );
		} );
		this.owners = owners;
	};

	Editor.prototype.owner = function ( r, c ) {
		return this.owners.get( r + ',' + c ) || { r: r, c: c };
	};

	Editor.prototype.touched = function () {
		this.dirty = true;
	};

	Editor.prototype.build = function () {
		var self = this;
		this.status = el( 'p', { class: 'clad-te__status', role: 'status' } );
		this.count = el( 'p', { class: 'clad-te__count' } );
		this.toolbar = el( 'div', { class: 'clad-te__toolbar', role: 'toolbar', 'aria-label': this.word( 'title' ) }, [
			button( t.import, function () {
				self.showImport();
			}, { class: 'clad-te__button clad-te__button--strong' } ),
			button( t.exportCsv, this.exportCsv.bind( this ) ),
			button( t.addRow, this.addRow.bind( this ) ),
			button( t.addCol, this.addColumn.bind( this ) ),
			button( t.delRow, this.deleteRow.bind( this ) ),
			button( t.delCol, this.deleteColumn.bind( this ) ),
			button( t.rowUp, this.moveRow.bind( this, -1 ) ),
			button( t.rowDown, this.moveRow.bind( this, 1 ) ),
			button( t.colLeft, this.moveColumn.bind( this, -1 ) ),
			button( t.colRight, this.moveColumn.bind( this, 1 ) ),
		].concat( this.plain ? [] : [
			button( t.merge, this.merge.bind( this ) ),
			button( t.split, this.split.bind( this ) ),
		] ) );
		this.scroller = el( 'div', { class: 'clad-te__scroller', tabIndex: -1 } );
		this.side = el( 'div', { class: 'clad-te__side' } );
		this.importPane = el( 'div', { class: 'clad-te__import', hidden: true } );
		this.footer = el( 'div', { class: 'clad-te__footer' }, [
			this.count,
			this.status,
			button( t.cancel, this.cancel.bind( this ) ),
			button( t.apply, this.apply.bind( this ), { class: 'clad-te__button clad-te__button--strong clad-te__apply' } ),
		] );
		this.titleId = 'clad-te-title';
		this.root = el( 'div', { class: 'clad-te' + ( this.plain ? ' clad-te--plain' : '' ), role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': this.titleId }, [
			el( 'div', { class: 'clad-te__box' }, [
				el( 'div', { class: 'clad-te__top' }, [
					el( 'h2', { class: 'clad-te__title', id: this.titleId }, [ this.word( 'title' ) ] ),
					button( '×', this.cancel.bind( this ), { class: 'clad-te__button clad-te__close', 'aria-label': t.close } ),
				] ),
				this.toolbar,
				this.plain ? el( 'p', { class: 'clad-te__note clad-te__hint' }, [ t.chart.hint ] ) : null,
				el( 'div', { class: 'clad-te__main' }, [ this.scroller, this.side, this.importPane ] ),
				this.footer,
			] ),
		] );
		this.bindGrid();
		this.root.addEventListener( 'keydown', this.onDialogKey.bind( this ) );
		document.body.appendChild( this.root );
		this.draw();
		this.renderSide();
		this.focusCell();
	};

	Editor.prototype.onDialogKey = function ( event ) {
		// Elementor's own shortcuts wait until this dialog is closed.
		event.stopPropagation();
		if ( event.key === 'Escape' ) {
			event.preventDefault();
			if ( ! this.importPane.hidden ) {
				this.hideImport();
			} else {
				this.cancel();
			}
			return;
		}
		if ( event.key === 'F6' ) {
			event.preventDefault();
			this.nextRegion( event.shiftKey ? -1 : 1 );
			return;
		}
		if ( event.key === 'Tab' ) {
			var items = this.root.querySelectorAll( 'button:not(:disabled), input:not(:disabled), select, textarea, [tabindex="0"]' );
			var visible = Array.prototype.filter.call( items, function ( item ) {
				return item.offsetParent !== null;
			} );
			var first = visible[ 0 ];
			var last = visible[ visible.length - 1 ];
			if ( event.shiftKey && document.activeElement === first ) {
				event.preventDefault();
				last.focus();
			} else if ( ! event.shiftKey && document.activeElement === last ) {
				event.preventDefault();
				first.focus();
			}
		}
	};

	// F6: toolbar, grid, side panel, footer. Tab alone would walk every cell.
	Editor.prototype.nextRegion = function ( step ) {
		var regions = this.plain ? [ this.toolbar, this.scroller, this.footer ] : [ this.toolbar, this.scroller, this.side, this.footer ];
		var at = regions.findIndex( function ( region ) {
			return region.contains( document.activeElement );
		} );
		var next = regions[ ( at + step + regions.length ) % regions.length ];
		if ( next === this.scroller ) {
			this.focusCell();
			return;
		}
		var target = next.querySelector( 'button, input, select, textarea' );
		if ( target ) {
			target.focus();
		}
	};

	/* ---------- Drawing the grid ---------- */

	Editor.prototype.range = function () {
		return {
			top: Math.min( this.anchor.r, this.active.r ),
			bottom: Math.max( this.anchor.r, this.active.r ),
			left: Math.min( this.anchor.c, this.active.c ),
			right: Math.max( this.anchor.c, this.active.c ),
		};
	};

	Editor.prototype.cellNode = function ( r, c ) {
		var self = this;
		var cell = cellObject( this.row( r )[ c ] );
		var label = r < 0 ? format( t.headName, [ letter( c ) ] ) : format( t.cellName, [ r + 1, letter( c ) ] );
		var input = el( 'input', {
			class: 'clad-te__input clad-te__input--' + cell.type,
			type: 'text',
			value: cellDisplay( cell ),
			'aria-label': label,
			'data-r': r,
			'data-c': c,
			readOnly: cell.type === 'icon' || cell.type === 'image',
		} );
		input.addEventListener( 'focus', function () {
			if ( self.selecting ) {
				return;
			}
			self.select( r, c, false );
		} );
		var td = el( 'td', { class: 'clad-te__cell', 'data-r': r, 'data-c': c }, [ input ] );
		var colspan = span( cell, 'colspan' );
		if ( colspan > 1 ) {
			td.colSpan = colspan;
		}
		return td;
	};

	Editor.prototype.draw = function () {
		var self = this;
		var count = this.head.length;
		var colgroup = el( 'colgroup', {}, [ el( 'col', { style: 'width:52px' } ) ] );
		var letters = el( 'tr', { class: 'clad-te__letters' }, [ el( 'td', { class: 'clad-te__corner' } ) ] );
		var headRow = el( 'tr', { class: 'clad-te__headrow' }, [ el( 'th', { class: 'clad-te__rowname', scope: 'row' }, [ t.header ] ) ] );
		for ( var c = 0; c < count; c++ ) {
			colgroup.appendChild( el( 'col', { style: 'width:170px' } ) );
			letters.appendChild(
				el( 'th', { class: 'clad-te__letter', scope: 'col' }, [
					el( 'button', { type: 'button', class: 'clad-te__pick', 'data-pick-col': c }, [ letter( c ) ] ),
				] )
			);
			if ( ! this.owners.has( '-1,' + c ) ) {
				headRow.appendChild( this.cellNode( -1, c ) );
			}
		}
		this.tbody = el( 'tbody' );
		this.table = el( 'table', { class: 'clad-te__grid', style: 'width:' + ( 52 + count * 170 ) + 'px' }, [
			colgroup,
			el( 'thead', {}, [ letters, headRow ] ),
			this.tbody,
		] );
		this.scroller.textContent = '';
		this.scroller.appendChild( this.table );
		this.window = null;
		this.count.textContent = format( t.summary, [ count, this.rows.length ] );
		this.drawRows();
		if ( ! this.scrollBound ) {
			this.scrollBound = true;
			var ticking = false;
			this.scroller.addEventListener( 'scroll', function () {
				if ( ! ticking ) {
					ticking = true;
					window.requestAnimationFrame( function () {
						ticking = false;
						self.drawRows();
					} );
				}
			}, { passive: true } );
		}
	};

	Editor.prototype.drawRows = function () {
		var height = this.scroller.clientHeight || 400;
		var first = Math.max( 0, Math.floor( this.scroller.scrollTop / ROW_HEIGHT ) - OVERSCAN );
		var last = Math.min( this.rows.length - 1, Math.ceil( ( this.scroller.scrollTop + height ) / ROW_HEIGHT ) + OVERSCAN );
		if ( this.window && this.window.first === first && this.window.last === last ) {
			return;
		}
		this.window = { first: first, last: last };
		var hadFocus = document.activeElement && this.tbody.contains( document.activeElement );
		var caret = hadFocus ? document.activeElement.selectionStart : null;

		var fragment = document.createDocumentFragment();
		if ( first > 0 ) {
			fragment.appendChild( el( 'tr', { 'aria-hidden': 'true', style: 'height:' + first * ROW_HEIGHT + 'px' }, [ el( 'td', { colSpan: this.head.length + 1 } ) ] ) );
		}
		for ( var r = first; r <= last; r++ ) {
			var tr = el( 'tr', { style: 'height:' + ROW_HEIGHT + 'px' }, [
				el( 'th', { class: 'clad-te__rowname', scope: 'row' }, [
					el( 'button', { type: 'button', class: 'clad-te__pick', 'data-pick-row': r }, [ String( r + 1 ) ] ),
				] ),
			] );
			for ( var c = 0; c < this.head.length; c++ ) {
				var owner = this.owner( r, c );
				// A span that starts above the rows in view is drawn from the first one.
				var startsHere = owner.r === r && owner.c === c;
				var continues = r === first && owner.r < first && owner.c === c;
				if ( ! startsHere && ! continues ) {
					continue;
				}
				var td = this.cellNode( owner.r, owner.c );
				var rowspan = span( this.rows[ owner.r ][ owner.c ], 'rowspan' );
				var end = Math.min( owner.r + rowspan - 1, last );
				if ( end > r ) {
					td.rowSpan = end - r + 1;
				}
				tr.appendChild( td );
			}
			fragment.appendChild( tr );
		}
		var below = this.rows.length - 1 - last;
		if ( below > 0 ) {
			fragment.appendChild( el( 'tr', { 'aria-hidden': 'true', style: 'height:' + below * ROW_HEIGHT + 'px' }, [ el( 'td', { colSpan: this.head.length + 1 } ) ] ) );
		}
		this.tbody.textContent = '';
		this.tbody.appendChild( fragment );
		this.markSelection();
		if ( hadFocus ) {
			this.focusCell( caret );
		}
	};

	Editor.prototype.markSelection = function () {
		var range = this.range();
		var active = this.active;
		this.table.querySelectorAll( 'td[data-r]' ).forEach( function ( td ) {
			var r = Number( td.dataset.r );
			var c = Number( td.dataset.c );
			td.classList.toggle( 'is-selected', r >= range.top && r <= range.bottom && c >= range.left && c <= range.right );
			td.classList.toggle( 'is-active', r === active.r && c === active.c );
		} );
	};

	Editor.prototype.inputAt = function ( r, c ) {
		return this.table.querySelector( 'input[data-r="' + r + '"][data-c="' + c + '"]' );
	};

	Editor.prototype.focusCell = function ( caret ) {
		var input = this.inputAt( this.active.r, this.active.c );
		if ( ! input ) {
			return;
		}
		this.selecting = true;
		input.focus( { preventScroll: true } );
		this.selecting = false;
		if ( caret !== null && caret !== undefined ) {
			input.setSelectionRange( caret, caret );
		}
	};

	Editor.prototype.reveal = function () {
		var r = this.active.r;
		if ( r >= 0 ) {
			// The two header rows stick to the top of the scroller.
			var top = r * ROW_HEIGHT;
			var view = this.scroller.clientHeight - this.table.tHead.offsetHeight;
			if ( top < this.scroller.scrollTop ) {
				this.scroller.scrollTop = top;
			} else if ( top + ROW_HEIGHT > this.scroller.scrollTop + view ) {
				this.scroller.scrollTop = top + ROW_HEIGHT - view;
			}
		}
		var left = 52 + this.active.c * 170;
		var width = this.scroller.clientWidth - 52;
		if ( left - 52 < this.scroller.scrollLeft ) {
			this.scroller.scrollLeft = left - 52;
		} else if ( left + 170 > this.scroller.scrollLeft + 52 + width ) {
			this.scroller.scrollLeft = left + 170 - 52 - width;
		}
	};

	// Selects a cell (or extends the selection to it), bringing it into view.
	Editor.prototype.select = function ( r, c, extend ) {
		var owner = this.owner( r, c );
		this.active = owner;
		if ( ! extend ) {
			this.anchor = { r: owner.r, c: owner.c };
		}
		this.reveal();
		this.drawRows();
		this.markSelection();
		this.renderSide();
	};

	Editor.prototype.move = function ( r, c, extend ) {
		r = Math.max( -1, Math.min( this.rows.length - 1, r ) );
		c = Math.max( 0, Math.min( this.head.length - 1, c ) );
		this.select( r, c, extend );
		this.focusCell();
		var input = this.inputAt( this.active.r, this.active.c );
		if ( input ) {
			input.select();
		}
	};

	Editor.prototype.bindGrid = function () {
		var self = this;
		var scroller = this.scroller;

		scroller.addEventListener( 'input', function ( event ) {
			var input = event.target;
			if ( ! input.matches( 'input[data-r]' ) ) {
				return;
			}
			var r = Number( input.dataset.r );
			var c = Number( input.dataset.c );
			var cell = cellObject( self.row( r )[ c ] );
			cell.text = input.value;
			self.row( r )[ c ] = cellCompact( cell );
			self.touched();
			self.syncSideText( cell.text );
		} );

		scroller.addEventListener( 'keydown', function ( event ) {
			var input = event.target;
			if ( ! input.matches( 'input[data-r]' ) ) {
				return;
			}
			var a = self.active;
			var cell = self.row( a.r )[ a.c ];
			var length = input.value.length;
			var atStart = input.selectionStart === 0 && input.selectionEnd === 0;
			var atEnd = input.selectionStart === length;
			var whole = input.selectionStart === 0 && input.selectionEnd === length;
			var extend = event.shiftKey;
			var next = null;
			// Right to left, the Right arrow goes back a column, and the Left arrow on.
			var back = getComputedStyle( input ).direction === 'rtl' ? 'ArrowRight' : 'ArrowLeft';
			var on = back === 'ArrowLeft' ? 'ArrowRight' : 'ArrowLeft';
			if ( event.key === 'ArrowUp' ) {
				next = [ a.r - 1, a.c ];
			} else if ( event.key === 'ArrowDown' ) {
				next = [ a.r + span( cell, 'rowspan' ), a.c ];
			} else if ( event.key === back && ( extend || atStart || whole ) ) {
				next = [ a.r, a.c - 1 ];
			} else if ( event.key === on && ( extend || atEnd || whole ) ) {
				next = [ a.r, a.c + span( cell, 'colspan' ) ];
			} else if ( event.key === 'Enter' ) {
				next = [ a.r + ( extend ? -1 : span( cell, 'rowspan' ) ), a.c ];
				extend = false;
			} else if ( ( event.key === 'Delete' || event.key === 'Backspace' ) && self.isRange() ) {
				event.preventDefault();
				self.clearRange();
				return;
			}
			if ( next ) {
				event.preventDefault();
				self.move( next[ 0 ], next[ 1 ], extend );
			}
		} );

		scroller.addEventListener( 'paste', function ( event ) {
			if ( ! event.target.matches( 'input[data-r]' ) ) {
				return;
			}
			var text = event.clipboardData && event.clipboardData.getData( 'text/plain' );
			// A single value goes in the cell as usual.
			if ( text && /[\t\n]/.test( text.replace( /[\r\n]+$/, '' ) ) ) {
				event.preventDefault();
				self.pasteCells( text );
			}
		} );

		scroller.addEventListener( 'copy', function ( event ) {
			if ( self.isRange() && event.clipboardData ) {
				event.preventDefault();
				event.clipboardData.setData( 'text/plain', self.rangeText() );
			}
		} );

		var dragging = false;
		scroller.addEventListener( 'mousedown', function ( event ) {
			var pickRow = event.target.closest( '[data-pick-row]' );
			var pickCol = event.target.closest( '[data-pick-col]' );
			if ( pickRow || pickCol ) {
				event.preventDefault();
				if ( pickRow ) {
					self.pickRow( Number( pickRow.dataset.pickRow ) );
				} else {
					self.pickColumn( Number( pickCol.dataset.pickCol ) );
				}
				return;
			}
			var td = event.target.closest( 'td[data-r]' );
			if ( ! td ) {
				return;
			}
			if ( event.shiftKey ) {
				event.preventDefault();
				self.select( Number( td.dataset.r ), Number( td.dataset.c ), true );
				return;
			}
			dragging = true;
		} );
		scroller.addEventListener( 'mouseover', function ( event ) {
			var td = dragging && event.buttons === 1 && event.target.closest( 'td[data-r]' );
			if ( ! td ) {
				return;
			}
			var r = Number( td.dataset.r );
			var c = Number( td.dataset.c );
			if ( r !== self.active.r || c !== self.active.c ) {
				self.select( r, c, true );
				if ( window.getSelection ) {
					window.getSelection().removeAllRanges();
				}
			}
		} );
		document.addEventListener( 'mouseup', function () {
			dragging = false;
		} );
	};

	Editor.prototype.pickRow = function ( r ) {
		this.anchor = { r: r, c: 0 };
		this.active = { r: r, c: this.head.length - 1 };
		this.markSelection();
		this.active = this.owner( r, 0 );
		this.anchor = { r: r, c: this.head.length - 1 };
		this.renderSide();
		this.markSelection();
		this.focusCell();
	};

	Editor.prototype.pickColumn = function ( c ) {
		this.anchor = { r: this.rows.length - 1, c: c };
		this.active = this.owner( -1, c );
		this.renderSide();
		this.markSelection();
		this.focusCell();
	};

	Editor.prototype.isRange = function () {
		return this.anchor.r !== this.active.r || this.anchor.c !== this.active.c;
	};

	Editor.prototype.clearRange = function () {
		var range = this.range();
		for ( var r = range.top; r <= range.bottom; r++ ) {
			for ( var c = range.left; c <= range.right; c++ ) {
				if ( this.owner( r, c ).r === r && this.owner( r, c ).c === c ) {
					var cell = cellObject( this.row( r )[ c ] );
					cell.text = '';
					this.row( r )[ c ] = cellCompact( cell );
				}
			}
		}
		this.touched();
		this.window = null;
		this.draw();
		this.renderSide();
		this.focusCell();
	};

	Editor.prototype.rangeText = function () {
		var range = this.range();
		var lines = [];
		for ( var r = range.top; r <= range.bottom; r++ ) {
			var line = [];
			for ( var c = range.left; c <= range.right; c++ ) {
				var text = cellObject( this.row( r )[ c ] ).text || '';
				line.push( /[\t\n"]/.test( text ) ? '"' + text.replace( /"/g, '""' ) + '"' : text );
			}
			lines.push( line.join( '\t' ) );
		}
		return lines.join( '\n' );
	};

	// Cells copied from a spreadsheet: filled in from the active cell, growing the table to fit.
	Editor.prototype.pasteCells = function ( text ) {
		var lines = readDelimited( text.replace( /^﻿/, '' ), '\t' );
		var top = this.active.r;
		var left = this.active.c;
		var width = 0;
		lines.forEach( function ( line ) {
			width = Math.max( width, line.length );
		} );
		var neededCols = left + width;
		var neededRows = top + lines.length;
		if ( neededCols > cfg.maxCols || neededRows > cfg.maxRows ) {
			this.say( format( t.limit, [ cfg.maxRows, cfg.maxCols ] ) );
		}
		while ( this.head.length < Math.min( neededCols, cfg.maxCols ) ) {
			this.insertColumnAt( this.head.length );
		}
		while ( this.rows.length < Math.min( neededRows, cfg.maxRows ) ) {
			this.insertRowAt( this.rows.length );
		}
		for ( var y = 0; y < lines.length; y++ ) {
			var r = top + y;
			if ( r >= this.rows.length ) {
				break;
			}
			for ( var x = 0; x < lines[ y ].length; x++ ) {
				var c = left + x;
				if ( c < this.head.length && this.owner( r, c ).r === r && this.owner( r, c ).c === c ) {
					var cell = cellObject( this.row( r )[ c ] );
					cell.text = lines[ y ][ x ];
					this.row( r )[ c ] = cellCompact( cell );
				}
			}
		}
		this.touched();
		this.computeOwners();
		this.draw();
		this.renderSide();
		this.focusCell();
	};

	Editor.prototype.say = function ( message ) {
		this.status.textContent = message;
	};

	/* ---------- Rows and columns ---------- */

	Editor.prototype.insertRowAt = function ( at ) {
		var self = this;
		var row = this.head.map( function ( x, c ) {
			var above = at > 0 ? self.owner( at - 1, c ) : null;
			if ( above && at < self.rows.length ) {
				var master = self.rows[ above.r ][ above.c ];
				if ( above.r + span( master, 'rowspan' ) > at ) {
					// Inside a span: it grows by a row.
					if ( above.c === c ) {
						master.rowspan = span( master, 'rowspan' ) + 1;
					}
					return null;
				}
			}
			return '';
		} );
		this.rows.splice( at, 0, row );
		this.computeOwners();
	};

	Editor.prototype.insertColumnAt = function ( at ) {
		var self = this;
		function addTo( r, row ) {
			var left = at > 0 ? self.owner( r, at - 1 ) : null;
			var inside = false;
			if ( left && at < row.length ) {
				var master = self.row( left.r )[ left.c ];
				if ( left.c + span( master, 'colspan' ) > at ) {
					inside = true;
					if ( left.r === r ) {
						master.colspan = span( master, 'colspan' ) + 1;
					}
				}
			}
			row.splice( at, 0, inside ? null : '' );
		}
		addTo( -1, this.head );
		this.rows.forEach( function ( row, r ) {
			addTo( r, row );
		} );
		this.columns.splice( at, 0, {} );
		this.computeOwners();
	};

	Editor.prototype.addRow = function () {
		if ( this.rows.length >= cfg.maxRows ) {
			this.say( format( t.limit, [ cfg.maxRows, cfg.maxCols ] ) );
			return;
		}
		var at = this.active.r < 0 ? 0 : this.active.r + span( this.row( this.active.r )[ this.active.c ], 'rowspan' );
		this.insertRowAt( at );
		this.touched();
		this.draw();
		this.move( at, this.active.c, false );
	};

	Editor.prototype.addColumn = function () {
		if ( this.head.length >= cfg.maxCols ) {
			this.say( format( t.limit, [ cfg.maxRows, cfg.maxCols ] ) );
			return;
		}
		var at = this.active.c + span( this.row( this.active.r )[ this.active.c ], 'colspan' );
		this.insertColumnAt( at );
		this.touched();
		this.draw();
		this.move( this.active.r, at, false );
	};

	Editor.prototype.deleteRow = function () {
		var r = this.active.r;
		if ( r < 0 || this.rows.length < 2 ) {
			return;
		}
		var self = this;
		this.head.forEach( function ( x, c ) {
			var owner = self.owner( r, c );
			var master = self.rows[ owner.r ][ owner.c ];
			var rowspan = span( master, 'rowspan' );
			if ( rowspan === 1 || owner.c !== c ) {
				return;
			}
			master.rowspan = rowspan - 1;
			if ( owner.r === r ) {
				// The span's first row is going: the next row takes the cell over.
				self.rows[ r + 1 ][ c ] = master;
			}
		} );
		this.rows.splice( r, 1 );
		this.touched();
		this.computeOwners();
		this.draw();
		this.move( Math.min( r, this.rows.length - 1 ), this.active.c, false );
	};

	Editor.prototype.deleteColumn = function () {
		var at = this.active.c;
		if ( this.head.length < 2 ) {
			return;
		}
		var self = this;
		function removeFrom( r, row ) {
			var owner = self.owner( r, at );
			var master = self.row( owner.r )[ owner.c ];
			var colspan = span( master, 'colspan' );
			if ( colspan > 1 && owner.r === r ) {
				master.colspan = colspan - 1;
				if ( owner.c === at ) {
					row[ at + 1 ] = master;
				}
			}
			row.splice( at, 1 );
		}
		removeFrom( -1, this.head );
		this.rows.forEach( function ( row, r ) {
			removeFrom( r, row );
		} );
		this.columns.splice( at, 1 );
		this.touched();
		this.computeOwners();
		this.draw();
		this.move( this.active.r, Math.min( at, this.head.length - 1 ), false );
	};

	Editor.prototype.rowHasSpans = function ( r ) {
		for ( var c = 0; c < this.head.length; c++ ) {
			var owner = this.owner( r, c );
			if ( owner.r !== r || span( this.rows[ r ][ c ], 'rowspan' ) > 1 ) {
				return true;
			}
		}
		return false;
	};

	Editor.prototype.columnHasSpans = function ( c ) {
		for ( var r = -1; r < this.rows.length; r++ ) {
			var owner = this.owner( r, c );
			if ( owner.c !== c || span( this.row( r )[ c ], 'colspan' ) > 1 ) {
				return true;
			}
		}
		return false;
	};

	Editor.prototype.moveRow = function ( step ) {
		var r = this.active.r;
		var to = r + step;
		if ( r < 0 || to < 0 || to >= this.rows.length ) {
			return;
		}
		if ( this.rowHasSpans( r ) || this.rowHasSpans( to ) ) {
			this.say( t.hasSpans );
			return;
		}
		var row = this.rows[ r ];
		this.rows[ r ] = this.rows[ to ];
		this.rows[ to ] = row;
		this.touched();
		this.computeOwners();
		this.draw();
		this.move( to, this.active.c, false );
	};

	Editor.prototype.moveColumn = function ( step ) {
		var c = this.active.c;
		var to = c + step;
		if ( to < 0 || to >= this.head.length ) {
			return;
		}
		if ( this.columnHasSpans( c ) || this.columnHasSpans( to ) ) {
			this.say( t.hasSpans );
			return;
		}
		[ this.head ].concat( this.rows, [ this.columns ] ).forEach( function ( row ) {
			var cell = row[ c ];
			row[ c ] = row[ to ];
			row[ to ] = cell;
		} );
		this.touched();
		this.computeOwners();
		this.draw();
		this.move( this.active.r, to, false );
	};

	Editor.prototype.merge = function () {
		var range = this.range();
		var mixes = range.top < 0 && range.bottom >= 0;
		if ( ! this.isRange() || mixes ) {
			return;
		}
		// Every span touching the selection must lie inside it.
		for ( var r = range.top; r <= range.bottom; r++ ) {
			for ( var c = range.left; c <= range.right; c++ ) {
				var owner = this.owner( r, c );
				var master = this.row( owner.r )[ owner.c ];
				if (
					owner.r < range.top ||
					owner.c < range.left ||
					owner.r + span( master, 'rowspan' ) - 1 > range.bottom ||
					owner.c + span( master, 'colspan' ) - 1 > range.right
				) {
					this.say( t.hasSpans );
					return;
				}
			}
		}
		var parts = [];
		for ( r = range.top; r <= range.bottom; r++ ) {
			for ( c = range.left; c <= range.right; c++ ) {
				if ( this.owner( r, c ).r === r && this.owner( r, c ).c === c ) {
					var text = cellObject( this.row( r )[ c ] ).text;
					if ( text ) {
						parts.push( text );
					}
				}
				if ( r !== range.top || c !== range.left ) {
					this.row( r )[ c ] = null;
				}
			}
		}
		var cell = cellObject( this.row( range.top )[ range.left ] );
		cell.text = parts.join( ' ' );
		cell.colspan = range.right - range.left + 1;
		cell.rowspan = range.bottom - range.top + 1;
		this.row( range.top )[ range.left ] = cellCompact( cell );
		this.touched();
		this.computeOwners();
		this.draw();
		this.move( range.top, range.left, false );
	};

	Editor.prototype.split = function () {
		var a = this.active;
		var cell = this.row( a.r )[ a.c ];
		var rowspan = span( cell, 'rowspan' );
		var colspan = span( cell, 'colspan' );
		if ( rowspan === 1 && colspan === 1 ) {
			return;
		}
		for ( var y = 0; y < rowspan; y++ ) {
			for ( var x = 0; x < colspan; x++ ) {
				if ( x || y ) {
					this.row( a.r + y )[ a.c + x ] = '';
				}
			}
		}
		var whole = cellObject( cell );
		delete whole.colspan;
		delete whole.rowspan;
		this.row( a.r )[ a.c ] = cellCompact( whole );
		this.touched();
		this.computeOwners();
		this.draw();
		this.move( a.r, a.c, false );
	};

	/* ---------- The side panel: the selected cell and its column ---------- */

	Editor.prototype.syncSideText = function ( text ) {
		var field = this.side.querySelector( '[data-field="text"]' );
		if ( field && field !== document.activeElement ) {
			field.value = text;
		}
	};

	Editor.prototype.updateCell = function ( change, redraw ) {
		var a = this.active;
		var cell = cellObject( this.row( a.r )[ a.c ] );
		Object.assign( cell, change );
		this.row( a.r )[ a.c ] = cellCompact( cell );
		this.touched();
		var input = this.inputAt( a.r, a.c );
		if ( input ) {
			input.value = cellDisplay( cell );
			input.readOnly = cell.type === 'icon' || cell.type === 'image';
			input.className = 'clad-te__input clad-te__input--' + cell.type;
		}
		if ( redraw ) {
			this.renderSide();
		}
	};

	function field( label, control ) {
		return el( 'label', { class: 'clad-te__field' }, [ el( 'span', { class: 'clad-te__label' }, [ label ] ), control ] );
	}

	function selectOf( options, value, onchange ) {
		return el(
			'select',
			{ class: 'clad-te__select', onchange: onchange },
			Object.keys( options ).map( function ( key ) {
				return el( 'option', { value: key, selected: key === value }, [ options[ key ] ] );
			} )
		);
	}

	Editor.prototype.renderSide = function () {
		if ( this.plain ) {
			return;
		}
		var self = this;
		var a = this.active;
		var cell = cellObject( this.row( a.r )[ a.c ] );
		var items = [
			el( 'h3', { class: 'clad-te__heading' }, [ t.cell ] ),
			field(
				t.cellType,
				selectOf( t.types, cell.type, function ( event ) {
					self.updateCell( { type: event.target.value }, true );
				} )
			),
		];

		function textInput( label, key, tag ) {
			var control = el( tag || 'input', {
				class: 'clad-te__text',
				value: cell[ key ] || '',
				'data-field': key,
				oninput: function ( event ) {
					var change = {};
					change[ key ] = event.target.value;
					self.updateCell( change );
				},
			} );
			if ( ! tag ) {
				control.type = 'text';
			}
			return field( label, control );
		}

		if ( cell.type === 'text' || cell.type === 'number' ) {
			items.push( textInput( t.text, 'text', cell.type === 'text' ? 'textarea' : '' ) );
		} else if ( cell.type === 'rich' ) {
			var rich = textInput( t.html, 'text', 'textarea' );
			var area = rich.querySelector( 'textarea' );
			var wrap = function ( before, after ) {
				var from = area.selectionStart;
				var to = area.selectionEnd;
				area.setRangeText( before + area.value.slice( from, to ) + after, from, to, 'select' );
				self.updateCell( { text: area.value } );
				area.focus();
			};
			items.push(
				el( 'div', { class: 'clad-te__mini' }, [
					button( t.bold, function () {
						wrap( '<strong>', '</strong>' );
					} ),
					button( t.italic, function () {
						wrap( '<em>', '</em>' );
					} ),
					button( t.addLink, function () {
						var address = window.prompt( t.linkAddress, 'https://' );
						if ( address ) {
							wrap( '<a href="' + address.replace( /"/g, '&quot;' ) + '">', '</a>' );
						}
					} ),
				] ),
				rich
			);
		} else if ( cell.type === 'button' || cell.type === 'link' ) {
			items.push(
				textInput( t.text, 'text' ),
				textInput( t.url, 'url' ),
				el( 'label', { class: 'clad-te__check' }, [
					el( 'input', {
						type: 'checkbox',
						checked: !! cell.new_tab,
						onchange: function ( event ) {
							self.updateCell( { new_tab: event.target.checked } );
						},
					} ),
					t.newTab,
				] )
			);
		} else if ( cell.type === 'icon' ) {
			items.push(
				el( 'div', { class: 'clad-te__pickline' }, [
					this.iconPreview( cell.icon ),
					button( t.iconPick, function () {
						self.pickIcon();
					} ),
				] ),
				textInput( t.iconText, 'text' )
			);
		} else if ( cell.type === 'image' ) {
			items.push(
				el( 'div', { class: 'clad-te__pickline' }, [
					cell.url ? el( 'img', { class: 'clad-te__preview', src: cell.url, alt: '' } ) : null,
					button( t.imagePick, function () {
						self.pickImage();
					} ),
					cell.url || cell.id ?
						button( t.imageRemove, function () {
							self.updateCell( { url: '', id: 0 }, true );
						} ) :
						null,
				] ),
				textInput( t.alt, 'alt' )
			);
		}

		var c = a.c;
		var column = this.columns[ c ];
		items.push(
			el( 'h3', { class: 'clad-te__heading' }, [ format( t.column, [ letter( c ) ] ) ] ),
			field(
				t.align,
				selectOf( t.aligns, column.align || '', function ( event ) {
					column.align = event.target.value;
					self.touched();
				} )
			),
			field(
				t.sort,
				selectOf( t.sorts, column.sort || 'auto', function ( event ) {
					column.sort = event.target.value;
					self.touched();
				} )
			),
			field(
				t.width,
				el( 'input', {
					type: 'text',
					class: 'clad-te__text',
					value: column.width || '',
					oninput: function ( event ) {
						column.width = event.target.value;
						self.touched();
					},
				} )
			),
			el(
				'fieldset',
				{ class: 'clad-te__devices' },
				[ el( 'legend', { class: 'clad-te__label' }, [ t.hide ] ) ].concat(
					Object.keys( t.devices ).map( function ( device ) {
						return el( 'label', { class: 'clad-te__check' }, [
							el( 'input', {
								type: 'checkbox',
								checked: ( column.hide || [] ).indexOf( device ) !== -1,
								onchange: function ( event ) {
									var hide = ( column.hide || [] ).filter( function ( item ) {
										return item !== device;
									} );
									if ( event.target.checked ) {
										hide.push( device );
									}
									column.hide = hide;
									self.touched();
								},
							} ),
							t.devices[ device ],
						] );
					} )
				)
			)
		);

		this.side.textContent = '';
		items.forEach( function ( item ) {
			if ( item ) {
				self.side.appendChild( item );
			}
		} );
	};

	Editor.prototype.iconPreview = function ( icon ) {
		if ( ! icon || ! icon.value ) {
			return null;
		}
		if ( icon.library === 'svg' ) {
			return el( 'img', { class: 'clad-te__preview', src: icon.value.url, alt: '' } );
		}
		return el( 'i', { class: 'clad-te__preview-icon ' + icon.value, 'aria-hidden': 'true' } );
	};

	// Elementor's icon library talks to a control view; this is the part of one it uses.
	Editor.prototype.pickIcon = function () {
		var self = this;
		var a = this.active;
		var picked = null;
		elementor.iconManager.show( {
			view: {
				model: {
					get: function () {
						return false;
					},
				},
				getControlValue: function () {
					return cellObject( self.row( a.r )[ a.c ] ).icon || { value: '', library: '' };
				},
				setValue: function ( value ) {
					picked = value;
				},
				applySavedValue: function () {
					if ( picked ) {
						self.updateCell( { icon: picked }, true );
					}
				},
			},
		} );
	};

	Editor.prototype.pickImage = function () {
		var self = this;
		var frame = wp.media( { library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			var image = frame.state().get( 'selection' ).first().toJSON();
			self.updateCell( { id: image.id, url: image.url, alt: image.alt || '' }, true );
		} );
		frame.open();
	};

	/* ---------- Import ---------- */

	Editor.prototype.showImport = function () {
		var self = this;
		this.scroller.hidden = true;
		this.side.hidden = true;
		this.toolbar.hidden = true;
		this.importPane.hidden = false;
		this.pending = null;

		var message = el( 'p', { class: 'clad-te__message', role: 'status' } );
		var result = el( 'div', { class: 'clad-te__result' } );

		function show( parsed, picker ) {
			result.textContent = '';
			if ( picker ) {
				result.appendChild( picker );
			}
			if ( ! parsed ) {
				message.textContent = t.unreadable;
				return;
			}
			message.textContent = '';
			self.pending = parsed;
			var firstHeader = el( 'input', { type: 'checkbox', checked: parsed.has_header } );
			var preview = el( 'table', { class: 'clad-te__sample' } );
			parsed.rows.slice( 0, 5 ).forEach( function ( row ) {
				preview.appendChild(
					el(
						'tr',
						{},
						row.slice( 0, 8 ).map( function ( text ) {
							return el( 'td', {}, [ text ] );
						} )
					)
				);
			} );
			result.appendChild( el( 'p', {}, [ format( t.found, [ parsed.rows.length, parsed.rows[ 0 ].length ] ) ] ) );
			if ( parsed.truncated ) {
				result.appendChild( el( 'p', { class: 'clad-te__warning' }, [ format( t.truncated, [ cfg.maxRows, cfg.maxCols ] ) ] ) );
			}
			result.appendChild( preview );
			result.appendChild( el( 'label', { class: 'clad-te__check' }, [ firstHeader, t.firstHeader ] ) );
			var use = button(
				self.word( 'useImport' ),
				function () {
					self.applyImport( parsed, firstHeader.checked );
				},
				{ class: 'clad-te__button clad-te__button--strong clad-te__use' }
			);
			result.appendChild( use );
			use.focus();
		}

		function showBook( book, index ) {
			var picker = null;
			if ( book.sheets.length > 1 ) {
				var choice = el(
					'select',
					{
						class: 'clad-te__select clad-te__sheet',
						onchange: function () {
							readBook( book, choice.selectedIndex );
						},
					},
					book.sheets.map( function ( sheet ) {
						return el( 'option', {}, [ sheet.name ] );
					} )
				);
				choice.selectedIndex = index;
				picker = field( t.sheet, choice );
			}
			return book.read( index ).then( function ( parsed ) {
				show( parsed, picker );
			} );
		}

		function readBook( book, index ) {
			message.textContent = t.reading;
			result.textContent = '';
			return showBook( book, index ).catch( function () {
				result.textContent = '';
				message.textContent = t.excelFailed;
			} );
		}

		function readExcel( buffer ) {
			message.textContent = t.reading;
			result.textContent = '';
			Promise.resolve()
				.then( function () {
					return openExcel( buffer );
				} )
				.then( function ( book ) {
					return readBook( book, 0 );
				} )
				.catch( function () {
					result.textContent = '';
					message.textContent = t.excelFailed;
				} );
		}

		var pasted = el( 'textarea', { class: 'clad-te__text clad-te__paste', rows: 6 } );
		var file = el( 'input', {
			type: 'file',
			accept: '.xlsx,.xlsm,.csv,.tsv,.txt,.json,text/csv,application/json,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
			onchange: function () {
				var chosen = file.files[ 0 ];
				if ( ! chosen ) {
					return;
				}
				var excel = /\.xls[xm]$/i.test( chosen.name );
				if ( chosen.size > ( excel ? EXCEL_MAX_FILE : cfg.maxSize ) ) {
					result.textContent = '';
					message.textContent = excel ? t.excelTooLarge : t.tooLarge;
					return;
				}
				var reader = new FileReader();
				reader.onload = function () {
					var start = new Uint8Array( reader.result, 0, Math.min( 4, reader.result.byteLength ) );
					// By what it holds, since the name may not say.
					if ( start[ 0 ] === 0x50 && start[ 1 ] === 0x4b && start[ 2 ] === 0x03 && start[ 3 ] === 0x04 ) {
						readExcel( reader.result );
						return;
					}
					if ( start[ 0 ] === 0xd0 && start[ 1 ] === 0xcf && start[ 2 ] === 0x11 && start[ 3 ] === 0xe0 ) {
						result.textContent = '';
						message.textContent = t.oldExcel;
						return;
					}
					var text;
					try {
						text = new TextDecoder( 'utf-8', { fatal: true } ).decode( reader.result );
					} catch ( e ) {
						// Spreadsheets on Windows often save in Windows-1252.
						text = new TextDecoder( 'windows-1252' ).decode( reader.result );
					}
					show( parse( text ) );
				};
				reader.readAsArrayBuffer( chosen );
			},
		} );
		var address = el( 'input', { type: 'url', class: 'clad-te__text', placeholder: 'https://' } );
		var fetchButton = button( t.fetch, function () {
			var url = address.value.trim();
			if ( ! url ) {
				return;
			}
			message.textContent = t.fetching;
			result.textContent = '';
			fetchButton.disabled = true;
			window
				.fetch( cfg.rest, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
					body: JSON.stringify( { url: url } ),
				} )
				.then( function ( response ) {
					return response.json().then( function ( data ) {
						if ( ! response.ok ) {
							// The site's own message, translated; never the browser's, which is in English.
							throw { said: data && data.message ? data.message : '' };
						}
						return data;
					} );
				} )
				.then( show )
				.catch( function ( error ) {
					message.textContent = ( error && error.said ) || t.fetchFailed;
				} )
				.then( function () {
					fetchButton.disabled = false;
				} );
		} );

		this.importPane.textContent = '';
		[
			el( 'h3', { class: 'clad-te__heading' }, [ t.importTitle ] ),
			el( 'p', { class: 'clad-te__note' }, [ t.importNote ] ),
			field( t.paste, pasted ),
			button( t.readPaste, function () {
				show( parse( pasted.value ) );
			} ),
			field( t.file, file ),
			field( t.address, address ),
			fetchButton,
			message,
			result,
			button( this.word( 'back' ), this.hideImport.bind( this ), { class: 'clad-te__button clad-te__back' } ),
		].forEach( function ( node ) {
			self.importPane.appendChild( node );
		} );
		pasted.focus();
	};

	Editor.prototype.hideImport = function () {
		this.importPane.hidden = true;
		this.scroller.hidden = false;
		this.side.hidden = false;
		this.toolbar.hidden = false;
		this.window = null;
		this.draw();
		this.renderSide();
		this.focusCell();
	};

	Editor.prototype.applyImport = function ( parsed, firstHeader ) {
		var rows = parsed.rows.map( function ( row ) {
			return row.slice();
		} );
		( parsed.spans || [] ).forEach( function ( span ) {
			// A header cell can't reach into the rows below it.
			var rowspan = firstHeader && span.r === 0 ? 1 : span.rowspan;
			var text = rows[ span.r ][ span.c ];
			for ( var r = span.r; r < span.r + rowspan && r < rows.length; r++ ) {
				for ( var c = span.c; c < span.c + span.colspan; c++ ) {
					rows[ r ][ c ] = null;
				}
			}
			rows[ span.r ][ span.c ] = { text: text, colspan: span.colspan, rowspan: rowspan };
		} );
		var head = firstHeader ? rows.shift()
 : parsed.rows[ 0 ].map( function () {
			return '';
		} );
		this.load( { head: head, rows: rows.slice( 0, cfg.maxRows ), columns: [] } );
		this.touched();
		this.active = { r: 0, c: 0 };
		this.anchor = { r: 0, c: 0 };
		this.scroller.scrollTop = 0;
		this.hideImport();
	};

	/* ---------- Export ---------- */

	// What a cell holds as plain text. A CSV file has no merged cells or links: covered cells stay
	// empty, a link gives its text and an image its address.
	function csvText( cell ) {
		if ( cell === null || typeof cell !== 'object' ) {
			return cell === null || cell === undefined ? '' : String( cell );
		}
		var text = cell.text === null || cell.text === undefined ? '' : String( cell.text );
		if ( cell.type === 'rich' ) {
			// Parsed apart from the page, so nothing in it loads or runs.
			return new DOMParser().parseFromString( text, 'text/html' ).body.textContent;
		}
		if ( cell.type === 'image' ) {
			return cell.url || cell.alt || text;
		}
		return text || ( cell.type === 'link' || cell.type === 'button' ? cell.url || '' : '' );
	}

	function csvField( text, delimiter ) {
		// A spreadsheet would run text starting like this as a formula, so an apostrophe keeps it text.
		if ( /^[=+\-@\t\r]/.test( text ) && isNaN( Number( text ) ) ) {
			text = "'" + text;
		}
		return text.indexOf( delimiter ) !== -1 || /["\r\n]/.test( text ) ? '"' + text.replace( /"/g, '""' ) + '"' : text;
	}

	function toCsv( head, rows, delimiter ) {
		var hasHead = head.some( function ( cell ) {
			return csvText( cell ) !== '';
		} );
		return ( hasHead ? [ head ].concat( rows ) : rows ).map( function ( row ) {
			return row.map( function ( cell ) {
				return csvField( csvText( cell ), delimiter );
			} ).join( delimiter );
		} ).join( '\r\n' ) + '\r\n';
	}

	// For the tests.
	cfg.toCsv = toCsv;

	Editor.prototype.exportCsv = function () {
		// Where decimals use a comma, Excel reads CSV files by semicolons. The import reads both.
		var delimiter = new Intl.NumberFormat( navigator.language ).format( 1.5 ).indexOf( ',' ) !== -1 ? ';' : ',';
		// The mark at the start tells Excel the file is UTF-8.
		var blob = new Blob( [ '﻿' + toCsv( this.head, this.rows, delimiter ) ], { type: 'text/csv;charset=utf-8' } );
		var url = URL.createObjectURL( blob );
		var link = el( 'a', { href: url, download: this.plain ? 'chart.csv' : 'table.csv', hidden: true } );
		this.root.appendChild( link );
		link.click();
		link.remove();
		setTimeout( function () {
			URL.revokeObjectURL( url );
		}, 1000 );
	};

	/* ---------- Closing ---------- */

	Editor.prototype.value = function () {
		return {
			columns: this.columns,
			head: this.head,
			rows: this.rows,
		};
	};

	Editor.prototype.apply = function () {
		if ( this.dirty ) {
			this.control.setValue( this.value() );
			this.control.updateSummary();
		}
		this.close();
	};

	Editor.prototype.cancel = function () {
		// eslint-disable-next-line no-alert
		if ( ! this.dirty || window.confirm( this.word( 'discard' ) ) ) {
			this.close();
		}
	};

	Editor.prototype.close = function () {
		this.root.remove();
		this.control.onEditorClosed();
	};

	/* ---------- The panel's control ---------- */

	function register() {
		elementor.addControlView( 'clad-table-data', view( false ) );
		elementor.addControlView( 'clad-chart-data', view( true ) );
	}

	function view( plain ) {
		return elementor.modules.controls.BaseData.extend( {
				onReady: function () {
					var self = this;
					this.$el.find( '.clad-table-data__edit' ).on( 'click', function () {
						self.editor = new Editor( self, plain );
					} );
					this.updateSummary();
				},
				updateSummary: function () {
					var value = this.getControlValue() || {};
					var rows = Array.isArray( value.rows ) ? value.rows : [];
					var columns = Array.isArray( value.head ) ? value.head.length : 0;
					rows.forEach( function ( row ) {
						columns = Math.max( columns, Array.isArray( row ) ? row.length : 0 );
					} );
					this.$el.find( '.clad-table-data__summary' ).text( plain ? format( t.chart.summary, [ Math.max( columns - 1, 0 ), rows.length ] ) : format( t.summary, [ columns, rows.length ] ) );
				},
				onEditorClosed: function () {
					this.editor = null;
					this.$el.find( '.clad-table-data__edit' ).trigger( 'focus' );
				},
				applySavedValue: function () {
					this.updateSummary();
				},
				onBeforeDestroy: function () {
					if ( this.editor ) {
						this.editor.root.remove();
					}
				},
		} );
	}

	$( window ).on( 'elementor:init', register );
	if ( window.elementor && window.elementor.modules && window.elementor.modules.controls ) {
		register();
	}
} )( window.jQuery );
