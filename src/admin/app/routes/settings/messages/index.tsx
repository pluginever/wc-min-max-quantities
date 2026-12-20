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
	Text,
	useBeforeUnload,
	useSettingsForm,
} from '@byteever/ui';
import { check, Icon, sparkles } from '@byteever/ui/icons';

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
		'Rewrite every product, cart and category message',
		'wc-min-max-quantities'
	),
	__( 'Product names and limits filled in for you', 'wc-min-max-quantities' ),
	__(
		'Limits shown on the product page, before anyone hits one',
		'wc-min-max-quantities'
	),
	__( 'Rules that combine any conditions you need', 'wc-min-max-quantities' ),
];

export default function Messages() {
	const [ editing, setEditing ] = useState< Message | null >( null );
	const [ offer, setOffer ] = useState( false );
	const { values, isLoading, save } = useSettings(
		app.data.store,
		'messages'
	);
	const form = useSettingsForm( {
		fields: FIELDS,
		values,
		resetOptions: { keepDirtyValues: true },
		onSubmit: async ( data ) => {
			await notifySave( save( data ) );
		},
	} );

	useBeforeUnload( vars.isPro && form.formState.isDirty );

	const getText = ( message: Message ) =>
		String( values[ message.id ] ?? message.text );

	return (
		<Page
			title={ __( 'Messages', 'wc-min-max-quantities' ) }
			subtitle={ __(
				'What shoppers read when an order is outside your limits.',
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
						disabled={ isLoading || ! form.formState.isDirty }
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
									'A shopper who hits a limit is one clear sentence away from fixing the order. Open any message, put it in your own words and see how it reads. Your wording goes live with Pro.',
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
							'Turn “you can’t” into “here’s how”',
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
						'Say it the way you would in your shop',
						'wc-min-max-quantities'
					) }
					description={ __(
						'Pro puts your own words on every limit, so shoppers know what to change and finish the order.',
						'wc-min-max-quantities'
					) }
					medium="messages"
					content="save"
					visual={ <MessageScene wide /> }
					onClose={ () => setOffer( false ) }
				>
					<Stack vertical gap="sm" align="start">
						{ BENEFITS.map( ( benefit ) => (
							<Stack key={ benefit } gap="sm" align="start">
								<Text intent="promo">
									<Icon icon={ check } size={ 16 } />
								</Text>
								<Text>{ benefit }</Text>
							</Stack>
						) ) }
					</Stack>
				</Upgrade>
			) }
		</Page>
	);
}
