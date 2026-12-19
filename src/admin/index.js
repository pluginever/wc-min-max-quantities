/**
 * External dependencies
 */
import { useRoutes } from '@byteever/data';
import { Router } from '@byteever/router';

/**
 * WordPress dependencies
 */
import { dispatch } from '@wordpress/data';
import domReady from '@wordpress/dom-ready';

/**
 * Internal dependencies
 */
import { app } from './app';
import Root from './root';
import { routes } from './routes';
import './style.scss';

routes.forEach( ( route ) =>
	dispatch( app.data.store ).registerRoute( route )
);

function Admin() {
	return (
		<Router routes={ useRoutes( app.data.store ) }>
			<Root />
		</Router>
	);
}

domReady( () => app.render( 'wcmmq-admin', <Admin /> ) );
