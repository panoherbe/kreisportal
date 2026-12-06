<?php
/**
 * Ansichten des Intranets. Alle Funktionen setzen voraus, dass kp_darf_intranet() gilt
 * (intranet.php leitet sonst vorher zur Anmeldung um).
 */

defined( 'ABSPATH' ) || exit;

function kp_intranet_begruessung_html(): string {
	$nutzer = wp_get_current_user();
	$name   = $nutzer->exists() ? $nutzer->display_name : '';
	$html   = '<h1>Guten Tag' . ( $name ? ', ' . esc_html( $name ) : '' ) . '</h1>';
	return $html . '<p class="kp-einleitung">Heute ist ' . esc_html( wp_date( 'l, \d\e\r j. F Y' ) ) . '. Hier finden Sie interne Meldungen, Termine, das Telefonverzeichnis und alles für den Arbeitsalltag.</p>';
}

/** Schnellzugriff auf die wichtigsten Intranet-Seiten. */
function kp_schnellzugriff_html(): string {
	$ziele = array(
		array( 'telefon', 'Telefonverzeichnis', '/intranet/telefonverzeichnis/' ),
		array( 'ordnung', 'Organigramm', '/intranet/organigramm/' ),
		array( 'schule', 'Wissensdatenbank', '/intranet/wissen/' ),
		array( 'datei', 'Richtlinien, Vorlagen, Formulare', '/intranet/dokumente/' ),
		array( 'kalender', 'Termine und Fortbildungen', '/intranet/termine/' ),
		array( 'arbeit', 'Stellen intern', '/intranet/stellen/' ),
		array( 'familie', 'Neu im Haus', '/intranet/neu-im-haus/' ),
		array( 'haus', 'Fachbereiche', '/intranet/fachbereiche/' ),
	);
	$html = '<ul class="kp-kacheln kp-kacheln--intern">';
	foreach ( $ziele as [ $symbol, $name, $pfad ] ) {
		$html .= '<li class="kp-kachel"><a href="' . esc_url( home_url( $pfad ) ) . '">' . kp_symbol( $symbol ) . '<span>' . esc_html( $name ) . '</span></a></li>';
	}
	return $html . '</ul>';
}

function kp_meldungen_html( int $anzahl = 4, int $stufe = 3 ): string {
	$liste = get_posts( array( 'post_type' => 'kp_meldung', 'post_status' => array( 'private' ), 'numberposts' => $anzahl, 'orderby' => 'date', 'order' => 'DESC' ) );
	if ( ! $liste ) {
		return '<p>Keine Meldungen.</p>';
	}
	$html = '<ul class="kp-meldungen">';
	foreach ( $liste as $p ) {
		$html .= '<li><h' . $stufe . '><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a>' . ( kp_m( $p->ID, 'kp_wichtig' ) ? ' ' . kp_etikett( 'Wichtig', 'wichtig' ) : '' ) . '</h' . $stufe . '>';
		$html .= '<p class="kp-meta"><time datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">' . esc_html( get_the_date( 'd.m.Y', $p ) ) . '</time></p><p>' . esc_html( kp_kurztext( $p, 24 ) ) . '</p></li>';
	}
	return $html . '</ul>';
}

function kp_archiv_meldungen(): string {
	return kp_kopf( 'Interne Meldungen', 'Neuigkeiten aus dem Haus, nur für Mitarbeitende.' ) . kp_meldungen_html( 50, 2 );
}

