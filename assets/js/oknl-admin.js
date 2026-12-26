/**
 * oikode-newsletter Admin-Helfer.
 * - Modal-Dialoge:  data-oknl-modal="ID" öffnet; data-oknl-close | Backdrop | Escape schließt.
 * - Sub-Nav-Tabs:   <a data-oknl-tab="key"> blendet <div data-oknl-panel="key"> um
 *                   (innerhalb .oknl-ed-sublayout).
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
		var tab = e.target.closest( '[data-oknl-tab]' );
		if ( tab ) {
			e.preventDefault();
			var scope = tab.closest( '.oknl-ed-sublayout' ) || tab.closest( '[data-oknl-tabscope]' );
			if ( scope ) {
				// Nur Elemente des eigenen Scopes togglen — verschachtelte
				// Sub-Navs (data-oknl-tab/-panel in .oknl-ed-sublayout) auslassen.
				var ownScope = function ( node ) {
					return ( node.closest( '.oknl-ed-sublayout' ) || node.closest( '[data-oknl-tabscope]' ) ) === scope;
				};
				scope.querySelectorAll( '[data-oknl-tab]' ).forEach( function ( b ) {
					if ( ownScope( b ) ) { b.classList.toggle( 'is-active', b === tab ); }
				} );
				scope.querySelectorAll( '[data-oknl-panel]' ).forEach( function ( p ) {
					if ( ownScope( p ) ) { p.hidden = p.dataset.oknlPanel !== tab.dataset.oknlTab; }
				} );
			}
			return;
		}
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
