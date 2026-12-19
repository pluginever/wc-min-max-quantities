/**
 * External dependencies
 */
import { Outlet, useRouteTitle } from '@byteever/router';
import { Button, Image, Layout, Show, Stack, Text } from '@byteever/ui';
import { sparkles } from '@byteever/ui/icons';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies
 */
import { vars } from './app';

export default function Root() {
	useRouteTitle();

	return (
		<Layout>
			<Layout.Header
				sticky
				align="end"
				visual={
					<Image
						src={ vars.iconUrl }
						alt=""
						width={ 32 }
						height={ 32 }
					/>
				}
				title={
					<Text weight="semibold">
						{ __( 'Min Max Quantities', 'wc-min-max-quantities' ) }
					</Text>
				}
				actions={
					<Stack gap="sm">
						<Button
							variant="plain"
							href={ vars.docsUrl }
							target="_blank"
						>
							{ __( 'Documentation', 'wc-min-max-quantities' ) }
						</Button>
						<Show when={ ! vars.isPro }>
							<Button
								variant="plain"
								tone="promo"
								icon={ sparkles }
								href={ vars.upgradeUrl }
								target="_blank"
							>
								{ __(
									'Upgrade to Pro',
									'wc-min-max-quantities'
								) }
							</Button>
						</Show>
					</Stack>
				}
			/>
			<Layout.Content>
				<Outlet />
			</Layout.Content>
		</Layout>
	);
}
