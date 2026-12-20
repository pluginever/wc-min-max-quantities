/**
 * External dependencies
 */
import { useSettings } from '@byteever/data';
import { useActiveMenu, useLocation, useNavigate } from '@byteever/router';
import { Sidebar, sortList } from '@byteever/ui';
import { calculator, listOrdered, settings } from '@byteever/ui/icons';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { app, vars } from './app';
import { upgradeIcon } from './components';

const MENU = [
	{
		id: 'rules',
		label: __( 'Rules', 'wc-min-max-quantities' ),
		to: '/rules',
		icon: listOrdered,
		position: 10,
		visible: true,
	},
	{
		id: 'settings',
		label: __( 'Settings', 'wc-min-max-quantities' ),
		icon: settings,
		position: 20,
		visible: true,
	},
	{
		id: 'accounting',
		label: __( 'Accounting', 'wc-min-max-quantities' ),
		to: '/accounting',
		icon: calculator,
		position: 30,
		visible: vars.canInstallAccounting,
	},
	{
		id: 'upgrade',
		label: __( 'Upgrade to Pro', 'wc-min-max-quantities' ),
		to: '/upgrade',
		icon: upgradeIcon,
		position: 40,
		visible: ! vars.isPro,
	},
].filter( ( item ) => item.visible );

export default function AppSidebar() {
	const { groups, isLoading } = useSettings( app.data.store );
	const tabs = useActiveMenu( undefined, 'settings.sidebar' );
	const { pathname } = useLocation();
	const navigate = useNavigate();

	const entries = sortList(
		[
			...groups
				.filter( ( group ) => ! group.hidden )
				.map( ( group ) => ( {
					id: group.id,
					parent: group.parent ? String( group.parent ) : '',
					title: String( group.title ),
					to: `/settings/${ group.id }`,
					icon: group.icon ? String( group.icon ) : undefined,
					position: group.priority,
				} ) ),
			...[ ...MENU, ...tabs ].map( ( tab ) => ( {
				id: tab.id,
				parent: '',
				title: tab.label,
				to: tab.to ? String( tab.to ) : '',
				icon: tab.icon,
				position: tab.position,
			} ) ),
		],
		'position'
	).map( ( entry ) => ( {
		...entry,
		item: {
			id: entry.id,
			to: entry.to || undefined,
			active: '' !== entry.to && pathname.startsWith( entry.to ),
			icon: entry.icon,
			label: entry.title,
		},
	} ) );

	const items = entries
		.filter( ( entry ) => ! entry.parent )
		.map( ( entry ) => {
			const children = entries
				.filter( ( child ) => entry.id === child.parent )
				.map( ( child ) => child.item );

			return children.length ? { ...entry.item, children } : entry.item;
		} )
		.filter( ( item ) => item.to || 'children' in item );

	return (
		<Sidebar title={ vars.name }>
			<Sidebar.Menu
				items={ items }
				loading={ isLoading && ! groups.length }
				onSelect={ ( to ) => navigate( { to } ) }
			/>
		</Sidebar>
	);
}
