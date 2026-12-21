/* VibePay for WooCommerce — Blocks 支付方法注册（纯跳转型，提交后跟随 process_payment 的 redirect） */
( function () {
	var registry = window.wc && window.wc.wcBlocksRegistry;
	var settings = window.wc && window.wc.wcSettings;
	var element  = window.wp && window.wp.element;
	if ( ! registry || ! settings || ! element ) {
		return;
	}
	var createElement = element.createElement;

	[
		'vibepay_wc_nowpaydirect',
	].forEach( function ( name ) {
		var data = settings.getPaymentMethodData( name );
		if ( ! data || ! data.title ) {
			return;
		}
		var label   = createElement( 'span', null, data.title );
		var content = createElement(
			'div',
			{ className: 'vibepay-wc-blocks-desc' },
			data.description || ''
		);
		registry.registerPaymentMethod( {
			name: name,
			label: label,
			content: content,
			edit: content,
			canMakePayment: function () {
				return true;
			},
			ariaLabel: data.title,
			supports: {
				features: [ 'products' ],
			},
		} );
	} );
} )();
