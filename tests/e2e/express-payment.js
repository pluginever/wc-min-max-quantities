/* global wc */
( () => {
	const Button = () =>
		wp.element.createElement( 'button', { type: 'button' }, 'Express pay' );
	const button = wp.element.createElement( Button );

	wc.wcBlocksRegistry.registerExpressPaymentMethod( {
		name: 'wcmmq_e2e_express',
		content: button,
		edit: button,
		canMakePayment: () => true,
		supports: { features: [ 'products' ] },
	} );
} )();
