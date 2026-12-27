/**
 * Internal dependencies
 */
const { StorePage } = require( './store-page' );

/**
 * The block theme's mini-cart in the header, and its drawer.
 *
 * @since 3.0.0
 */
class MiniCart extends StorePage {
	button = () => this.page.locator( '.wc-block-mini-cart__button' ).first();
	drawer = () => this.page.locator( '.wc-block-mini-cart__drawer' );
	checkoutButton = () =>
		this.drawer().getByRole( 'link', { name: /checkout/i } );

	errors = () =>
		this.drawer().locator( '.wc-block-components-notice-banner.is-error' );

	open = async () => {
		await this.button().click();
		await this.drawer().waitFor();
	};
}

module.exports = { MiniCart };
