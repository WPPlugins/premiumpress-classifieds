/**
 * Editor side of the ppclassifieds/my-listings block: a server-rendered preview.
 * Plain ES5, no build step.
 */
( function ( wp ) {
	wp.blocks.registerBlockType( 'ppclassifieds/my-listings', {
		edit: function () {
			return wp.element.createElement(
				'div',
				wp.blockEditor.useBlockProps(),
				wp.element.createElement( wp.serverSideRender, { block: 'ppclassifieds/my-listings' } )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
