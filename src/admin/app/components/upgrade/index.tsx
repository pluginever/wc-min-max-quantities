/**
 * External dependencies
 */
import { Button, Heading, Modal, Stack, Text } from '@byteever/ui';
import { sparkles } from '@byteever/ui/icons';
import type { IconNode } from '@byteever/ui/icons';
import type { ReactNode } from 'react';

/**
 * WordPress dependencies
 */
import { __ } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';

/**
 * Internal dependencies
 */
import { vars } from '../../app';
import { RuleScene } from '../scene';
import './style.scss';

type UpgradeProps = {
	title: string;
	description: string;
	medium: string;
	content?: string;
	visual?: ReactNode;
	children?: ReactNode;
	onClose: () => void;
};

const [ star = [ 'path', {} ] as const, ...twinkles ] = sparkles;

/**
 * The sparkles icon with its outline traced and its small stars lit in turn.
 *
 * @since 3.0.0
 */
export const upgradeIcon: IconNode = [
	[ star[ 0 ], { ...star[ 1 ], className: 'wcmmq-aura__trace' } ],
	[
		star[ 0 ],
		{ ...star[ 1 ], pathLength: 1, className: 'wcmmq-aura__line' },
	],
	...twinkles.map(
		( [ tag, attrs ] ) =>
			[ tag, { ...attrs, className: 'wcmmq-aura__star' } ] as const
	),
];

/**
 * Get the upgrade link, tagged with where it was clicked.
 *
 * @since 3.0.0
 * @param {string} medium  The screen or spot that offers Pro.
 * @param {string} content The module or feature offered there.
 * @return {string} The upgrade URL.
 */
export function getUpgradeUrl( medium: string, content?: string ): string {
	return addQueryArgs( vars.upgradeUrl, {
		utm_source: 'plugin',
		utm_medium: medium,
		utm_content: content,
	} );
}

/**
 * Offers Pro where a free user reaches a Pro feature.
 *
 * @since 3.0.0
 * @param {UpgradeProps} props             Component props.
 * @param {string}       props.title       What Pro lets them do here.
 * @param {string}       props.description Why it matters to them.
 * @param {string}       props.medium      The screen or spot that offers Pro.
 * @param {string}       props.content     The module or feature offered there.
 * @param {ReactNode}    props.visual      Picture across the top.
 * @param {ReactNode}    props.children    Preview of the feature.
 * @param {() => void}   props.onClose     Called once the dialog closes.
 * @return {Element} The dialog.
 */
export function Upgrade( {
	title,
	description,
	medium,
	content,
	visual = <RuleScene wide />,
	children,
	onClose,
}: UpgradeProps ) {
	return (
		<Modal
			open
			hideHeader
			footer={ null }
			initialFocus={ false }
			onOpenChange={ ( next ) => ! next && onClose() }
			contentLabel={ title }
		>
			<div className="wcmmq-ink wcmmq-upgrade__visual">{ visual }</div>
			<Stack
				vertical
				gap="xl"
				align="stretch"
				className="wcmmq-upgrade__body"
			>
				<Stack vertical gap="sm" align="start">
					<Heading size="2xl" weight="semibold">
						{ title }
					</Heading>
					<Text muted>{ description }</Text>
				</Stack>
				{ children }
				<Stack vertical gap="xs" align="stretch">
					<Button
						variant="solid"
						tone="promo"
						size="large"
						icon={ sparkles }
						href={ getUpgradeUrl( medium, content ) }
						target="_blank"
					>
						{ __( 'Upgrade to Pro', 'wc-min-max-quantities' ) }
					</Button>
					<Button variant="plain" onClick={ onClose }>
						{ __( 'Maybe later', 'wc-min-max-quantities' ) }
					</Button>
				</Stack>
			</Stack>
		</Modal>
	);
}
