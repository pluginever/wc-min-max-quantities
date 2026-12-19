/**
 * WordPress dependencies
 */
import domReady from '@wordpress/dom-ready';

domReady( () => {
	const toggle = document.getElementById( '_wcmmq_enable' );
	const fields = document.querySelector( '.wcmmq-override-settings' );

	toggle?.addEventListener( 'change', () => {
		fields.style.display = toggle.checked ? '' : 'none';
	} );
} );
