/**
 * External dependencies
 */
import { createStore } from '@byteever/data';
import { createApp } from '@byteever/ui';

export const vars = Object.freeze( window.wcmmq_admin_vars );

export const app = createApp( 'wcmmq', {
	data: {
		vars,
		store: createStore( 'wcmmq', {
			settings: `/${ vars.rest.namespace }/settings`,
		} ),
	},
} );
