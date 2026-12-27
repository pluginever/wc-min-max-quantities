/**
 * External dependencies
 */
import { useNavigate } from '@byteever/router';
import { Alert, Button, Link, Page, Show, Stack } from '@byteever/ui';
import { plus } from '@byteever/ui/icons';

/**
 * WordPress dependencies
 */
import { useCallback } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { vars } from '../../app';
import { getUpgradeUrl } from '../../components';
import List from './list';
import type { OnAction } from './types';

const BANNER_LINK = { color: 'var(--b8-color-promo-text)' };

export default function Rules() {
	const navigate = useNavigate();

	const handleAction = useCallback< OnAction >(
		async ( action, ids = [] ) => {
			switch ( action ) {
				case 'add':
					navigate( { to: '/rules/new' } );
					break;

				case 'edit':
					navigate( { to: `/rules/${ ids[ 0 ] }` } );
					break;
			}
		},
		[ navigate ]
	);

	return (
		<Page
			title={ __( 'Rules', 'wc-min-max-quantities' ) }
			subtitle={ __(
				'Set quantity limits for specific products, categories and customers.',
				'wc-min-max-quantities'
			) }
			actions={
				<Button
					variant="solid"
					tone="primary"
					icon={ plus }
					onClick={ () => handleAction( 'add' ) }
				>
					{ __( 'Add rule', 'wc-min-max-quantities' ) }
				</Button>
			}
		>
			<Stack vertical gap="md" align="stretch">
				<Show when={ ! vars.isPro }>
					<Alert
						intent="promo"
						description={
							<>
								{ __(
									'Set a minimum, maximum or quantity step by category, customer role, country, cart subtotal or day of the week. Open a sample rule below to see how it works.',
									'wc-min-max-quantities'
								) }{ ' ' }
								<Link
									href={ getUpgradeUrl( 'rules', 'list' ) }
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
							'Create advanced quantity rules with Pro',
							'wc-min-max-quantities'
						) }
					</Alert>
				</Show>
				<List onAction={ handleAction } />
			</Stack>
		</Page>
	);
}
