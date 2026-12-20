/**
 * External dependencies
 */
import {
	calendarDays,
	globe,
	users,
	wine,
	type IconNode,
} from '@byteever/ui/icons';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

export const SITUATIONS: {
	id: string;
	icon: IconNode;
	title: string;
	description: string;
	when: string[];
	then: string[];
}[] = [
	{
		id: 'cases',
		icon: wine,
		title: __( 'Fill the case', 'wc-min-max-quantities' ),
		description: __(
			'Shoppers mix any bottles they like, as long as the case ships full.',
			'wc-min-max-quantities'
		),
		when: [ __( 'Category is Wine', 'wc-min-max-quantities' ) ],
		then: [
			__( 'Sell in sixes', 'wc-min-max-quantities' ),
			__( 'Counted together', 'wc-min-max-quantities' ),
		],
	},
	{
		id: 'wholesale',
		icon: users,
		title: __( 'Keep wholesale wholesale', 'wc-min-max-quantities' ),
		description: __(
			'Trade buyers order in bulk. Everyone else can still buy one.',
			'wc-min-max-quantities'
		),
		when: [
			__( 'Role is Wholesale', 'wc-min-max-quantities' ),
			__( 'Category is T-shirts', 'wc-min-max-quantities' ),
		],
		then: [ __( 'Minimum 50', 'wc-min-max-quantities' ) ],
	},
	{
		id: 'release',
		icon: globe,
		title: __( 'Make a limited release last', 'wc-min-max-quantities' ),
		description: __(
			'Cap the drop in one country and leave the rest alone.',
			'wc-min-max-quantities'
		),
		when: [
			__( 'Category is Sneakers', 'wc-min-max-quantities' ),
			__( 'Country is Germany', 'wc-min-max-quantities' ),
		],
		then: [ __( 'Maximum 2', 'wc-min-max-quantities' ) ],
	},
	{
		id: 'weekend',
		icon: calendarDays,
		title: __( 'Make Saturday delivery pay', 'wc-min-max-quantities' ),
		description: __(
			'Small weekend orders cost you money. Ask for a fuller basket.',
			'wc-min-max-quantities'
		),
		when: [
			__( 'Day is Saturday', 'wc-min-max-quantities' ),
			__( 'Cart is under 200', 'wc-min-max-quantities' ),
		],
		then: [
			__( 'Minimum 6', 'wc-min-max-quantities' ),
			__( 'Counted together', 'wc-min-max-quantities' ),
		],
	},
];

export const COMPARISON: {
	id: string;
	feature: string;
	free: boolean;
}[] = [
	{
		id: 'defaults',
		feature: __(
			'Store-wide minimum, maximum and step',
			'wc-min-max-quantities'
		),
		free: true,
	},
	{
		id: 'product',
		feature: __( 'Per-product limits', 'wc-min-max-quantities' ),
		free: true,
	},
	{
		id: 'order',
		feature: __(
			'Order quantity and order total limits',
			'wc-min-max-quantities'
		),
		free: true,
	},
	{
		id: 'rules',
		feature: __(
			'Rules that combine any number of conditions',
			'wc-min-max-quantities'
		),
		free: false,
	},
	{
		id: 'together',
		feature: __(
			'Mixed-case rules that count products together',
			'wc-min-max-quantities'
		),
		free: false,
	},
	{
		id: 'variation',
		feature: __( 'Per-variation limits', 'wc-min-max-quantities' ),
		free: false,
	},
	{
		id: 'amount',
		feature: __(
			'Minimum and maximum spend per product',
			'wc-min-max-quantities'
		),
		free: false,
	},
	{
		id: 'category',
		feature: __( 'Category limits', 'wc-min-max-quantities' ),
		free: false,
	},
	{
		id: 'messages',
		feature: __( 'Custom messages', 'wc-min-max-quantities' ),
		free: false,
	},
	{
		id: 'vendors',
		feature: __(
			'Vendor limits for marketplace stores',
			'wc-min-max-quantities'
		),
		free: false,
	},
];
