/**
 * Editor side of the ppclassifieds/submit block: a server-rendered preview.
 * Plain ES5, no build step.
 */
( function ( wp ) {
	wp.blocks.registerBlockType( 'ppclassifieds/submit', {
		edit: function () {
			return wp.element.createElement(
				'div',
				wp.blockEditor.useBlockProps(),
				wp.element.createElement( wp.serverSideRender, { block: 'ppclassifieds/submit' } )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
