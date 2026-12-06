<?php
/**
 * Serverseitige Ansichten der Website. Jede Funktion gibt fertiges, zugängliches HTML zurück
 * und funktioniert ohne JavaScript. Die Blöcke in bloecke.php rufen sie auf.
 */

defined( 'ABSPATH' ) || exit;

/* ---------------------------------------------------------------------------------------
 * Suche
 * ------------------------------------------------------------------------------------- */

/** Suchfeld mit Vorschlägen; optional groß (Startseite) und mit Filtern (Suchseite). */
function kp_suchformular( array $o = array() ): string {
	static $nr = 0;
	++$nr;
	$id     = 'kp-suche-' . $nr;
	$gross  = ! empty( $o['gross'] );
	$filter = ! empty( $o['filter'] );
	$name   = $o['name'] ?? 'Website durchsuchen';
	$html   = '<form class="kp-suchformular' . ( $gross ? ' kp-suchformular--gross' : '' ) . '" role="search" aria-label="' . esc_attr( $name ) . '" action="' . esc_url( home_url( '/' ) ) . '" method="get">';
	$html  .= '<div class="kp-feld kp-feld--suche"><label for="' . $id . '">' . esc_html( $o['label'] ?? 'Suchbegriff' ) . '</label>';
	$hilfe  = '';
	if ( $gross ) {
		$html .= '<p class="kp-hilfe" id="' . $id . '-hilfe">Zum Beispiel: Auto anmelden, Elterngeld, Bauantrag</p>';
		$hilfe = ' aria-describedby="' . $id . '-hilfe"';
	}
	$html .= '<div class="kp-suchzeile"><input type="search" id="' . $id . '" name="s" value="' . esc_attr( get_search_query( false ) ) . '" list="kp-vorschlaege" autocomplete="off"' . $hilfe . '>';
	$html .= '<button type="submit" class="kp-knopf">' . kp_symbol( 'suche' ) . '<span>Suchen</span></button></div></div>';
	if ( $filter ) {
		$html .= '<fieldset class="kp-filter"><legend>Suche eingrenzen</legend>';
		$html .= kp_auswahl( $id . '-typ', 'typ', 'Bereich', 'Alle Bereiche', array_map( static fn( $b ) => $b[0], kp_suchbereiche() ), kp_get( 'typ' ) );
		$html .= kp_auswahl( $id . '-ll', 'lebenslage', 'Lebenslage', 'Alle Lebenslagen', kp_begriffe_auswahl( 'kp_lebenslage' ), kp_get( 'lebenslage' ) );
		$html .= kp_auswahl( $id . '-fb', 'fachbereich', 'Fachbereich', 'Alle Fachbereiche', kp_begriffe_auswahl( 'kp_fachbereich' ), kp_get( 'fachbereich' ) );
		$html .= '</fieldset>';
	}
	$html .= '</form>';
	if ( kp_statisch() ) {
		$html .= '<p class="kp-hinweis-statisch">Statische Vorschau: Die Suche arbeitet nur in der laufenden Installation. Alle Dienstleistungen stehen in der Liste <a href="' . esc_url( home_url( '/dienstleistungen/' ) ) . '">Dienstleistungen von A bis Z</a>.</p>';
	}
	return $html . kp_vorschlagsliste();
}

/** datalist mit Suchvorschlägen (einmal je Seite). */
function kp_vorschlagsliste(): string {
	static $ausgegeben = false;
	if ( $ausgegeben ) {
		return '';
	}
	$ausgegeben = true;
	$html       = '<datalist id="kp-vorschlaege">';
	foreach ( kp_wortschatz() as $wort ) {
		$html .= '<option value="' . esc_attr( $wort ) . '"></option>';
	}
	return $html . '</datalist>';
}

/** Ein Auswahlfeld mit Beschriftung. */
function kp_auswahl( string $id, string $name, string $label, string $leer, array $optionen, string $wert ): string {
	$html = '<div class="kp-feld"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"><option value="">' . esc_html( $leer ) . '</option>';
	foreach ( $optionen as $schluessel => $text ) {
		$html .= '<option value="' . esc_attr( (string) $schluessel ) . '"' . selected( $wert, (string) $schluessel, false ) . '>' . esc_html( $text ) . '</option>';
	}
	return $html . '</select></div>';
}

function kp_begriffe_auswahl( string $taxonomie ): array {
	$liste = array();
	foreach ( get_terms( array( 'taxonomy' => $taxonomie, 'hide_empty' => false ) ) as $b ) {
		$liste[ $b->slug ] = $b->name;
	}
	return $liste;
}

/** Häufige Suchen als Verweise. */
function kp_beliebte_suchen_html(): string {
	if ( kp_statisch() ) {
		return '';
	}
	$begriffe = array( 'Auto anmelden', 'Führerschein', 'Elterngeld', 'Wohngeld', 'Bauantrag', 'Sperrmüll' );
	$html     = '<div class="kp-beliebt"><h2 class="kp-beliebt-titel">Oft gesucht</h2><ul>';
	foreach ( $begriffe as $b ) {
		$html .= '<li><a href="' . esc_url( add_query_arg( 's', rawurlencode( $b ), home_url( '/' ) ) ) . '">' . esc_html( $b ) . '</a></li>';
	}
	return $html . '</ul></div>';
}

/** Suchseite: Formular, Trefferliste, Vorschlag bei null Treffern. */
function kp_suche_html(): string {
	global $wp_query;
	$begriff = get_search_query( false );
	$html    = '<h1>Suche</h1>' . kp_suchformular( array( 'filter' => true, 'name' => 'Website durchsuchen', 'label' => 'Wonach suchen Sie?' ) );
	if ( '' === trim( $begriff ) ) {
		return $html . '<p>Bitte geben Sie einen Suchbegriff ein.</p>' . kp_beliebte_suchen_html();
	}
	$anzahl = (int) $wp_query->found_posts;
	$html  .= '<p class="kp-anzahl"><strong>' . esc_html( number_format_i18n( $anzahl ) ) . ' ' . ( 1 === $anzahl ? 'Treffer' : 'Treffer' ) . '</strong> für „' . esc_html( $begriff ) . '“</p>';
	if ( 0 === $anzahl ) {
		$vorschlag = kp_meinten_sie( $begriff );
		if ( $vorschlag ) {
			$html .= '<p class="kp-vorschlag">Meinten Sie <a href="' . esc_url( add_query_arg( 's', rawurlencode( $vorschlag ), home_url( '/' ) ) ) . '">' . esc_html( $vorschlag ) . '</a>?</p>';
		}
		$html .= '<h2>Tipps</h2><ul><li>Prüfen Sie die Schreibweise.</li><li>Verwenden Sie ein allgemeineres Wort, zum Beispiel „Auto“ statt „Zulassungsbescheinigung“.</li><li>Sehen Sie in der Liste <a href="' . esc_url( get_post_type_archive_link( 'kp_dienstleistung' ) ) . '">Dienstleistungen von A bis Z</a> nach.</li></ul>';
		return $html;
	}
	$html .= '<ol class="kp-treffer">';
	while ( $wp_query->have_posts() ) {
		$wp_query->the_post();
		$post  = get_post();
		$html .= '<li><p class="kp-treffer-typ">' . esc_html( kp_typ_name( $post->post_type ) ) . kp_intern_etikett( $post ) . '</p>';
		$html .= '<h2 class="kp-treffer-titel"><a href="' . esc_url( get_permalink( $post ) ) . '">' . kp_hervorheben( get_the_title( $post ), $begriff ) . '</a></h2>';
		$html .= '<p>' . kp_hervorheben( kp_kurztext( $post, 30 ), $begriff ) . '</p></li>';
	}
	wp_reset_postdata();
	$html .= '</ol>';
	$seiten = paginate_links(
		array(
			'type'      => 'list',
			'prev_text' => 'Vorherige Seite',
			'next_text' => 'Nächste Seite',
			'total'     => (int) $wp_query->max_num_pages,
		)
	);
	if ( $seiten ) {
		$html .= '<nav class="kp-seiten" aria-label="Seiten der Trefferliste">' . $seiten . '</nav>';
	}
	return $html;
}

