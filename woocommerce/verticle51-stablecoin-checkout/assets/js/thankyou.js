/* Verticle51 Stablecoin Checkout: copy buttons + live payment status on the order-received page. */
( function () {
	'use strict';
	var cfg = window.v51scThankyou;
	if ( ! cfg ) {
		return;
	}

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest ? e.target.closest( '.v51sc-copy' ) : null;
		if ( ! btn ) {
			return;
		}
		var text = btn.getAttribute( 'data-copy' ) || '';
		var done = function () {
			var old = btn.textContent;
			btn.textContent = cfg.i18n.copied;
			setTimeout( function () { btn.textContent = old; }, 1500 );
		};
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( text ).then( done, done );
		} else {
			var ta = document.createElement( 'textarea' );
			ta.value = text;
			document.body.appendChild( ta );
			ta.select();
			try { document.execCommand( 'copy' ); } catch ( err ) {}
			document.body.removeChild( ta );
			done();
		}
	} );

	var statusEl = document.getElementById( 'v51sc-status' );
	if ( ! statusEl ) {
		return;
	}
	var stopStates = { paid: true, expired: true, failed: true };
	var started = Date.now();
	var maxMs = 26 * 60 * 60 * 1000;

	function poll() {
		var url = cfg.statusUrl + ( cfg.statusUrl.indexOf( '?' ) === -1 ? '?' : '&' ) +
			'order_id=' + encodeURIComponent( cfg.orderId ) + '&key=' + encodeURIComponent( cfg.orderKey );
		fetch( url, { credentials: 'same-origin', headers: { Accept: 'application/json' } } )
			.then( function ( r ) { return r.ok ? r.json() : null; } )
			.then( function ( data ) {
				if ( data && data.message ) {
					statusEl.textContent = data.message;
					statusEl.className = 'v51sc-status v51sc-status-' + data.state;
				}
				if ( data && stopStates[ data.state ] ) {
					return;
				}
				if ( Date.now() - started < maxMs ) {
					setTimeout( poll, cfg.interval );
				}
			} )
			.catch( function () { setTimeout( poll, cfg.interval * 2 ); } );
	}
	setTimeout( poll, 3000 );
} )();
