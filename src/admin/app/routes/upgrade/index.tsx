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
import { check, Icon, minus, sparkles } from '@byteever/ui/icons';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { getUpgradeUrl } from '../../components';
import { COMPARISON, PREVIEW, SITUATIONS } from './features';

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
				<Icon icon={ free ? check : minus } size={ 16 } />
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
				<Icon icon={ check } size={ 16 } />
			</Text>
		),
	},
];

export default function Upgrade() {
	return (
		<Page maxWidth="narrow">
			<Stack vertical gap="lg" align="stretch">
				<Paper variant="subtle" intent="promo" padding="xl">
					<Grid columns={ 2 } gap="xl">
						<Stack vertical gap="md" align="start">
							<Badge
								intent="promo"
								icon={ <Icon icon={ sparkles } /> }
							>
								{ __(
									'Min Max Quantities Pro',
									'wc-min-max-quantities'
								) }
							</Badge>
							<Heading size="3xl" weight="semibold">
								{ __(
									'If you can describe the limit, you can build a rule for it',
									'wc-min-max-quantities'
								) }
							</Heading>
							<Text muted>
								{ __(
									'Free puts one limit on each product and each order. Pro rules combine conditions, so a limit can depend on what is in the cart, who is buying, where they are and what day it is.',
									'wc-min-max-quantities'
								) }
							</Text>
							<Button
								variant="solid"
								tone="promo"
								size="large"
								icon={ sparkles }
								href={ getUpgradeUrl( 'upgrade', 'top' ) }
								target="_blank"
							>
								{ __(
									'Upgrade to Pro',
									'wc-min-max-quantities'
								) }
							</Button>
							<Text size="sm" muted>
								{ __(
									'10,000+ stores run Min Max Quantities',
									'wc-min-max-quantities'
								) }
							</Text>
						</Stack>
						<Paper padding="lg">
							<Stack vertical gap="md" align="start">
								<Text
									size="sm"
									weight="semibold"
									intent="promo"
								>
									{ __( 'When', 'wc-min-max-quantities' ) }
								</Text>
								<Stack vertical gap="xs" align="start">
									{ PREVIEW.when.map( ( line ) => (
										<Badge key={ line }>{ line }</Badge>
									) ) }
								</Stack>
								<Text
									size="sm"
									weight="semibold"
									intent="promo"
								>
									{ __( 'Then', 'wc-min-max-quantities' ) }
								</Text>
								<Stack gap="xs" align="center" wrap>
									{ PREVIEW.then.map( ( line ) => (
										<Badge key={ line } intent="promo">
											{ line }
										</Badge>
									) ) }
								</Stack>
							</Stack>
						</Paper>
					</Grid>
				</Paper>

				<Grid columns={ 2 } gap="md">
					{ SITUATIONS.map( ( situation ) => (
						<Card key={ situation.id }>
							<Feature>
								<Feature.Header>
									<Feature.Visual>
										<Text intent="promo">
											<Icon icon={ situation.icon } />
										</Text>
									</Feature.Visual>
								</Feature.Header>
								<Feature.Body>
									<Feature.Title>
										{ situation.title }
									</Feature.Title>
									<Feature.Description>
										{ situation.description }
									</Feature.Description>
								</Feature.Body>
							</Feature>
						</Card>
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

				<Paper variant="subtle" intent="promo" padding="xl">
					<Stack vertical gap="md" align="center">
						<Heading size="xl" weight="semibold">
							{ __(
								'Your current limits carry over when you upgrade',
								'wc-min-max-quantities'
							) }
						</Heading>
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
