/**
 * External dependencies
 */
import { Button, Card, Image, Page, Stack, Text } from '@byteever/ui';
import { check, download, Icon } from '@byteever/ui/icons';

/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { app, vars } from '../../../app';

const BENEFITS = [
	__(
		'See what each customer has spent and when they last ordered.',
		'wc-min-max-quantities'
	),
	__(
		'Open an order and see who the customer is and whether they owe you money.',
		'wc-min-max-quantities'
	),
	__(
		'Record stock, shipping, ads and rent, and see where the money goes.',
		'wc-min-max-quantities'
	),
	__(
		'Send invoices, with no monthly fee and no limit on how many.',
		'wc-min-max-quantities'
	),
];

export default function Accounting() {
	const [ installing, setInstalling ] = useState( false );
	const [ installed, setInstalled ] = useState( false );

	const install = async () => {
		setInstalling( true );

		try {
			await apiFetch( {
				path: '/wp/v2/plugins',
				method: 'POST',
				data: { slug: 'wp-ever-accounting', status: 'active' },
			} );
			setInstalled( true );
			app.toast.success(
				__( 'Ever Accounting is ready.', 'wc-min-max-quantities' )
			);
		} catch ( error ) {
			app.toast.error(
				error,
				__( 'Failed to install the plugin.', 'wc-min-max-quantities' )
			);
		} finally {
			setInstalling( false );
		}
	};

	return (
		<Page
			title={ __(
				'Your store makes sales. See what it costs you, and who your best customers are.',
				'wc-min-max-quantities'
			) }
			maxWidth="narrow"
		>
			<Card>
				<Card.Section>
					<Stack vertical gap="xl" align="stretch">
						<Stack vertical gap="sm">
							{ BENEFITS.map( ( benefit ) => (
								<Stack key={ benefit } gap="sm" align="center">
									<Icon icon={ check } size={ 16 } />
									<Text>{ benefit }</Text>
								</Stack>
							) ) }
						</Stack>
						<Stack gap="lg" align="center" wrap>
							{ installed ? (
								<Button
									variant="solid"
									tone="primary"
									href="admin.php?page=ever-accounting"
								>
									{ __(
										'Open Ever Accounting',
										'wc-min-max-quantities'
									) }
								</Button>
							) : (
								<Button
									variant="solid"
									tone="primary"
									icon={ download }
									loading={ installing }
									onClick={ install }
								>
									{ __(
										'Install Ever Accounting, free',
										'wc-min-max-quantities'
									) }
								</Button>
							) }
							<Text size="sm" muted>
								{ __(
									'Installs and activates the plugin from WordPress.org.',
									'wc-min-max-quantities'
								) }
							</Text>
						</Stack>
						<Image
							src={ `${ vars.assetsUrl }/images/ever-accounting.webp` }
							alt={ __(
								'The Ever Accounting dashboard',
								'wc-min-max-quantities'
							) }
						/>
					</Stack>
				</Card.Section>
			</Card>
		</Page>
	);
}
