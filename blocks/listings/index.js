/**
 * Directory Listings block — editor side. The front end is rendered in PHP
 * (PremiumPress_Listings_Grid::render_block); the editor previews it with ServerSideRender.
 * Plain ES5 + wp.element so the plugin ships without a build step.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var useSelect = wp.data.useSelect;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var RangeControl = wp.components.RangeControl;
	var SelectControl = wp.components.SelectControl;
	var ToggleControl = wp.components.ToggleControl;
	var ServerSideRender = wp.serverSideRender;

	/** Terms of one taxonomy as SelectControl options, "Any" first. */
	function useTermOptions( taxonomy ) {
		var terms = useSelect( function ( select ) {
			return select( 'core' ).getEntityRecords( 'taxonomy', taxonomy, { per_page: 100, hide_empty: false } );
		}, [ taxonomy ] );
		var options = [ { label: __( 'Any', 'premiumpress-directory' ), value: '' } ];
		( terms || [] ).forEach( function ( t ) {
			options.push( { label: t.name, value: t.slug } );
		} );
		return options;
	}

	wp.blocks.registerBlockType( 'premiumpress/listings', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var categories = useTermOptions( 'listing_category' );
			var locations = useTermOptions( 'listing_location' );

			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Listings', 'premiumpress-directory' ) },
						el( SelectControl, {
							label: __( 'Category', 'premiumpress-directory' ),
							value: a.category,
							options: categories,
							onChange: function ( v ) { set( { category: v } ); }
						} ),
						el( SelectControl, {
							label: __( 'Location', 'premiumpress-directory' ),
							value: a.location,
							options: locations,
							onChange: function ( v ) { set( { location: v } ); }
						} ),
						el( SelectControl, {
							label: __( 'Order', 'premiumpress-directory' ),
							value: a.orderby,
							options: [
								{ label: __( 'Newest first', 'premiumpress-directory' ), value: 'date' },
								{ label: __( 'Title A–Z', 'premiumpress-directory' ), value: 'title' },
								{ label: __( 'Highest rated', 'premiumpress-directory' ), value: 'rating' },
								{ label: __( 'Random', 'premiumpress-directory' ), value: 'rand' }
							],
							onChange: function ( v ) { set( { orderby: v } ); }
						} ),
						el( RangeControl, {
							label: __( 'Number of listings', 'premiumpress-directory' ),
							value: a.number,
							min: 1,
							max: 48,
							onChange: function ( v ) { set( { number: v } ); }
						} ),
						el( RangeControl, {
							label: __( 'Columns', 'premiumpress-directory' ),
							value: a.columns,
							min: 1,
							max: 4,
							onChange: function ( v ) { set( { columns: v } ); }
						} ),
						el( ToggleControl, {
							label: __( 'Show short description', 'premiumpress-directory' ),
							checked: a.excerpt,
							onChange: function ( v ) { set( { excerpt: v } ); }
						} ),
						el( ToggleControl, {
							label: __( 'Show page numbers', 'premiumpress-directory' ),
							checked: a.pagination,
							onChange: function ( v ) { set( { pagination: v } ); }
						} )
					)
				),
				el( ServerSideRender, { block: 'premiumpress/listings', attributes: a } )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
