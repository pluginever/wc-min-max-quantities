/**
 * WordPress dependencies
 */
import domReady from '@wordpress/dom-ready';

/**
 * Internal dependencies
 */
import './app/style.scss';

/**
 * Every React root this bundle can mount, keyed by the name PHP prints on the
 * node. Each module is imported only when a node asks for it.
 */
const roots: Record<
	string,
	() => Promise< { mount: ( node: HTMLElement ) => void } >
> = {
	'wcmmq-app': () => import( './app' ),
};

domReady( () => {
	document
		.querySelectorAll< HTMLElement >( '[data-root]' )
		.forEach( ( node ) => {
			roots[ node.dataset.root ?? '' ]?.().then( ( module ) =>
				module.mount( node )
			);
		} );
} );
