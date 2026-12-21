/**
 * External dependencies
 */
import {
	Button,
	Card,
	DataTable,
	Empty,
	ErrorBoundary,
	Link,
	Search,
	type DataTableAction,
	type DataTableColumn,
} from '@byteever/ui';
import { copy, pencil, trash } from '@byteever/ui/icons';

/**
 * WordPress dependencies
 */
import { useMemo, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { COLUMNS } from './columns';
import { RULES } from './fixtures';
import type { OnAction, Rule } from './types';

type ListProps = {
	onAction: OnAction;
};

/**
 * The rules list: search, table, row and bulk actions.
 *
 * @since 3.0.0
 * @param {ListProps} props          Component props.
 * @param {OnAction}  props.onAction Runs an action on the given rule ids.
 * @return {Element} The list.
 */
export default function List( { onAction }: ListProps ) {
	const [ search, setSearch ] = useState( '' );

	const records = useMemo(
		() =>
			RULES.filter( ( rule ) =>
				rule.name.toLowerCase().includes( search.toLowerCase() )
			),
		[ search ]
	);

	const tableColumns = useMemo< DataTableColumn< Rule >[] >(
		() =>
			COLUMNS.map( ( column ) =>
				column.rowHeader
					? {
							...column,
							render: ( value: unknown, rule: Rule ) => (
								<Link
									onClick={ () =>
										onAction( 'edit', [ rule.id ] )
									}
								>
									{ String( value ?? '' ) }
								</Link>
							),
						}
					: column
			),
		[ onAction ]
	);

	const actions = useMemo< DataTableAction< Rule >[] >(
		() => [
			{
				id: 'edit',
				label: __( 'Edit', 'wc-min-max-quantities' ),
				icon: pencil,
				priority: 20,
				callback: ( keys ) => onAction( 'edit', keys ),
			},
			{
				id: 'duplicate',
				label: __( 'Duplicate', 'wc-min-max-quantities' ),
				icon: copy,
				priority: 30,
				callback: ( keys ) => onAction( 'duplicate', keys ),
			},
			{
				id: 'delete',
				label: __( 'Delete', 'wc-min-max-quantities' ),
				icon: trash,
				destructive: true,
				bulk: true,
				confirm: {
					title: __( 'Delete the rules?', 'wc-min-max-quantities' ),
					description: __(
						'This cannot be undone.',
						'wc-min-max-quantities'
					),
					okText: __( 'Delete', 'wc-min-max-quantities' ),
				},
				callback: ( keys, _rows, clear ) =>
					onAction( 'delete', keys ).then( clear ),
			},
		],
		[ onAction ]
	);

	return (
		<Card>
			<Card.Header>
				<Search
					placeholder={ __(
						'Search rules…',
						'wc-min-max-quantities'
					) }
					value={ search }
					onChange={ ( value ) => setSearch( value ) }
				/>
			</Card.Header>

			<Card.Section flush>
				<ErrorBoundary>
					<DataTable
						columns={ tableColumns }
						actions={ actions }
						items={ records }
						pagination={ { showSizeChanger: true } }
						empty={
							<Empty
								size="small"
								title={ __(
									'No rules match',
									'wc-min-max-quantities'
								) }
								description={ __(
									'Try a different search.',
									'wc-min-max-quantities'
								) }
							>
								<Button onClick={ () => setSearch( '' ) }>
									{ __(
										'Clear search',
										'wc-min-max-quantities'
									) }
								</Button>
							</Empty>
						}
					/>
				</ErrorBoundary>
			</Card.Section>
		</Card>
	);
}
