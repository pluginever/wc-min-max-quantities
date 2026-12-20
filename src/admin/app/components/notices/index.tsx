/**
 * External dependencies
 */
import { Alert, Html, Stack } from '@byteever/ui';

export type Notice = {
	id?: string;
	type: 'info' | 'success' | 'warning' | 'error' | 'promo' | string;
	title?: string;
	message: string;
	actions: { label: string; href: string; target?: string }[];
	dismissible?: boolean;
};

const INTENTS: Record<
	string,
	'info' | 'success' | 'warning' | 'danger' | 'promo'
> = {
	info: 'info',
	success: 'success',
	warning: 'warning',
	error: 'danger',
	promo: 'promo',
};

/**
 * Notices as alerts. Closable only when `onDismiss` is given and the notice is dismissible.
 *
 * @since 3.0.0
 * @param {Object}               props           Component props.
 * @param {Notice[]}             props.notices   The notices.
 * @param {(id: string) => void} props.onDismiss Called with the id of a closed notice.
 * @return {Element|null} The notices.
 */
export function Notices( {
	notices,
	onDismiss,
}: {
	notices: Notice[];
	onDismiss?: ( id: string ) => void;
} ) {
	if ( ! notices.length ) {
		return null;
	}

	return (
		<Stack vertical gap="sm" align="stretch">
			{ notices.map( ( notice, index ) => (
				<Alert
					key={ notice.id ?? index }
					intent={ INTENTS[ notice.type ] ?? 'info' }
					title={ notice.title }
					actions={ notice.actions }
					closable={
						!! onDismiss && !! notice.dismissible && !! notice.id
					}
					onClose={ () => onDismiss?.( notice.id as string ) }
				>
					<Html html={ notice.message } />
				</Alert>
			) ) }
		</Stack>
	);
}
