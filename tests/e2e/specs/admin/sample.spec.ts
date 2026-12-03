/**
 * WordPress dependencies
 */
import { test } from '@wordpress/e2e-test-utils-playwright';

test.describe( 'Email notifications settings', () => {
	test.fixme( 'administrator enables notifications', async () => {
		// Given email notifications are disabled
		// When I enable email notifications and save
		// Then I see a success message
		// And after reloading, notifications are still enabled
	} );

	test.fixme( 'administrator disables notifications', async () => {
		// Given email notifications are enabled
		// When I disable them and save
		// Then after reloading, notifications are disabled
	} );
} );
