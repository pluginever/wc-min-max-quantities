/**
 * External dependencies
 */
import type { SettingsSchema } from '@byteever/ui';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import type { Message, Placeholder } from './types';

export const PLACEHOLDERS: Record< string, Placeholder > = {
	product_name: {
		label: __( 'Product name', 'wc-min-max-quantities' ),
		example: 'Merlot',
	},
	category_name: {
		label: __( 'Category name', 'wc-min-max-quantities' ),
		example: 'Wine',
	},
	min_qty: {
		label: __( 'Minimum quantity', 'wc-min-max-quantities' ),
		example: '6',
	},
	max_qty: {
		label: __( 'Maximum quantity', 'wc-min-max-quantities' ),
		example: '24',
	},
	step: {
		label: __( 'Quantity step', 'wc-min-max-quantities' ),
		example: '6',
	},
	min_total: {
		label: __( 'Minimum spend', 'wc-min-max-quantities' ),
		example: '50.00',
	},
	max_total: {
		label: __( 'Maximum spend', 'wc-min-max-quantities' ),
		example: '500.00',
	},
	min_cart_qty: {
		label: __( 'Minimum quantity', 'wc-min-max-quantities' ),
		example: '12',
	},
	max_cart_qty: {
		label: __( 'Maximum quantity', 'wc-min-max-quantities' ),
		example: '60',
	},
	min_cart_total: {
		label: __( 'Minimum total', 'wc-min-max-quantities' ),
		example: '100.00',
	},
	max_cart_total: {
		label: __( 'Maximum total', 'wc-min-max-quantities' ),
		example: '2,000.00',
	},
	min_cat_qty: {
		label: __( 'Minimum quantity', 'wc-min-max-quantities' ),
		example: '6',
	},
	max_cat_qty: {
		label: __( 'Maximum quantity', 'wc-min-max-quantities' ),
		example: '24',
	},
	min_cat_total: {
		label: __( 'Minimum spend', 'wc-min-max-quantities' ),
		example: '80.00',
	},
	max_cat_total: {
		label: __( 'Maximum spend', 'wc-min-max-quantities' ),
		example: '800.00',
	},
	min_products_qty: {
		label: __( 'Minimum products', 'wc-min-max-quantities' ),
		example: '3',
	},
	max_products_qty: {
		label: __( 'Maximum products', 'wc-min-max-quantities' ),
		example: '10',
	},
};

