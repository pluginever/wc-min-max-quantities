/**
 * External dependencies
 */
import { Outlet, useRouteTitle } from '@byteever/router';
import { Button, Layout, Show, Tooltip } from '@byteever/ui';
import { circleQuestionMark } from '@byteever/ui/icons';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { Logo } from '../components';
import { vars } from './app';
import { getUpgradeUrl, upgradeIcon } from './components';
import AppSidebar from './sidebar';

export default function Root() {
	useRouteTitle();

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
						<AppSidebar />
					</Layout.Aside>
					<Layout.Content>
						<Outlet />
					</Layout.Content>
				</Layout>
			</Layout.Content>
		</Layout>
	);
}
