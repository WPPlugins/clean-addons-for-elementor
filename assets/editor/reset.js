/**
 * Reset buttons (catalogue #118, spec §3.7): next to each of our widgets' settings, a small button
 * that puts that one setting back to its default. It shows only while the setting differs from its
 * default, and a reset is one step in Elementor's history, so Ctrl+Z brings the value back.
 *
 * Settings that tune how a widget looks or behaves get one. Content you typed or picked (text,
 * links, images, repeater rows) doesn't, and neither do the members of a typography or shadow
 * group, whose popover already has Elementor's own reset. A control can opt out with
 * `'clad_reset' => false`.
 */
( function () {
	'use strict';

	var TYPES = [ 'select', 'select2', 'choose', 'switcher', 'slider', 'number', 'dimensions', 'gaps', 'color', 'icons', 'image_dimensions' ];
	var POPOVER_GROUPS = [ 'typography', 'text-shadow', 'box-shadow', 'text-stroke' ];
	var label = window.wp && window.wp.i18n ? window.wp.i18n.__( 'Reset to default', 'clean-addons-for-elementor' ) : 'Reset to default';

	// Nothing set: empty, or an object (a size, spacing) whose numbers are all empty. Its unit and
	// "linked" flag alone don't count.
	function empty( value ) {
		if ( value === '' || value === null || value === undefined ) {
			return true;
		}
		if ( Array.isArray( value ) ) {
			return value.length === 0;
		}
		if ( typeof value === 'object' ) {
			return Object.keys( value ).every( function ( key ) {
				return key === 'unit' || key === 'isLinked' || empty( value[ key ] );
			} );
		}
		return false;
	}

	function same( a, b ) {
		if ( empty( a ) && empty( b ) ) {
			return true;
		}
		if ( a && b && typeof a === 'object' && typeof b === 'object' ) {
			var keys = Object.keys( a ).concat( Object.keys( b ) );
			return keys.every( function ( key ) {
				if ( ( key === 'unit' || key === 'isLinked' ) && ( empty( a ) || empty( b ) ) ) {
					return true;
				}
				return same( a[ key ], b[ key ] );
			} );
		}
		return String( a ) === String( b );
	}

	// The widget's links to global colours and fonts. The editor keeps them in `container.globals`
	// and saves a copy as `__globals__`; an unlinked setting has an empty link.
	function globals( container ) {
		var saved = container.globals && typeof container.globals.toJSON === 'function' ? container.globals.toJSON() : container.settings.get( '__globals__' );
		if ( saved && typeof saved.toJSON === 'function' ) {
			saved = saved.toJSON();
		}
		return saved && typeof saved === 'object' ? JSON.parse( JSON.stringify( saved ) ) : {};
	}

	function resettable( view ) {
		var model = view.model;
		if ( ! model || ! view.container || ! view.container.settings || typeof model.get !== 'function' ) {
			return false;
		}
		return TYPES.indexOf( model.get( 'type' ) ) !== -1 &&
			model.get( 'clad_reset' ) !== false &&
			POPOVER_GROUPS.indexOf( model.get( 'groupType' ) ) === -1;
	}

	function changed( view ) {
		var name = view.model.get( 'name' );
		var container = view.container;
		return !! globals( container )[ name ] || ! same( container.settings.get( name ), view.model.get( 'default' ) );
	}

	// Only this setting's own link to a global colour or font is dropped (the way the panel unlinks
	// one), and the value goes back to its default. Elementor files both changes, made together, as
	// one step in its history, so undo restores both.
	function reset( view ) {
		var name = view.model.get( 'name' );
		var container = view.container;
		var value = {};
		var unlink = {};
		var fallback = view.model.get( 'default' );
		value[ name ] = JSON.parse( JSON.stringify( fallback === undefined ? '' : fallback ) );
		unlink[ name ] = '';

		if ( globals( container )[ name ] ) {
			window.$e.run( 'document/globals/settings', { container: container, settings: unlink, options: { external: true } } );
		}
		window.$e.run( 'document/elements/settings', { container: container, settings: value, options: { external: true } } );
	}

	function update( view ) {
		if ( view.cladReset && view.cladReset.isConnected ) {
			view.cladReset.hidden = ! changed( view );
		}
	}

	// Adds the button once per drawing of the control: Elementor redraws a control when its value
	// comes from outside (a reset, an undo), which drops the button with the old markup.
	function decorate( view ) {
		if ( ( view.cladReset && view.cladReset.isConnected ) || ! resettable( view ) ) {
			return;
		}
		var title = view.el.querySelector( '.elementor-control-title' );
		if ( ! title ) {
			return;
		}

		var button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'clad-reset tooltip-target';
		button.setAttribute( 'data-tooltip', label );
		button.setAttribute( 'aria-label', label );
		button.innerHTML = '<i class="eicon-undo" aria-hidden="true"></i>';
		button.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			event.stopPropagation();
			reset( view );
		} );
		title.insertAdjacentElement( 'afterend', button );
		view.cladReset = button;
		update( view );

		if ( ! view.cladWatching ) {
			view.cladWatching = true;
			view.listenTo( view.container.settings, 'change', function () {
				update( view );
			} );
			view.on( 'render', function () {
				decorate( view );
			} );
		}
	}

	// Every control view on the panel page, repeater fields included (a repeater's rows hold controls).
	function visit( view ) {
		if ( ! view ) {
			return;
		}
		decorate( view );
		if ( view.children && typeof view.children.each === 'function' ) {
			view.children.each( visit );
		}
	}

	// The panel page being shown, when it edits one of our widgets. Elementor builds a new page when
	// another element is picked or a tab changes, so it's looked up each time.
	function ourPage() {
		var panel = window.elementor.getPanelView && window.elementor.getPanelView();
		var page = panel && panel.getCurrentPageView ? panel.getCurrentPageView() : null;
		var model = page && page.getOption ? page.getOption( 'editedElementView' ) : null;
		model = model && model.model;
		var type = model && model.get ? String( model.get( 'widgetType' ) || '' ) : '';
		return type.indexOf( 'clad-' ) === 0 ? page : null;
	}

	function start() {
		var panel = document.getElementById( 'elementor-panel' );
		var queued = false;
		if ( ! panel ) {
			return;
		}
		new window.MutationObserver( function () {
			if ( queued ) {
				return;
			}
			queued = true;
			window.requestAnimationFrame( function () {
				queued = false;
				visit( ourPage() );
			} );
		} ).observe( panel, { childList: true, subtree: true } );
	}

	// Elementor announces its editor with a jQuery event; the panel exists from then on.
	if ( window.elementor && window.elementor.getPanelView && document.getElementById( 'elementor-panel' ) ) {
		start();
	} else if ( window.jQuery ) {
		window.jQuery( window ).one( 'elementor/init', start );
	}
}() );
