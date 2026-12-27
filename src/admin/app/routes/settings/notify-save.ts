/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { app } from '../../app';

/**
 * Show how a settings save went.
 *
 * @since 3.0.0
 * @param {Promise<unknown>} saving The save.
 * @return {Promise<unknown>} The save, still rejecting when it fails.
 */
export function notifySave( saving: Promise< unknown > ): Promise< unknown > {
	return app.toast.promise( saving, {
		loading: __( 'Saving…', 'wc-min-max-quantities' ),
		success: __( 'Settings saved.', 'wc-min-max-quantities' ),
		error: ( error ) =>
			( error as { message?: string } )?.message ??
			__( 'Failed to save the settings.', 'wc-min-max-quantities' ),
	} );
}
