<?php
/**
 * Kleine Hilfsfunktionen für Ausgabe, Datum und Verweise.
 */

defined( 'ABSPATH' ) || exit;

/** Ein Metafeld als Text. */
function kp_m( int $id, string $schluessel ): string {
	return trim( (string) get_post_meta( $id, $schluessel, true ) );
}

/** Ein Listenfeld (eine Angabe je Zeile) als Array. */
function kp_zeilen( int $id, string $schluessel ): array {
	$text = kp_m( $id, $schluessel );
	if ( '' === $text ) {
		return array();
	}
	return array_values( array_filter( array_map( 'trim', preg_split( '/\R/u', $text ) ) ) );
}

/** Ein Verweisfeld (IDs mit Komma) als Array von IDs. */
function kp_ids( int $id, string $schluessel ): array {
	return array_values( array_filter( array_map( 'intval', explode( ',', kp_m( $id, $schluessel ) ) ) ) );
}

/** Ein verknüpfter Eintrag, nur wenn der aktuelle Nutzer ihn sehen darf. */
function kp_verknuepft( int $id, string $schluessel ): ?WP_Post {
	$ziel = (int) kp_m( $id, $schluessel );
	if ( ! $ziel ) {
		return null;
	}
	$post = get_post( $ziel );
	return kp_sichtbar( $post ) ? $post : null;
}

/** Darf der aktuelle Besucher diesen Eintrag sehen? */
function kp_sichtbar( $post ): bool {
	if ( ! $post instanceof WP_Post ) {
		return false;
	}
	if ( 'publish' === $post->post_status ) {
		return true;
	}
	if ( 'private' === $post->post_status ) {
		return current_user_can( 'read_post', $post->ID );
	}
	return false;
}

/** Status-Liste für Abfragen: intern sichtbar nur mit Berechtigung. */
function kp_status( bool $intern = false ): array {
	return ( $intern && current_user_can( 'read_private_kp_inhalte' ) ) ? array( 'publish', 'private' ) : array( 'publish' );
}

/** Datum/Zeit aus einem Metafeld (Y-m-d oder Y-m-d H:i) als DateTimeImmutable. */
function kp_zeitpunkt( string $wert ): ?DateTimeImmutable {
	$wert = trim( $wert );
	if ( '' === $wert ) {
		return null;
	}
	foreach ( array( 'Y-m-d H:i', 'Y-m-d' ) as $format ) {
		$t = DateTimeImmutable::createFromFormat( '!' . $format, $wert, wp_timezone() );
		if ( $t ) {
			return $t;
		}
	}
	return null;
}

/** Datum deutsch: 14.12.2026 bzw. 14.12.2026, 18:00 Uhr. */
function kp_datum( string $wert, bool $mit_zeit = false ): string {
	$t = kp_zeitpunkt( $wert );
	if ( ! $t ) {
		return '';
	}
	return wp_date( $mit_zeit ? 'd.m.Y, H:i \U\h\r' : 'd.m.Y', $t->getTimestamp() );
}

/** ISO 8601 mit Zeitzone für strukturierte Daten. */
function kp_iso( string $wert ): string {
	$t = kp_zeitpunkt( $wert );
	return $t ? $t->format( DATE_ATOM ) : '';
}

/** Rufnummer als Link (tel:+49…). */
function kp_tel( string $nummer ): string {
	if ( '' === $nummer ) {
		return '';
	}
	return '<a href="tel:' . esc_attr( kp_tel_e164( $nummer ) ) . '">' . esc_html( $nummer ) . '</a>';
}

function kp_tel_e164( string $nummer ): string {
	$ziffern = preg_replace( '/\D/', '', $nummer );
	return '+49' . ltrim( $ziffern, '0' );
}

function kp_mail( string $adresse ): string {
	if ( '' === $adresse ) {
		return '';
	}
	return '<a href="mailto:' . esc_attr( $adresse ) . '">' . esc_html( $adresse ) . '</a>';
}

/** Ein Etikett (kleines Kennzeichen). */
function kp_etikett( string $text, string $art = '' ): string {
	$klasse = 'kp-etikett' . ( $art ? ' kp-etikett--' . sanitize_html_class( $art ) : '' );
	return '<span class="' . esc_attr( $klasse ) . '">' . esc_html( $text ) . '</span>';
}

/** Etikett „Intern“ für private Einträge. */
function kp_intern_etikett( WP_Post $post ): string {
	return 'private' === $post->post_status ? ' ' . kp_etikett( 'Intern', 'intern' ) : '';
}

