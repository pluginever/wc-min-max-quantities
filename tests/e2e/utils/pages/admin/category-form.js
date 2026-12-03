/**
 * Internal dependencies
 */
const { BasePage } = require( './base-page' );

/**
 * The product category add form and edit screen, with Pro's limit fields.
 *
 * @since 2.5.0
 */
class CategoryForm extends BasePage {
	input = ( id ) => this.page.locator( `[name="${ id }"]` );
	nameField = () => this.page.getByRole( 'textbox', { name: 'Name' } );

	open = async () => {
		await this.goToWordPress( 'Products', 'Categories' );
	};

	/**
	 * Fills the open form's fields; a boolean ticks or clears a checkbox.
	 *
	 * @since 2.5.0
	 * @param {Object} values The values by field name.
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
	 * Adds a category with the add form.
	 *
	 * @since 2.5.0
	 * @param {string} name   The category's name.
	 * @param {Object} values Its limit fields by name.
	 */
	add = async ( name, values = {} ) => {
		await this.open();
		await this.nameField().fill( name );
		await this.fill( values );
		await this.page
			.getByRole( 'button', { name: 'Add new category' } )
			.click();
		await this.page.getByRole( 'link', { name, exact: true } ).waitFor();
	};

	/**
	 * Opens a category's edit screen from the list.
	 *
	 * @since 2.5.0
	 * @param {string} name The category's name.
	 */
	edit = async ( name ) => {
		await this.open();
		await this.page.locator( 'a.row-title', { hasText: name } ).click();
	};

	update = async () => {
		await this.page.getByRole( 'button', { name: 'Update' } ).click();
		await this.notice( 'Category updated.' ).waitFor();
	};
}

module.exports = { CategoryForm };
