/* Verticle51 Stablecoin Checkout: block checkout integration (no build step, uses WordPress globals). */
( function () {
	'use strict';
	var registry = window.wc && window.wc.wcBlocksRegistry;
	var settingsApi = window.wc && window.wc.wcSettings;
	var element = window.wp && window.wp.element;
	if ( ! registry || ! settingsApi || ! element ) {
		return;
	}
	var el = element.createElement;
	var useState = element.useState;
	var useEffect = element.useEffect;
	var decode = ( window.wp.htmlEntities && window.wp.htmlEntities.decodeEntities ) || function ( s ) { return s; };

	var data = settingsApi.getSetting( 'v51sc_stablecoin_data', {} );
	var options = data.options || [];
	var title = decode( data.title || 'Pay with USDT or USDC' );

	function Content( props ) {
		var initial = options.length ? options[ 0 ].value : '';
		var state = useState( initial );
		var value = state[ 0 ];
		var setValue = state[ 1 ];
		var onPaymentSetup = props.eventRegistration.onPaymentSetup;
		var responseTypes = props.emitResponse.responseTypes;

		useEffect( function () {
			return onPaymentSetup( function () {
				if ( ! value ) {
					return { type: responseTypes.ERROR, message: 'Please choose which stablecoin and network you will pay with.' };
				}
				return { type: responseTypes.SUCCESS, meta: { paymentMethodData: { v51sc_payment_option: value } } };
			} );
		}, [ onPaymentSetup, value, responseTypes ] );

		return el(
			'div',
			{ className: 'v51sc-blocks' },
			data.description ? el( 'p', null, decode( data.description ) ) : null,
			el(
				'label',
				{ htmlFor: 'v51sc-blocks-select', style: { display: 'block', marginBottom: '4px' } },
				decode( data.selectLabel || 'Pay with' )
			),
			el(
				'select',
				{
					id: 'v51sc-blocks-select',
					value: value,
					onChange: function ( e ) { setValue( e.target.value ); },
					style: { width: '100%', padding: '8px' },
				},
				options.map( function ( o ) {
					return el( 'option', { key: o.value, value: o.value }, decode( o.label ) );
				} )
			)
		);
	}

	function Label() {
		return el( 'span', null, title );
	}

	registry.registerPaymentMethod( {
		name: 'v51sc_stablecoin',
		label: el( Label ),
		content: el( Content ),
		edit: el( Content ),
		canMakePayment: function () { return options.length > 0; },
		ariaLabel: title,
		supports: { features: data.supports || [ 'products' ] },
	} );
} )();
