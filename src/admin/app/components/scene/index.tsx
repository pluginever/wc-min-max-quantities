/**
 * External dependencies
 */
import {
	Avatar,
	Badge,
	Paper,
	Progress,
	Separator,
	Stack,
	Status,
	Text,
} from '@byteever/ui';
import { circleAlert, Icon, wine } from '@byteever/ui/icons';
import type { ReactNode } from 'react';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import './style.scss';

const CART = [
	{ name: __( 'Merlot', 'wc-min-max-quantities' ), quantity: 3 },
	{ name: __( 'Riesling', 'wc-min-max-quantities' ), quantity: 2 },
];

type SceneProps = {
	wide?: boolean;
};

type CardsProps = SceneProps & {
	label: string;
	setup: ReactNode;
	result: ReactNode;
};

/**
 * Two overlapping cards that tell one story: what the store owner sets up, and what it does.
 *
 * @since 3.0.0
 * @param {CardsProps} props        Component props.
 * @param {boolean}    props.wide   Lay the cards side by side, as the band across a dialog.
 * @param {string}     props.label  The story in words, for a screen reader.
 * @param {ReactNode}  props.setup  First card.
 * @param {ReactNode}  props.result Second card.
 * @return {Element} The picture.
 */
function Cards( { wide = false, label, setup, result }: CardsProps ) {
	return (
		<div
			className={ wide ? 'wcmmq-scene wcmmq-scene--wide' : 'wcmmq-scene' }
			role="img"
			aria-label={ label }
		>
			<Paper padding="lg" className="wcmmq-scene__setup">
				{ setup }
			</Paper>
			<Paper padding="lg" className="wcmmq-scene__result">
				{ result }
			</Paper>
		</div>
	);
}

/**
 * A rule, and the cart it is holding to a full case.
 *
 * @since 3.0.0
 * @param {SceneProps} props      Component props.
 * @param {boolean}    props.wide Lay the cards side by side, as the band across a dialog.
 * @return {Element} The picture.
 */
export function RuleScene( { wide }: SceneProps ) {
	return (
		<Cards
			wide={ wide }
			label={ __(
				'A rule that sells wine in mixed cases of six, and a cart that needs one more bottle.',
				'wc-min-max-quantities'
			) }
			setup={
				<Stack vertical gap="md" align="stretch">
					<Stack justify="between" align="center">
						<Text weight="semibold">
							{ __(
								'Mixed case of six',
								'wc-min-max-quantities'
							) }
						</Text>
						<Status intent="success">
							{ __( 'Active', 'wc-min-max-quantities' ) }
						</Status>
					</Stack>
					<Stack gap="xs" wrap>
						<Text size="sm" muted>
							{ __( 'When', 'wc-min-max-quantities' ) }
						</Text>
						<Badge>
							{ __(
								'Category is Wine',
								'wc-min-max-quantities'
							) }
						</Badge>
					</Stack>
					<Stack gap="xs" wrap>
						<Text size="sm" muted>
							{ __( 'Then', 'wc-min-max-quantities' ) }
						</Text>
						<Badge intent="promo">
							{ __( 'Sell in sixes', 'wc-min-max-quantities' ) }
						</Badge>
						<Badge intent="promo">
							{ __(
								'Counted together',
								'wc-min-max-quantities'
							) }
						</Badge>
					</Stack>
				</Stack>
			}
			result={
				<Stack vertical gap="md" align="stretch">
					{ CART.map( ( item ) => (
						<Stack key={ item.name } gap="sm" align="center">
							<span className="wcmmq-scene__product">
								<Icon icon={ wine } size={ 16 } />
							</span>
							<Text weight="medium">{ item.name }</Text>
							<Text muted className="wcmmq-scene__quantity">
								{ `× ${ item.quantity }` }
							</Text>
						</Stack>
					) ) }
					<Separator />
					<Stack justify="between" align="center">
						<Text size="sm" weight="semibold">
							{ __(
								'Add 1 more bottle',
								'wc-min-max-quantities'
							) }
						</Text>
						<Text size="sm" muted>
							{ __( '5 of 6', 'wc-min-max-quantities' ) }
						</Text>
					</Stack>
					<Progress
						percent={ ( 5 / 6 ) * 100 }
						hasValue={ false }
						className="wcmmq-scene__progress"
					/>
				</Stack>
			}
		/>
	);
}

