/**
 * External dependencies
 */
import { useRouter } from '@byteever/router';
import { Button } from '@byteever/ui';
import { moveLeft } from '@byteever/ui/icons';

type BackProps = {
	to: string;
	label: string;
};

/**
 * A record page's way back: the screen the user came from, or the record type's list when they arrived from outside.
 *
 * @since 3.0.0
 * @param {BackProps} props       Component props.
 * @param {string}    props.to    The list's route, for a record opened from a direct URL.
 * @param {string}    props.label The way back's text.
 * @return {Element} The button.
 */
export function Back( { to, label }: BackProps ) {
	const { history } = useRouter();

	return (
		<Button
			variant="plain"
			icon={ moveLeft }
			href={ `#${ to }` }
			label={ label }
			onClick={ ( event ) => {
				if ( history.canGoBack() ) {
					event.preventDefault();
					history.back();
				}
			} }
		/>
	);
}
