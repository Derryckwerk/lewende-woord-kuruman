/**
 * Sends the Lidmaatskap and Kontak Ons forms without reloading the page.
 * Works with inc/forms.php (admin-post.php). Without JavaScript the form still posts normally.
 */
( function () {
	'use strict';

	Array.prototype.forEach.call( document.querySelectorAll( 'form.form[action*="admin-post.php"]' ), function ( form ) {
		var status = form.querySelector( '.form__status' );
		var button = form.querySelector( 'button[type="submit"]' );
		var buttonHtml = button ? button.innerHTML : '';

		function show( ok, message ) {
			if ( ! status ) {
				return;
			}
			status.hidden = false;
			status.className = 'form__status ' + ( ok ? 'is-ok' : 'is-error' );
			status.textContent = message;
			status.scrollIntoView( { behavior: 'smooth', block: 'center' } );
		}

		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();

			if ( ! form.checkValidity() ) {
				form.classList.add( 'was-validated' );
				form.reportValidity();
				return;
			}

			var data = new FormData( form );
			data.append( 'lw_ajax', '1' );

			if ( button ) {
				button.disabled = true;
				button.textContent = 'BESIG OM TE STUUR…';
			}

			fetch( form.getAttribute( 'action' ), { method: 'POST', body: data, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( res ) {
					show( !! res.ok, res.message || '' );
					if ( res.ok ) {
						form.reset();
						form.classList.remove( 'was-validated' );
					}
				} )
				.catch( function () {
					show( false, 'Jammer, iets het skeefgeloop. Probeer asseblief weer, of bel ons by 084 252 9491.' );
				} )
				.then( function () {
					if ( button ) {
						button.disabled = false;
						button.innerHTML = buttonHtml;
					}
				} );
		} );
	} );
} )();
