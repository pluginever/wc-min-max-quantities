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
}[] = [
	{
		id: 'cases',
		icon: wine,
		title: __( 'Mixed cases', 'wc-min-max-quantities' ),
		description: __(
			'Let shoppers pick any 6 or 12 bottles from a category. The rule counts them together.',
			'wc-min-max-quantities'
		),
	},
	{
		id: 'wholesale',
		icon: users,
		title: __( 'Wholesale minimums', 'wc-min-max-quantities' ),
		description: __(
			'Wholesale customers order 50 or more from a category. Everyone else can buy one.',
			'wc-min-max-quantities'
		),
	},
	{
		id: 'fair',
		icon: globe,
		title: __( 'Limits by country', 'wc-min-max-quantities' ),
		description: __(
			'Cap a category at 2 per order for shoppers in one country and leave everyone else alone.',
			'wc-min-max-quantities'
		),
	},
	{
		id: 'messages',
		icon: calendarDays,
		title: __( 'Weekday and cart-total rules', 'wc-min-max-quantities' ),
		description: __(
			'Raise the minimum on Saturdays, or lift the cap once the cart passes 200.',
			'wc-min-max-quantities'
		),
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

export const PREVIEW = {
	when: [
		__( 'Category is Wine', 'wc-min-max-quantities' ),
		__( 'Customer is Wholesale', 'wc-min-max-quantities' ),
		__( 'Country is Germany', 'wc-min-max-quantities' ),
		__( 'Cart total is over 200', 'wc-min-max-quantities' ),
	],
	then: [
		__( 'Minimum 12', 'wc-min-max-quantities' ),
		__( 'Step 6', 'wc-min-max-quantities' ),
		__( 'Counted together', 'wc-min-max-quantities' ),
	],
};
