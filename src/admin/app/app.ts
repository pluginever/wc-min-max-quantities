/**
 * External dependencies
 */
import { createApp } from '@byteever/ui';

/**
 * Internal dependencies
 */
import { store, vars } from '#store';

export { vars };

export const app = createApp( 'wcmmq', {
	data: {
		vars,
		store,
	},
} );
