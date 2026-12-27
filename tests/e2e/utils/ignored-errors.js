module.exports = [
	{
		match: /console error .*Failed to load resource/,
		reason: 'The browser repeats a failed request here; the request itself is recorded with its address.',
	},
	{
		match: /console warning .*JQMIGRATE/,
		reason: 'WordPress core loads jQuery Migrate, which warns about deprecated jQuery use in core and other plugins.',
	},
	{
		match: /console warning on \S+: The `useSelect` hook returns different values/,
		reason: 'WooCommerce Home and the block checkout warn about their own data selectors when WP_DEBUG is on; neither plugin ships React.',
	},
	{
		match: /console warning on \S+: \[WooCommerce\] An inline or unknown script accessed wc\.wcBlocksData/,
		reason: 'A WooCommerce inline script on the block cart; neither plugin references wcBlocksData.',
	},
	{
		match: /console error on \S+: Permissions policy violation: unload is not allowed/,
		reason: 'Chromium reports the unload handlers of WordPress and WooCommerce admin scripts; neither plugin listens for unload.',
	},
	{
		match: /PHP Deprecated: +Function wc_enqueue_js is/,
		reason: 'The product edit screen JS of both plugins (free MetaBoxes.php:122, Pro MetaBoxes.php:310) goes with the M2 admin rewrite, so this deprecation is not repaired; Sultan, 2 December.',
	},
	{
		match: /^failed request on \S+: GET \S+ net::ERR_ABORTED$/,
		reason: 'Leaving a page cancels the GET requests still in flight on it.',
	},
	{
		match: /^failed request on \S+\/checkout\/: POST \S+\/wc\/store\/v1\/batch\S* net::ERR_ABORTED$/,
		reason: 'The block checkout saves the address in the background, and moving on to the order-received page cancels a save still in flight.',
	},
	{
		match: /console warning on \S+: Accessing the synchronous event\.currentTarget property in a store action/,
		reason: "The overlayCloseDrawer action of WooCommerce's mini-cart script; neither plugin has an Interactivity API store.",
	},
];
