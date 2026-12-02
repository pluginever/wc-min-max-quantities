/**
 * Internal dependencies
 */
const { Settings } = require( './settings' );

/**
 * Pro's role limits form on the Roles tab of the settings screen.
 *
 * @since 2.5.0
 */
class RoleLimits extends Settings {
	form = () =>
		this.page.locator( 'form' ).filter( { has: this.input( 'role' ) } );
	searchSelect = ( id ) =>
		this.page
			.locator( `[name^="${ id }"]` )
			.locator( '..' )
			.locator( '.select2-selection' );

	/**
	 * Opens the Roles tab and the form for a new role.
	 *
	 * @since 2.5.0
	 */
	openNew = async () => {
		await this.open( 'Roles' );
		await this.page
			.getByRole( 'link', { name: /^Add (new|role)/i } )
			.first()
			.click();
	};

	/**
	 * Opens the Roles tab and one role's limits form.
	 *
	 * @since 2.5.0
	 * @param {string} name The role's name, as Customer.
	 */
	edit = async ( name ) => {
		await this.open( 'Roles' );
		await this.page
			.locator( '.wp-list-table' )
			.getByRole( 'link', { name, exact: true } )
			.first()
			.click();
		await this.form().waitFor();
	};
	submit = async () => {
		await this.form()
			.getByRole( 'button', { name: 'Save Changes' } )
			.click();
		await this.notice( /saved/i ).waitFor();
	};

	/**
	 * Picks values in a search field, as products or categories.
	 *
	 * @since 2.5.0
	 * @param {string}   id    The field's name.
	 * @param {string[]} names What to search for and pick.
	 */
	pick = async ( id, names ) => {
		for ( const name of names ) {
			await this.searchSelect( id ).click();
			await this.page
				.locator( '.select2-search__field' )
				.last()
				.fill( name );
			await this.page
				.getByRole( 'option', { name: new RegExp( name ) } )
				.first()
				.click();
		}
	};
}

module.exports = { RoleLimits };
