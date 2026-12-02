/**
 * Internal dependencies
 */
const { test, expect } = require( '../../support/test' );
const { wp } = require( '../../support/cli' );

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

test( 'J34 | An upgrade notice, once dismissed, is gone on the next page load and after the clock moves a week', async ( {
	api,
	pluginsScreen,
} ) => {
	test.skip( await api.isProActive(), 'No upgrade notice shows with Pro on' );
	startFresh( api, 0 );

	await test.step( 'The upgrade notice shows and the store owner dismisses it', async () => {
		await pluginsScreen.open();
		await expect( pluginsScreen.idNotice( 'wcmmq_upgrade' ) ).toBeVisible();
		await pluginsScreen.dismissNotice( 'wcmmq_upgrade' );
	} );

	await test.step( 'It is gone on the next page load', async () => {
		await pluginsScreen.page.reload();
		await expect( pluginsScreen.idNotice( 'wcmmq_upgrade' ) ).toHaveCount(
			0
		);
	} );

	await test.step( 'It is still gone a week later, when the review notice is due', async () => {
		api.setOptions( { [ INSTALLED ]: now() - 8 * DAY } );
		await pluginsScreen.page.reload();
		await expect( pluginsScreen.idNotice( 'wcmmq_review' ) ).toBeVisible();
		await expect( pluginsScreen.idNotice( 'wcmmq_upgrade' ) ).toHaveCount(
			0
		);
	} );
} );

test( 'J40 | Each notice (offer, upgrade, review) shows when it is due, and is hidden when Pro is active', async ( {
	api,
	pluginsScreen,
} ) => {
	const pro = await api.isProActive();

	startFresh( api, 0 );

	await test.step( 'A new install shows the offer while it runs and the upgrade notice, not the review', async () => {
		await pluginsScreen.open();
		await expect( pluginsScreen.idNotice( 'wcmmq_upgrade' ) ).toHaveCount(
			pro ? 0 : 1
		);
		await expect(
			pluginsScreen.idNotice( 'wcmmq_special_offer_feb_2026' )
		).toHaveCount( pro || ! OFFER_OPEN ? 0 : 1 );
		await expect( pluginsScreen.idNotice( 'wcmmq_review' ) ).toHaveCount(
			0
		);
	} );

	await test.step( 'Six days on, the review notice is due', async () => {
		api.setOptions( { [ INSTALLED ]: now() - 6 * DAY } );
		await pluginsScreen.page.reload();
		await expect( pluginsScreen.idNotice( 'wcmmq_review' ) ).toHaveCount(
			pro ? 0 : 1
		);
	} );
} );
