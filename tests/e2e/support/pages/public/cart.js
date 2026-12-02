/**
 * Internal dependencies
 */
const { StorePage } = require( './store-page' );

/**
 * The cart page, shortcode or block.
 *
 * @since 2.5.0
 */
class Cart extends StorePage {
	line = ( name ) =>
		this.page
			.locator( 'tr.cart_item, .wc-block-cart-items__row' )
			.filter( { hasText: name } );
	lineQuantity = ( name ) => this.line( name ).getByRole( 'spinbutton' );
	proceedButton = () =>
		this.page.getByRole( 'link', { name: /proceed to checkout/i } );
	empty = () =>
		this.page.getByText( /Your cart is (currently )?empty/i ).first();

	open = async () => {
		await this.page.goto( '/cart/' );
	};

	/**
	 * Changes a line's quantity: the shortcode cart updates on Update cart, the block cart by itself.
	 *
	 * @since 2.5.0
	 * @param {string} name     The product's name.
	 * @param {number} quantity The quantity.
	 */
	setQuantity = async ( name, quantity ) => {
		await this.lineQuantity( name ).fill( String( quantity ) );

		if ( await this.isBlocks() ) {
			// The block cart holds the typed value inside min and max by itself; the test reads the value it ends on.
			await this.lineQuantity( name ).blur();

			return;
		}

		// The browser holds back a value outside min and max; the store itself decides here, as for a crafted request.
		await this.page
			.locator( 'form.woocommerce-cart-form' )
			.evaluate( ( form ) => ( form.noValidate = true ) );
		await this.page.getByRole( 'button', { name: 'Update cart' } ).click();
		await this.page.waitForLoadState();
	};
	stepButton = ( name, direction ) =>
		this.line( name ).getByRole( 'button', {
			name:
				'up' === direction ? /^Increase quantity/ : /^Reduce quantity/,
		} );

	/**
	 * Presses the block cart's plus or minus once and waits for the store to answer.
	 *
	 * @since 2.5.0
	 * @param {string} name      The product's name.
	 * @param {string} direction up or down.
	 */
	step = async ( name, direction ) => {
		const saved = this.page.waitForResponse(
			/wc\/store\/v1\/(cart|batch)/
		);

		await this.stepButton( name, direction ).click();
		await saved;
	};
	/**
	 * Applies a coupon on the shortcode cart.
	 *
	 * @since 2.5.0
	 * @param {string} code The coupon's code.
	 */
	applyCoupon = async ( code ) => {
		await this.page.locator( '#coupon_code' ).fill( code );
		await this.page.getByRole( 'button', { name: 'Apply coupon' } ).click();
		await this.page.locator( '.cart-discount' ).first().waitFor();
	};
	proceed = async () => {
		await this.proceedButton().click();
	};
}

module.exports = { Cart };
