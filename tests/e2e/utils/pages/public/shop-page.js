/**
 * Internal dependencies
 */
const { StorePage } = require( './store-page' );

/**
 * The shop page: the product loop and its add-to-cart buttons.
 *
 * @since 2.5.0
 */
class ShopPage extends StorePage {
	product = ( name ) =>
		this.page
			.locator( 'li.product, .wc-block-product, .wp-block-post' )
			.filter( { hasText: name } );
	addToCartButton = ( name ) =>
		this.product( name )
			.getByRole( 'button', { name: /add to cart/i } )
			.or(
				this.product( name ).getByRole( 'link', {
					name: /add to cart/i,
				} )
			);

	open = async () => {
		await this.page.goto( '/shop/' );
	};
	addToCart = async ( name ) => {
		await this.addToCartButton( name ).first().click();
		await this.page
			.getByRole( 'link', { name: /view cart/i } )
			.first()
			.waitFor();
	};
}

module.exports = { ShopPage };
