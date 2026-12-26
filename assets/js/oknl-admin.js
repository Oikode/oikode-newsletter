/**
 * oikode-newsletter Admin-Helfer: Modal-Dialoge.
 * Öffnen:  data-oknl-modal="ID-des-Modals"
 * Schließen: data-oknl-close | Klick auf Backdrop | Escape
 */
( function () {
	'use strict';
	function closeModal( m ) {
		if ( m ) { m.classList.remove( 'is-open' ); }
		if ( ! document.querySelector( '.oknl-modal.is-open' ) ) {
			document.body.style.overflow = '';
		}
	}
	document.addEventListener( 'click', function ( e ) {
		var open = e.target.closest( '[data-oknl-modal]' );
		if ( open ) {
			e.preventDefault();
			var m = document.getElementById( open.dataset.oknlModal );
			if ( m ) { m.classList.add( 'is-open' ); document.body.style.overflow = 'hidden'; }
			return;
		}
		if ( e.target.closest( '[data-oknl-close]' ) ) {
			closeModal( e.target.closest( '.oknl-modal' ) );
			return;
		}
		if ( e.target.classList && e.target.classList.contains( 'oknl-modal' ) ) {
			closeModal( e.target );
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			document.querySelectorAll( '.oknl-modal.is-open' ).forEach( closeModal );
		}
	} );
} )();
