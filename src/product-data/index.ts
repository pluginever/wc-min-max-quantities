/**
 * WordPress dependencies
 */
import domReady from '@wordpress/dom-ready';

domReady( () => {
	const enable =
		document.querySelector< HTMLInputElement >( '#_wcmmq_enable' );
	const fields = document.querySelector(
		'.wcmmq-product-settings .wcmmq-override-settings'
	);

	enable?.addEventListener( 'change', () =>
		fields?.classList.toggle( 'hidden', ! enable.checked )
	);
} );
