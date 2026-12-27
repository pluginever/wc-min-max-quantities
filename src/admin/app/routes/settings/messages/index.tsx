/**
 * External dependencies
 */
import { useSettings } from '@byteever/data';
import {
	Alert,
	Button,
	Card,
	Link,
	List,
	Page,
	SettingsForm,
	Show,
	Stack,
	useBeforeUnload,
	useSettingsForm,
} from '@byteever/ui';
import { sparkles } from '@byteever/ui/icons';

/**
 * WordPress dependencies
 */
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { app, vars } from '../../../app';
import { getUpgradeUrl, MessageScene, Upgrade } from '../../../components';
import { notifySave } from '../notify-save';
import Edit, { fillMessage } from './edit';
import { FIELDS, GROUPS } from './fixtures';
import type { Message } from './types';

const BANNER_LINK = { color: 'var(--b8-color-promo-text)' };

const BENEFITS = [
	__(
		'Customize all product, cart and category messages',
		'wc-min-max-quantities'
	),
	__(
		'Add the product name and limit to any message',
		'wc-min-max-quantities'
	),
	__( 'Show quantity limits on the product page', 'wc-min-max-quantities' ),
	__(
		'Create rules by category, customer role and country',
		'wc-min-max-quantities'
	),
];

export default function Messages() {
	const [ editing, setEditing ] = useState< Message | null >( null );
	const [ offer, setOffer ] = useState( false );
	const { fields, values, isLoading, error, save } = useSettings(
		app.data.store,
		'messages'
	);
	const form = useSettingsForm( {
		fields: FIELDS,
		values,
		resetOptions: { keepDirtyValues: true },
		onSubmit: async ( data ) => {
			await notifySave( save( data ) );
			form.reset( data, { keepDirtyValues: false } );
		},
	} );
	const canSave = ! isLoading && Object.keys( fields ).length > 0;

	useBeforeUnload( canSave && form.formState.isDirty );

	const getText = ( message: Message ) =>
		String( values[ message.id ] ?? message.text );

	return (
		<Page
			title={ __( 'Messages', 'wc-min-max-quantities' ) }
			subtitle={ __(
				'Customize the messages customers see when they reach a limit.',
				'wc-min-max-quantities'
			) }
			maxWidth="narrow"
			actions={
				vars.isPro ? (
					<Button
						variant="solid"
						tone="primary"
						onClick={ form.submit }
						loading={ form.formState.isSubmitting }
						disabled={ ! canSave || ! form.formState.isDirty }
					>
						{ __( 'Save changes', 'wc-min-max-quantities' ) }
					</Button>
				) : (
					<Button
						variant="solid"
						tone="promo"
						icon={ sparkles }
						onClick={ () => setOffer( true ) }
					>
						{ __( 'Upgrade to save', 'wc-min-max-quantities' ) }
					</Button>
				)
			}
		>
			<Stack vertical gap="lg" align="stretch">
				<Show when={ ! vars.isPro }>
					<Alert
						intent="promo"
						description={
							<>
								{ __(
									'Tell customers exactly what to change so they can complete their order. Edit any message below to preview it.',
									'wc-min-max-quantities'
								) }{ ' ' }
								<Link
									href={ getUpgradeUrl( 'messages', 'list' ) }
									target="_blank"
									style={ BANNER_LINK }
								>
									{ __(
										'Upgrade to Pro',
										'wc-min-max-quantities'
									) }
								</Link>
							</>
						}
					>
						{ __(
							'Write your own error messages with Pro',
							'wc-min-max-quantities'
						) }
					</Alert>
				</Show>
				<Show when={ vars.isPro && Boolean( error ) }>
					<Alert
						intent="danger"
						description={ __(
							'The default messages are shown below. Reload the page to try again.',
							'wc-min-max-quantities'
						) }
					>
						{ __(
							'Your messages could not be loaded',
							'wc-min-max-quantities'
						) }
					</Alert>
				</Show>
				<Show
					when={ vars.isPro && ! isLoading && ! error && ! canSave }
				>
					<Alert
						intent="warning"
						description={
							<>
								{ __(
									'Your current messages will keep working until you update.',
									'wc-min-max-quantities'
								) }{ ' ' }
								<Link href="plugins.php">
									{ __(
										'Update Pro',
										'wc-min-max-quantities'
									) }
								</Link>
							</>
						}
					>
						{ __(
							'Update Min Max Quantities Pro to edit messages',
							'wc-min-max-quantities'
						) }
					</Alert>
				</Show>
				{ GROUPS.map( ( group ) => (
					<Card key={ group.id } title={ group.title }>
						<Card.Section flush>
							<List>
								{ group.messages.map( ( message ) => (
									<List.Item
										key={ message.id }
										actions={ [
											<Button
												key="edit"
												size="small"
												disabled={ isLoading }
												aria-label={ sprintf(
													/* translators: 1: message name, 2: group of limits. */
													__(
														'Edit %1$s, %2$s',
														'wc-min-max-quantities'
													),
													message.title,
													group.title
												) }
												onClick={ () =>
													setEditing( message )
												}
											>
												{ __(
													'Edit',
													'wc-min-max-quantities'
												) }
											</Button>,
										] }
									>
										<List.Meta
											title={ message.title }
											description={ fillMessage(
												getText( message )
											) }
										/>
									</List.Item>
								) ) }
							</List>
						</Card.Section>
					</Card>
				) ) }
				<SettingsForm form={ form } loading={ isLoading } />
			</Stack>
			{ editing && (
				<Edit
					message={ editing }
					value={ getText( editing ) }
					canSave={ canSave }
					onSave={ ( text ) =>
						notifySave( save( { [ editing.id ]: text } ) ).then(
							() => setEditing( null ),
							() => {}
						)
					}
					onUpgrade={ () => {
						setEditing( null );
						setOffer( true );
					} }
					onClose={ () => setEditing( null ) }
				/>
			) }
			{ offer && (
				<Upgrade
					title={ __(
						'Upgrade to Pro to save your messages',
						'wc-min-max-quantities'
					) }
					description={ __(
						'Replace the default messages with clear instructions that match your store.',
						'wc-min-max-quantities'
					) }
					medium="messages"
					content="save"
					benefits={ BENEFITS }
					visual={ <MessageScene wide /> }
					onClose={ () => setOffer( false ) }
				/>
			) }
		</Page>
	);
}
