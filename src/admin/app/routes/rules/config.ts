/**
 * External dependencies
 */
import type { ConditionField } from '@byteever/ui';

type Field = ConditionField & Record< string, unknown >;

export const CONFIG: {
	conditions: Record< string, Field >;
	actions: Record< string, Field >;
} = {
	conditions: {
		product: {
			label: 'Product',
			group: 'Product',
			type: 'multiselect',
			operators: [
				'includes',
				'excludes',
				{
					value: 'includes_all',
					label: 'includes all of',
					arity: 1,
				},
				{
					value: 'includes_only',
					label: 'includes only',
					arity: 1,
				},
				'is_empty',
				'is_not_empty',
			],
			options: [],
			props: {
				async: '/wc/v3/products',
				getOptionValue: 'id',
				getOptionLabel: 'name',
			},
			fields: {
				scope: {
					label: 'Items',
					type: 'select',
					options: [
						{
							value: 'any',
							label: 'any item',
						},
						{
							value: 'none',
							label: 'no item',
						},
						{
							value: 'all',
							label: 'all items',
						},
						{
							value: 'not_all',
							label: 'not all items',
						},
					],
				},
			},
			needs: [ 'product' ],
			repeatable: false,
			pro: false,
			locked: false,
		},
		category: {
			label: 'Product category',
			group: 'Product',
			type: 'multiselect',
			operators: [
				'includes',
				'excludes',
				{
					value: 'includes_all',
					label: 'includes all of',
					arity: 1,
				},
				{
					value: 'includes_only',
					label: 'includes only',
					arity: 1,
				},
				'is_empty',
				'is_not_empty',
			],
			options: [
				{
					value: '15',
					label: 'Uncategorized',
				},
				{
					value: '19',
					label: 'Accessories',
				},
				{
					value: '16',
					label: 'Clothing',
				},
				{
					value: '21',
					label: 'Decor',
				},
				{
					value: '18',
					label: 'Hoodies',
				},
			],
			props: {},
			fields: {
				scope: {
					label: 'Items',
					type: 'select',
					options: [
						{
							value: 'any',
							label: 'any item',
						},
						{
							value: 'none',
							label: 'no item',
						},
						{
							value: 'all',
							label: 'all items',
						},
						{
							value: 'not_all',
							label: 'not all items',
						},
					],
				},
			},
			needs: [ 'product' ],
			repeatable: false,
			pro: true,
			locked: true,
		},
		user_role: {
			label: 'Customer role',
			group: 'Customer',
			type: 'multiselect',
			operators: [
				'includes',
				'excludes',
				{
					value: 'includes_all',
					label: 'includes all of',
					arity: 1,
				},
				{
					value: 'includes_only',
					label: 'includes only',
					arity: 1,
				},
				'is_empty',
				'is_not_empty',
			],
			options: [
				{
					value: 'guest',
					label: 'Guest',
				},
				{
					value: 'administrator',
					label: 'Administrator',
				},
				{
					value: 'editor',
					label: 'Editor',
				},
				{
					value: 'author',
					label: 'Author',
				},
				{
					value: 'contributor',
					label: 'Contributor',
				},
			],
			props: {},
			fields: {},
			needs: [ 'customer' ],
			repeatable: false,
			pro: true,
			locked: true,
		},
		country: {
			label: 'Country',
			group: 'Customer',
			type: 'multiselect',
			operators: [
				'includes',
				'excludes',
				{
					value: 'includes_all',
					label: 'includes all of',
					arity: 1,
				},
				{
					value: 'includes_only',
					label: 'includes only',
					arity: 1,
				},
				'is_empty',
				'is_not_empty',
			],
			options: [
				{
					value: 'AF',
					label: 'Afghanistan',
				},
				{
					value: 'AX',
					label: 'Åland Islands',
				},
				{
					value: 'AL',
					label: 'Albania',
				},
				{
					value: 'DZ',
					label: 'Algeria',
				},
				{
					value: 'AS',
					label: 'American Samoa',
				},
			],
			props: {},
			fields: {},
			needs: [ 'customer' ],
			repeatable: false,
			pro: true,
			locked: true,
		},
		cart_subtotal: {
			label: 'Cart subtotal',
			group: 'Cart',
			type: 'currency',
			operators: [
				'eq',
				'neq',
				'gt',
				'gte',
				'lt',
				'lte',
				'between',
				'not_between',
			],
			options: [],
			props: {},
			fields: {},
			needs: [ 'cart' ],
			repeatable: false,
			pro: true,
			locked: true,
		},
		weekday: {
			label: 'Day of the week',
			group: 'Date',
			type: 'multiselect',
			operators: [
				'includes',
				'excludes',
				{
					value: 'includes_all',
					label: 'includes all of',
					arity: 1,
				},
				{
					value: 'includes_only',
					label: 'includes only',
					arity: 1,
				},
				'is_empty',
				'is_not_empty',
			],
			options: [
				{
					value: '1',
					label: 'Monday',
				},
				{
					value: '2',
					label: 'Tuesday',
				},
				{
					value: '3',
					label: 'Wednesday',
				},
				{
					value: '4',
					label: 'Thursday',
				},
				{
					value: '5',
					label: 'Friday',
				},
			],
			props: {},
			fields: {},
			needs: [],
			repeatable: false,
			pro: true,
			locked: true,
		},
	},
	actions: {
		set_minimum: {
			label: 'Minimum quantity',
			subject: 'limit',
			type: 'number',
			operators: [ { value: 'set_to', label: 'set to', arity: 1 } ],
			options: [],
			props: {},
			fields: {},
			repeatable: false,
			pro: false,
			locked: false,
		},
		set_maximum: {
			label: 'Maximum quantity',
			subject: 'limit',
			type: 'number',
			operators: [ { value: 'set_to', label: 'set to', arity: 1 } ],
			options: [],
			props: {},
			fields: {},
			repeatable: false,
			pro: false,
			locked: false,
		},
		set_step: {
			label: 'Quantity step',
			subject: 'limit',
			type: 'number',
			operators: [ { value: 'set_to', label: 'set to', arity: 1 } ],
			options: [],
			props: {},
			fields: {},
			repeatable: false,
			pro: false,
			locked: false,
		},
		count_together: {
			label: 'Matching products',
			subject: 'limit',
			type: 'switch',
			operators: [
				{ value: 'together', label: 'count together', arity: 0 },
			],
			options: [],
			props: {},
			fields: {},
			repeatable: false,
			pro: false,
			locked: false,
		},
	},
};
