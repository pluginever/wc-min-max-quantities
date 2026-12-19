/**
 * Internal dependencies
 */
const { BasePage } = require( './base-page' );

/**
 * The product edit screen: the Min/Max fields in Product data, and Pro's fields on the variations panel.
 *
 * @since 2.5.0
 */
class ProductEdit extends BasePage {
	input = ( id ) => this.page.locator( `[name="${ id }"]` );
	panel = () => this.page.locator( '#woocommerce-product-data' );
	variation = ( index ) =>
		this.page.locator( '.woocommerce_variation' ).nth( index );

	/**
	 * Where a variation sits in the panel, which lists the newest first.
	 *
	 * @since 2.5.0
	 * @param {string} option The variation's attribute value, as Small.
	 * @return {Promise<number>} Its place, from 0.
	 */
	variationIndex = ( option ) =>
		this.page
			.locator( '.woocommerce_variation' )
			.evaluateAll(
				( rows, name ) =>
					rows.findIndex( ( row ) =>
						[ ...row.querySelectorAll( 'h3 select' ) ].some(
							( select ) =>
								select.selectedOptions[ 0 ]?.text === name
						)
					),
				option
			);
	variationInput = ( index, key ) =>
		this.variation( index ).locator( `[name^="${ key }"]` );
	// A variable product made through the REST API says published on its first save here.
	updated = () => this.notice( /Product (updated|published)\./ );

	/**
	 * Opens a product from Products, All Products.
	 *
	 * @since 2.5.0
	 * @param {string} name The product's name.
	 */
	open = async ( name ) => {
		await this.goToWordPress( 'Products', 'All Products' );
		await this.page.getByRole( 'link', { name, exact: true } ).click();
	};

	/**
	 * Fills Min/Max fields in Product data; a boolean ticks or clears a checkbox.
	 *
	 * @since 2.5.0
	 * @param {Object} values The values by field name, as _wcmmq_min_qty.
	 */
	fill = async ( values ) => {
		for ( const [ id, value ] of Object.entries( values ) ) {
			if ( 'boolean' === typeof value ) {
				await this.input( id ).setChecked( value );
			} else {
				await this.input( id ).fill( String( value ) );
			}
		}
	};

	/**
	 * Opens the Variations tab and expands every variation.
	 *
	 * @since 2.5.0
	 */
	openVariations = async () => {
		await this.panel().locator( '.variations_tab a' ).click();
		await this.variation( 0 ).waitFor();
		await this.page
			.locator( '.variations-pagenav .expand_all' )
			.first()
			.click();
	};

	/**
	 * Fills one variation's fields; a boolean ticks or clears a checkbox.
	 *
	 * @since 2.5.0
	 * @param {number} index  The variation's place in the panel.
	 * @param {Object} values The values by field name, without the [index] suffix.
	 */
	fillVariation = async ( index, values ) => {
		for ( const [ key, value ] of Object.entries( values ) ) {
			const input = this.variationInput( index, key );

			if ( 'boolean' === typeof value ) {
				await input.setChecked( value );
			} else {
				await input.fill( String( value ) );
			}
		}
	};

	updateButton = () => this.page.getByRole( 'button', { name: 'Update' } );
	update = async () => {
		await this.updateButton().click();
		// A variable product saves its variations first, which takes longer than a click's usual wait.
		await this.updated().waitFor( { timeout: 30000 } );
	};
}

module.exports = { ProductEdit };
