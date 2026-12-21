<?php
//phpcs:ignoreFile

namespace PluginEver\MinMaxQuantities\Tests\Admin;

use PluginEver\MinMaxQuantities\Admin\Categories;
use PluginEver\MinMaxQuantities\Tests\TestCase;

/**
 * Tests for the limit fields on the category screens without Pro.
 */
class CategoriesTest extends TestCase {

	/**
	 * Register the component as the admin boot does.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		$this->boot_component( Categories::class );
	}

	/**
	 * Render the fields on the add form, or on a category's edit form.
	 *
	 * @param int $term_id Category ID.
	 * @return string
	 */
	private function render( int $term_id = 0 ): string {
		ob_start();
		if ( $term_id ) {
			do_action( 'product_cat_edit_form_fields', get_term( $term_id ), 'product_cat' );
		} else {
			do_action( 'product_cat_add_form_fields', 'product_cat' );
		}

		return ob_get_clean();
	}

	// Tests: both forms show all 13 fields disabled, with one upgrade link.
	// Breaks: a field left enabled, or the link missing or repeated.
	// Why: an enabled field would take a limit that free never saves.
	public function testEveryFieldIsDisabledWithoutPro(): void {
		foreach ( array( 0, $this->factories->category() ) as $term_id ) {
			$html = $this->render( $term_id );

			$this->assertSame( 13, preg_match_all( '/<input[^>]*name="wcmmq_/', $html ) );
			$this->assertSame( 13, preg_match_all( "/<input[^>]*disabled='disabled'/", $html ) );
			$this->assertSame( 1, substr_count( $html, 'Upgrade to Pro' ) );
		}
	}

	// Tests: the edit form prints table rows and the add form does not.
	// Breaks: the same markup used on both screens.
	// Why: WordPress builds the edit form as a table, so other markup lands outside its columns.
	public function testTheMarkupFollowsEachScreen(): void {
		$this->assertSame( 1, substr_count( $this->render( $this->factories->category() ), '<tr class="form-field' ) );
		$this->assertStringNotContainsString( '<tr', $this->render() );
	}

	// Tests: both groups are collapsed on both forms, a group in use included.
	// Breaks: the details element dropped or printed open.
	// Why: 13 open fields push the rest of the category form off the screen.
	public function testTheGroupsStartCollapsed(): void {
		$used = $this->factories->category();
		update_term_meta( $used, '_wcmmq_product_limits', 'yes' );

		foreach ( array( 0, $used ) as $term_id ) {
			$this->assertSame( 2, preg_match_all( '/<details class="[^"]*">/', $this->render( $term_id ) ) );
		}
	}

	// Tests: each set of fields carries its group's name.
	// Breaks: the role or the aria-label dropped from the fields wrapper.
	// Why: both groups have a Minimum quantity, and a screen reader could not tell them apart.
	public function testEachGroupOfFieldsIsNamed(): void {
		$html = $this->render();

		$this->assertStringContainsString( 'role="group" aria-label="Product limits"', $html );
		$this->assertStringContainsString( 'role="group" aria-label="Category limits"', $html );
	}

	// Tests: a currency symbol made of HTML is rendered in the total labels.
	// Breaks: the field labels escaped with esc_html.
	// Why: stores with an icon as their currency symbol would read raw tags in the labels.
	public function testTotalLabelsKeepAnHtmlCurrencySymbol(): void {
		add_filter( 'woocommerce_currency_symbol', static function () {
			return '<span class="icon"></span>';
		} );

		$this->assertSame( 4, substr_count( $this->render(), 'imum total (<span class="icon"></span>)' ) );
	}

	// Tests: nothing is printed when Pro is active without its limits service, as Pro 1.x is.
	// Breaks: the is_pro_active() check.
	// Why: Pro 1.x prints its own fields, so every field would show twice.
	public function testNothingIsShownBesideOldPro(): void {
		update_option( 'active_plugins', array( 'wc-min-max-quantities-pro/wc-min-max-quantities-pro.php' ) );

		$this->assertSame( '', $this->render() );
	}
}