/**
 * A message being written, and the shopper reading it.
 *
 * @since 3.0.0
 * @param {SceneProps} props      Component props.
 * @param {boolean}    props.wide Lay the cards side by side, as the band across a dialog.
 * @return {Element} The picture.
 */
export function MessageScene( { wide }: SceneProps ) {
	return (
		<Cards
			wide={ wide }
			label={ __(
				'A message written by the store owner, and the same message shown to a shopper.',
				'wc-min-max-quantities'
			) }
			setup={
				<Stack vertical gap="md" align="start">
					<Text weight="semibold">
						{ __( 'Your message', 'wc-min-max-quantities' ) }
					</Text>
					<Text>
						<Badge intent="promo">
							{ __( 'Product name', 'wc-min-max-quantities' ) }
						</Badge>{ ' ' }
						{ __( 'ships in cases of', 'wc-min-max-quantities' ) }{ ' ' }
						<Badge intent="promo">
							{ __( 'Minimum', 'wc-min-max-quantities' ) }
						</Badge>
					</Text>
				</Stack>
			}
			result={
				<Stack vertical gap="md" align="stretch">
					<Stack gap="sm" align="center">
						<span className="wcmmq-scene__product">
							<Icon icon={ wine } size={ 16 } />
						</span>
						<Text weight="medium">
							{ __( 'Merlot', 'wc-min-max-quantities' ) }
						</Text>
						<Text muted className="wcmmq-scene__quantity">
							× 4
						</Text>
					</Stack>
					<Separator />
					<Stack gap="sm" align="start">
						<Text intent="danger">
							<Icon icon={ circleAlert } size={ 16 } />
						</Text>
						<Text weight="medium">
							{ __(
								'Merlot ships in cases of 6',
								'wc-min-max-quantities'
							) }
						</Text>
					</Stack>
				</Stack>
			}
		/>
	);
}

const FACTS = [
	{ label: __( 'Sales', 'wc-min-max-quantities' ), value: '4,284.50' },
	{ label: __( 'Invoices', 'wc-min-max-quantities' ), value: '31' },
	{ label: __( 'Receivable', 'wc-min-max-quantities' ), value: '120.00' },
];

/**
 * A store order, and what Ever Accounting knows about the customer behind it.
 *
 * @since 3.0.0
 * @return {Element} The picture.
 */
export function OrderScene() {
	return (
		<Cards
			label={ __(
				'A store order, and the customer behind it: what they have spent, how often they order and what they owe.',
				'wc-min-max-quantities'
			) }
			setup={
				<Stack vertical gap="md" align="stretch">
					<Stack justify="between" align="center">
						<Text weight="semibold">
							{ __( 'Order #1042', 'wc-min-max-quantities' ) }
						</Text>
						<Status intent="info">
							{ __( 'Processing', 'wc-min-max-quantities' ) }
						</Status>
					</Stack>
					<Stack justify="between" align="center">
						<Text muted>
							{ __(
								'Case of six, mixed',
								'wc-min-max-quantities'
							) }
						</Text>
						<Text weight="medium">84.50</Text>
					</Stack>
				</Stack>
			}
			result={
				<Stack vertical gap="md" align="stretch">
					<Stack gap="sm" align="center">
						<Avatar size="small">GG</Avatar>
						<Text weight="semibold">Grace Garcia</Text>
					</Stack>
					<Separator />
					{ FACTS.map( ( fact ) => (
						<Stack
							key={ fact.label }
							justify="between"
							align="center"
						>
							<Text muted>{ fact.label }</Text>
							<Text weight="medium">{ fact.value }</Text>
						</Stack>
					) ) }
				</Stack>
			}
		/>
	);
}
