<?php
/**
 * Volltextsuche mit Filtern, Synonymen und Vorschlägen. Alles serverseitig, ohne JavaScript.
 *
 * - Filter über GET: typ, lebenslage, fachbereich.
 * - Synonyme: das Feld „kp_synonyme“ einer Dienstleistung wird mitdurchsucht
 *   („Auto anmelden“ findet „Fahrzeug zulassen“).
 * - Dienstleistungen stehen in der Trefferliste zuerst.
 * - Vorschläge: datalist am Suchfeld; bei null Treffern „Meinten Sie …?“ (Editierdistanz).
 */

defined( 'ABSPATH' ) || exit;

/** Suchbare Bereiche: GET-Wert => [Bezeichnung, Inhaltstyp]. */
function kp_suchbereiche(): array {
	return array(
		'dienstleistung' => array( 'Dienstleistungen', 'kp_dienstleistung' ),
		'person'         => array( 'Ansprechpersonen', 'kp_person' ),
		'einheit'        => array( 'Organisationseinheiten', 'kp_einheit' ),
		'aktuelles'      => array( 'Aktuelles und Presse', 'post' ),
		'veranstaltung'  => array( 'Veranstaltungen', 'kp_veranstaltung' ),
		'stelle'         => array( 'Stellenangebote', 'kp_stelle' ),
		'ausschreibung'  => array( 'Ausschreibungen', 'kp_ausschreibung' ),
		'standort'       => array( 'Standorte', 'kp_standort' ),
		'seite'          => array( 'Informationsseiten', 'page' ),
	);
}

add_action(
	'pre_get_posts',
	static function ( WP_Query $q ): void {
		if ( is_admin() || ! $q->is_main_query() || ! $q->is_search() ) {
			return;
		}
		$bereiche = kp_suchbereiche();
		$typ      = kp_get( 'typ' );
		$q->set( 'post_type', isset( $bereiche[ $typ ] ) ? $bereiche[ $typ ][1] : array_column( $bereiche, 1 ) );
		$q->set( 'posts_per_page', 20 );
		$steuer = array();
		foreach ( array( 'lebenslage' => 'kp_lebenslage', 'fachbereich' => 'kp_fachbereich' ) as $param => $tax ) {
			$wert = kp_get( $param );
			if ( '' !== $wert ) {
				$steuer[] = array( 'taxonomy' => $tax, 'field' => 'slug', 'terms' => $wert );
			}
		}
		if ( $steuer ) {
			$q->set( 'tax_query', $steuer );
		}
		$q->set( 'kp_suche', true );
	}
);

/** Synonyme mitdurchsuchen. */
add_filter(
	'posts_search',
	static function ( string $sql, WP_Query $q ): string {
		if ( ! $q->get( 'kp_suche' ) || '' === $sql ) {
			return $sql;
		}
		global $wpdb;
		return (string) preg_replace_callback(
			"/\\({$wpdb->posts}\\.post_title LIKE ('[^']*')\\)/",
			static fn( array $m ): string => "({$wpdb->posts}.post_title LIKE {$m[1]} OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} kpm WHERE kpm.post_id = {$wpdb->posts}.ID AND kpm.meta_key = 'kp_synonyme' AND kpm.meta_value LIKE {$m[1]}))",
			$sql
		);
	},
	10,
	2
);

/** Dienstleistungen zuerst, danach Relevanz. */
add_filter(
	'posts_search_orderby',
	static function ( $orderby, WP_Query $q ) {
		if ( ! $q->get( 'kp_suche' ) ) {
			return $orderby;
		}
		global $wpdb;
		$vorrang = "CASE {$wpdb->posts}.post_type WHEN 'kp_dienstleistung' THEN 0 WHEN 'kp_person' THEN 1 WHEN 'kp_einheit' THEN 2 ELSE 3 END";
		return $orderby ? "$vorrang, $orderby" : $vorrang;
	},
	10,
	2
);

/** Wortschatz für Vorschläge: Titel und Synonyme der Dienstleistungen, Namen der Lebenslagen. */
function kp_wortschatz(): array {
	$gespeichert = get_transient( 'kp_wortschatz' );
	if ( is_array( $gespeichert ) ) {
		return $gespeichert;
	}
	$woerter = array();
	foreach ( get_posts( array( 'post_type' => 'kp_dienstleistung', 'numberposts' => -1, 'post_status' => 'publish' ) ) as $p ) {
		$woerter[] = $p->post_title;
		foreach ( explode( ',', kp_m( $p->ID, 'kp_synonyme' ) ) as $s ) {
			$s = trim( $s );
			if ( '' !== $s ) {
				$woerter[] = $s;
			}
		}
	}
	$woerter = array_values( array_unique( $woerter ) );
	sort( $woerter, SORT_LOCALE_STRING );
	set_transient( 'kp_wortschatz', $woerter, HOUR_IN_SECONDS );
	return $woerter;
}

add_action(
	'save_post',
	static function (): void {
		delete_transient( 'kp_wortschatz' );
	}
);

/** „Meinten Sie …?“: nächstes Wort im Wortschatz mit kleiner Editierdistanz. */
function kp_meinten_sie( string $begriff ): string {
	$begriff = mb_strtolower( trim( $begriff ) );
	if ( mb_strlen( $begriff ) < 3 ) {
		return '';
	}
	$kandidaten = array();
	foreach ( kp_wortschatz() as $eintrag ) {
		$kandidaten[] = $eintrag;
		foreach ( preg_split( '/[\s\-\/]+/u', $eintrag ) as $wort ) {
			if ( mb_strlen( $wort ) >= 4 ) {
				$kandidaten[] = $wort;
			}
		}
	}
	$bestes  = '';
	$abstand = PHP_INT_MAX;
	foreach ( array_unique( $kandidaten ) as $kandidat ) {
		$d = levenshtein( kp_ascii( $begriff ), kp_ascii( mb_strtolower( $kandidat ) ) );
		if ( $d < $abstand ) {
			$abstand = $d;
			$bestes  = $kandidat;
		}
	}
	$grenze = max( 1, (int) floor( mb_strlen( $begriff ) / 4 ) );
	return ( $abstand > 0 && $abstand <= $grenze ) ? $bestes : '';
}

/** Umlaute für den Vergleich umschreiben (ä → ae …), damit „Fuehrerschein“ und „Führerschein“ nah sind. */
function kp_ascii( string $text ): string {
	return strtr( $text, array( 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss' ) );
}

/** Treffer im Text hervorheben. */
function kp_hervorheben( string $text, string $begriff ): string {
	$text = esc_html( $text );
	foreach ( array_filter( preg_split( '/\s+/u', trim( $begriff ) ) ) as $wort ) {
		if ( mb_strlen( $wort ) < 3 ) {
			continue;
		}
		$text = (string) preg_replace( '/(' . preg_quote( esc_html( $wort ), '/' ) . ')/iu', '<mark>$1</mark>', $text );
	}
	return $text;
}
