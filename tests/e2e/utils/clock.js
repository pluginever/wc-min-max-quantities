/**
 * Internal dependencies
 */
const { wp } = require( './cli' );

/**
 * Lets the time pass that a scheduled event waits for, by running that one event of the plugin as WP-Cron would.
 *
 * A tester cannot wait for the day or the week to turn and no screen runs these events, so this stands for the clock
 * alone: it seeds nothing and changes no option or date.
 *
 * @since 2.5.0
 * @param {string} hook The scheduled event.
 */
const letTimePass = ( hook ) => {
	wp( 'cron', 'event', 'run', hook );
};

/**
 * The date a number of days from today, as the date fields take it.
 *
 * @since 2.5.0
 * @param {number} days Days after today, or before it when negative.
 * @return {string} The date as Y-m-d.
 */
const dayFromToday = ( days ) => {
	const date = new Date();

	date.setDate( date.getDate() + days );

	return date.toLocaleDateString( 'en-CA' );
};

module.exports = { dayFromToday, letTimePass };