/* ---------------------------------------------------------------------------------------
 * Startseite
 * ------------------------------------------------------------------------------------- */

function kp_lebenslagen_html(): string {
	$begriffe = get_terms( array( 'taxonomy' => 'kp_lebenslage', 'hide_empty' => false, 'meta_key' => 'kp_reihenfolge', 'orderby' => 'meta_value_num', 'order' => 'ASC' ) );
	if ( is_wp_error( $begriffe ) || ! $begriffe ) {
		return '';
	}
	$html = '<ul class="kp-kacheln">';
	foreach ( $begriffe as $b ) {
		$html .= '<li class="kp-kachel"><a href="' . esc_url( get_term_link( $b ) ) . '">' . kp_symbol( (string) get_term_meta( $b->term_id, 'kp_symbol', true ) ) . '<span>' . esc_html( $b->name ) . '<small>' . esc_html( sprintf( '%d Dienstleistungen', $b->count ) ) . '</small></span></a></li>';
	}
	return $html . '</ul>';
}

function kp_top_dienstleistungen_html(): string {
	$liste = get_posts( array( 'post_type' => 'kp_dienstleistung', 'post_status' => 'publish', 'numberposts' => 6, 'meta_key' => 'kp_top', 'meta_value' => '1', 'orderby' => 'title', 'order' => 'ASC' ) );
	$html  = '<ul class="kp-karten kp-karten--dienst">';
	foreach ( $liste as $p ) {
		$html .= '<li class="kp-karte"><h3><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $p->post_title ) . '</a></h3><p>' . esc_html( kp_kurztext( $p, 14 ) ) . '</p></li>';
	}
	return $html . '</ul>';
}

/** Kommende Veranstaltungen. */
function kp_termine_html( int $anzahl = 3, bool $intern = false, int $stufe = 3 ): string {
	$liste = get_posts(
		array(
			'post_type'   => 'kp_veranstaltung',
			'post_status' => kp_status( $intern ),
			'numberposts' => $anzahl,
			'meta_key'    => 'kp_beginn',
			'orderby'     => 'meta_value',
			'order'       => 'ASC',
			'meta_query'  => array( array( 'key' => 'kp_beginn', 'value' => wp_date( 'Y-m-d' ), 'compare' => '>=' ) ),
		)
	);
	if ( ! $liste ) {
		return '<p>Zurzeit sind keine Termine eingetragen.</p>';
	}
	$html = '<ul class="kp-termine">';
	foreach ( $liste as $p ) {
		$html .= '<li>' . kp_termin_html( $p, $stufe ) . '</li>';
	}
	return $html . '</ul>';
}

function kp_termin_html( WP_Post $p, int $stufe = 3 ): string {
	$t = kp_zeitpunkt( kp_m( $p->ID, 'kp_beginn' ) );
	if ( ! $t ) {
		return '';
	}
	$ts       = $t->getTimestamp();
	$standort = kp_verknuepft( $p->ID, 'kp_standort' );
	$ort      = kp_m( $p->ID, 'kp_ort' ) ?: ( $standort ? $standort->post_title : '' );
	$html     = '<div class="kp-termin"><time class="kp-datumskachel" datetime="' . esc_attr( $t->format( DATE_ATOM ) ) . '"><span class="kp-tag" aria-hidden="true">' . esc_html( wp_date( 'j', $ts ) ) . '</span><span class="kp-monat" aria-hidden="true">' . esc_html( wp_date( 'M', $ts ) ) . '</span><span class="screen-reader-text">' . esc_html( wp_date( 'l, j. F Y', $ts ) ) . '</span></time>';
	$html    .= '<div><h' . $stufe . ' class="kp-termin-titel"><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $p->post_title ) . '</a>' . kp_intern_etikett( $p ) . '</h' . $stufe . '>';
	$html    .= '<p class="kp-meta">' . esc_html( wp_date( 'l, d.m.Y, H:i', $ts ) ) . ' Uhr' . ( $ort ? ' · ' . esc_html( $ort ) : '' ) . '</p></div></div>';
	return $html;
}

/* ---------------------------------------------------------------------------------------
 * Bausteine für Einzelansichten
 * ------------------------------------------------------------------------------------- */

/** Beschreibungsliste aus [Begriff => HTML]; leere Werte entfallen. */
function kp_eckdaten( array $zeilen, string $klasse = 'kp-eckdaten' ): string {
	$zeilen = array_filter( $zeilen, static fn( $wert ) => '' !== trim( (string) $wert ) );
	if ( ! $zeilen ) {
		return '';
	}
	$html = '<dl class="' . esc_attr( $klasse ) . '">';
	foreach ( $zeilen as $begriff => $wert ) {
		$html .= '<div><dt>' . esc_html( $begriff ) . '</dt><dd>' . $wert . '</dd></div>';
	}
	return $html . '</dl>';
}

function kp_liste_html( array $eintraege, string $klasse = '' ): string {
	if ( ! $eintraege ) {
		return '';
	}
	return '<ul' . ( $klasse ? ' class="' . esc_attr( $klasse ) . '"' : '' ) . '><li>' . implode( '</li><li>', array_map( 'esc_html', $eintraege ) ) . '</li></ul>';
}

function kp_abschnitt( string $titel, string $inhalt, string $id = '' ): string {
	if ( '' === trim( wp_strip_all_tags( $inhalt, true ) ) && ! str_contains( $inhalt, '<a ' ) ) {
		return '';
	}
	$id = $id ?: 'abschnitt-' . sanitize_title( $titel );
	return '<section class="kp-abschnitt-text" aria-labelledby="' . esc_attr( $id ) . '"><h2 id="' . esc_attr( $id ) . '">' . esc_html( $titel ) . '</h2>' . $inhalt . '</section>';
}

function kp_anschrift_html( ?WP_Post $standort ): string {
	if ( ! $standort ) {
		return '';
	}
	$id = $standort->ID;
	return '<a href="' . esc_url( get_permalink( $standort ) ) . '">' . esc_html( $standort->post_title ) . '</a><br>' . esc_html( kp_m( $id, 'kp_strasse' ) ) . '<br>' . esc_html( trim( kp_m( $id, 'kp_plz' ) . ' ' . kp_m( $id, 'kp_ort' ) ) );
}

/** Karte einer Ansprechperson. */
function kp_person_karte( WP_Post $p, int $stufe = 3, bool $intern = false ): string {
	$einheit = kp_verknuepft( $p->ID, 'kp_einheit' );
	$html    = '<li class="kp-karte kp-person"><h' . $stufe . '><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $p->post_title ) . '</a>' . kp_intern_etikett( $p ) . '</h' . $stufe . '>';
	$html   .= kp_eckdaten(
		array(
			'Funktion'             => esc_html( kp_m( $p->ID, 'kp_funktion' ) ),
			'Organisationseinheit' => $einheit ? esc_html( $einheit->post_title ) : '',
			'Telefon'              => kp_tel( kp_m( $p->ID, 'kp_telefon' ) ),
			'E-Mail'               => kp_mail( kp_m( $p->ID, 'kp_email' ) ),
			'Kurzwahl'             => $intern ? esc_html( kp_m( $p->ID, 'kp_kurzwahl' ) ) : '',
		),
		'kp-eckdaten kp-eckdaten--knapp'
	);
	return $html . '</li>';
}

