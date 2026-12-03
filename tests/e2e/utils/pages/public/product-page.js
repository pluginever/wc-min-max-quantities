/**
 * Internal dependencies
 */
const { StorePage } = require( './store-page' );

/**
 * A single product page: its quantity input, add to cart, variation choice and Pro's limits list.
 *
 * @since 2.5.0
 */
class ProductPage extends StorePage {
	form = () => this.page.locator( 'form.cart' );
	quantity = ( index = 0 ) =>
		this.form().getByRole( 'spinbutton' ).nth( index );
	addToCartButton = () =>
		this.form().getByRole( 'button', { name: /add to cart/i } );
	availability = () => this.page.locator( '.stock' ).first();
	limitsList = () =>
		this.page.locator( '.wcmmq-product-message, .wcmmq-message' );

	/**
	 * Where the limits list sits against the add to cart form.
	 *
	 * @since 2.5.0
	 * @return {Promise<string>} before or after.
	 */
	limitsListIs = () =>
		this.limitsList()
			.first()
			.evaluate( ( list ) =>
				// eslint-disable-next-line no-bitwise
				document
					.querySelector( 'form.cart' )
					.compareDocumentPosition( list ) &
				// eslint-disable-next-line no-undef
				Node.DOCUMENT_POSITION_FOLLOWING
					? 'after'
					: 'before'
			);
	groupedQuantity = ( name ) =>
		this.page
			.locator( 'tr.woocommerce-grouped-product-list-item' )
			.filter( { hasText: name } )
			.getByRole( 'spinbutton' );
	viewCart = () =>
		this.page.getByRole( 'link', { name: 'View cart' } ).first();

	/**
	 * Opens a product's page from its link.
	 *
	 * @since 2.5.0
	 * @param {Object} product The product, with its permalink.
	 */
	open = async ( product ) => {
		await this.page.goto( product.permalink );
	};

	/**
	 * Sets the quantity and presses Add to cart.
	 *
	 * @since 2.5.0
	 * @param {number} quantity The quantity typed in.
	 */
	addToCart = async ( quantity ) => {
		if ( undefined !== quantity ) {
			await this.quantity().fill( String( quantity ) );
		}

		await this.addToCartButton().click();
		await this.page.waitForLoadState();
	};

	/**
	 * Sends a quantity the browser would stop, as an old browser or a crafted request does, so the store itself decides.
	 *
	 * @since 2.5.0
	 * @param {number} quantity The quantity sent.
	 */
	submitPastBrowser = async ( quantity ) => {
		await this.form().evaluate( ( form ) => ( form.noValidate = true ) );
		await this.addToCart( quantity );
	};

	/**
	 * The browser's own message on the quantity field, before the form is sent.
	 *
	 * @since 2.5.0
	 * @return {Promise<string>} The message, empty when the browser lets it through.
	 */
	browserRefusal = () =>
		this.quantity().evaluate( ( input ) => input.validationMessage );

	/**
	 * What the shopper is told when the quantity is refused: the store's notice, or the browser's message on the field.
	 *
	 * @since 2.5.0
	 * @return {Promise<string>} The message.
	 */
	refusal = async () => {
		const validation = await this.quantity().evaluate(
			( input ) => input.validationMessage
		);

		if ( validation ) {
			return validation;
		}

		return ( await this.errors().allTextContents() ).join( ' ' );
	};

	/**
	 * Chooses a variation by its attribute.
	 *
	 * @since 2.5.0
	 * @param {string} attribute The attribute's label.
	 * @param {string} value     The option.
	 */
	chooseVariation = async ( attribute, value ) => {
		await this.form()
			.getByRole( 'combobox', { name: attribute } )
			.selectOption( value );
		// The form enables Add to cart only once it has found the variation.
		await this.form()
			.locator(
				'.single_add_to_cart_button:not(.wc-variation-selection-needed)'
			)
			.waitFor();
	};
}

module.exports = { ProductPage };
