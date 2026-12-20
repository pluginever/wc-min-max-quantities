/**
 * External dependencies
 */
import { useSettings } from '@byteever/data';
import {
	Button,
	Page,
	SettingsForm,
	Stack,
	useBeforeUnload,
	useSettingsForm,
} from '@byteever/ui';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { app } from '../../app';
import Notices from './notices';

/**
 * Draws one settings group from its declared fields.
 *
 * @since 3.0.0
 * @param {Object} props       Component props.
 * @param {string} props.group Settings group id.
 * @return {Element} The settings page.
 */
export default function GroupForm( { group }: { group: string } ) {
	const { groups, fields, values, isLoading, save } = useSettings(
		app.data.store,
		group
	);
	const current = groups.find( ( item ) => item.id === group );

	const form = useSettingsForm( {
		fields,
		values,
		onSubmit: async ( data ) => {
			await app.toast.promise( save( data ), {
				loading: __( 'Saving…', 'wc-min-max-quantities' ),
				success: __( 'Settings saved.', 'wc-min-max-quantities' ),
				error: ( error ) =>
					( error as { message?: string } )?.message ??
					__(
						'Failed to save the settings.',
						'wc-min-max-quantities'
					),
			} );
		},
	} );

	useBeforeUnload( form.formState.isDirty );

	return (
		<Page
			title={ current ? String( current.title ) : '' }
			subtitle={
				current?.description ? String( current.description ) : null
			}
			maxWidth="narrow"
			actions={
				<Button
					variant="solid"
					tone="primary"
					onClick={ form.submit }
					loading={ form.formState.isSubmitting }
					disabled={ isLoading || ! form.formState.isDirty }
				>
					{ __( 'Save changes', 'wc-min-max-quantities' ) }
				</Button>
			}
		>
			<Stack vertical gap="xl" align="stretch">
				<Notices />
				<SettingsForm form={ form } loading={ isLoading } />
			</Stack>
		</Page>
	);
}
