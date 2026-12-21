/**
 * External dependencies
 */
import {
	Button,
	Field,
	Modal,
	Paper,
	Stack,
	Text,
	TextArea,
} from '@byteever/ui';
import { circleAlert, Icon, sparkles } from '@byteever/ui/icons';

/**
 * WordPress dependencies
 */
import { flushSync, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { vars } from '../../../app';
import { PLACEHOLDERS } from './fixtures';
import type { Message } from './types';

type EditProps = {
	message: Message;
	value: string;
	canSave: boolean;
	onSave: ( text: string ) => Promise< void >;
	onUpgrade: () => void;
	onClose: () => void;
};

/**
 * Get a message as a shopper reads it: no HTML tags, example values in place of its placeholders.
 *
 * @since 3.0.0
 * @param {string} text Message text.
 * @return {string} The filled message.
 */
export function fillMessage( text: string ): string {
	const { body } = new DOMParser().parseFromString( text, 'text/html' );

	return ( body.textContent ?? '' ).replace(
		/\{(\w+)\}/g,
		( tag, name ) => PLACEHOLDERS[ name ]?.example ?? tag
	);
}

/**
 * Edits the wording of one message.
 *
 * @since 3.0.0
 * @param {EditProps}                 props           Component props.
 * @param {Message}                   props.message   The message.
 * @param {string}                    props.value     The wording in use.
 * @param {boolean}                   props.canSave   Whether the installed Pro can store the wording.
 * @param {(text: string) => Promise} props.onSave    Called with the new wording.
 * @param {() => void}                props.onUpgrade Called when a free user tries to save.
 * @param {() => void}                props.onClose   Called once the dialog closes.
 * @return {Element} The dialog.
 */
export default function Edit( {
	message,
	value,
	canSave,
	onSave,
	onUpgrade,
	onClose,
}: EditProps ) {
	const [ text, setText ] = useState( value );
	const [ saving, setSaving ] = useState( false );
	const control = useRef< HTMLTextAreaElement >( null );

	const insert = ( name: string ) => {
		const start = control.current?.selectionStart ?? text.length;
		const end = control.current?.selectionEnd ?? text.length;

		const before = `${ text.slice( 0, start ) }{${ name }}`;

		flushSync( () => setText( before + text.slice( end ) ) );
		control.current?.focus();
		control.current?.setSelectionRange( before.length, before.length );
	};

	const submit = () => {
		setSaving( true );
		onSave( text ).finally( () => setSaving( false ) );
	};

	return (
		<Modal
			open
			onOpenChange={ ( next ) => ! next && onClose() }
			title={ message.title }
			okText={
				vars.isPro
					? __( 'Save', 'wc-min-max-quantities' )
					: __( 'Upgrade to save', 'wc-min-max-quantities' )
			}
			okButtonProps={
				vars.isPro
					? {
							disabled:
								! canSave || text === value || ! text.trim(),
							loading: saving,
							onClick: submit,
						}
					: { tone: 'promo', icon: sparkles, onClick: onUpgrade }
			}
			footer={ ( _footer, { OkBtn } ) => (
				<>
					<Button
						variant="plain"
						disabled={ text === message.text }
						onClick={ () => setText( message.text ) }
						style={ { marginInlineEnd: 'auto' } }
					>
						{ __( 'Restore default', 'wc-min-max-quantities' ) }
					</Button>
					<OkBtn />
				</>
			) }
		>
			<Stack vertical gap="lg" align="stretch">
				<Stack vertical gap="sm" align="stretch">
					<Field
						label={ __( 'Message', 'wc-min-max-quantities' ) }
						render={ <TextArea ref={ control } rows={ 3 } /> }
						controlProps={ { value: text, onChange: setText } }
					/>
					<Stack gap="xs" align="center" wrap>
						<Text size="sm" muted>
							{ __( 'Insert', 'wc-min-max-quantities' ) }
						</Text>
						{ message.placeholders.map( ( name ) => (
							<Button
								key={ name }
								size="small"
								onClick={ () => insert( name ) }
							>
								{ PLACEHOLDERS[ name ]?.label }
							</Button>
						) ) }
					</Stack>
				</Stack>
				<Stack vertical gap="sm" align="stretch">
					<Text weight="medium">
						{ __( 'What shoppers see', 'wc-min-max-quantities' ) }
					</Text>
					<Paper variant="subtle" intent="danger" padding="md">
						<Stack gap="sm" align="start">
							<Text intent="danger">
								<Icon icon={ circleAlert } size={ 16 } />
							</Text>
							<Text>{ fillMessage( text ) }</Text>
						</Stack>
					</Paper>
				</Stack>
			</Stack>
		</Modal>
	);
}
