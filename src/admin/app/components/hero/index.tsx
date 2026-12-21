/**
 * External dependencies
 */
import { Stack, Text } from '@byteever/ui';
import type { ReactNode } from 'react';

/**
 * Internal dependencies
 */
import './style.scss';

type HeroProps = {
	eyebrow: string;
	title: string;
	description: string;
	action: ReactNode;
	note: string;
	children: ReactNode;
};

/**
 * The dark panel that opens an offer: the pitch and its button beside a picture.
 *
 * @since 3.0.0
 * @param {HeroProps} props             Component props.
 * @param {string}    props.eyebrow     What is on offer.
 * @param {string}    props.title       The promise.
 * @param {string}    props.description Why it matters to them.
 * @param {ReactNode} props.action      The button.
 * @param {string}    props.note        Reassurance beside the button.
 * @param {ReactNode} props.children    The picture.
 * @return {Element} The panel.
 */
export function Hero( {
	eyebrow,
	title,
	description,
	action,
	note,
	children,
}: HeroProps ) {
	return (
		<div className="wcmmq-ink wcmmq-hero">
			<Stack vertical gap="xl" align="start" className="wcmmq-hero__copy">
				<Stack vertical gap="md" align="start">
					<Text weight="semibold" muted>
						{ eyebrow }
					</Text>
					<Text
						render={ <h1 /> }
						weight="semibold"
						lineHeight="tight"
						className="wcmmq-hero__title"
					>
						{ title }
					</Text>
					<Text size="lg" muted>
						{ description }
					</Text>
				</Stack>
				<Stack gap="lg" align="center" wrap>
					{ action }
					<Text size="sm" muted>
						{ note }
					</Text>
				</Stack>
			</Stack>
			{ children }
		</div>
	);
}
