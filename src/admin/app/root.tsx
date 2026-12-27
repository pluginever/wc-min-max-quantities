/**
 * External dependencies
 */
import { useSettings } from '@byteever/data';
import {
	Outlet,
	useActiveMenu,
	useLocation,
	useNavigate,
	useRouteTitle,
} from '@byteever/router';
import { Button, Layout, Show, Sidebar, sortList, Tooltip } from '@byteever/ui';
import {
	calculator,
	circleQuestionMark,
	listOrdered,
	messageSquare,
	settings,
} from '@byteever/ui/icons';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Logo } from '../components';
import { app, vars } from './app';
import { getUpgradeUrl, upgradeIcon } from './components';
import Notices from './notices';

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
		id: 'messages',
		parent: 'settings',
		label: __( 'Messages', 'wc-min-max-quantities' ),
		to: '/settings/messages',
		icon: messageSquare,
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

export default function Root() {
	useRouteTitle();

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
				parent: 'parent' in tab ? String( tab.parent ?? '' ) : '',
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
		<Layout>
			<Layout.Header
				sticky
				align="center"
				visual={
					<Button
						unstyled
						href="#/"
						label={ __( 'Rules', 'wc-min-max-quantities' ) }
					>
						<Logo width={ 32 } height={ 32 } />
					</Button>
				}
				actions={
					<>
						<Tooltip
							content={ __( 'Help', 'wc-min-max-quantities' ) }
						>
							<Button
								variant="plain"
								icon={ circleQuestionMark }
								label={ __( 'Help', 'wc-min-max-quantities' ) }
								href={ vars.docsUrl }
								target="_blank"
							/>
						</Tooltip>
						<Show when={ ! vars.isPro }>
							<Tooltip
								content={ __(
									'Upgrade to Pro',
									'wc-min-max-quantities'
								) }
							>
								<Button
									variant="plain"
									tone="promo"
									icon={ upgradeIcon }
									label={ __(
										'Upgrade to Pro',
										'wc-min-max-quantities'
									) }
									href={ getUpgradeUrl( 'header' ) }
									target="_blank"
								/>
							</Tooltip>
						</Show>
					</>
				}
			/>
			<Layout.Content>
				<Layout>
					<Layout.Aside bordered>
						<Sidebar title={ vars.name }>
							<Sidebar.Menu
								items={ items }
								loading={ isLoading && ! groups.length }
								onSelect={ ( to ) => navigate( { to } ) }
							/>
						</Sidebar>
					</Layout.Aside>
					<Layout.Content>
						<Notices />
						<Outlet />
					</Layout.Content>
				</Layout>
			</Layout.Content>
		</Layout>
	);
}
