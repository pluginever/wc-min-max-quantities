/**
 * One page of the storefront, in either the classic or the block storefront.
 *
 * @since 2.5.0
 */
class StorePage {
	/**
	 * Creates the page.
	 *
	 * @since 2.5.0
	 * @param {Object} fixtures      The fixtures.
	 * @param {Object} fixtures.page The shopper's page.
	 */
	constructor( { page } ) {
		this.page = page;
	}

	notices = () =>
		this.page.locator(
			'.woocommerce-error, .woocommerce-message, .woocommerce-info, .wc-block-components-notice-banner'
		);
	errors = () =>
		this.page.locator(
			'.woocommerce-error, .wc-block-components-notice-banner.is-error'
		);
	expressButtons = () =>
		this.page.locator(
			'.wc-block-components-express-payment button, .wc-block-components-express-payment__content button'
		);
	/**
	 * Signs the shopper in on My account.
	 *
	 * @since 2.5.0
	 * @param {Object} customer          The customer.
	 * @param {string} customer.username Their username.
	 * @param {string} customer.password Their password.
	 */
	signIn = async ( { username, password } ) => {
		await this.page.goto( '/my-account/' );
		await this.page.locator( '#username' ).fill( username );
		await this.page.locator( '#password' ).fill( password );
		await this.page.getByRole( 'button', { name: 'Log in' } ).click();
		await this.page
			.getByRole( 'link', { name: /log ?out/i } )
			.first()
			.waitFor();
	};
	isBlocks = async () =>
		( await this.page
			.locator(
				'.wp-block-woocommerce-cart, .wp-block-woocommerce-checkout'
			)
			.count() ) > 0;
}

module.exports = { StorePage };