/** Kasten einer Organisationseinheit (Zuständige Stelle). */
function kp_einheit_kasten( WP_Post $e ): string {
	$standort = kp_verknuepft( $e->ID, 'kp_standort' );
	$html     = '<div class="kp-kasten"><h3><a href="' . esc_url( get_permalink( $e ) ) . '">' . esc_html( $e->post_title ) . '</a></h3>';
	$html    .= kp_eckdaten(
		array(
			'Anschrift'      => kp_anschrift_html( $standort ),
			'Telefon'        => kp_tel( kp_m( $e->ID, 'kp_telefon' ) ),
			'E-Mail'         => kp_mail( kp_m( $e->ID, 'kp_email' ) ),
			'Öffnungszeiten' => kp_liste_html( kp_zeilen( $e->ID, 'kp_oeffnungszeiten' ), 'kp-liste-schlicht' ),
		)
	);
	return $html . '</div>';
}

function kp_dienstliste( array $liste ): string {
	if ( ! $liste ) {
		return '';
	}
	$html = '<ul class="kp-dienstliste">';
	foreach ( $liste as $p ) {
		$html .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $p->post_title ) . '</a><p>' . esc_html( kp_kurztext( $p, 18 ) ) . '</p></li>';
	}
	return $html . '</ul>';
}

