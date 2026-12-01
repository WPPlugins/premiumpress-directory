/**
 * PremiumPress engagement: one-tap favourites (the forms still work without
 * JavaScript) and "are you sure?" on delete links.
 */
( function () {
	'use strict';

	var cfg = window.premiumpressEngage || {};

	document.addEventListener( 'submit', function ( e ) {
		var form = e.target;
		if ( ! form.classList || ! form.classList.contains( 'ppd-fav-form' ) || ! cfg.ajax ) {
			return;
		}
		e.preventDefault();
		var btn = form.querySelector( '[data-ppd-fav]' );
		var body = new FormData();
		body.append( 'action', cfg.action );
		body.append( '_ajax_nonce', cfg.nonce );
		body.append( 'id', btn.getAttribute( 'data-ppd-fav' ) );
		btn.disabled = true;
		fetch( cfg.ajax, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( res ) {
				if ( ! res || ! res.success ) {
					form.submit(); // Fall back to the normal request.
					return;
				}
				var on = !! res.data.on;
				btn.classList.toggle( 'is-on', on );
				btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
				var sr = btn.querySelector( '.screen-reader-text' );
				if ( sr ) {
					sr.textContent = on ? cfg.labels.saved : cfg.labels.save;
				}
			} )
			.catch( function () {
				form.submit();
			} )
			.then( function () {
				btn.disabled = false;
			} );
	} );

	document.addEventListener( 'click', function ( e ) {
		var link = e.target.closest ? e.target.closest( '[data-ppd-confirm]' ) : null;
		if ( link && ! window.confirm( link.getAttribute( 'data-ppd-confirm' ) ) ) {
			e.preventDefault();
		}
	} );
} )();
