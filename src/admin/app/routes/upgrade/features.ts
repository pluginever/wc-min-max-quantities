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
		title: __( 'Sell products by the case', 'wc-min-max-quantities' ),
		description: __(
			'Let customers mix different wines in one case and sell only full cases of 6.',
			'wc-min-max-quantities'
		),
		when: [ __( 'Category is Wine', 'wc-min-max-quantities' ) ],
		then: [
			__( 'Quantity step 6', 'wc-min-max-quantities' ),
			__( 'Count together', 'wc-min-max-quantities' ),
		],
	},
	{
		id: 'wholesale',
		icon: users,
		title: __( 'Set wholesale minimums', 'wc-min-max-quantities' ),
		description: __(
			'Require 50 T-shirts per order from wholesale customers and keep selling single items to everyone else.',
			'wc-min-max-quantities'
		),
		when: [
			__( 'Role is Wholesale', 'wc-min-max-quantities' ),
			__( 'Category is T-shirts', 'wc-min-max-quantities' ),
		],
		then: [
			__( 'Minimum 50', 'wc-min-max-quantities' ),
			__( 'Count together', 'wc-min-max-quantities' ),
		],
	},
	{
		id: 'release',
		icon: globe,
		title: __( 'Limit high-demand products', 'wc-min-max-quantities' ),
		description: __(
			'Allow 2 pairs of sneakers per order in Germany, so your stock reaches more customers.',
			'wc-min-max-quantities'
		),
		when: [
			__( 'Category is Sneakers', 'wc-min-max-quantities' ),
			__( 'Country is Germany', 'wc-min-max-quantities' ),
		],
		then: [
			__( 'Maximum 2', 'wc-min-max-quantities' ),
			__( 'Count together', 'wc-min-max-quantities' ),
		],
	},
	{
		id: 'weekend',
		icon: calendarDays,
		title: __( 'Increase small weekend orders', 'wc-min-max-quantities' ),
		description: __(
			'Ask for at least 6 items on Saturdays when the cart subtotal is under 200.',
			'wc-min-max-quantities'
		),
		when: [
			__( 'Day is Saturday', 'wc-min-max-quantities' ),
			__( 'Cart subtotal under 200', 'wc-min-max-quantities' ),
		],
		then: [
			__( 'Minimum 6', 'wc-min-max-quantities' ),
			__( 'Count together', 'wc-min-max-quantities' ),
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
			'Minimum, maximum and quantity step for all products',
			'wc-min-max-quantities'
		),
		free: true,
	},
	{
		id: 'product',
		feature: __(
			'Limits for individual products',
			'wc-min-max-quantities'
		),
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
			'Rules based on category, customer role, country and more',
			'wc-min-max-quantities'
		),
		free: false,
	},
	{
		id: 'together',
		feature: __(
			'Combined limits across matching products',
			'wc-min-max-quantities'
		),
		free: false,
	},
	{
		id: 'variation',
		feature: __(
			'Limits for individual variations',
			'wc-min-max-quantities'
		),
		free: false,
	},
	{
		id: 'amount',
		feature: __(
			'Minimum and maximum total per product',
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
		feature: __( 'Custom error messages', 'wc-min-max-quantities' ),
		free: false,
	},
	{
		id: 'vendors',
		feature: __(
			'Vendor limits for WCFM and MultiVendorX',
			'wc-min-max-quantities'
		),
		free: false,
	},
];
