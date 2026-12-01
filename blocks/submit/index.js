/**
 * Editor side of the premiumpress/submit block: a server-rendered preview.
 * Plain ES5, no build step.
 */
( function ( wp ) {
	wp.blocks.registerBlockType( 'premiumpress/submit', {
		edit: function () {
			return wp.element.createElement(
				'div',
				wp.blockEditor.useBlockProps(),
				wp.element.createElement( wp.serverSideRender, { block: 'premiumpress/submit' } )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
