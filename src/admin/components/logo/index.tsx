/**
 * Internal dependencies
 */
import { vars } from '../../store';

/**
 * The Min Max Quantities mark.
 *
 * @since 3.0.0
 * @param {Object} props        Image attributes.
 * @param {number} props.width  Width in pixels.
 * @param {number} props.height Height in pixels.
 * @return {Element} The mark.
 */
export function Logo( props: { width?: number; height?: number } ) {
	return (
		<img
			src={ `${ vars.assetsUrl }/images/plugin-icon.png` }
			alt=""
			{ ...props }
		/>
	);
}
