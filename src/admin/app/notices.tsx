/**
 * External dependencies
 */
import { Page, useRequest } from '@byteever/ui';

/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { app, vars } from './app';
import { Notices as AlertNotices, type Notice } from './components';

const PATH = `/${ vars.rest.namespace }/notices`;

/**
 * The notices due for the current user, each dismissed for the site when closed.
 *
 * @since 3.0.0
 * @return {Element|null} The notices.
 */
export default function Notices() {
	const { record } = useRequest< Notice[] >( PATH );
	const [ dismissed, setDismissed ] = useState< string[] >( [] );

	const close = ( id: string ) => {
		setDismissed( [ ...dismissed, id ] );
		apiFetch( { path: `${ PATH }/${ id }`, method: 'DELETE' } ).catch(
			( error ) =>
				app.toast.error(
					error,
					__(
						'The notice could not be dismissed.',
						'wc-min-max-quantities'
					)
				)
		);
	};

	const notices = ( record ?? [] ).filter(
		( notice ) => ! dismissed.includes( String( notice.id ) )
	);

	if ( ! notices.length ) {
		return null;
	}

	return (
		<Page padding="sm">
			<AlertNotices notices={ notices } onDismiss={ close } />
		</Page>
	);
}
