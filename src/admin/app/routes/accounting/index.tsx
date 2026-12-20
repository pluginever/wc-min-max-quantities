/**
 * External dependencies
 */
import { Button, Feature, Grid, Image, Page, Paper, Stack } from '@byteever/ui';
import {
	contactRound,
	download,
	fileText,
	Icon,
	receipt,
	shoppingBag,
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
		id: 'customers',
		icon: contactRound,
		title: __( 'Find your best customers', 'wc-min-max-quantities' ),
		description: __(
			'See what each customer has spent with you and when they last ordered. Look after the ones who keep you in business.',
			'wc-min-max-quantities'
		),
	},
	{
		id: 'orders',
		icon: shoppingBag,
		title: __( 'Know who you are packing for', 'wc-min-max-quantities' ),
		description: __(
			'Open an order and see who they are, what they have spent and whether they owe you money.',
			'wc-min-max-quantities'
		),
	},
	{
		id: 'expenses',
		icon: receipt,
		title: __( 'See where the money goes', 'wc-min-max-quantities' ),
		description: __(
			'Stock, shipping, ads, rent. Record what the store costs you and watch it add up by category.',
			'wc-min-max-quantities'
		),
	},
	{
		id: 'invoices',
		icon: fileText,
		title: __( 'Get paid for the big orders', 'wc-min-max-quantities' ),
		description: __(
			'Send a proper invoice to the buyer who wants to pay by bank transfer, as many as you like.',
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
		<Page maxWidth="narrow">
			<Stack
				vertical
				gap="lg"
				align="stretch"
				className="wcmmq-accounting"
			>
				<Hero
					eyebrow={ __(
						'Ever Accounting, our free plugin',
						'wc-min-max-quantities'
					) }
					title={ __(
						'You know what you sold. Now see who keeps you in business.',
						'wc-min-max-quantities'
					) }
					description={ __(
						'Ever Accounting sits next to WooCommerce and shows what every customer is worth, what the store costs you and who still owes you money.',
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
									'Install it free',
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
