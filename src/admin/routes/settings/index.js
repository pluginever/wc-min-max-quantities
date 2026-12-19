/**
 * External dependencies
 */
import { useSettings } from '@byteever/data';
import {
	Button,
	Page,
	SettingsForm,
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

export default function Settings() {
	const { fields, values, isLoading, save } = useSettings(
		app.data.store,
		'general'
	);
	const form = useSettingsForm( {
		fields,
		values,
		onSubmit: ( data ) =>
			app.toast.promise( save( data ), {
				loading: __( 'Saving…', 'wc-min-max-quantities' ),
				success: __( 'Settings saved.', 'wc-min-max-quantities' ),
				error: ( error ) =>
					error?.message ??
					__(
						'Failed to save the settings.',
						'wc-min-max-quantities'
					),
			} ),
	} );

	useBeforeUnload( form.formState.isDirty );

	return (
		<Page
			title={ __( 'Settings', 'wc-min-max-quantities' ) }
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
			<SettingsForm form={ form } loading={ isLoading } />
		</Page>
	);
}
