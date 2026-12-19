/**
 * Internal dependencies
 */
const { StorePage } = require( './store-page' );

/**
 * The block theme's mini-cart in the header, and its drawer.
 *
 * @since 2.5.0
 */
class MiniCart extends StorePage {
	button = () => this.page.locator( '.wc-block-mini-cart__button' ).first();
	drawer = () => this.page.locator( '.wc-block-mini-cart__drawer' );
	checkoutButton = () =>
		this.drawer().getByRole( 'link', { name: /checkout/i } );

	open = async () => {
		await this.button().click();
		await this.drawer().waitFor();
	};
}

module.exports = { MiniCart };
