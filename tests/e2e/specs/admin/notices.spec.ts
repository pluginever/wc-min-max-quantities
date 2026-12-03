/**
 * Internal dependencies
 */
import { test, expect } from '../../utils/test';
import { wp } from '../../utils/cli';

const DISMISSED = 'wcmmq_dismissed_notices';

const INSTALLED = 'wc_min_max_quantities_installed';

const DAY = 86400;

const now = () => Math.floor( Date.now() / 1000 );

// Notices.php:42 stops the offer on 1 November 2026.
const OFFER_OPEN = Date.now() < Date.parse( '2026-11-01T00:00:00Z' );

const startFresh = ( api, installedDaysAgo ) => {
	api.keepOptions( [ DISMISSED ] );
	wp( 'option', 'delete', DISMISSED );
	api.setOptions( { [ INSTALLED ]: now() - installedDaysAgo * DAY } );
};

test.describe( 'Admin notices', () => {
	test.fixme( 'administrator does not see the special offer notice after its end date', async () => {
		// Given Pro is not active and the date is 2 November 2026
		// When I open the Plugins screen
		// Then no special offer notice is shown
	} );

	test( 'administrator sees each notice when it is due and none when Pro is active', async ( {
		api,
		pluginsScreen,
	} ) => {
		const pro = await api.isProActive();

		startFresh( api, 0 );

		await test.step( 'A new install shows the offer while it runs and the upgrade notice, not the review', async () => {
			await pluginsScreen.open();
			await expect(
				pluginsScreen.idNotice( 'wcmmq_upgrade' )
			).toHaveCount( pro ? 0 : 1 );
			await expect(
				pluginsScreen.idNotice( 'wcmmq_special_offer_feb_2026' )
			).toHaveCount( pro || ! OFFER_OPEN ? 0 : 1 );
			await expect(
				pluginsScreen.idNotice( 'wcmmq_review' )
			).toHaveCount( 0 );
		} );

		await test.step( 'Six days on, the review notice is due', async () => {
			api.setOptions( { [ INSTALLED ]: now() - 6 * DAY } );
			await pluginsScreen.page.reload();
			await expect(
				pluginsScreen.idNotice( 'wcmmq_review' )
			).toHaveCount( pro ? 0 : 1 );
		} );
	} );

	test( 'administrator dismisses the upgrade notice and it stays gone (T006)', async ( {
		api,
		pluginsScreen,
	} ) => {
		// Given the upgrade notice is shown
		// When I dismiss it
		// Then it is gone on the next page load
		// And it is still gone after the clock moves a week

		test.skip(
			await api.isProActive(),
			'No upgrade notice shows with Pro on'
		);
		startFresh( api, 0 );

		await test.step( 'The upgrade notice shows and the store owner dismisses it', async () => {
			await pluginsScreen.open();
			await expect(
				pluginsScreen.idNotice( 'wcmmq_upgrade' )
			).toBeVisible();
			await pluginsScreen.dismissNotice( 'wcmmq_upgrade' );
		} );

		await test.step( 'It is gone on the next page load', async () => {
			await pluginsScreen.page.reload();
			await expect(
				pluginsScreen.idNotice( 'wcmmq_upgrade' )
			).toHaveCount( 0 );
		} );

		await test.step( 'It is still gone a week later, when the review notice is due', async () => {
			api.setOptions( { [ INSTALLED ]: now() - 8 * DAY } );
			await pluginsScreen.page.reload();
			await expect(
				pluginsScreen.idNotice( 'wcmmq_review' )
			).toBeVisible();
			await expect(
				pluginsScreen.idNotice( 'wcmmq_upgrade' )
			).toHaveCount( 0 );
		} );
	} );

	test.fixme( 'administrator dismisses the review notice and it stays gone (T006)', async () => {
		// Given the review notice is shown
		// When I dismiss it
		// Then it is gone on the next page load and after the clock moves a week
	} );

	test.fixme( 'administrator dismisses two notices in quick succession and both stay gone (T006)', async () => {
		// Given the upgrade and review notices are shown
		// When I dismiss one and then the other within a second
		// Then neither returns on the next page load
	} );

	test.fixme( 'administrator keeps a dismissal with a persistent object cache (T006)', async () => {
		// Given a persistent object cache is active and the upgrade notice is shown
		// When I dismiss it and reload twice
		// Then it does not return
	} );
} );
