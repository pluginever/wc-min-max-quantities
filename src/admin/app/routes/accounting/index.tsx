/**
 * External dependencies
 */
import { Button, Feature, Grid, Image, Page, Paper, Stack } from '@byteever/ui';
import {
	chartColumn,
	contactRound,
	download,
	fileText,
	Icon,
	receipt,
} from '@byteever/ui/icons';

/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { app, vars } from '../../app';
import { Hero, OrderScene } from '../../components';

const BENEFITS = [
	{
		id: 'invoices',
		icon: fileText,
		title: __( 'Send professional invoices', 'wc-min-max-quantities' ),
		description: __(
			'Create, print and share invoices with taxes and discounts, in your customer’s currency.',
			'wc-min-max-quantities'
		),
	},
	{
		id: 'expenses',
		icon: receipt,
		title: __( 'Track your expenses', 'wc-min-max-quantities' ),
		description: __(
			'Record stock, shipping and advertising costs, and see how much you spend in each category.',
			'wc-min-max-quantities'
		),
	},
	{
		id: 'customers',
		icon: contactRound,
		title: __( 'Manage your customers', 'wc-min-max-quantities' ),
		description: __(
			'Keep contact details, invoices and payments together for each customer.',
			'wc-min-max-quantities'
		),
	},
	{
		id: 'reports',
		icon: chartColumn,
		title: __( 'See your profit', 'wc-min-max-quantities' ),
		description: __(
			'Follow your sales, expenses and profit with clear reports.',
			'wc-min-max-quantities'
		),
	},
];

const BENEFIT_COLUMNS = 'repeat( auto-fit, minmax( min( 100%, 300px ), 1fr ) )';

const SCREENSHOT = { overflow: 'hidden' };

// Kept outside the screen: canInstallAccounting stays as the page loaded it.
let wasInstalled = false;

export default function Accounting() {
	const [ installing, setInstalling ] = useState( false );
	const [ installed, setInstalled ] = useState( wasInstalled );

	const install = async () => {
		setInstalling( true );

		try {
			await apiFetch( {
				path: '/wp/v2/plugins',
				method: 'POST',
				data: { slug: 'wp-ever-accounting', status: 'active' },
			} );
			wasInstalled = true;
			setInstalled( true );
			app.toast.success(
				__(
					'Ever Accounting is installed and active.',
					'wc-min-max-quantities'
				)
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
		<Page maxWidth="narrow">
			<Stack
				vertical
				gap="lg"
				align="stretch"
				className="wcmmq-accounting"
			>
				<Hero
					eyebrow={ __( 'Ever Accounting', 'wc-min-max-quantities' ) }
					title={ __(
						'Free accounting and invoicing for your business',
						'wc-min-max-quantities'
					) }
					description={ __(
						'Track income and expenses, send invoices and see your profit, all from your WordPress dashboard. You don’t need any accounting knowledge to get started.',
						'wc-min-max-quantities'
					) }
					action={
						installed ? (
							<Button
								variant="solid"
								tone="promo"
								size="large"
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
								tone="promo"
								size="large"
								icon={ download }
								loading={ installing }
								onClick={ install }
							>
								{ __(
									'Install for free',
									'wc-min-max-quantities'
								) }
							</Button>
						)
					}
					note={ __( 'From WordPress.org', 'wc-min-max-quantities' ) }
				>
					<OrderScene />
				</Hero>

				<Grid columns={ BENEFIT_COLUMNS } gap="lg">
					{ BENEFITS.map( ( benefit ) => (
						<Feature
							key={ benefit.id }
							variant="outline"
							padding="xl"
						>
							<Feature.Header>
								<Feature.Visual>
									<span className="wcmmq-icon-tile">
										<Icon icon={ benefit.icon } />
									</span>
								</Feature.Visual>
							</Feature.Header>
							<Feature.Body>
								<Feature.Title>{ benefit.title }</Feature.Title>
								<Feature.Description>
									{ benefit.description }
								</Feature.Description>
							</Feature.Body>
						</Feature>
					) ) }
				</Grid>

				<Paper style={ SCREENSHOT }>
					<Image
						src={ `${ vars.assetsUrl }/images/ever-accounting.webp` }
						alt={ __(
							'The Ever Accounting dashboard',
							'wc-min-max-quantities'
						) }
					/>
				</Paper>
			</Stack>
		</Page>
	);
}