/** Telefonverzeichnis: alle Personen (auch nur intern geführte) mit Suche und Filter. */
function kp_telefonverzeichnis_html(): string {
	$suche   = kp_get( 'q' );
	$einheit = (int) kp_get( 'einheit' );
	$liste   = get_posts( array( 'post_type' => 'kp_person', 'post_status' => array( 'publish', 'private' ), 'numberposts' => -1, 'meta_key' => 'kp_nachname', 'orderby' => 'meta_value', 'order' => 'ASC' ) );
	if ( $einheit ) {
		$liste = array_filter( $liste, static fn( $p ) => (int) kp_m( $p->ID, 'kp_einheit' ) === $einheit );
	}
	if ( '' !== $suche ) {
		$s     = kp_schluessel( $suche );
		$liste = array_filter( $liste, static fn( $p ) => str_contains( kp_schluessel( $p->post_title . ' ' . kp_m( $p->ID, 'kp_funktion' ) . ' ' . kp_m( $p->ID, 'kp_telefon' ) . ' ' . kp_m( $p->ID, 'kp_kurzwahl' ) . ' ' . kp_m( $p->ID, 'kp_raum' ) ), $s ) );
	}
	$einheiten = array();
	foreach ( get_posts( array( 'post_type' => 'kp_einheit', 'post_status' => array( 'publish', 'private' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $e ) {
		$einheiten[ $e->ID ] = $e->post_title;
	}
	$html  = '<form class="kp-filterformular" method="get" aria-label="Telefonverzeichnis durchsuchen"><div class="kp-feld"><label for="kp-tv-q">Name, Aufgabe, Nummer oder Raum</label><input type="search" id="kp-tv-q" name="q" value="' . esc_attr( $suche ) . '"></div>';
	$html .= kp_auswahl( 'kp-tv-e', 'einheit', 'Organisationseinheit', 'Alle', $einheiten, $einheit ? (string) $einheit : '' );
	$html .= '<div class="kp-feld kp-feld--knopf"><button type="submit" class="kp-knopf">Suchen</button></div></form>';
	if ( ! $liste ) {
		return $html . '<p class="kp-anzahl">Niemand gefunden.</p>';
	}
	$html .= '<div class="kp-tabelle" role="region" aria-labelledby="kp-tv-titel" tabindex="0"><table><caption id="kp-tv-titel">Telefonverzeichnis: ' . count( $liste ) . ' Einträge</caption>';
	$html .= '<thead><tr><th scope="col">Name</th><th scope="col">Funktion</th><th scope="col">Organisationseinheit</th><th scope="col">Telefon</th><th scope="col">Kurzwahl</th><th scope="col">Raum</th><th scope="col">E-Mail</th></tr></thead><tbody>';
	foreach ( $liste as $p ) {
		$e     = kp_verknuepft( $p->ID, 'kp_einheit' );
		$html .= '<tr><th scope="row"><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( kp_m( $p->ID, 'kp_nachname' ) . ', ' . kp_m( $p->ID, 'kp_vorname' ) ) . '</a>' . kp_intern_etikett( $p ) . '</th>';
		$html .= '<td>' . esc_html( kp_m( $p->ID, 'kp_funktion' ) ) . '</td><td>' . ( $e ? esc_html( $e->post_title ) : '' ) . '</td><td>' . kp_tel( kp_m( $p->ID, 'kp_telefon' ) ) . '</td><td>' . esc_html( kp_m( $p->ID, 'kp_kurzwahl' ) ) . '</td><td>' . esc_html( kp_m( $p->ID, 'kp_raum' ) ) . '</td><td>' . kp_mail( kp_m( $p->ID, 'kp_email' ) ) . '</td></tr>';
	}
	return $html . '</tbody></table></div><p class="kp-hinweis-klein">Einträge mit „Intern“ stehen nur im Intranet, nicht auf der Website.</p>';
}

/** Wissensdatenbank: Suche, Bereiche, Fragen als aufklappbare Antworten. */
function kp_archiv_wissen( ?WP_Term $bereich = null ): string {
	$suche = kp_get( 'q' );
	$args  = array( 'post_type' => 'kp_wissen', 'post_status' => array( 'private' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' );
	if ( $bereich ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'kp_wissensbereich', 'field' => 'term_id', 'terms' => $bereich->term_id ) );
	}
	$liste = get_posts( $args );
	if ( '' !== $suche ) {
		$s     = kp_schluessel( $suche );
		$liste = array_filter( $liste, static fn( $p ) => str_contains( kp_schluessel( $p->post_title . ' ' . wp_strip_all_tags( $p->post_content ) ), $s ) );
	}
	$html  = kp_kopf( $bereich ? 'Wissensdatenbank: ' . $bereich->name : 'Wissensdatenbank', 'Antworten auf häufige Fragen aus dem Arbeitsalltag.' );
	$html .= '<form class="kp-filterformular" method="get" action="' . esc_url( get_post_type_archive_link( 'kp_wissen' ) ) . '" aria-label="Wissensdatenbank durchsuchen"><div class="kp-feld"><label for="kp-wi-q">Frage oder Stichwort</label><input type="search" id="kp-wi-q" name="q" value="' . esc_attr( $suche ) . '"></div><div class="kp-feld kp-feld--knopf"><button type="submit" class="kp-knopf">Suchen</button></div></form>';
	$html .= '<nav class="kp-reiter" aria-label="Bereiche der Wissensdatenbank"><ul><li><a href="' . esc_url( get_post_type_archive_link( 'kp_wissen' ) ) . '"' . ( ! $bereich ? ' aria-current="page"' : '' ) . '>Alle</a></li>';
	foreach ( get_terms( array( 'taxonomy' => 'kp_wissensbereich', 'hide_empty' => false ) ) as $b ) {
		$html .= '<li><a href="' . esc_url( get_term_link( $b ) ) . '"' . ( $bereich && $bereich->term_id === $b->term_id ? ' aria-current="page"' : '' ) . '>' . esc_html( $b->name ) . '</a></li>';
	}
	$html .= '</ul></nav><p class="kp-anzahl"><strong>' . count( $liste ) . ' Artikel</strong></p>';
	foreach ( $liste as $p ) {
		$html .= '<details class="kp-frage"><summary>' . esc_html( get_the_title( $p ) ) . '</summary><div>' . wp_kses_post( wpautop( kp_kurztext( $p, 60 ) ) ) . '<p><a href="' . esc_url( get_permalink( $p ) ) . '">Ganzen Artikel lesen<span class="screen-reader-text">: ' . esc_html( get_the_title( $p ) ) . '</span></a></p></div></details>';
	}
	return $html;
}

/** Checkliste (z. B. „Neu im Haus“) mit gespeichertem Fortschritt je Person. */
function kp_checkliste_html(): string {
	$seite    = get_queried_object_id();
	$aufgaben = kp_zeilen( $seite, 'kp_aufgaben' );
	if ( ! $aufgaben ) {
		return '';
	}
	$erledigt = array_map( 'intval', (array) get_user_meta( get_current_user_id(), 'kp_checkliste_' . $seite, true ) );
	$fertig   = count( array_intersect( array_keys( $aufgaben ), $erledigt ) );
	$html     = '<form id="checkliste" class="kp-checkliste" method="post" action="' . esc_url( get_permalink( $seite ) ) . '">';
	if ( kp_get( 'gespeichert' ) ) {
		$html .= '<p class="kp-erfolg" role="status">Ihr Fortschritt ist gespeichert.</p>';
	}
	$html .= '<p><label for="kp-fortschritt">Fortschritt: ' . $fertig . ' von ' . count( $aufgaben ) . ' erledigt</label><br><progress id="kp-fortschritt" max="' . count( $aufgaben ) . '" value="' . $fertig . '">' . $fertig . ' von ' . count( $aufgaben ) . '</progress></p>';
	$html .= '<fieldset><legend>Ihre Aufgaben in den ersten Wochen</legend><ul class="kp-liste-schlicht">';
	foreach ( $aufgaben as $i => $aufgabe ) {
		$html .= '<li><input type="checkbox" id="kp-aufgabe-' . $i . '" name="erledigt[]" value="' . $i . '"' . checked( in_array( $i, $erledigt, true ), true, false ) . '> <label for="kp-aufgabe-' . $i . '">' . esc_html( $aufgabe ) . '</label></li>';
	}
	$html .= '</ul></fieldset>' . wp_nonce_field( 'kp_checkliste_' . $seite, 'kp_checkliste_nonce', true, false );
	return $html . '<input type="hidden" name="kp_checkliste" value="' . $seite . '"><button type="submit" class="kp-knopf">Fortschritt speichern</button></form>';
}

/** Richtlinien, Vorlagen, Formulare (geschützte Dateien). */
function kp_dokumente_html(): string {
	$dateien = kp_interne_dateien();
	if ( ! $dateien ) {
		return '<p>Keine Dateien.</p>';
	}
	$gruppen = array();
	foreach ( $dateien as $d ) {
		$gruppen[ $d['gruppe'] ][] = $d;
	}
	$html = '';
	foreach ( $gruppen as $gruppe => $liste ) {
		$html .= '<h2>' . esc_html( $gruppe ) . '</h2><ul class="kp-dateiliste">';
		foreach ( $liste as $d ) {
			$pfad   = kp_interner_ordner() . '/' . $d['datei'];
			$groesse = is_readable( $pfad ) ? size_format( (int) filesize( $pfad ), 0 ) : '';
			$html  .= '<li>' . kp_symbol( 'datei' ) . '<div><a href="' . esc_url( home_url( '/intranet/datei/' . $d['datei'] ) ) . '">' . esc_html( $d['titel'] ) . '</a> <span class="kp-dateiinfo">(PDF, ' . esc_html( $groesse ) . ')</span><p>' . esc_html( $d['text'] ) . '</p></div></li>';
		}
		$html .= '</ul>';
	}
	return $html . '<p class="kp-hinweis-klein">Diese Dateien liegen außerhalb des öffentlichen Upload-Ordners. Ohne Anmeldung leitet ihre Adresse zur Anmeldeseite.</p>';
}

/** Interne Seite eines Fachbereichs: Personen, Meldungen, Wissen, Stellen. */
function kp_fachbereich_intern_html( string $slug ): string {
	$begriff = get_term_by( 'slug', $slug, 'kp_fachbereich' );
	if ( ! $begriff ) {
		return '';
	}
	$steuer   = array( array( 'taxonomy' => 'kp_fachbereich', 'field' => 'term_id', 'terms' => $begriff->term_id ) );
	$personen = get_posts( array( 'post_type' => 'kp_person', 'post_status' => array( 'publish', 'private' ), 'numberposts' => -1, 'meta_key' => 'kp_nachname', 'orderby' => 'meta_value', 'order' => 'ASC', 'tax_query' => $steuer ) );
	$wissen   = get_posts( array( 'post_type' => 'kp_wissen', 'post_status' => array( 'private' ), 'numberposts' => -1, 'tax_query' => $steuer ) );
	$meld     = get_posts( array( 'post_type' => 'kp_meldung', 'post_status' => array( 'private' ), 'numberposts' => 5, 'tax_query' => $steuer ) );
	$html     = '<p><a href="' . esc_url( get_term_link( $begriff ) ) . '">Öffentliche Seite des Fachbereichs auf der Website</a></p>';
	$html    .= kp_abschnitt( 'Meldungen aus dem Fachbereich', $meld ? '<ul>' . implode( '', array_map( static fn( $p ) => '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $p->post_title ) . '</a> (' . esc_html( get_the_date( 'd.m.Y', $p ) ) . ')</li>', $meld ) ) . '</ul>' : '<p>Keine aktuellen Meldungen.</p>', 'fb-meldungen' );
	$html    .= kp_abschnitt( 'Wissen und Arbeitshilfen', $wissen ? '<ul>' . implode( '', array_map( static fn( $p ) => '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $p->post_title ) . '</a></li>', $wissen ) ) . '</ul>' : '<p>Noch keine Artikel.</p>', 'fb-wissen' );
	$html    .= kp_abschnitt( 'Team', $personen ? '<ul class="kp-karten">' . implode( '', array_map( static fn( $p ) => kp_person_karte( $p, 3, true ), $personen ) ) . '</ul>' : '', 'fb-team' );
	return $html;
}

/** Übersicht aller Fachbereichsseiten im Intranet. */
function kp_fachbereiche_liste_html(): string {
	$seite = get_queried_object_id();
	$liste = get_posts( array( 'post_type' => 'kp_intranet', 'post_status' => array( 'private' ), 'post_parent' => $seite, 'numberposts' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
	if ( ! $liste ) {
		return '';
	}
	return '<ul class="kp-karten">' . implode( '', array_map( static fn( $p ) => '<li class="kp-karte"><h2><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $p->post_title ) . '</a></h2><p>' . esc_html( kp_kurztext( $p, 20 ) ) . '</p></li>', $liste ) ) . '</ul>';
}