/** Bezeichnung eines Inhaltstyps (Einzahl). */
function kp_typ_name( string $typ ): string {
	$objekt = get_post_type_object( $typ );
	if ( 'post' === $typ ) {
		return 'Meldung';
	}
	if ( 'page' === $typ ) {
		return 'Seite';
	}
	return $objekt ? $objekt->labels->singular_name : $typ;
}

/** Kurzer Text eines Eintrags ohne Formatierung. */
function kp_kurztext( WP_Post $post, int $woerter = 28 ): string {
	$text = has_excerpt( $post ) ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $post->post_content ) ) );
	return wp_trim_words( $text, $woerter, ' …' );
}

/** Wert aus einer GET-Variablen, bereinigt. */
function kp_get( string $name ): string {
	return isset( $_GET[ $name ] ) ? sanitize_text_field( wp_unslash( (string) $_GET[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
}

/** Abruf für die statische Vorschau (werkzeuge/exportieren.sh setzt diesen Kopf)? */
function kp_statisch(): bool {
	return ! empty( $_SERVER['HTTP_X_KREISPORTAL_STATISCH'] );
}

/** Feste Seiten über ihren Pfad. */
function kp_seite_url( string $pfad ): string {
	return home_url( '/' . trim( $pfad, '/' ) . '/' );
}

/** Kleine Symbolbibliothek (Strichzeichnungen, 24 × 24). */
function kp_symbol( string $name, string $klasse = 'kp-symbol' ): string {
	$pfade = array(
		'auto'       => '<path d="M4 16V12l2.2-5h11.6L20 12v4"/><path d="M3 16h18v3h-3v-1.5H6V19H3z"/><circle cx="7.5" cy="13.5" r="1.2"/><circle cx="16.5" cy="13.5" r="1.2"/>',
		'familie'    => '<circle cx="8" cy="6" r="2.5"/><circle cx="16.5" cy="8" r="2"/><path d="M3.5 20v-5a4.5 4.5 0 0 1 9 0v5"/><path d="M13 20v-3.5a3.5 3.5 0 0 1 7 0V20"/>',
		'haus'       => '<path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v10h13V10"/><path d="M10 20v-5h4v5"/>',
		'gesundheit' => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/><path d="M12 9.5v5M9.5 12h5"/>',
		'arbeit'     => '<rect x="3" y="7.5" width="18" height="12" rx="2"/><path d="M9 7.5V5.5h6v2"/><path d="M3 12.5h18"/>',
		'schule'     => '<path d="M2.5 9 12 4.5 21.5 9 12 13.5z"/><path d="M6.5 11v5c3 2.3 8 2.3 11 0v-5"/><path d="M21.5 9v5"/>',
		'umwelt'     => '<path d="M5 19C5 10.5 10.5 5 19 5c0 8.5-5.5 14-14 14z"/><path d="M5 19l7.5-7.5"/>',
		'ordnung'    => '<path d="M12 3.5 19.5 6v6c0 4.6-3.2 7.6-7.5 8.5C7.7 19.6 4.5 16.6 4.5 12V6z"/><path d="M9 12l2.2 2.2L15.5 10"/>',
		'suche'      => '<circle cx="10.5" cy="10.5" r="6"/><path d="M15 15l5.5 5.5"/>',
		'menue'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'pfeil'      => '<path d="M5 12h13M13 6.5 18.5 12 13 17.5"/>',
		'telefon'    => '<path d="M6.5 3.5h3l1.5 4-2 1.5a11 11 0 0 0 6 6l1.5-2 4 1.5v3a2 2 0 0 1-2 2A16 16 0 0 1 4.5 5.5a2 2 0 0 1 2-2z"/>',
		'kalender'   => '<rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
		'datei'      => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/>',
		'schloss'    => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>',
		'ort'        => '<path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0 1 13 0c0 5-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/>',
		'linde'      => '<path d="M12 21v-6"/><path d="M12 15c-5.5 0-8-3.6-8-7.2C4 5.2 6.4 3 9.2 3.6 10 2.7 11 2.3 12 2.3s2 .4 2.8 1.3C17.6 3 20 5.2 20 7.8 20 11.4 17.5 15 12 15z"/><path d="M12 15v-4.5M12 10.5 9 8M12 12l3-2.5"/>',
	);
	if ( ! isset( $pfade[ $name ] ) ) {
		$name = 'pfeil';
	}
	return '<svg class="' . esc_attr( $klasse ) . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $pfade[ $name ] . '</svg>';
}