/** Einträge eines Typs, die über ein Verweisfeld auf $id zeigen. */
function kp_verweisende( string $typ, string $feld, int $id, bool $intern = false ): array {
	$alle = get_posts( array( 'post_type' => $typ, 'post_status' => kp_status( $intern ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
	return array_values( array_filter( $alle, static fn( $p ) => in_array( $id, kp_ids( $p->ID, $feld ), true ) ) );
}

function kp_stand_html( WP_Post $p ): string {
	return '<p class="kp-stand">Stand: ' . esc_html( get_the_modified_date( 'd.m.Y', $p ) ) . ' · Beispieldaten, erfunden</p>';
}

/** Übersichtskarte (SVG, erfunden) mit nummerierten Standorten. */
function kp_karte_svg( array $standorte, int $hervor = 0 ): string {
	static $nr = 0;
	++$nr;
	$t    = 'kp-karte-' . $nr . '-titel';
	$d    = 'kp-karte-' . $nr . '-text';
	$svg  = '<svg class="kp-karte" viewBox="0 0 600 400" role="img" aria-labelledby="' . $t . ' ' . $d . '" xmlns="http://www.w3.org/2000/svg">';
	$svg .= '<title id="' . $t . '">Übersichtskarte des Landkreises Lindenheide (erfunden)</title>';
	$svg .= '<desc id="' . $d . '">Schematische Karte mit ' . count( $standorte ) . ' nummerierten Standorten. Dieselben Standorte stehen mit Anschrift in der Liste.</desc>';
	$svg .= '<path d="M62 92 L178 44 L318 66 L468 34 L560 118 L546 252 L474 362 L302 372 L168 340 L72 282 Z" fill="#e4eee1" stroke="#6b7b7e" stroke-width="2"/>';
	$svg .= '<path d="M40 236 C150 204 222 266 322 224 S482 164 590 206" fill="none" stroke="#8cbad8" stroke-width="7" stroke-linecap="round"/>';
	$svg .= '<g fill="#4a5659" font-size="15" font-family="system-ui, sans-serif"><text x="292" y="150">Haselfurt</text><text x="442" y="294">Birkhain</text><text x="166" y="188">Fliederstedt</text><text x="430" y="110">Wacholderau</text></g>';
	foreach ( array_values( $standorte ) as $i => $s ) {
		$x     = (float) kp_m( $s->ID, 'kp_karte_x' ) * 6;
		$y     = (float) kp_m( $s->ID, 'kp_karte_y' ) * 4;
		$farbe = ( $hervor && $hervor !== $s->ID ) ? '#5a6a6d' : '#0b5866';
		$svg  .= '<circle cx="' . $x . '" cy="' . $y . '" r="15" fill="' . $farbe . '" stroke="#fff" stroke-width="3"/><text x="' . $x . '" y="' . ( $y + 5 ) . '" text-anchor="middle" font-size="15" font-weight="700" fill="#fff" font-family="system-ui, sans-serif">' . ( $i + 1 ) . '</text>';
	}
	return $svg . '</svg>';
}

/* ---------------------------------------------------------------------------------------
 * Einzelansichten (Block „Angaben“): $teil = vor | nach dem Haupttext
 * ------------------------------------------------------------------------------------- */

function kp_details_html( string $teil ): string {
	if ( ! is_singular() ) {
		return '';
	}
	$p  = get_queried_object();
	$id = $p->ID;
	$intern = kp_darf_intranet();

	switch ( $p->post_type . ':' . $teil ) {
		case 'kp_dienstleistung:vor':
			$termin = kp_m( $id, 'kp_termin_url' );
			$online = kp_m( $id, 'kp_online_url' );
			$html   = '<section class="kp-blick" aria-labelledby="kp-blick"><h2 id="kp-blick">Auf einen Blick</h2>';
			$html  .= kp_eckdaten(
				array(
					'Kosten'            => esc_html( kp_m( $id, 'kp_kosten' ) ),
					'Bearbeitungsdauer' => esc_html( kp_m( $id, 'kp_dauer' ) ),
					'Online beantragen' => $online ? 'Ja' : 'Nein, nur vor Ort oder schriftlich',
					'Termin'            => $termin ? 'Online buchbar' : 'Ohne Termin oder nach Vereinbarung',
				)
			);
			if ( $termin || $online ) {
				$html .= '<div class="kp-knoepfe">';
				if ( $termin ) {
					$html .= '<a class="kp-knopf" href="' . esc_url( $termin ) . '">' . kp_symbol( 'kalender' ) . '<span>Termin online buchen</span></a>';
				}
				if ( $online ) {
					$html .= '<a class="kp-knopf kp-knopf--zweit" href="' . esc_url( $online ) . '">Online beantragen</a>';
				}
				$html .= '</div><p class="kp-hinweis-klein">Die Knöpfe führen zum Terminsystem und zum Antragsportal der Verwaltung. Im Prototyp sind das Muster-Adressen.</p>';
			}
			return $html . '</section>';

		case 'kp_dienstleistung:nach':
			$html    = kp_abschnitt( 'Voraussetzungen', kp_liste_html( kp_zeilen( $id, 'kp_voraussetzungen' ) ) );
			$html   .= kp_abschnitt( 'Welche Unterlagen brauche ich?', kp_liste_html( kp_zeilen( $id, 'kp_unterlagen' ), 'kp-liste-haken' ) );
			$html   .= kp_abschnitt( 'Fristen', kp_m( $id, 'kp_fristen' ) ? '<p>' . esc_html( kp_m( $id, 'kp_fristen' ) ) . '</p>' : '' );
			$einheit = kp_verknuepft( $id, 'kp_einheit' );
			$html   .= kp_abschnitt( 'Zuständige Stelle', $einheit ? kp_einheit_kasten( $einheit ) : '' );
			$personen = array_filter( array_map( 'get_post', kp_ids( $id, 'kp_personen' ) ), 'kp_sichtbar' );
			$html    .= kp_abschnitt( 'Ansprechpersonen', $personen ? '<ul class="kp-karten">' . implode( '', array_map( static fn( $x ) => kp_person_karte( $x ), $personen ) ) . '</ul>' : '' );
			$html    .= kp_abschnitt( 'Rechtsgrundlagen', kp_liste_html( kp_zeilen( $id, 'kp_rechtsgrundlage' ) ) );
			$lagen    = get_the_terms( $id, 'kp_lebenslage' );
			if ( $lagen && ! is_wp_error( $lagen ) ) {
				$html .= '<p class="kp-passt">Passt zu: ' . implode( ', ', array_map( static fn( $b ) => '<a href="' . esc_url( get_term_link( $b ) ) . '">' . esc_html( $b->name ) . '</a>', $lagen ) ) . '</p>';
			}
			return $html . kp_stand_html( $p );

		case 'kp_person:vor':
			$einheit  = kp_verknuepft( $id, 'kp_einheit' );
			$standort = kp_verknuepft( $id, 'kp_standort' );
			$html     = '<div class="kp-visitenkarte">' . ( 'private' === $p->post_status ? '<p>' . kp_etikett( 'Nur im Intranet sichtbar', 'intern' ) . '</p>' : '' );
			$html    .= kp_eckdaten(
				array(
					'Funktion'             => esc_html( kp_m( $id, 'kp_funktion' ) ),
					'Organisationseinheit' => $einheit ? '<a href="' . esc_url( get_permalink( $einheit ) ) . '">' . esc_html( $einheit->post_title ) . '</a>' : '',
					'Telefon'              => kp_tel( kp_m( $id, 'kp_telefon' ) ),
					'E-Mail'               => kp_mail( kp_m( $id, 'kp_email' ) ),
					'Raum'                 => esc_html( kp_m( $id, 'kp_raum' ) ),
					'Standort'             => kp_anschrift_html( $standort ),
					'Sprechzeiten'         => kp_liste_html( kp_zeilen( $id, 'kp_sprechzeiten' ), 'kp-liste-schlicht' ),
				)
			);
			if ( $intern ) {
				$vertretung = kp_verknuepft( $id, 'kp_vertretung' );
				$html      .= '<h2 class="kp-intern-titel">Intern ' . kp_etikett( 'Intern', 'intern' ) . '</h2>' . kp_eckdaten(
					array(
						'Kurzwahl'   => esc_html( kp_m( $id, 'kp_kurzwahl' ) ),
						'Vertretung' => $vertretung ? '<a href="' . esc_url( get_permalink( $vertretung ) ) . '">' . esc_html( $vertretung->post_title ) . '</a>' : '',
					)
				);
			}
			return $html . '</div>';

		case 'kp_person:nach':
			return kp_abschnitt( 'Zuständig für', kp_dienstliste( kp_verweisende( 'kp_dienstleistung', 'kp_personen', $id ) ) ) . kp_stand_html( $p );

		case 'kp_einheit:vor':
			$leitung  = kp_verknuepft( $id, 'kp_leitung' );
			$standort = kp_verknuepft( $id, 'kp_standort' );
			$art      = kp_m( $id, 'kp_art' );
			$html     = $art ? '<p class="kp-meta">' . esc_html( $art ) . ( kp_m( $id, 'kp_kurzname' ) ? ' · Kurzbezeichnung ' . esc_html( kp_m( $id, 'kp_kurzname' ) ) : '' ) . '</p>' : '';
			return $html . '<div class="kp-kasten">' . kp_eckdaten(
				array(
					'Leitung'        => $leitung ? '<a href="' . esc_url( get_permalink( $leitung ) ) . '">' . esc_html( $leitung->post_title ) . '</a>' : '',
					'Telefon'        => kp_tel( kp_m( $id, 'kp_telefon' ) ),
					'E-Mail'         => kp_mail( kp_m( $id, 'kp_email' ) ),
					'Anschrift'      => kp_anschrift_html( $standort ),
					'Öffnungszeiten' => kp_liste_html( kp_zeilen( $id, 'kp_oeffnungszeiten' ), 'kp-liste-schlicht' ),
				)
			) . '</div>';

		case 'kp_einheit:nach':
			$kinder = get_posts( array( 'post_type' => 'kp_einheit', 'post_parent' => $id, 'post_status' => kp_status( $intern ), 'numberposts' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
			$html   = kp_abschnitt( 'Untergeordnete Stellen', $kinder ? '<ul>' . implode( '', array_map( static fn( $k ) => '<li><a href="' . esc_url( get_permalink( $k ) ) . '">' . esc_html( $k->post_title ) . '</a></li>', $kinder ) ) . '</ul>' : '' );
			$dienste = get_posts( array( 'post_type' => 'kp_dienstleistung', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => 'kp_einheit', 'meta_value' => (string) $id, 'orderby' => 'title', 'order' => 'ASC' ) );
			$html   .= kp_abschnitt( 'Dienstleistungen', kp_dienstliste( $dienste ) );
			$personen = get_posts( array( 'post_type' => 'kp_person', 'post_status' => kp_status( $intern ), 'numberposts' => -1, 'meta_key' => 'kp_einheit', 'meta_value' => (string) $id, 'orderby' => 'title', 'order' => 'ASC' ) );
			$html    .= kp_abschnitt( 'Ansprechpersonen', $personen ? '<ul class="kp-karten">' . implode( '', array_map( static fn( $x ) => kp_person_karte( $x, 3, $intern ), $personen ) ) . '</ul>' : '' );
			return $html . '<p><a href="' . esc_url( get_post_type_archive_link( 'kp_einheit' ) ) . '">Zum Organigramm der Verwaltung</a></p>' . kp_stand_html( $p );

		case 'kp_standort:vor':
			$alle = get_posts( array( 'post_type' => 'kp_standort', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
			$html = '<div class="kp-zweispaltig"><div class="kp-kasten">' . kp_eckdaten(
				array(
					'Anschrift'      => esc_html( kp_m( $id, 'kp_strasse' ) ) . '<br>' . esc_html( kp_m( $id, 'kp_plz' ) . ' ' . kp_m( $id, 'kp_ort' ) ),
					'Öffnungszeiten' => kp_liste_html( kp_zeilen( $id, 'kp_oeffnungszeiten' ), 'kp-liste-schlicht' ),
					'Bus und Bahn'   => esc_html( kp_m( $id, 'kp_oepnv' ) ),
					'Parken'         => esc_html( kp_m( $id, 'kp_parken' ) ),
				)
			) . '</div><figure class="kp-karte-rahmen">' . kp_karte_svg( $alle, $id ) . '<figcaption>Lage auf der Übersichtskarte (dunkel hervorgehoben). Karte erfunden.</figcaption></figure></div>';
			return $html . kp_abschnitt( 'Barrierefreiheit vor Ort', kp_liste_html( kp_zeilen( $id, 'kp_barrierefreiheit' ), 'kp-liste-haken' ) );

		case 'kp_standort:nach':
			$einheiten = get_posts( array( 'post_type' => 'kp_einheit', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => 'kp_standort', 'meta_value' => (string) $id, 'orderby' => 'title', 'order' => 'ASC' ) );
			return kp_abschnitt( 'Hier finden Sie', $einheiten ? '<ul>' . implode( '', array_map( static fn( $e ) => '<li><a href="' . esc_url( get_permalink( $e ) ) . '">' . esc_html( $e->post_title ) . '</a></li>', $einheiten ) ) . '</ul>' : '' ) . kp_stand_html( $p );

		case 'kp_veranstaltung:vor':
			$beginn   = kp_zeitpunkt( kp_m( $id, 'kp_beginn' ) );
			$ende     = kp_zeitpunkt( kp_m( $id, 'kp_ende' ) );
			$wann     = $beginn ? wp_date( 'l, d.m.Y, H:i', $beginn->getTimestamp() ) . ' Uhr' : '';
			if ( $beginn && $ende ) {
				$wann .= $beginn->format( 'Y-m-d' ) === $ende->format( 'Y-m-d' ) ? ' bis ' . wp_date( 'H:i', $ende->getTimestamp() ) . ' Uhr' : ' bis ' . wp_date( 'l, d.m.Y, H:i', $ende->getTimestamp() ) . ' Uhr';
			}
			$standort = kp_verknuepft( $id, 'kp_standort' );
			$veranst  = kp_verknuepft( $id, 'kp_veranstalter' );
			$html     = '<div class="kp-kasten">' . ( 'private' === $p->post_status ? '<p>' . kp_etikett( 'Interner Termin', 'intern' ) . '</p>' : '' ) . kp_eckdaten(
				array(
					'Wann'                => $beginn ? '<time datetime="' . esc_attr( $beginn->format( DATE_ATOM ) ) . '">' . esc_html( $wann ) . '</time>' : '',
					'Wo'                  => esc_html( kp_m( $id, 'kp_ort' ) ) . ( $standort ? '<br>' . kp_anschrift_html( $standort ) : '' ),
					'Veranstalter'        => $veranst ? '<a href="' . esc_url( get_permalink( $veranst ) ) . '">' . esc_html( $veranst->post_title ) . '</a>' : '',
					'Eintritt'            => esc_html( kp_m( $id, 'kp_eintritt' ) ),
					'Barrierefreiheit'    => esc_html( kp_m( $id, 'kp_barrierefrei' ) ),
				)
			);
			if ( kp_m( $id, 'kp_anmeldung_url' ) ) {
				$html .= '<p><a class="kp-knopf" href="' . esc_url( kp_m( $id, 'kp_anmeldung_url' ) ) . '">Zur Anmeldung</a></p>';
			}
			return $html . '</div>';

		case 'kp_stelle:vor':
			$frist   = kp_m( $id, 'kp_frist' );
			$vorbei  = $frist && $frist < wp_date( 'Y-m-d' );
			$ort     = kp_verknuepft( $id, 'kp_einsatzort' );
			$einheit = kp_verknuepft( $id, 'kp_einheit' );
			$html    = '<div class="kp-kasten">' . ( 'private' === $p->post_status ? '<p>' . kp_etikett( 'Interne Stellenausschreibung', 'intern' ) . '</p>' : '' ) . kp_eckdaten(
				array(
					'Kennziffer'      => esc_html( kp_m( $id, 'kp_kennziffer' ) ),
					'Bewerbungsfrist' => $frist ? esc_html( kp_datum( $frist ) ) . ( $vorbei ? ' ' . kp_etikett( 'abgelaufen', 'beendet' ) : '' ) : '',
					'Vergütung'       => esc_html( kp_m( $id, 'kp_entgelt' ) ),
					'Umfang'          => esc_html( kp_m( $id, 'kp_umfang' ) ),
					'Befristung'      => esc_html( kp_m( $id, 'kp_befristung' ) ),
					'Beginn'          => esc_html( kp_m( $id, 'kp_beginn_text' ) ),
					'Arbeitsort'      => $ort ? kp_anschrift_html( $ort ) : '',
					'Bereich'         => $einheit ? '<a href="' . esc_url( get_permalink( $einheit ) ) . '">' . esc_html( $einheit->post_title ) . '</a>' : '',
				)
			);
			if ( kp_m( $id, 'kp_bewerbung_url' ) && ! $vorbei ) {
				$html .= '<p><a class="kp-knopf" href="' . esc_url( kp_m( $id, 'kp_bewerbung_url' ) ) . '">Jetzt bewerben</a></p><p class="kp-hinweis-klein">Der Knopf führt zum Bewerbungsportal (im Prototyp eine Muster-Adresse).</p>';
			}
			return $html . '</div>';

		case 'kp_ausschreibung:vor':
			$status  = kp_ausschreibung_status( $p );
			$einheit = kp_verknuepft( $id, 'kp_einheit' );
			$html    = '<div class="kp-kasten">' . kp_eckdaten(
				array(
					'Status'              => kp_etikett( $status, 'offen' === $status ? 'offen' : 'beendet' ),
					'Aktenzeichen'        => esc_html( kp_m( $id, 'kp_aktenzeichen' ) ),
					'Verfahrensart'       => esc_html( kp_m( $id, 'kp_vergabeart' ) ),
					'Leistungsart'        => esc_html( kp_m( $id, 'kp_leistungsart' ) ),
					'Angebotsfrist'       => esc_html( kp_datum( kp_m( $id, 'kp_frist' ), true ) ),
					'Ausführungszeitraum' => esc_html( kp_m( $id, 'kp_ausfuehrung' ) ),
					'Vergabestelle'       => $einheit ? '<a href="' . esc_url( get_permalink( $einheit ) ) . '">' . esc_html( $einheit->post_title ) . '</a>' : '',
				)
			);
			if ( kp_m( $id, 'kp_plattform_url' ) ) {
				$html .= '<p><a class="kp-knopf" href="' . esc_url( kp_m( $id, 'kp_plattform_url' ) ) . '">Unterlagen auf der Vergabeplattform</a></p><p class="kp-hinweis-klein">Angebote gehen nur elektronisch über die Vergabeplattform ein (im Prototyp eine Muster-Adresse).</p>';
			}
			return $html . '</div>';

		case 'post:vor':
			$kategorien = get_the_category( $id );
			return '<p class="kp-meta"><time datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">' . esc_html( get_the_date( 'd.m.Y', $p ) ) . '</time>' . ( $kategorien ? ' · ' . implode( ', ', array_map( static fn( $k ) => '<a href="' . esc_url( get_category_link( $k ) ) . '">' . esc_html( $k->name ) . '</a>', $kategorien ) ) : '' ) . '</p>';

		case 'post:nach':
			return '<p class="kp-stand">Pressekontakt: Stabsstelle Presse und Kommunikation, ' . kp_mail( 'presse@lindenheide.example' ) . ' · Beispieldaten, erfunden</p>';

		case 'kp_meldung:vor':
			return '<p class="kp-meta"><time datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">' . esc_html( get_the_date( 'd.m.Y', $p ) ) . '</time>' . ( kp_m( $id, 'kp_wichtig' ) ? ' ' . kp_etikett( 'Wichtig', 'wichtig' ) : '' ) . ' ' . kp_etikett( 'Intern', 'intern' ) . '</p>';

		case 'kp_wissen:vor':
			$bereiche = get_the_terms( $id, 'kp_wissensbereich' );
			return '<p class="kp-meta">' . ( $bereiche && ! is_wp_error( $bereiche ) ? 'Bereich: ' . implode( ', ', array_map( static fn( $b ) => '<a href="' . esc_url( get_term_link( $b ) ) . '">' . esc_html( $b->name ) . '</a>', $bereiche ) ) . ' · ' : '' ) . 'Zuletzt aktualisiert: ' . esc_html( get_the_modified_date( 'd.m.Y', $p ) ) . ' ' . kp_etikett( 'Intern', 'intern' ) . '</p>';

		case 'kp_wissen:nach':
			return '<p><a href="' . esc_url( get_post_type_archive_link( 'kp_wissen' ) ) . '">Zurück zur Wissensdatenbank</a></p>';
	}
	return '';
}

function kp_ausschreibung_status( WP_Post $p ): string {
	$frist = kp_zeitpunkt( kp_m( $p->ID, 'kp_frist' ) );
	return ( $frist && $frist->getTimestamp() > time() ) ? 'offen' : 'beendet';
}

/* ---------------------------------------------------------------------------------------
 * Übersichten (Block „Übersicht“): je nach aufgerufenem Archiv oder Begriff
 * ------------------------------------------------------------------------------------- */

function kp_archiv_html(): string {
	if ( is_post_type_archive() ) {
		$typ = get_query_var( 'post_type' );
		$typ = is_array( $typ ) ? reset( $typ ) : $typ;
		$ansichten = array(
			'kp_dienstleistung' => 'kp_archiv_dienstleistungen',
			'kp_person'         => 'kp_archiv_personen',
			'kp_einheit'        => 'kp_archiv_einheiten',
			'kp_standort'       => 'kp_archiv_standorte',
			'kp_veranstaltung'  => 'kp_archiv_veranstaltungen',
			'kp_stelle'         => 'kp_archiv_stellen',
			'kp_ausschreibung'  => 'kp_archiv_ausschreibungen',
			'kp_meldung'        => 'kp_archiv_meldungen',
			'kp_wissen'         => 'kp_archiv_wissen',
		);
		if ( isset( $ansichten[ $typ ] ) ) {
			return call_user_func( $ansichten[ $typ ] );
		}
	}
	if ( is_tax( 'kp_lebenslage' ) ) {
		return kp_archiv_lebenslage( get_queried_object() );
	}
	if ( is_tax( 'kp_fachbereich' ) ) {
		return kp_archiv_fachbereich( get_queried_object() );
	}
	if ( is_tax( 'kp_veranstaltungsart' ) ) {
		return kp_archiv_veranstaltungen( get_queried_object() );
	}
	if ( is_tax( 'kp_wissensbereich' ) ) {
		return kp_archiv_wissen( get_queried_object() );
	}
	return kp_archiv_beitraege();
}

function kp_kopf( string $titel, string $einleitung = '' ): string {
	return '<h1>' . esc_html( $titel ) . '</h1>' . ( $einleitung ? '<p class="kp-einleitung">' . $einleitung . '</p>' : '' );
}

/** Vergleichsschlüssel: klein, Umlaute umgeschrieben. */
function kp_schluessel( string $text ): string {
	return kp_ascii( mb_strtolower( $text ) );
}

function kp_archiv_dienstleistungen(): string {
	$suche = kp_get( 'q' );
	$lage  = kp_get( 'lebenslage' );
	$fach  = kp_get( 'fachbereich' );
	$args  = array( 'post_type' => 'kp_dienstleistung', 'post_status' => 'publish', 'numberposts' => -1 );
	$steuer = array();
	if ( $lage ) {
		$steuer[] = array( 'taxonomy' => 'kp_lebenslage', 'field' => 'slug', 'terms' => $lage );
	}
	if ( $fach ) {
		$steuer[] = array( 'taxonomy' => 'kp_fachbereich', 'field' => 'slug', 'terms' => $fach );
	}
	if ( $steuer ) {
		$args['tax_query'] = $steuer;
	}
	$liste = get_posts( $args );
	if ( '' !== $suche ) {
		$s     = kp_schluessel( $suche );
		$liste = array_filter( $liste, static fn( $p ) => str_contains( kp_schluessel( $p->post_title . ' ' . $p->post_excerpt . ' ' . kp_m( $p->ID, 'kp_synonyme' ) ), $s ) );
	}
	usort( $liste, static fn( $a, $b ) => strcmp( kp_schluessel( $a->post_title ), kp_schluessel( $b->post_title ) ) );

	$html  = kp_kopf( 'Dienstleistungen von A bis Z', 'Alle Leistungen der Kreisverwaltung mit Unterlagen, Kosten, Zuständigkeit und Terminbuchung.' );
	$html .= '<form class="kp-filterformular" method="get" action="' . esc_url( get_post_type_archive_link( 'kp_dienstleistung' ) ) . '" aria-label="Dienstleistungen filtern">';
	$html .= '<div class="kp-feld"><label for="kp-dl-q">Dienstleistung suchen</label><input type="search" id="kp-dl-q" name="q" value="' . esc_attr( $suche ) . '" list="kp-vorschlaege" autocomplete="off"></div>';
	$html .= kp_auswahl( 'kp-dl-ll', 'lebenslage', 'Lebenslage', 'Alle Lebenslagen', kp_begriffe_auswahl( 'kp_lebenslage' ), $lage );
	$html .= kp_auswahl( 'kp-dl-fb', 'fachbereich', 'Fachbereich', 'Alle Fachbereiche', kp_begriffe_auswahl( 'kp_fachbereich' ), $fach );
	$html .= '<div class="kp-feld kp-feld--knopf"><button type="submit" class="kp-knopf">Anzeigen</button></div></form>' . kp_vorschlagsliste();
	if ( kp_statisch() ) {
		$html .= '<p class="kp-hinweis-statisch">Statische Vorschau: Filtern und Suchen arbeiten nur in der laufenden Installation.</p>';
	}
	$gefiltert = $suche || $lage || $fach;
	$html .= '<p class="kp-anzahl"><strong>' . count( $liste ) . ' Dienstleistungen</strong>' . ( $gefiltert ? ' gefunden · <a href="' . esc_url( get_post_type_archive_link( 'kp_dienstleistung' ) ) . '">Filter zurücksetzen</a>' : '' ) . '</p>';

	if ( ! $liste ) {
		return $html . '<p>Keine Dienstleistung passt zu diesen Angaben. <a href="' . esc_url( add_query_arg( 's', rawurlencode( $suche ), home_url( '/' ) ) ) . '">In der ganzen Website suchen</a>.</p>';
	}
	$gruppen = array();
	foreach ( $liste as $p ) {
		$buchstabe               = strtoupper( substr( kp_ascii( mb_strtolower( $p->post_title ) ), 0, 1 ) );
		$gruppen[ $buchstabe ][] = $p;
	}
	$html .= '<nav class="kp-az" aria-label="Buchstaben"><ul>';
	foreach ( range( 'A', 'Z' ) as $b ) {
		$html .= isset( $gruppen[ $b ] ) ? '<li><a href="#buchstabe-' . strtolower( $b ) . '">' . $b . '</a></li>' : '<li><span>' . $b . '</span></li>';
	}
	$html .= '</ul></nav>';
	foreach ( $gruppen as $b => $eintraege ) {
		$html .= '<section class="kp-buchstabe" aria-labelledby="buchstabe-' . strtolower( $b ) . '"><h2 id="buchstabe-' . strtolower( $b ) . '">' . $b . '</h2>' . kp_dienstliste( $eintraege ) . '</section>';
	}
	return $html;
}

function kp_archiv_personen(): string {
	$suche   = kp_get( 'q' );
	$einheit = (int) kp_get( 'einheit' );
	$liste   = get_posts( array( 'post_type' => 'kp_person', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => 'kp_nachname', 'orderby' => 'meta_value', 'order' => 'ASC' ) );
	if ( $einheit ) {
		$liste = array_filter( $liste, static fn( $p ) => (int) kp_m( $p->ID, 'kp_einheit' ) === $einheit );
	}
	if ( '' !== $suche ) {
		$s     = kp_schluessel( $suche );
		$liste = array_filter( $liste, static fn( $p ) => str_contains( kp_schluessel( $p->post_title . ' ' . kp_m( $p->ID, 'kp_funktion' ) ), $s ) );
	}
	$einheiten = array();
	foreach ( get_posts( array( 'post_type' => 'kp_einheit', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $e ) {
		$einheiten[ $e->ID ] = $e->post_title;
	}
	$html  = kp_kopf( 'Ansprechpersonen', 'Finden Sie die richtige Person für Ihr Anliegen.' );
	$html .= '<form class="kp-filterformular" method="get" action="' . esc_url( get_post_type_archive_link( 'kp_person' ) ) . '" aria-label="Ansprechpersonen filtern"><div class="kp-feld"><label for="kp-ap-q">Name oder Aufgabe</label><input type="search" id="kp-ap-q" name="q" value="' . esc_attr( $suche ) . '"></div>';
	$html .= kp_auswahl( 'kp-ap-e', 'einheit', 'Organisationseinheit', 'Alle Organisationseinheiten', $einheiten, $einheit ? (string) $einheit : '' );
	$html .= '<div class="kp-feld kp-feld--knopf"><button type="submit" class="kp-knopf">Anzeigen</button></div></form>';
	$html .= '<p class="kp-anzahl"><strong>' . count( $liste ) . ' Ansprechpersonen</strong></p>';
	return $html . ( $liste ? '<ul class="kp-karten">' . implode( '', array_map( static fn( $p ) => kp_person_karte( $p, 2 ), $liste ) ) . '</ul>' : '<p>Niemand gefunden.</p>' );
}

/** Organigramm als verschachtelte Liste (zugänglich, kein Bild). */
function kp_organigramm_html( bool $intern = false ): string {
	$alle   = get_posts( array( 'post_type' => 'kp_einheit', 'post_status' => kp_status( $intern ), 'numberposts' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
	$ids    = wp_list_pluck( $alle, 'ID' );
	$kinder = array();
	foreach ( $alle as $e ) {
		$eltern              = in_array( $e->post_parent, $ids, true ) ? $e->post_parent : 0;
		$kinder[ $eltern ][] = $e;
	}
	$baum = static function ( array $liste ) use ( &$baum, $kinder, $intern ): string {
		$html = '<ul>';
		foreach ( $liste as $e ) {
			$leitung = kp_verknuepft( $e->ID, 'kp_leitung' );
			$html   .= '<li><div class="kp-org-knoten"><a href="' . esc_url( get_permalink( $e ) ) . '">' . esc_html( $e->post_title ) . '</a>';
			$html   .= '<span class="kp-org-art">' . esc_html( kp_m( $e->ID, 'kp_art' ) ) . '</span>';
			if ( $leitung ) {
				$html .= '<span class="kp-org-leitung">Leitung: ' . esc_html( $leitung->post_title ) . '</span>';
			}
			if ( $intern && kp_m( $e->ID, 'kp_telefon' ) ) {
				$html .= '<span class="kp-org-leitung">Telefon: ' . kp_tel( kp_m( $e->ID, 'kp_telefon' ) ) . '</span>';
			}
			$html .= '</div>';
			if ( ! empty( $kinder[ $e->ID ] ) ) {
				$html .= $baum( $kinder[ $e->ID ] );
			}
			$html .= '</li>';
		}
		return $html . '</ul>';
	};
	return '<div class="kp-organigramm">' . $baum( $kinder[0] ?? array() ) . '</div>';
}

function kp_archiv_einheiten(): string {
	$html  = kp_kopf( 'Verwaltung und Organisation', 'So ist die Kreisverwaltung aufgebaut. Jeder Eintrag führt zu Aufgaben, Ansprechpersonen und Öffnungszeiten.' );
	$html .= '<h2>Organigramm</h2>' . kp_organigramm_html( false );
	return $html . '<p>Weiter: <a href="' . esc_url( get_post_type_archive_link( 'kp_person' ) ) . '">Ansprechpersonen</a> · <a href="' . esc_url( get_post_type_archive_link( 'kp_standort' ) ) . '">Standorte und Öffnungszeiten</a></p>';
}

function kp_archiv_standorte(): string {
	$liste = get_posts( array( 'post_type' => 'kp_standort', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
	$html  = kp_kopf( 'Standorte und Öffnungszeiten', 'Hier finden Sie die Dienstgebäude der Kreisverwaltung mit Anfahrt und Hinweisen zur Barrierefreiheit.' );
	$html .= '<figure class="kp-karte-rahmen">' . kp_karte_svg( $liste ) . '<figcaption>Übersichtskarte (erfunden). Die Nummern entsprechen der Liste.</figcaption></figure>';
	$html .= '<ol class="kp-karten kp-standorte">';
	foreach ( $liste as $i => $s ) {
		$html .= '<li class="kp-karte"><h2><span class="kp-nummer" aria-hidden="true">' . ( $i + 1 ) . '</span><a href="' . esc_url( get_permalink( $s ) ) . '">' . esc_html( $s->post_title ) . '</a></h2>';
		$html .= kp_eckdaten(
			array(
				'Anschrift'      => esc_html( kp_m( $s->ID, 'kp_strasse' ) ) . '<br>' . esc_html( kp_m( $s->ID, 'kp_plz' ) . ' ' . kp_m( $s->ID, 'kp_ort' ) ),
				'Öffnungszeiten' => kp_liste_html( kp_zeilen( $s->ID, 'kp_oeffnungszeiten' ), 'kp-liste-schlicht' ),
			),
			'kp-eckdaten kp-eckdaten--knapp'
		) . '</li>';
	}
	return $html . '</ol>';
}

function kp_archiv_veranstaltungen( ?WP_Term $art = null ): string {
	$vergangen = 'vergangen' === kp_get( 'zeit' );
	$args      = array(
		'post_type'   => 'kp_veranstaltung',
		'post_status' => 'publish',
		'numberposts' => -1,
		'meta_key'    => 'kp_beginn',
		'orderby'     => 'meta_value',
		'order'       => $vergangen ? 'DESC' : 'ASC',
		'meta_query'  => array( array( 'key' => 'kp_beginn', 'value' => wp_date( 'Y-m-d' ), 'compare' => $vergangen ? '<' : '>=' ) ),
	);
	if ( $art ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'kp_veranstaltungsart', 'field' => 'term_id', 'terms' => $art->term_id ) );
	}
	$liste = get_posts( $args );
	$html  = kp_kopf( $art ? 'Veranstaltungen: ' . $art->name : 'Veranstaltungen', 'Termine des Landkreises: Sprechstunden, Beratung, Sitzungen und Veranstaltungen.' );
	$html .= '<nav class="kp-reiter" aria-label="Veranstaltungen nach Art"><ul>';
	$html .= '<li><a href="' . esc_url( get_post_type_archive_link( 'kp_veranstaltung' ) ) . '"' . ( ! $art ? ' aria-current="page"' : '' ) . '>Alle</a></li>';
	foreach ( get_terms( array( 'taxonomy' => 'kp_veranstaltungsart', 'hide_empty' => true ) ) as $b ) {
		$html .= '<li><a href="' . esc_url( get_term_link( $b ) ) . '"' . ( $art && $art->term_id === $b->term_id ? ' aria-current="page"' : '' ) . '>' . esc_html( $b->name ) . '</a></li>';
	}
	$html .= '</ul></nav>';
	if ( ! $liste ) {
		return $html . '<p>Zurzeit sind keine Termine eingetragen.</p>';
	}
	$monat = '';
	foreach ( $liste as $p ) {
		$t = kp_zeitpunkt( kp_m( $p->ID, 'kp_beginn' ) );
		if ( ! $t ) {
			continue;
		}
		$m = wp_date( 'F Y', $t->getTimestamp() );
		if ( $m !== $monat ) {
			$html .= ( $monat ? '</ul>' : '' ) . '<h2>' . esc_html( $m ) . '</h2><ul class="kp-termine">';
			$monat = $m;
		}
		$html .= '<li>' . kp_termin_html( $p, 3 ) . '</li>';
	}
	$html .= '</ul>';
	if ( ! kp_statisch() ) {
		$html .= '<p>' . ( $vergangen ? '<a href="' . esc_url( remove_query_arg( 'zeit' ) ) . '">Kommende Veranstaltungen</a>' : '<a href="' . esc_url( add_query_arg( 'zeit', 'vergangen' ) ) . '">Vergangene Veranstaltungen</a>' ) . '</p>';
	}
	return $html;
}

function kp_stellen_liste( array $liste, int $stufe = 2 ): string {
	if ( ! $liste ) {
		return '<p>Zurzeit sind keine Stellen ausgeschrieben.</p>';
	}
	$html = '<ul class="kp-karten kp-karten--breit">';
	foreach ( $liste as $p ) {
		$html .= '<li class="kp-karte"><h' . $stufe . '><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $p->post_title ) . '</a>' . kp_intern_etikett( $p ) . '</h' . $stufe . '>';
		$html .= kp_eckdaten(
			array(
				'Bewerbungsfrist' => esc_html( kp_datum( kp_m( $p->ID, 'kp_frist' ) ) ),
				'Vergütung'       => esc_html( kp_m( $p->ID, 'kp_entgelt' ) ),
				'Umfang'          => esc_html( kp_m( $p->ID, 'kp_umfang' ) ),
			),
			'kp-eckdaten kp-eckdaten--knapp'
		) . '</li>';
	}
	return $html . '</ul>';
}

function kp_offene_stellen( bool $intern ): array {
	return get_posts(
		array(
			'post_type'   => 'kp_stelle',
			'post_status' => kp_status( $intern ),
			'numberposts' => -1,
			'meta_key'    => 'kp_frist',
			'orderby'     => 'meta_value',
			'order'       => 'ASC',
			'meta_query'  => array( array( 'key' => 'kp_frist', 'value' => wp_date( 'Y-m-d' ), 'compare' => '>=' ) ),
		)
	);
}

function kp_archiv_stellen(): string {
	$html  = kp_kopf( 'Stellenangebote', 'Arbeiten für die Menschen im Landkreis: sichere Arbeitsplätze, Tarifvertrag des öffentlichen Dienstes, flexible Arbeitszeit.' );
	return $html . kp_stellen_liste( kp_offene_stellen( false ) );
}

function kp_archiv_ausschreibungen(): string {
	$filter = kp_get( 'status' );
	$liste  = get_posts( array( 'post_type' => 'kp_ausschreibung', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => 'kp_frist', 'orderby' => 'meta_value', 'order' => 'DESC' ) );
	if ( in_array( $filter, array( 'offen', 'beendet' ), true ) ) {
		$liste = array_filter( $liste, static fn( $p ) => kp_ausschreibung_status( $p ) === $filter );
	}
	$html  = kp_kopf( 'Ausschreibungen und Vergaben', 'Öffentliche Aufträge des Landkreises. Die vollständigen Unterlagen und die Abgabe laufen über die Vergabeplattform.' );
	if ( ! kp_statisch() ) {
		$html .= '<nav class="kp-reiter" aria-label="Ausschreibungen nach Status"><ul>';
		foreach ( array( '' => 'Alle', 'offen' => 'Offen', 'beendet' => 'Beendet' ) as $wert => $name ) {
			$url   = $wert ? add_query_arg( 'status', $wert, get_post_type_archive_link( 'kp_ausschreibung' ) ) : get_post_type_archive_link( 'kp_ausschreibung' );
			$html .= '<li><a href="' . esc_url( $url ) . '"' . ( $filter === $wert ? ' aria-current="page"' : '' ) . '>' . esc_html( $name ) . '</a></li>';
		}
		$html .= '</ul></nav>';
	}
	if ( ! $liste ) {
		return $html . '<p>Keine Ausschreibungen in dieser Auswahl.</p>';
	}
	$html .= '<div class="kp-tabelle" role="region" aria-labelledby="kp-ausschreibungen-titel" tabindex="0"><table><caption id="kp-ausschreibungen-titel">' . count( $liste ) . ' Ausschreibungen</caption><thead><tr><th scope="col">Gegenstand</th><th scope="col">Verfahren</th><th scope="col">Leistung</th><th scope="col">Angebotsfrist</th><th scope="col">Status</th></tr></thead><tbody>';
	foreach ( $liste as $p ) {
		$status = kp_ausschreibung_status( $p );
		$html  .= '<tr><td><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $p->post_title ) . '</a></td><td>' . esc_html( kp_m( $p->ID, 'kp_vergabeart' ) ) . '</td><td>' . esc_html( kp_m( $p->ID, 'kp_leistungsart' ) ) . '</td><td>' . esc_html( kp_datum( kp_m( $p->ID, 'kp_frist' ), true ) ) . '</td><td>' . kp_etikett( $status, 'offen' === $status ? 'offen' : 'beendet' ) . '</td></tr>';
	}
	return $html . '</tbody></table></div>';
}

function kp_archiv_lebenslage( WP_Term $begriff ): string {
	$liste = get_posts(
		array(
			'post_type'   => 'kp_dienstleistung',
			'post_status' => 'publish',
			'numberposts' => -1,
			'orderby'     => 'title',
			'order'       => 'ASC',
			'tax_query'   => array( array( 'taxonomy' => 'kp_lebenslage', 'field' => 'term_id', 'terms' => $begriff->term_id ) ),
		)
	);
	$html  = '<div class="kp-lagekopf">' . kp_symbol( (string) get_term_meta( $begriff->term_id, 'kp_symbol', true ), 'kp-symbol kp-symbol--gross' ) . kp_kopf( $begriff->name, esc_html( $begriff->description ) ) . '</div>';
	$html .= '<h2>' . count( $liste ) . ' Dienstleistungen zu diesem Thema</h2>' . kp_dienstliste( $liste );
	return $html . '<h2>Weitere Lebenslagen</h2>' . kp_lebenslagen_html();
}

function kp_archiv_fachbereich( WP_Term $begriff ): string {
	$steuer    = array( array( 'taxonomy' => 'kp_fachbereich', 'field' => 'term_id', 'terms' => $begriff->term_id ) );
	$einheiten = get_posts( array( 'post_type' => 'kp_einheit', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC', 'tax_query' => $steuer ) );
	$dienste   = get_posts( array( 'post_type' => 'kp_dienstleistung', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC', 'tax_query' => $steuer ) );
	$personen  = get_posts( array( 'post_type' => 'kp_person', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => 'kp_nachname', 'orderby' => 'meta_value', 'order' => 'ASC', 'tax_query' => $steuer ) );
	$html      = kp_kopf( 'Fachbereich ' . $begriff->name, esc_html( $begriff->description ) );
	$html     .= kp_abschnitt( 'Organisationseinheiten', $einheiten ? '<ul>' . implode( '', array_map( static fn( $e ) => '<li><a href="' . esc_url( get_permalink( $e ) ) . '">' . esc_html( $e->post_title ) . '</a></li>', $einheiten ) ) . '</ul>' : '' );
	$html     .= kp_abschnitt( 'Dienstleistungen', kp_dienstliste( $dienste ) );
	$html     .= kp_abschnitt( 'Ansprechpersonen', $personen ? '<ul class="kp-karten">' . implode( '', array_map( static fn( $p ) => kp_person_karte( $p ), $personen ) ) . '</ul>' : '' );
	return $html;
}

/** Meldungen (Kategorie, Schlagwort) als Liste. */
function kp_archiv_beitraege(): string {
	global $wp_query;
	$titel = is_category() || is_tag() ? single_term_title( '', false ) : 'Übersicht';
	$html  = kp_kopf( $titel );
	if ( ! $wp_query->have_posts() ) {
		return $html . '<p>Keine Einträge.</p>';
	}
	$html .= '<ul class="kp-meldungen">';
	while ( $wp_query->have_posts() ) {
		$wp_query->the_post();
		$p     = get_post();
		$html .= '<li><h2><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h2><p class="kp-meta"><time datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">' . esc_html( get_the_date( 'd.m.Y', $p ) ) . '</time></p><p>' . esc_html( kp_kurztext( $p, 30 ) ) . '</p></li>';
	}
	wp_reset_postdata();
	return $html . '</ul>';
}

/** Downloadbereich: Dateien aus der Mediathek mit Kategorie „kp_download“. */
function kp_downloads_html(): string {
	$dateien = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => -1, 'meta_key' => 'kp_download', 'orderby' => 'title', 'order' => 'ASC' ) );
	$gruppen = array();
	foreach ( $dateien as $d ) {
		$gruppen[ (string) get_post_meta( $d->ID, 'kp_download', true ) ][] = $d;
	}
	ksort( $gruppen );
	$html = '';
	foreach ( $gruppen as $gruppe => $liste ) {
		$html .= '<h2>' . esc_html( $gruppe ) . '</h2><ul class="kp-dateiliste">';
		foreach ( $liste as $d ) {
			$pfad   = get_attached_file( $d->ID );
			$groesse = ( $pfad && file_exists( $pfad ) ) ? size_format( (int) filesize( $pfad ), 0 ) : '';
			$art    = strtoupper( (string) pathinfo( (string) $pfad, PATHINFO_EXTENSION ) );
			$html  .= '<li>' . kp_symbol( 'datei' ) . '<div><a href="' . esc_url( wp_get_attachment_url( $d->ID ) ) . '">' . esc_html( $d->post_title ) . '</a> <span class="kp-dateiinfo">(' . esc_html( trim( $art . ', ' . $groesse, ', ' ) ) . ')</span>' . ( $d->post_content ? '<p>' . esc_html( $d->post_content ) . '</p>' : '' ) . '</div></li>';
		}
		$html .= '</ul>';
	}
	return $html ?: '<p>Zurzeit keine Dateien.</p>';
}
