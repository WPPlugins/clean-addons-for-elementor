/**
 * The post picker's view in Elementor's panel (docs/widgets/post-grid.md): Elementor's select2,
 * which searches published posts and pages as you type (clad/v1/posts/choices). The posts already
 * chosen are put back as options with their titles when the panel opens, since only their ids are
 * saved.
 */
( function ( $ ) {
	'use strict';

	var cfg = window.cladPostPicker || {};
	var t = cfg.i18n || {};
	// Titles already read, by id, so reopening a panel shows them at once.
	var titles = {};

	function url( params ) {
		return cfg.rest + ( cfg.rest.indexOf( '?' ) === -1 ? '?' : '&' ) + $.param( params );
	}

	function register() {
		var Select2 = elementor.modules.controls.Select2;

		var View = Select2.extend( {
			getSelect2Options: function () {
				var options = Select2.prototype.getSelect2Options.apply( this, arguments );
				options.placeholder = t.search || '';
				options.ajax = {
					url: cfg.rest,
					dataType: 'json',
					delay: 250,
					headers: { 'X-WP-Nonce': cfg.nonce },
					data: function ( params ) {
						return { search: params.term || '', page: params.page || 1 };
					},
					processResults: function ( data ) {
						( data.results || [] ).forEach( function ( item ) {
							titles[ item.id ] = item.text;
						} );
						return { results: data.results || [], pagination: { more: !! data.more } };
					},
					cache: true,
				};
				return options;
			},

			chosen: function () {
				var value = this.getControlValue();
				return ( Array.isArray( value ) ? value : ( value ? [ value ] : [] ) ).map( String );
			},

			// Each chosen post as an option, so select2 can show it as chosen.
			addOptions: function () {
				var select = this.ui.select;
				var missing = [];
				this.chosen().forEach( function ( id ) {
					if ( ! select.find( 'option' ).filter( function () {
						return this.value === id;
					} ).length ) {
						select.append( new Option( titles[ id ] || t.loading || id, id, true, true ) );
					}
					if ( ! titles[ id ] ) {
						missing.push( id );
					}
				} );
				return missing;
			},

			applySavedValue: function () {
				var view = this;
				var missing = this.addOptions();
				Select2.prototype.applySavedValue.apply( this, arguments );
				if ( ! missing.length || this.cladAsking ) {
					return;
				}
				this.cladAsking = true;
				$.ajax( {
					url: url( { include: missing.join( ',' ) } ),
					dataType: 'json',
					headers: { 'X-WP-Nonce': cfg.nonce },
				} ).done( function ( data ) {
					( data.results || [] ).forEach( function ( item ) {
						titles[ item.id ] = item.text;
					} );
					missing.forEach( function ( id ) {
						// A post no longer published keeps its place, named by its number.
						titles[ id ] = titles[ id ] || ( t.gone || '%s' ).replace( '%s', id );
						// Select2 keeps an option's first text, so each is replaced, chosen still.
						view.ui.select.find( 'option' ).filter( function () {
							return this.value === id;
						} ).replaceWith( new Option( titles[ id ], id, true, true ) );
					} );
					if ( ! ( typeof view.isDestroyed === 'function' ? view.isDestroyed() : view.isDestroyed ) ) {
						view.ui.select.trigger( 'change.select2' );
					}
				} ).always( function () {
					view.cladAsking = false;
				} );
			},
		} );

		elementor.addControlView( 'clad-post-picker', View );
	}

	$( window ).on( 'elementor:init', register );
}( jQuery ) );
