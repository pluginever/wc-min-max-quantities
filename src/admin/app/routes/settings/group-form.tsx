/**
 * External dependencies
 */
import { useSettings } from '@byteever/data';
import {
	Alert,
	Button,
	Page,
	SettingsForm,
	Show,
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
import { notifySave } from './notify-save';

/**
 * Draws one settings group from its declared fields.
 *
 * @since 3.0.0
 * @param {Object} props       Component props.
 * @param {string} props.group Settings group id.
 * @return {Element} The settings page.
 */
export default function GroupForm( { group }: { group: string } ) {
	const { groups, fields, values, isLoading, error, save } = useSettings(
		app.data.store,
		group
	);
	const current = groups.find( ( item ) => item.id === group );

	const form = useSettingsForm( {
		fields,
		values,
		onSubmit: async ( data ) => {
			await notifySave( save( data ) );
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
				<Show when={ Boolean( error ) }>
					<Alert
						intent="danger"
						description={ __(
							'Reload the page to try again.',
							'wc-min-max-quantities'
						) }
					>
						{ __(
							'Your settings could not be loaded',
							'wc-min-max-quantities'
						) }
					</Alert>
				</Show>
				<SettingsForm form={ form } loading={ isLoading } />
			</Stack>
		</Page>
	);
}
