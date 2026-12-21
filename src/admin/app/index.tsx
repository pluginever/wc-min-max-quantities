/**
 * External dependencies
 */
import { useRoutes } from '@byteever/data';
import { Router, type Route } from '@byteever/router';

/**
 * WordPress dependencies
 */
import { dispatch } from '@wordpress/data';

/**
 * Internal dependencies
 */
import { app } from '#app';
import Root from './root';
import { routes } from './routes';

const { registerRoute } = dispatch( app.data.store );

routes.forEach( ( route ) => registerRoute( route ) );

function Admin() {
	return (
		<Router routes={ useRoutes< Route >( app.data.store ) }>
			<Root />
		</Router>
	);
}

/**
 * Mounts the admin app.
 *
 * @since 3.0.0
 * @param {HTMLElement} node Mount node.
 * @return {void}
 */
export function mount( node: HTMLElement ) {
	app.render( node.id, <Admin /> );
}
