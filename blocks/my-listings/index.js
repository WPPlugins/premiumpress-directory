/**
 * Editor side of the premiumpress/my-listings block: a server-rendered preview.
 * Plain ES5, no build step.
 */
( function ( wp ) {
	wp.blocks.registerBlockType( 'premiumpress/my-listings', {
		edit: function () {
			return wp.element.createElement(
				'div',
				wp.blockEditor.useBlockProps(),
				wp.element.createElement( wp.serverSideRender, { block: 'premiumpress/my-listings' } )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
