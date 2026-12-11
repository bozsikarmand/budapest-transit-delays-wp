/**
 * Editor UI of the Késésfigyelő blocks. Plain script, no build step.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, useEffect, useState, Fragment } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, ComboboxControl, RangeControl, ToggleControl, Placeholder, Spinner } = wp.components;
	const ServerSideRender = wp.serverSideRender;
	const { __ } = wp.i18n;

	const MODES = { 0: 'tram', 1: 'metro', 2: 'rail', 3: 'bus', 4: 'ferry', 11: 'trolleybus' };

	function useRoutes() {
		const [ routes, setRoutes ] = useState( null );
		useEffect( () => {
			wp.apiFetch( { path: '/kesesfigyelo/v1/routes' } )
				.then( ( list ) => setRoutes( list ) )
				.catch( () => setRoutes( [] ) );
		}, [] );
		return routes;
	}

	registerBlockType( 'kesesfigyelo/line', {
		edit( { attributes, setAttributes } ) {
			const routes = useRoutes();
			const props = useBlockProps();
			const options = ( routes || [] ).map( ( r ) => ( {
				value: r.value,
				label: r.label + ( MODES[ r.type ] ? ' (' + MODES[ r.type ] + ')' : '' ),
			} ) );

			const controls = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Line', 'kesesfigyelo' ) },
					routes === null
						? el( Spinner )
						: el( ComboboxControl, {
								label: __( 'Line', 'kesesfigyelo' ),
								value: attributes.line,
								options,
								onChange: ( line ) => setAttributes( { line: line || '' } ),
						  } ),
					el( RangeControl, {
						label: __( 'Hours', 'kesesfigyelo' ),
						min: 1,
						max: 72,
						value: attributes.hours,
						onChange: ( hours ) => setAttributes( { hours: hours || 24 } ),
					} ),
					el( ToggleControl, {
						label: __( 'Show the worst stops', 'kesesfigyelo' ),
						checked: attributes.showStops,
						onChange: ( showStops ) => setAttributes( { showStops } ),
					} )
				)
			);

			const body = attributes.line
				? el( ServerSideRender, { block: 'kesesfigyelo/line', attributes } )
				: el( Placeholder, {
						icon: 'clock',
						label: __( 'Line reliability', 'kesesfigyelo' ),
						instructions: __( 'Choose a line in the block settings.', 'kesesfigyelo' ),
				  } );

			return el( 'div', props, el( Fragment, null, controls, body ) );
		},
		save: () => null,
	} );

	registerBlockType( 'kesesfigyelo/overview', {
		edit( { attributes, setAttributes } ) {
			const props = useBlockProps();
			return el(
				'div',
				props,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Display', 'kesesfigyelo' ) },
						el( ToggleControl, {
							label: __( 'Show the 24-hour trend', 'kesesfigyelo' ),
							checked: attributes.showTrend,
							onChange: ( showTrend ) => setAttributes( { showTrend } ),
						} )
					)
				),
				el( ServerSideRender, { block: 'kesesfigyelo/overview', attributes } )
			);
		},
		save: () => null,
	} );
} )( window.wp );
