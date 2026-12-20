/* The comparison's feature grid, in Elementor's editor only (docs/widgets/comparison.md). Rows are features, columns
   are the plans from the panel. Cells are keyed by the plan's id, so they follow it when it moves.
   A click or Space switches a cell between a check, a cross, a dash and empty; typing makes it text. */
( function ( $ ) {
	'use strict';

	var cfg = window.cladComparisonEditor || {};
	var t = cfg.i18n || {};
	var MARKS = { check: '✓', cross: '✗', dash: '–' };
	var NEXT = { '': 'check', check: 'cross', cross: 'dash', dash: '' };

	function format( template, values ) {
		var i = 0;
		return template.replace( /%(?:(\d)\$)?s/g, function ( match, position ) {
			return values[ position ? position - 1 : i++ ];
		} );
	}

	function el( tag, props, children ) {
		var node = document.createElement( tag );
		Object.keys( props || {} ).forEach( function ( key ) {
			if ( key === 'class' ) {
				node.className = props[ key ];
			} else if ( key.indexOf( 'on' ) === 0 ) {
				node.addEventListener( key.slice( 2 ), props[ key ] );
			} else if ( key in node ) {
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
		return el( 'button', Object.assign( { type: 'button', class: 'clad-ce__button', onclick: onclick }, extra || {} ), [ label ] );
	}

	function words( list ) {
		return String( list || '' ).split( ',' ).map( function ( word ) {
			return word.trim().toLowerCase();
		} );
	}

	// A value pasted from a spreadsheet: yes and no in English and in the site's language.
	function fromPaste( value ) {
		var text = String( value ).trim();
		var lower = text.toLowerCase();
		if ( text === '✓' || text === '✔' || words( 'yes,y,true' ).concat( words( t.yesWords ) ).indexOf( lower ) !== -1 ) {
			return { type: 'check' };
		}
		if ( text === '✗' || text === '✘' || text === '×' || words( 'no,n,false' ).concat( words( t.noWords ) ).indexOf( lower ) !== -1 ) {
			return { type: 'cross' };
		}
		if ( text === '-' || text === '–' || text === '—' ) {
			return { type: 'dash' };
		}
		return text === '' ? {} : { type: 'text', text: text };
	}

	// Rows of cells from pasted text, tabs between cells and quotes around cells with line breaks.
	function readCells( text ) {
		var rows = [ [] ];
		var field = '';
		var quoted = false;
		text = text.replace( /\r\n?/g, '\n' ).replace( /\n$/, '' );
		for ( var i = 0; i < text.length; i++ ) {
			var ch = text[ i ];
			if ( quoted ) {
				if ( ch === '"' && text[ i + 1 ] === '"' ) {
					field += '"';
					i++;
				} else if ( ch === '"' ) {
					quoted = false;
				} else {
					field += ch;
				}
			} else if ( ch === '"' && field === '' ) {
				quoted = true;
			} else if ( ch === '\t' ) {
				rows[ rows.length - 1 ].push( field );
				field = '';
			} else if ( ch === '\n' ) {
				rows[ rows.length - 1 ].push( field );
				field = '';
				rows.push( [] );
			} else {
				field += ch;
			}
		}
		rows[ rows.length - 1 ].push( field );
		return rows;
	}

	// For the tests.
	cfg.fromPaste = fromPaste;
	cfg.readCells = readCells;

	function Grid( control ) {
		var value = control.getControlValue() || {};
		this.control = control;
		this.plans = control.plans();
		this.rows = ( Array.isArray( value.rows ) ? value.rows : [] ).map( function ( row ) {
			var cells = {};
			// An empty object comes back from PHP as an empty array, which can't hold plans.
			Object.keys( row.cells || {} ).forEach( function ( plan ) {
				cells[ plan ] = Object.assign( {}, row.cells[ plan ] );
			} );
			return row.group ? { label: row.label || '', group: true, cells: {} } : { label: row.label || '', cells: cells };
		} );
		if ( ! this.rows.length ) {
			this.rows.push( { label: '', cells: {} } );
		}
		this.dirty = false;
		this.r = 0;
		// Column 0 is the feature's name; a plan's cells start from 1.
		this.c = 0;
		this.column = 0;
		this.build();
	}

	Grid.prototype.build = function () {
		this.status = el( 'p', { class: 'clad-ce__status', role: 'status' } );
		this.table = el( 'table', { class: 'clad-ce__grid' } );
		this.note = el( 'input', {
			type: 'text',
			class: 'clad-ce__note-input',
			id: 'clad-ce-note',
			oninput: this.onNote.bind( this ),
		} );
		this.noteRow = el( 'p', { class: 'clad-ce__note' }, [ el( 'label', { htmlFor: 'clad-ce-note' }, [ t.note ] ), this.note ] );
		this.root = el( 'div', { class: 'clad-ce', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'clad-ce-title' }, [
			el( 'div', { class: 'clad-ce__box' }, [
				el( 'div', { class: 'clad-ce__top' }, [
					el( 'h2', { class: 'clad-ce__title', id: 'clad-ce-title' }, [ t.title ] ),
					button( '×', this.cancel.bind( this ), { class: 'clad-ce__button clad-ce__close', 'aria-label': t.close } ),
				] ),
				el( 'div', { class: 'clad-ce__toolbar', role: 'toolbar', 'aria-label': t.title }, [
					button( t.addRow, this.add.bind( this, false ) ),
					button( t.addGroup, this.add.bind( this, true ) ),
					button( t.moveUp, this.move.bind( this, -1 ) ),
					button( t.moveDown, this.move.bind( this, 1 ) ),
					button( t.delete, this.remove.bind( this ) ),
				] ),
				el( 'p', { class: 'clad-ce__help' }, [ this.plans.length ? t.help : t.noPlans ] ),
				el( 'div', { class: 'clad-ce__scroller' }, [ this.table ] ),
				this.noteRow,
				el( 'div', { class: 'clad-ce__footer' }, [
					this.status,
					button( t.cancel, this.cancel.bind( this ) ),
					button( t.apply, this.apply.bind( this ), { class: 'clad-ce__button clad-ce__button--strong' } ),
				] ),
			] ),
		] );
		this.table.addEventListener( 'keydown', this.onKey.bind( this ) );
		this.table.addEventListener( 'click', this.onClick.bind( this ) );
		this.table.addEventListener( 'input', this.onInput.bind( this ) );
		this.table.addEventListener( 'paste', this.onPaste.bind( this ) );
		this.table.addEventListener( 'focusin', this.onFocus.bind( this ) );
		this.root.addEventListener( 'keydown', this.onDialogKey.bind( this ) );
		document.body.appendChild( this.root );
		this.draw();
		this.focus();
	};

	Grid.prototype.cell = function ( r, c ) {
		var row = this.rows[ r ];
		var plan = this.plans[ c - 1 ];
		return row && plan && row.cells[ plan.id ] ? row.cells[ plan.id ] : {};
	};

	Grid.prototype.setCell = function ( r, c, cell ) {
		var plan = this.plans[ c - 1 ];
		var before = this.rows[ r ].cells[ plan.id ] || {};
		// A note stays with its cell through any change of what the cell shows.
		var note = cell.note !== undefined ? cell.note : before.note;
		var next = Object.assign( {}, cell );
		if ( note ) {
			next.note = note;
		} else {
			delete next.note;
		}
		this.rows[ r ].cells[ plan.id ] = next;
		this.dirty = true;
	};

	Grid.prototype.shown = function ( cell ) {
		return cell.type === 'text' ? cell.text || '' : MARKS[ cell.type ] || '';
	};

	Grid.prototype.cellLabel = function ( r, c ) {
		return format( t.cellName, [ this.rows[ r ].label || t.feature, this.plans[ c - 1 ].name || t.untitled ] );
	};

	Grid.prototype.draw = function () {
		var self = this;
		var head = el( 'tr', {}, [ el( 'th', { scope: 'col' }, [ t.feature ] ) ].concat( this.plans.map( function ( plan ) {
			return el( 'th', { scope: 'col' }, [ plan.name || t.untitled ] );
		} ) ) );
		var body = this.rows.map( function ( row, r ) {
			var nameInput = el( 'input', {
				type: 'text',
				class: 'clad-ce__label',
				value: row.label,
				tabIndex: -1,
				'aria-label': row.group ? t.heading : t.feature,
				'data-r': r,
				'data-c': 0,
			} );
			if ( row.group ) {
				return el( 'tr', { class: 'clad-ce__group' }, [
					el( 'th', { scope: 'row', colSpan: self.plans.length + 1 }, [ nameInput ] ),
				] );
			}
			return el( 'tr', {}, [ el( 'th', { scope: 'row' }, [ nameInput ] ) ].concat( self.plans.map( function ( plan, p ) {
				var cell = row.cells[ plan.id ] || {};
				return el( 'td', {}, [
					el( 'input', {
						type: 'text',
						class: 'clad-ce__cell clad-ce__cell--' + ( cell.type || 'empty' ) + ( cell.note ? ' has-note' : '' ),
						value: self.shown( cell ),
						tabIndex: -1,
						'aria-label': self.cellLabel( r, p + 1 ),
						'aria-description': cell.type && cell.type !== 'text' ? t[ cell.type ] : '',
						'data-r': r,
						'data-c': p + 1,
					} ),
				] );
			} ) ) );
		} );
		this.table.replaceChildren(
			el( 'thead', {}, [ head ] ),
			el( 'tbody', {}, body )
		);
		this.syncTabStop();
		this.syncNote();
	};

	Grid.prototype.input = function ( r, c ) {
		return this.table.querySelector( 'input[data-r="' + r + '"][data-c="' + c + '"]' );
	};

	// Tab leaves the grid: the arrow keys move inside it.
	Grid.prototype.syncTabStop = function () {
		var inputs = this.table.querySelectorAll( 'input' );
		var current = this.input( this.r, this.c );
		inputs.forEach( function ( input ) {
			input.tabIndex = input === current ? 0 : -1;
		} );
	};

	Grid.prototype.syncNote = function () {
		var usable = this.c > 0 && this.rows[ this.r ] && ! this.rows[ this.r ].group;
		this.note.disabled = ! usable;
		this.note.value = usable ? this.cell( this.r, this.c ).note || '' : '';
	};

	Grid.prototype.focus = function () {
		var input = this.input( this.r, this.c );
		if ( input ) {
			input.focus();
			input.select();
		}
	};

	// Moving up or down stays in the column, past headings, which have their name only.
	Grid.prototype.goRow = function ( r ) {
		this.go( r, this.column );
	};

	Grid.prototype.go = function ( r, c ) {
		r = Math.max( 0, Math.min( this.rows.length - 1, r ) );
		c = Math.max( 0, Math.min( this.plans.length, c ) );
		this.column = c;
		this.r = r;
		this.c = this.rows[ r ].group ? 0 : c;
		this.syncTabStop();
		this.syncNote();
		this.focus();
	};

	Grid.prototype.onFocus = function ( event ) {
		var input = event.target;
		if ( input.matches( 'input[data-r]' ) ) {
			this.r = Number( input.dataset.r );
			this.c = Number( input.dataset.c );
			// Passing through a heading doesn't change the column.
			if ( ! this.rows[ this.r ].group ) {
				this.column = this.c;
			}
			this.syncTabStop();
			this.syncNote();
		}
	};

	Grid.prototype.cycle = function ( input ) {
		var r = Number( input.dataset.r );
		var c = Number( input.dataset.c );
		var cell = this.cell( r, c );
		var type = NEXT[ cell.type || '' ];
		this.setCell( r, c, type ? { type: type } : {} );
		this.redrawCell( input, this.cell( r, c ) );
		this.status.textContent = t[ type || 'empty' ];
	};

	Grid.prototype.redrawCell = function ( input, cell ) {
		input.value = this.shown( cell );
		input.className = 'clad-ce__cell clad-ce__cell--' + ( cell.type || 'empty' ) + ( cell.note ? ' has-note' : '' );
		input.setAttribute( 'aria-description', cell.type && cell.type !== 'text' ? t[ cell.type ] : '' );
	};

	Grid.prototype.isMark = function ( input ) {
		var cell = this.cell( Number( input.dataset.r ), Number( input.dataset.c ) );
		return cell.type !== 'text';
	};

	Grid.prototype.onClick = function ( event ) {
		var input = event.target;
		if ( input.matches( '.clad-ce__cell' ) && this.isMark( input ) ) {
			this.cycle( input );
			input.select();
		}
	};

	Grid.prototype.onInput = function ( event ) {
		var input = event.target;
		var r = Number( input.dataset.r );
		var c = Number( input.dataset.c );
		if ( input.matches( '.clad-ce__label' ) ) {
			this.rows[ r ].label = input.value;
			this.dirty = true;
			return;
		}
		// Typing over a mark replaces it. Emptied, a cell can take a mark again.
		var text = input.value;
		this.setCell( r, c, text === '' ? {} : { type: 'text', text: text } );
		var cell = this.cell( r, c );
		input.className = 'clad-ce__cell clad-ce__cell--' + ( cell.type || 'empty' ) + ( cell.note ? ' has-note' : '' );
		input.setAttribute( 'aria-description', '' );
	};

	Grid.prototype.onNote = function () {
		if ( this.c > 0 ) {
			var cell = Object.assign( {}, this.cell( this.r, this.c ), { note: this.note.value } );
			this.setCell( this.r, this.c, cell );
			var input = this.input( this.r, this.c );
			if ( input ) {
				this.redrawCell( input, this.cell( this.r, this.c ) );
			}
		}
	};

	Grid.prototype.onKey = function ( event ) {
		var input = event.target;
		var isMark = input.matches( '.clad-ce__cell' ) && this.isMark( input );
		var whole = input.selectionStart === 0 && input.selectionEnd === input.value.length;
		var key = event.key;
		// Right to left, the Right arrow goes back a column, and the Left arrow on.
		if ( getComputedStyle( input ).direction === 'rtl' && /^Arrow(Left|Right)$/.test( key ) ) {
			key = key === 'ArrowLeft' ? 'ArrowRight' : 'ArrowLeft';
		}
		switch ( key ) {
			case ' ':
				if ( isMark ) {
					event.preventDefault();
					this.cycle( input );
					input.select();
				}
				break;
			case 'ArrowUp':
				event.preventDefault();
				this.goRow( this.r - 1 );
				break;
			case 'ArrowDown':
				event.preventDefault();
				this.goRow( this.r + 1 );
				break;
			case 'Enter':
				event.preventDefault();
				this.goRow( this.r + 1 );
				break;
			case 'ArrowLeft':
				if ( isMark || whole || input.selectionStart === 0 ) {
					event.preventDefault();
					this.go( this.r, this.c - 1 );
				}
				break;
			case 'ArrowRight':
				if ( isMark || whole || input.selectionEnd === input.value.length ) {
					event.preventDefault();
					this.go( this.r, this.c + 1 );
				}
				break;
			case 'Backspace':
			case 'Delete':
				if ( isMark ) {
					event.preventDefault();
					this.setCell( this.r, this.c, {} );
					this.redrawCell( input, this.cell( this.r, this.c ) );
				}
				break;
		}
	};

	// Cells copied from a spreadsheet, from the active cell on, adding rows as needed. Plans come
	// from the panel, so columns beyond them are left out, and the grid says so.
	Grid.prototype.onPaste = function ( event ) {
		var text = ( event.clipboardData || window.clipboardData ).getData( 'text' );
		var lines = readCells( text );
		if ( lines.length === 1 && lines[ 0 ].length === 1 ) {
			return;
		}
		event.preventDefault();
		var self = this;
		var cut = false;
		var limited = false;
		lines.forEach( function ( line, i ) {
			var r = self.r + i;
			if ( r >= cfg.maxRows ) {
				limited = true;
				return;
			}
			if ( ! self.rows[ r ] ) {
				self.rows.push( { label: '', cells: {} } );
			}
			line.forEach( function ( value, j ) {
				var c = self.c + j;
				if ( c > self.plans.length ) {
					cut = true;
				} else if ( c === 0 ) {
					self.rows[ r ].label = value.trim();
				} else if ( ! self.rows[ r ].group ) {
					self.setCell( r, c, fromPaste( value ) );
				}
			} );
		} );
		this.dirty = true;
		var at = { r: this.r, c: this.c };
		this.draw();
		this.go( at.r, at.c );
		if ( limited ) {
			this.status.textContent = format( t.limit, [ cfg.maxRows ] );
		} else if ( cut ) {
			this.status.textContent = format( t.pastedWide, [ this.plans.length + 1 ] );
		}
	};

	Grid.prototype.add = function ( group ) {
		if ( this.rows.length >= cfg.maxRows ) {
			this.status.textContent = format( t.limit, [ cfg.maxRows ] );
			return;
		}
		var at = this.r + 1;
		this.rows.splice( at, 0, group ? { label: '', group: true, cells: {} } : { label: '', cells: {} } );
		this.dirty = true;
		this.draw();
		this.go( at, 0 );
	};

	Grid.prototype.move = function ( step ) {
		var to = this.r + step;
		if ( to < 0 || to >= this.rows.length ) {
			return;
		}
		var row = this.rows.splice( this.r, 1 )[ 0 ];
		this.rows.splice( to, 0, row );
		this.dirty = true;
		this.draw();
		this.go( to, this.c );
	};

	Grid.prototype.remove = function () {
		this.rows.splice( this.r, 1 );
		if ( ! this.rows.length ) {
			this.rows.push( { label: '', cells: {} } );
		}
		this.dirty = true;
		this.draw();
		this.go( Math.min( this.r, this.rows.length - 1 ), this.c );
	};

	Grid.prototype.onDialogKey = function ( event ) {
		// Elementor's own shortcuts wait until this dialog is closed.
		event.stopPropagation();
		if ( event.key === 'Escape' ) {
			event.preventDefault();
			this.cancel();
		} else if ( event.key === 'Tab' ) {
			var items = Array.prototype.filter.call(
				this.root.querySelectorAll( 'button, input:not(:disabled):not([tabindex="-1"])' ),
				function ( item ) {
					return item.offsetParent !== null;
				}
			);
			var first = items[ 0 ];
			var last = items[ items.length - 1 ];
			if ( event.shiftKey && document.activeElement === first ) {
				event.preventDefault();
				last.focus();
			} else if ( ! event.shiftKey && document.activeElement === last ) {
				event.preventDefault();
				first.focus();
			}
		}
	};

	Grid.prototype.apply = function () {
		if ( this.dirty ) {
			this.control.setValue( { rows: this.rows } );
			this.control.updateSummary();
		}
		this.close();
	};

	Grid.prototype.cancel = function () {
		// eslint-disable-next-line no-alert
		if ( ! this.dirty || window.confirm( t.discard ) ) {
			this.close();
		}
	};

	Grid.prototype.close = function () {
		this.root.remove();
		this.control.onGridClosed();
	};

	function register() {
		elementor.addControlView(
			'clad-comparison-features',
			elementor.modules.controls.BaseData.extend( {
				onReady: function () {
					var self = this;
					this.$el.find( '.clad-comparison-data__edit' ).on( 'click', function () {
						self.grid = new Grid( self );
					} );
					this.updateSummary();
				},
				// The plans in the panel right now, in order.
				plans: function () {
					var plans = this.container.settings.get( 'plans' );
					return ( plans && plans.models ? plans.models : [] ).map( function ( model ) {
						return { id: model.get( '_id' ), name: model.get( 'name' ) };
					} );
				},
				updateSummary: function () {
					var value = this.getControlValue() || {};
					var rows = Array.isArray( value.rows ) ? value.rows : [];
					var count = rows.filter( function ( row ) {
						return ! row.group;
					} ).length;
					this.$el.find( '.clad-comparison-data__summary' ).text( format( t.summary, [ count ] ) );
				},
				onGridClosed: function () {
					this.grid = null;
					this.$el.find( '.clad-comparison-data__edit' ).trigger( 'focus' );
				},
				applySavedValue: function () {
					this.updateSummary();
				},
				onBeforeDestroy: function () {
					if ( this.grid ) {
						this.grid.root.remove();
					}
				},
			} )
		);
	}

	$( window ).on( 'elementor:init', register );
	if ( window.elementor && window.elementor.modules && window.elementor.modules.controls ) {
		register();
	}
} )( window.jQuery );
