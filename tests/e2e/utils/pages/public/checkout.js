/**
 * Internal dependencies
 */
const { StorePage } = require( './store-page' );

/**
 * The checkout page, shortcode or block, and the order-received page it leads to.
 *
 * @since 2.5.0
 */
class Checkout extends StorePage {
	field = ( label ) => this.page.getByLabel( label, { exact: true } ).first();
	placeOrderButton = () =>
		this.page.getByRole( 'button', { name: /^place order$/i } );
	received = () =>
		this.page
			.getByText( /Thank you\. Your order has been received\./ )
			.first();
	orderNumber = () =>
		this.page
			.locator(
				'.woocommerce-order-overview__order strong, .wc-block-order-confirmation-summary-list-item__value'
			)
			.first();

	open = async () => {
		await this.page.goto( '/checkout/' );
	};

	/**
	 * Fills the billing address as a guest does.
	 *
	 * @since 2.5.0
	 * @param {Object} customer The customer's details.
	 */
	fillBilling = async ( customer ) => {
		await this.placeOrderButton().waitFor();

		const blocks = await this.isBlocks();
		const fields = blocks
			? {
					'Email address': customer.email,
					'First name': customer.firstName,
					'Last name': customer.lastName,
					Address: customer.address,
					City: customer.city,
					'ZIP Code': customer.postcode,
				}
			: {
					'First name *': customer.firstName,
					'Last name *': customer.lastName,
					'Street address *': customer.address,
					'Town / City *': customer.city,
					'ZIP Code *': customer.postcode,
					'Email address *': customer.email,
				};

		for ( const [ label, value ] of Object.entries( fields ) ) {
			await this.field( label ).fill( value );
		}

		if ( blocks ) {
			// The block checkout saves the address once a field changes; the shopper sees it settle before paying.
			const saved = this.page.waitForResponse( /wc\/store\/v1\/batch/ );

			await this.field( 'State' ).selectOption( {
				label: customer.state,
			} );
			await saved;
		} else {
			await this.page
				.locator( '#billing_state' )
				.selectOption( { label: customer.state } );
		}
	};

	/**
	 * Places the order and waits for where the store sends the shopper.
	 *
	 * @since 2.5.0
	 */
	placeOrder = async () => {
		await this.placeOrderButton().click();
		await this.page.waitForURL( /order-received/, { timeout: 30_000 } );
	};

	/**
	 * The id of the order on the order-received page, for cleanup.
	 *
	 * @since 2.5.0
	 * @return {number} The order's id.
	 */
	orderId = () =>
		Number(
			new URL( this.page.url() ).pathname.match(
				/order-received\/(\d+)/
			)[ 1 ]
		);
}

module.exports = { Checkout };
