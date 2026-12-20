/**
 * Module settings screen: modules grouped by category, each with an on/off switch,
 * plus a search field and bulk on/off (spec §3.5).
 *
 * Everything here comes from WordPress core at run time (wp-element, wp-components,
 * wp-api-fetch, wp-i18n); nothing is bundled.
 */
import { createRoot, useEffect, useMemo, useState } from '@wordpress/element';
import {
	Button,
	Card,
	CardBody,
	CardHeader,
	Notice,
	SearchControl,
	Spinner,
	ToggleControl,
} from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';
import { __, sprintf } from '@wordpress/i18n';

import './settings.scss';

const PATH = '/clad/v1/modules';

function matches( module, query ) {
	if ( ! query ) {
		return true;
	}
	const q = query.toLowerCase();
	return (
		module.title.toLowerCase().includes( q ) ||
		module.description.toLowerCase().includes( q )
	);
}

function App() {
	const [ data, setData ] = useState( null );
	const [ query, setQuery ] = useState( '' );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState( '' );
	const [ saved, setSaved ] = useState( false );

	useEffect( () => {
		apiFetch( { path: PATH } )
			.then( setData )
			.catch( ( e ) => setError( e.message ) );
	}, [] );

	const save = ( values ) => {
		setSaving( true );
		setError( '' );
		setSaved( false );
		apiFetch( { path: PATH, method: 'POST', data: { modules: values } } )
			.then( ( next ) => {
				setData( next );
				setSaved( true );
			} )
			.catch( ( e ) => setError( e.message ) )
			.finally( () => setSaving( false ) );
	};

	const visible = useMemo(
		() => ( data ? data.modules.filter( ( m ) => matches( m, query ) ) : [] ),
		[ data, query ]
	);

	if ( ! data ) {
		return error ? (
			<Notice status="error" isDismissible={ false }>
				{ error }
			</Notice>
		) : (
			<Spinner />
		);
	}

	const setAll = ( on ) => {
		const values = {};
		visible.forEach( ( m ) => ( values[ m.id ] = on ) );
		save( values );
	};

	const categories = Object.keys( data.categories ).filter( ( category ) =>
		visible.some( ( m ) => m.category === category )
	);

	return (
		<div className="clad-settings">
			<p className="clad-settings__intro">
				{ __(
					'Switch off the widgets you don’t use. A switched-off widget loads nothing, in the editor or on your pages.',
					'clean-addons-for-elementor'
				) }
			</p>

			<div className="clad-settings__toolbar">
				<SearchControl
					__nextHasNoMarginBottom
					label={ __( 'Search widgets', 'clean-addons-for-elementor' ) }
					value={ query }
					onChange={ setQuery }
				/>
				<Button variant="secondary" disabled={ saving } onClick={ () => setAll( true ) }>
					{ query
						? __( 'Turn on shown', 'clean-addons-for-elementor' )
						: __( 'Turn all on', 'clean-addons-for-elementor' ) }
				</Button>
				<Button variant="secondary" disabled={ saving } onClick={ () => setAll( false ) }>
					{ query
						? __( 'Turn off shown', 'clean-addons-for-elementor' )
						: __( 'Turn all off', 'clean-addons-for-elementor' ) }
				</Button>
				<span className="clad-settings__status" aria-live="polite">
					{ saving && <Spinner /> }
					{ saved && ! saving && __( 'Saved.', 'clean-addons-for-elementor' ) }
				</span>
			</div>

			{ error && (
				<Notice status="error" onRemove={ () => setError( '' ) }>
					{ error }
				</Notice>
			) }

			{ categories.length === 0 && (
				<p>{ __( 'No widgets match your search.', 'clean-addons-for-elementor' ) }</p>
			) }

			{ categories.map( ( category ) => {
				const modules = visible.filter( ( m ) => m.category === category );
				const on = modules.filter( ( m ) => m.enabled ).length;
				return (
					<Card key={ category } className="clad-settings__group">
						<CardHeader>
							<h2>{ data.categories[ category ] }</h2>
							<span>
								{ sprintf(
									/* translators: 1: widgets switched on, 2: widgets in this group */
									__( '%1$d of %2$d on', 'clean-addons-for-elementor' ),
									on,
									modules.length
								) }
							</span>
						</CardHeader>
						<CardBody>
							<ul className="clad-settings__list">
								{ modules.map( ( m ) => (
									<li key={ m.id }>
										<ToggleControl
											__nextHasNoMarginBottom
											label={ m.title }
											help={ m.description }
											checked={ m.enabled }
											disabled={ saving }
											onChange={ ( value ) => save( { [ m.id ]: value } ) }
										/>
									</li>
								) ) }
							</ul>
						</CardBody>
					</Card>
				);
			} ) }
		</div>
	);
}

const root = document.getElementById( 'clad-settings-root' );
if ( root ) {
	createRoot( root ).render( <App /> );
}
