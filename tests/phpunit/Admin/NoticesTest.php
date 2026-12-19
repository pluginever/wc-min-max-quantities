<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Admin;

use PluginEver\MinMaxQuantities\Tests\TestCase;

/**
 * Tests for the admin notices.
 */
class NoticesTest extends TestCase {

	/**
	 * Register the component and log in as an administrator.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		$this->as_admin();
		$this->queued_notices();
		// Core's admin_init callbacks send headers; only ours runs here.
		remove_all_actions( 'admin_init' );
		$this->boot_component( \PluginEver\MinMaxQuantities\Admin\Notices::class );
	}

	/**
	 * Run admin_init and return the ids of the notices queued for display.
	 * The special offer is left out: its end date is compared with the real clock, which a test cannot move.
	 *
	 * @return array<int, string>
	 */
	private function queued(): array {
		do_action( 'admin_init' );

		return array_values( array_diff( $this->queued_notices(), array( 'wcmmq_special_offer_feb_2026' ) ) );
	}

	// Tests: a site installed today gets the upgrade notice and no review request.
	// Breaks: admin_notices unhooked, or the offer end date moved.
	// Why: pinned as shipped; T006 reworks these notices.
	public function testANewSiteGetsTheUpgradeNoticeOnly(): void {
		update_option( 'wc_min_max_quantities_installed', time() );

		$this->assertSame( array( 'wcmmq_upgrade' ), $this->queued() );
	}

	// Tests: after five days the review request joins the upgrade notice, and not one second before.
	// Breaks: the five-day check changed.
	// Why: asking for a review on day one annoys new users.
	public function testTheReviewNoticeAppearsAfterFiveDays(): void {
		update_option( 'wc_min_max_quantities_installed', time() - 5 * DAY_IN_SECONDS + 60 );
		$this->assertNotContains( 'wcmmq_review', $this->queued() );

		update_option( 'wc_min_max_quantities_installed', time() - 5 * DAY_IN_SECONDS - 60 );
		$this->assertSame( array( 'wcmmq_upgrade', 'wcmmq_review' ), $this->queued() );
	}

	// Tests: with a Pro that never registered as an add-on, only the request to update it is queued.
	// Breaks: the Pro check or the add-on check removed.
	// Why: paying customers must not see upsells, and old Pro's settings are gone until it is updated.
	public function testOldProGetsOnlyTheUpdateNotice(): void {
		update_option( 'wc_min_max_quantities_installed', time() - 30 * DAY_IN_SECONDS );
		$this->assertSame( array( 'wcmmq_upgrade', 'wcmmq_review' ), $this->queued() );

		update_option( 'active_plugins', array( 'wc-min-max-quantities-pro/wc-min-max-quantities-pro.php' ) );

		$this->assertSame( array( 'wcmmq_update_pro' ), $this->queued() );
	}

	// Tests: a dismissed notice is not queued again.
	// Breaks: the dismissed list ignored.
	// Why: eight users reported dismissed notices coming back (T006).
	public function testADismissedNoticeStaysDismissed(): void {
		update_option( 'wc_min_max_quantities_installed', time() );
		$this->assertSame( array( 'wcmmq_upgrade' ), $this->queued() );

		$this->dismiss_notice( 'wcmmq_upgrade' );
		$this->assertSame( array(), $this->queued() );
	}
}
