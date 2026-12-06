/**
 * Hauptmenü auf kleinen Bildschirmen auf- und zuklappen.
 * Ohne JavaScript bleibt das Menü einfach sichtbar (der Knopf ist dann versteckt).
 */
( function () {
	var knopf = document.querySelector( '.kp-menueknopf' );
	if ( ! knopf ) {
		return;
	}
	var menue = document.getElementById( knopf.getAttribute( 'aria-controls' ) );
	var schmal = window.matchMedia( '(max-width: 59.99em)' );
	knopf.parentNode.classList.add( 'kp-nav-js' );

	function setzen( offen ) {
		knopf.setAttribute( 'aria-expanded', offen ? 'true' : 'false' );
		menue.hidden = ! offen;
	}

	function anpassen() {
		if ( schmal.matches ) {
			knopf.hidden = false;
			setzen( knopf.getAttribute( 'aria-expanded' ) === 'true' );
		} else {
			knopf.hidden = true;
			menue.hidden = false;
			knopf.setAttribute( 'aria-expanded', 'false' );
		}
	}

	knopf.addEventListener( 'click', function () {
		setzen( knopf.getAttribute( 'aria-expanded' ) !== 'true' );
	} );

	document.addEventListener( 'keydown', function ( ereignis ) {
		if ( ereignis.key === 'Escape' && schmal.matches && knopf.getAttribute( 'aria-expanded' ) === 'true' ) {
			setzen( false );
			knopf.focus();
		}
	} );

	if ( schmal.addEventListener ) {
		schmal.addEventListener( 'change', anpassen );
	}
	anpassen();
} )();
