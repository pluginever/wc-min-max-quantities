/**
 * External dependencies
 */
import { createStore } from '@byteever/data';

export const vars = Object.freeze( window.wcmmq_admin_vars );

const { namespace } = vars.rest;

export const store = createStore( 'wcmmq', {
	entities: [],
	settings: `/${ namespace }/settings`,
} );
