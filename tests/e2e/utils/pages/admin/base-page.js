/**
 * One screen of the WordPress admin.
 *
 * @since 3.0.0
 */
class BasePage {
	/**
	 * Creates the screen.
	 *
	 * @since 3.0.0
	 * @param {Object} fixtures       The fixtures.
	 * @param {Object} fixtures.page  The page.
	 * @param {Object} fixtures.admin The admin fixture.
	 */
	constructor( { page, admin } ) {
		this.page = page;
		this.admin = admin;
	}

	notice = ( text ) =>
		this.page.locator( '.notice, .updated, .error' ).filter( {
			hasText: text,
		} );
	// The plugin's own notices carry their id, as wcmmq_upgrade.
	idNotice = ( id ) => this.page.locator( `.notice[data-id="${ id }"]` );
	dismissNotice = async ( id ) => {
		const answered = this.page.waitForResponse(
			( response ) =>
				response.url().includes( 'admin-ajax.php' ) &&
				'POST' === response.request().method()
		);

		await this.idNotice( id ).locator( '.notice-dismiss' ).click();
		await answered;
	};
	field = ( label ) => this.page.getByLabel( label, { exact: true } );

	/**
	 * Walks the WordPress menu, as a person does from an admin screen.
	 *
	 * @since 3.0.0
	 * @param {string} menu    The line of the WordPress menu.
	 * @param {string} submenu The line under it, if the walk goes that far.
	 * @return {Promise<void>} Resolves once the last line is clicked.
	 */
	goToWordPress = async ( menu, submenu ) => {
		const nav = this.page.getByRole( 'navigation', { name: 'Main menu' } );
		// WordPress adds a count to a line with updates waiting, as Plugins 1.
		const line = ( name ) =>
			nav
				.getByRole( 'link', {
					name: new RegExp( `^${ name }(\\s+\\d.*)?$` ),
				} )
				.first();

		// Not the dashboard: leaving it cancels its widgets' admin-ajax POSTs, which the watch rightly counts.
		await this.admin.visitAdminPage( 'edit.php' );
		await line( menu ).click();

		if ( submenu ) {
			// The line under the open menu: Posts and Products both have Categories.
			await nav
				.locator( 'li.wp-has-current-submenu, li.current' )
				.getByRole( 'link', { name: submenu, exact: true } )
				.first()
				.click();
		}
	};
}

module.exports = { BasePage };
