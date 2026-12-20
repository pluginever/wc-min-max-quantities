/**
 * External dependencies
 */
import { Status, type DataTableColumn } from '@byteever/ui';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import type { Rule } from './types';

export const COLUMNS: DataTableColumn< Rule >[] = [
	{
		key: 'name',
		title: __( 'Name', 'wc-min-max-quantities' ),
		rowHeader: true,
		sortable: true,
		truncate: true,
		minWidth: 240,
	},
	{
		key: 'priority',
		title: __( 'Priority', 'wc-min-max-quantities' ),
		sortable: true,
		defaultSortOrder: 'asc',
		width: 112,
	},
	{
		key: 'status',
		title: __( 'Status', 'wc-min-max-quantities' ),
		width: 112,
		render: ( status: Rule[ 'status' ] ) =>
			'active' === status ? (
				<Status intent="success">
					{ __( 'Active', 'wc-min-max-quantities' ) }
				</Status>
			) : (
				<Status>{ __( 'Inactive', 'wc-min-max-quantities' ) }</Status>
			),
	},
];
