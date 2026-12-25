/**
 * Editor UI of the Budapest Transit Delays blocks. Plain script, no build step.
 */
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { createElement: el, useEffect, useState, Fragment } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, ComboboxControl, RangeControl, ToggleControl, Placeholder, Spinner } = wp.components;
	const ServerSideRender = wp.serverSideRender;
	const { __ } = wp.i18n;

	const MODES = {
		0: __( 'tram', 'budapest-transit-delays' ),
		1: __( 'metro', 'budapest-transit-delays' ),
		2: __( 'rail', 'budapest-transit-delays' ),
		3: __( 'bus', 'budapest-transit-delays' ),
		4: __( 'ferry', 'budapest-transit-delays' ),
		11: __( 'trolleybus', 'budapest-transit-delays' ),
		109: __( 'suburban rail', 'budapest-transit-delays' ),
	};

	function useRoutes() {
		const [ routes, setRoutes ] = useState( null );
		useEffect( () => {
			wp.apiFetch( { path: '/budapest-transit-delays/v1/routes' } )
				.then( ( list ) => setRoutes( list ) )
				.catch( () => setRoutes( [] ) );
		}, [] );
		return routes;
	}

	registerBlockType( 'budapest-transit-delays/line', {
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
					{ title: __( 'Line', 'budapest-transit-delays' ) },
					routes === null
						? el( Spinner )
						: el( ComboboxControl, {
								label: __( 'Line', 'budapest-transit-delays' ),
								value: attributes.line,
								options,
								onChange: ( line ) => setAttributes( { line: line || '' } ),
						  } ),
					el( RangeControl, {
						label: __( 'Hours', 'budapest-transit-delays' ),
						min: 1,
						max: 72,
						value: attributes.hours,
						onChange: ( hours ) => setAttributes( { hours: hours || 24 } ),
					} ),
					el( ToggleControl, {
						label: __( 'Show the worst stops', 'budapest-transit-delays' ),
						checked: attributes.showStops,
						onChange: ( showStops ) => setAttributes( { showStops } ),
					} )
				)
			);

			const body = attributes.line
				? el( ServerSideRender, { block: 'budapest-transit-delays/line', attributes } )
				: el( Placeholder, {
						icon: 'clock',
						label: __( 'Line reliability', 'budapest-transit-delays' ),
						instructions: __( 'Choose a line in the block settings.', 'budapest-transit-delays' ),
				  } );

			return el( 'div', props, el( Fragment, null, controls, body ) );
		},
		save: () => null,
	} );

	registerBlockType( 'budapest-transit-delays/overview', {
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
						{ title: __( 'Display', 'budapest-transit-delays' ) },
						el( ToggleControl, {
							label: __( 'Show the 24-hour trend', 'budapest-transit-delays' ),
							checked: attributes.showTrend,
							onChange: ( showTrend ) => setAttributes( { showTrend } ),
						} )
					)
				),
				el( ServerSideRender, { block: 'budapest-transit-delays/overview', attributes } )
			);
		},
		save: () => null,
	} );
} )( window.wp );