export const GROUPS: { id: string; title: string; messages: Message[] }[] = [
	{
		id: 'product',
		title: __( 'Product limits', 'wc-min-max-quantities' ),
		messages: [
			{
				id: 'min_qty_notice',
				title: __( 'Minimum quantity', 'wc-min-max-quantities' ),
				text: __(
					'The minimum allowed quantity for {product_name} is {min_qty}.',
					'wc-min-max-quantities'
				),
				placeholders: [ 'product_name', 'min_qty' ],
			},
			{
				id: 'max_qty_notice',
				title: __( 'Maximum quantity', 'wc-min-max-quantities' ),
				text: __(
					'The maximum allowed quantity for {product_name} is {max_qty}.',
					'wc-min-max-quantities'
				),
				placeholders: [ 'product_name', 'max_qty' ],
			},
			{
				id: 'step_notice',
				title: __( 'Quantity step', 'wc-min-max-quantities' ),
				text: __(
					'The quantity of {product_name} must be purchased in groups of {step}.',
					'wc-min-max-quantities'
				),
				placeholders: [ 'product_name', 'step' ],
			},
			{
				id: 'min_total_notice',
				title: __( 'Minimum spend', 'wc-min-max-quantities' ),
				text: __(
					'The minimum allowed total price for {product_name} is {min_total}.',
					'wc-min-max-quantities'
				),
				placeholders: [ 'product_name', 'min_total' ],
			},
			{
				id: 'max_total_notice',
				title: __( 'Maximum spend', 'wc-min-max-quantities' ),
				text: __(
					'The maximum allowed total price for {product_name} is {max_total}.',
					'wc-min-max-quantities'
				),
				placeholders: [ 'product_name', 'max_total' ],
			},
		],
	},
	{
		id: 'cart',
		title: __( 'Cart limits', 'wc-min-max-quantities' ),
		messages: [
			{
				id: 'min_cart_qty_notice',
				title: __( 'Minimum quantity', 'wc-min-max-quantities' ),
				text: __(
					'The minimum required quantity in the cart is {min_cart_qty}. Please consider increasing the quantity in your cart.',
					'wc-min-max-quantities'
				),
				placeholders: [ 'min_cart_qty' ],
			},
			{
				id: 'max_cart_qty_notice',
				title: __( 'Maximum quantity', 'wc-min-max-quantities' ),
				text: __(
					'The maximum allowed order quantity is {max_cart_qty}. Please reduce the quantity in your cart.',
					'wc-min-max-quantities'
				),
				placeholders: [ 'max_cart_qty' ],
			},
			{
				id: 'min_cart_total_notice',
				title: __( 'Minimum total', 'wc-min-max-quantities' ),
				text: __(
					'The minimum allowed order total value is {min_cart_total}. Please consider increasing the quantity in your cart.',
					'wc-min-max-quantities'
				),
				placeholders: [ 'min_cart_total' ],
			},
			{
				id: 'max_cart_total_notice',
				title: __( 'Maximum total', 'wc-min-max-quantities' ),
				text: __(
					'The maximum allowed order total value is {max_cart_total}. Please reduce the quantity in your cart.',
					'wc-min-max-quantities'
				),
				placeholders: [ 'max_cart_total' ],
			},
		],
	},
	{
		id: 'category',
		title: __( 'Category limits', 'wc-min-max-quantities' ),
		messages: [
			{
				id: 'min_cat_qty_notice',
				title: __( 'Minimum quantity', 'wc-min-max-quantities' ),
				text: __(
					'You must have at least {min_cat_qty} items from the {category_name} category.',
					'wc-min-max-quantities'
				),
				placeholders: [ 'category_name', 'min_cat_qty' ],
			},
			{
				id: 'max_cat_qty_notice',
				title: __( 'Maximum quantity', 'wc-min-max-quantities' ),
				text: __(
					'You can have a maximum of {max_cat_qty} items from the {category_name} category.',
					'wc-min-max-quantities'
				),
				placeholders: [ 'category_name', 'max_cat_qty' ],
			},
			{
				id: 'min_cat_total_notice',
				title: __( 'Minimum spend', 'wc-min-max-quantities' ),
				text: __(
					'You must purchase at least {min_cat_total} worth of products from the {category_name} category.',
					'wc-min-max-quantities'
				),
				placeholders: [ 'category_name', 'min_cat_total' ],
			},
			{
				id: 'max_cat_total_notice',
				title: __( 'Maximum spend', 'wc-min-max-quantities' ),
				text: __(
					'You can purchase a maximum of {max_cat_total} worth of products from the {category_name} category.',
					'wc-min-max-quantities'
				),
				placeholders: [ 'category_name', 'max_cat_total' ],
			},
			{
				id: 'min_products_qty_notice',
				title: __(
					'Minimum different products',
					'wc-min-max-quantities'
				),
				text: __(
					'You must purchase at least {min_products_qty} different products from the {category_name} category.',
					'wc-min-max-quantities'
				),
				placeholders: [ 'category_name', 'min_products_qty' ],
			},
			{
				id: 'max_products_qty_notice',
				title: __(
					'Maximum different products',
					'wc-min-max-quantities'
				),
				text: __(
					'You can purchase a maximum of {max_products_qty} different products from the {category_name} category.',
					'wc-min-max-quantities'
				),
				placeholders: [ 'category_name', 'max_products_qty' ],
			},
		],
	},
];

export const FIELDS: SettingsSchema = {
	product_page: {
		type: 'section',
		title: __( 'Product page', 'wc-min-max-quantities' ),
		description: __(
			'Tell shoppers the limits before they add to cart.',
			'wc-min-max-quantities'
		),
	},
	enable_product_message: {
		type: 'switch',
		label: __( 'Show limits', 'wc-min-max-quantities' ),
		help: __(
			'Lists the minimum, maximum and step on each product page.',
			'wc-min-max-quantities'
		),
		default: 'yes',
		section: 'product_page',
	},
	rules_conditions_message: {
		type: 'text',
		label: __( 'Heading', 'wc-min-max-quantities' ),
		default: __(
			'Please note the following rules and conditions:',
			'wc-min-max-quantities'
		),
		visible: {
			field: 'enable_product_message',
			operator: 'eq',
			value: 'yes',
		},
		section: 'product_page',
	},
	product_message_position: {
		type: 'select',
		label: __( 'Position', 'wc-min-max-quantities' ),
		default: 'after',
		options: [
			{
				value: 'after',
				label: __(
					'Below the add to cart button',
					'wc-min-max-quantities'
				),
			},
			{
				value: 'before',
				label: __(
					'Above the add to cart button',
					'wc-min-max-quantities'
				),
			},
		],
		visible: {
			field: 'enable_product_message',
			operator: 'eq',
			value: 'yes',
		},
		section: 'product_page',
	},
	min_qty_label: {
		type: 'text',
		label: __( 'Minimum label', 'wc-min-max-quantities' ),
		default: __( 'Minimum quantity', 'wc-min-max-quantities' ),
		visible: {
			field: 'enable_product_message',
			operator: 'eq',
			value: 'yes',
		},
		section: 'product_page',
	},
	max_qty_label: {
		type: 'text',
		label: __( 'Maximum label', 'wc-min-max-quantities' ),
		default: __( 'Maximum quantity', 'wc-min-max-quantities' ),
		visible: {
			field: 'enable_product_message',
			operator: 'eq',
			value: 'yes',
		},
		section: 'product_page',
	},
};
