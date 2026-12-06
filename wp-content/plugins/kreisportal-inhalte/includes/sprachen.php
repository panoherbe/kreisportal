<?php
/**
 * Sprachfassungen ohne Zusatz-Plugin.
 *
 * Eine Seite in einer anderen Sprache trägt die Felder „kp_sprache“ (en, dsb, de-ls für
 * Leichte Sprache) und „kp_original“ (ID der deutschen Seite). Daraus entstehen das
 * lang-Attribut der Seite, hreflang-Verweise im Kopf und der Sprachwähler.
 * Übersetzungen schreibt der Sprachdienst der Verwaltung; der Prototyp zeigt den Mechanismus.
 */

defined( 'ABSPATH' ) || exit;

/** Sprachen: Kürzel => [Name in der Sprache selbst, deutscher Zusatz, lang, hreflang, Startseiten-Pfad]. */
function kp_sprachen(): array {
	return array(
		'de'    => array( 'Deutsch', '', 'de', 'de', '' ),
		'en'    => array( 'English', 'Englisch', 'en', 'en', 'en' ),
		'de-ls' => array( 'Leichte Sprache', '', 'de', '', 'leichte-sprache' ),
		'dsb'   => array( 'Dolnoserbski', 'Niedersorbisch', 'dsb', 'dsb', 'dsb' ),
	);
}

/** Sprache der aktuellen Ansicht. */
function kp_aktuelle_sprache(): string {
	if ( is_singular( 'page' ) ) {
		$sprache = kp_m( get_queried_object_id(), 'kp_sprache' );
		if ( isset( kp_sprachen()[ $sprache ] ) ) {
			return $sprache;
		}
	}
	return 'de';
}

/** Deutsche Ausgangsseite der aktuellen Seite (oder 0). */
function kp_original_id(): int {
	if ( is_front_page() ) {
		return (int) get_option( 'page_on_front' );
	}
	if ( ! is_singular( 'page' ) ) {
		return 0;
	}
	$id       = get_queried_object_id();
	$original = (int) kp_m( $id, 'kp_original' );
	return $original ?: $id;
}

/** Fassung einer Seite in einer Sprache (ID oder 0). */
function kp_fassung( int $original, string $sprache ): int {
	if ( 'de' === $sprache ) {
		return $original;
	}
	$treffer = get_posts(
		array(
			'post_type'   => 'page',
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_query'  => array(
				array( 'key' => 'kp_original', 'value' => (string) $original ),
				array( 'key' => 'kp_sprache', 'value' => $sprache ),
			),
		)
	);
	return $treffer ? (int) $treffer[0] : 0;
}

/** Verweisziel je Sprache: passende Fassung, sonst Startseite der Sprache. */
function kp_sprach_ziele(): array {
	$original = kp_original_id();
	$ziele    = array();
	foreach ( kp_sprachen() as $kuerzel => $s ) {
		$fassung           = $original ? kp_fassung( $original, $kuerzel ) : 0;
		$ziele[ $kuerzel ] = array(
			'url'     => $fassung ? get_permalink( $fassung ) : home_url( '/' . ( $s[4] ? $s[4] . '/' : '' ) ),
			'fassung' => (bool) $fassung,
		);
	}
	return $ziele;
}

/** Sprachwähler (für den Kopfbereich). */
function kp_sprachwahl_html(): string {
	$aktuell = kp_aktuelle_sprache();
	$ziele   = kp_sprach_ziele();
	$html    = '<ul class="kp-sprachwahl">';
	foreach ( kp_sprachen() as $kuerzel => [ $name, $zusatz, $lang, $hreflang ] ) {
		$attr  = ' lang="' . esc_attr( $lang ) . '"';
		$attr .= $hreflang ? ' hreflang="' . esc_attr( $hreflang ) . '"' : '';
		$attr .= $kuerzel === $aktuell ? ' aria-current="true"' : '';
		$text  = esc_html( $name ) . ( $zusatz ? ' <span lang="de">(' . esc_html( $zusatz ) . ')</span>' : '' );
		$html .= '<li><a href="' . esc_url( $ziele[ $kuerzel ]['url'] ) . '"' . $attr . '>' . $text . '</a></li>';
	}
	return $html . '</ul>';
}

/** lang-Attribut des Dokuments. */
add_filter(
	'language_attributes',
	static function ( string $ausgabe ): string {
		$sprache = kp_aktuelle_sprache();
		if ( 'de' === $sprache || is_admin() ) {
			return $ausgabe;
		}
		$lang = kp_sprachen()[ $sprache ][2];
		return preg_replace( '/lang="[^"]*"/', 'lang="' . esc_attr( $lang ) . '"', $ausgabe );
	}
);

/** hreflang-Verweise im Kopf (nur Sprachen mit eigenem Code; Leichte Sprache ist Deutsch). */
add_action(
	'wp_head',
	static function (): void {
		$original = kp_original_id();
		if ( ! $original ) {
			return;
		}
		foreach ( kp_sprachen() as $kuerzel => $s ) {
			if ( ! $s[3] ) {
				continue;
			}
			$fassung = kp_fassung( $original, $kuerzel );
			if ( $fassung ) {
				printf( '<link rel="alternate" hreflang="%s" href="%s">' . "\n", esc_attr( $s[3] ), esc_url( get_permalink( $fassung ) ) );
			}
		}
		printf( '<link rel="alternate" hreflang="x-default" href="%s">' . "\n", esc_url( get_permalink( $original ) ) );
	},
	5
);
