/**
 * Internal dependencies
 */
const { BasePage } = require( './base-page' );

/**
 * The Min Max Quantities settings screen under WooCommerce, every tab, Pro's included.
 *
 * @since 3.0.0
 */
class Settings extends BasePage {
	tab = ( name ) =>
		this.page
			.locator( '#wpbody-content' )
			.getByRole( 'button', { name, exact: true } );
	title = ( name ) =>
		this.page.getByRole( 'heading', { name, exact: true, level: 1 } );
	// Each field is reached by its option id: the same label, as Minimum quantity, names a product and a cart field.
	input = ( id ) =>
		this.page.locator( `[name="${ id.replace( /^wcmmq_/, '' ) }"]` );
	saved = () => this.page.getByText( 'Settings saved.' ).first();

	/**
	 * Opens the screen from the WooCommerce menu, on one tab.
	 *
	 * @since 3.0.0
	 * @param {string} tab The tab's name, as General or Translations.
	 */
	open = async ( tab = 'General' ) => {
		await this.goToWordPress( 'WooCommerce', 'Min Max Quantities' );

		// The menu opens on Rules, with the settings screens folded away.
		await this.tab( 'Settings' ).click();
		await this.tab( tab ).click();
		await this.title( tab ).waitFor();
	};
	value = ( id ) => this.input( id ).inputValue();
	isChecked = ( id ) => this.input( id ).isChecked();

	/**
	 * Fills the open tab's fields, then saves it; cleanup puts each option back.
	 *
	 * @since 3.0.0
	 * @param {Object} values The values by option id; a boolean ticks or clears a checkbox.
	 */
	save = async ( values ) => {
		this.api?.keepOptions( Object.keys( values ) );

		for ( const [ id, value ] of Object.entries( values ) ) {
			const input = this.input( id ).first();

			if ( 'boolean' === typeof value ) {
				await input.setChecked( value );
			} else if (
				'select' ===
				( await input.evaluate( ( node ) =>
					node.tagName.toLowerCase()
				) )
			) {
				await input.selectOption( String( value ) );
			} else {
				await input.fill( String( value ) );
			}
		}

		await this.page
			.getByRole( 'button', { name: /^Save changes$/i } )
			.click();
	};

	/**
	 * Saves global limits on the General tab, as a store owner sets them up.
	 *
	 * @since 3.0.0
	 * @param {Object} values The values by option id.
	 */
	setGlobal = async ( values ) => {
		await this.open( 'General' );
		await this.save( values );
	};
}

module.exports = { Settings };
