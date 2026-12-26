/**
 * External dependencies
 */
import {
	Badge,
	Button,
	Card,
	DataTable,
	Feature,
	Grid,
	Heading,
	Page,
	Paper,
	Stack,
	Text,
	type DataTableColumn,
} from '@byteever/ui';
import { arrowRight, check, Icon, minus, sparkles } from '@byteever/ui/icons';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { getUpgradeUrl, Hero, RuleScene } from '../../components';
import { COMPARISON, SITUATIONS } from './features';

type Row = ( typeof COMPARISON )[ number ];

const COLUMNS: DataTableColumn< Row >[] = [
	{
		key: 'feature',
		title: __( 'Feature', 'wc-min-max-quantities' ),
		minWidth: 320,
	},
	{
		key: 'free',
		title: __( 'Free', 'wc-min-max-quantities' ),
		align: 'center',
		width: 96,
		render: ( free: boolean ) => (
			<Text muted={ ! free }>
				<Icon
					icon={ free ? check : minus }
					size={ 16 }
					role="img"
					aria-label={
						free
							? __( 'Included', 'wc-min-max-quantities' )
							: __( 'Not included', 'wc-min-max-quantities' )
					}
				/>
			</Text>
		),
	},
	{
		key: 'pro',
		title: __( 'Pro', 'wc-min-max-quantities' ),
		align: 'center',
		width: 96,
		render: () => (
			<Text intent="promo">
				<Icon
					icon={ check }
					size={ 16 }
					role="img"
					aria-label={ __( 'Included', 'wc-min-max-quantities' ) }
				/>
			</Text>
		),
	},
];

const SITUATION_COLUMNS =
	'repeat( auto-fit, minmax( min( 100%, 300px ), 1fr ) )';

export default function Upgrade() {
	return (
		<Page maxWidth="narrow">
			<Stack vertical gap="lg" align="stretch">
				<Hero
					eyebrow={ __(
						'Min Max Quantities Pro',
						'wc-min-max-quantities'
					) }
					title={ __(
						'Set the right quantity limits for every customer',
						'wc-min-max-quantities'
					) }
					description={ __(
						'Create rules by product, category, customer role, country, cart subtotal or day of the week. Add limits for variations and categories, and write your own error messages.',
						'wc-min-max-quantities'
					) }
					action={
						<Button
							variant="solid"
							tone="promo"
							size="large"
							icon={ sparkles }
							href={ getUpgradeUrl( 'upgrade', 'top' ) }
							target="_blank"
						>
							{ __( 'Upgrade to Pro', 'wc-min-max-quantities' ) }
						</Button>
					}
					note={ __(
						'Trusted by 10,000+ stores',
						'wc-min-max-quantities'
					) }
				>
					<RuleScene />
				</Hero>

				<Grid columns={ SITUATION_COLUMNS } gap="lg">
					{ SITUATIONS.map( ( situation ) => (
						<Feature
							key={ situation.id }
							variant="outline"
							padding="xl"
						>
							<Feature.Header>
								<Feature.Visual>
									<span className="wcmmq-icon-tile">
										<Icon icon={ situation.icon } />
									</span>
								</Feature.Visual>
							</Feature.Header>
							<Feature.Body>
								<Feature.Title>
									{ situation.title }
								</Feature.Title>
								<Feature.Description>
									{ situation.description }
								</Feature.Description>
								<Feature.Footer>
									<Stack gap="xs" align="center" wrap>
										{ situation.when.map( ( line ) => (
											<Badge key={ line }>{ line }</Badge>
										) ) }
										<Icon icon={ arrowRight } size={ 16 } />
										{ situation.then.map( ( line ) => (
											<Badge key={ line } intent="promo">
												{ line }
											</Badge>
										) ) }
									</Stack>
								</Feature.Footer>
							</Feature.Body>
						</Feature>
					) ) }
				</Grid>

				<Card title={ __( 'Free vs Pro', 'wc-min-max-quantities' ) }>
					<Card.Section flush>
						<DataTable
							columns={ COLUMNS }
							items={ COMPARISON }
							pagination={ false }
						/>
					</Card.Section>
				</Card>

				<Paper padding="xl">
					<Stack gap="lg" justify="between" align="center" wrap>
						<Stack vertical gap="xs" align="start">
							<Heading size="2xl" weight="semibold">
								{ __(
									'Get more control with Min Max Quantities Pro',
									'wc-min-max-quantities'
								) }
							</Heading>
							<Text muted>
								{ __(
									'Upgrade any time. Your existing limits and settings stay in place.',
									'wc-min-max-quantities'
								) }
							</Text>
						</Stack>
						<Button
							variant="solid"
							tone="promo"
							size="large"
							icon={ sparkles }
							href={ getUpgradeUrl( 'upgrade', 'bottom' ) }
							target="_blank"
						>
							{ __( 'Upgrade to Pro', 'wc-min-max-quantities' ) }
						</Button>
					</Stack>
				</Paper>
			</Stack>
		</Page>
	);
}
