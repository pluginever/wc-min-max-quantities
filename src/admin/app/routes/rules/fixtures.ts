/**
 * Internal dependencies
 */
import type { Rule } from './types';

export const RULES: Rule[] = [
	{
		id: 1,
		name: 'Wine in cases of six',
		priority: 10,
		status: 'active',
		conditions: {
			match: 'all',
			rules: [
				{
					id: 'a',
					field: 'category',
					operator: 'includes',
					value: [ '16' ],
					scope: 'any',
				},
				{
					id: 'b',
					field: 'user_role',
					operator: 'excludes',
					value: [ 'guest' ],
				},
			],
		},
		actions: {
			match: 'all',
			rules: [
				{
					id: 'c',
					field: 'set_minimum',
					operator: 'set_to',
					value: '6',
				},
				{ id: 'd', field: 'set_step', operator: 'set_to', value: '6' },
				{
					id: 'e',
					field: 'count_together',
					operator: 'together',
					value: '',
				},
			],
		},
	},
	{
		id: 2,
		name: 'Wholesale minimum order',
		priority: 20,
		status: 'active',
	},
	{
		id: 3,
		name: 'Two per customer on limited editions',
		priority: 30,
		status: 'active',
	},
	{
		id: 4,
		name: 'Mixed case of craft beer',
		priority: 40,
		status: 'active',
	},
	{
		id: 5,
		name: 'Guests buy up to 500.00 of gift cards in one order, counted across every gift card product in the cart',
		priority: 50,
		status: 'inactive',
	},
];
