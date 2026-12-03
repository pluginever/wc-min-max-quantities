/**
 * Internal dependencies
 */
const { BasePage } = require( './base-page' );

/**
 * The Plugins screen, its rows, their links and the deactivation feedback form.
 *
 * @since 2.5.0
 */
class PluginsScreen extends BasePage {
	row = ( name ) =>
		this.page.locator( 'tr[data-plugin]' ).filter( {
			has: this.page.locator( '.plugin-title strong', {
				hasText: new RegExp( `^${ name }$` ),
			} ),
		} );
	link = ( name, text ) =>
		this.row( name ).getByRole( 'link', { name: text, exact: true } );
	// WordPress labels a row action with the plugin's name, so it is reached by its class: activate or deactivate.
	action = ( name, action ) => this.row( name ).locator( `.${ action } a` );
	licenceRow = () => this.page.locator( 'tr.license-row' );
	rowLink = ( name, text ) =>
		this.row( name ).getByRole( 'link', { name: text } ).first();
	heading = ( name ) => this.page.getByRole( 'heading', { name } ).first();
	feedbackForm = () => this.page.getByRole( 'dialog' );

	skipButton = () =>
		this.feedbackForm().getByRole( 'link', {
			name: /^Skip & Deactivate$/,
		} );

	open = async () => {
		await this.goToWordPress( 'Plugins', 'Installed Plugins' );
	};
	deactivate = async ( name ) => {
		await this.action( name, 'deactivate' ).click();
	};
}

module.exports = { PluginsScreen };
