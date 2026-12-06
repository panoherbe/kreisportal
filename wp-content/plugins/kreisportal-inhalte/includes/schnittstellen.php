<?php
/**
 * Dokumentierte Schnittstellen (siehe docs/SCHNITTSTELLEN.md):
 *   GET /wp-json/kreisportal/v1/dienstleistungen[?format=csv]
 *   GET /wp-json/kreisportal/v1/ansprechpersonen[?format=csv]
 *   GET /wp-json/kreisportal/v1/organisationseinheiten[?format=csv]
 *   GET /llms.txt
 * Ausgegeben werden nur veröffentlichte Einträge und nur öffentliche Felder.
 */

defined( 'ABSPATH' ) || exit;

function kp_export_daten( string $art ): array {
	$zeilen = array();
	switch ( $art ) {
		case 'dienstleistungen':
			foreach ( get_posts( array( 'post_type' => 'kp_dienstleistung', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
				$einheit  = (int) kp_m( $p->ID, 'kp_einheit' );
				$zeilen[] = array(
					'id'                 => $p->ID,
					'titel'              => $p->post_title,
					'kurzbeschreibung'   => kp_kurztext( $p, 60 ),
					'adresse'            => get_permalink( $p ),
					'lebenslagen'        => implode( '; ', wp_get_post_terms( $p->ID, 'kp_lebenslage', array( 'fields' => 'names' ) ) ),
					'fachbereich'        => implode( '; ', wp_get_post_terms( $p->ID, 'kp_fachbereich', array( 'fields' => 'names' ) ) ),
					'zustaendige_stelle' => $einheit ? get_the_title( $einheit ) : '',
					'voraussetzungen'    => implode( '; ', kp_zeilen( $p->ID, 'kp_voraussetzungen' ) ),
					'unterlagen'         => implode( '; ', kp_zeilen( $p->ID, 'kp_unterlagen' ) ),
					'kosten'             => kp_m( $p->ID, 'kp_kosten' ),
					'bearbeitungsdauer'  => kp_m( $p->ID, 'kp_dauer' ),
					'fristen'            => kp_m( $p->ID, 'kp_fristen' ),
					'rechtsgrundlagen'   => implode( '; ', kp_zeilen( $p->ID, 'kp_rechtsgrundlage' ) ),
					'online_antrag'      => kp_m( $p->ID, 'kp_online_url' ),
					'terminbuchung'      => kp_m( $p->ID, 'kp_termin_url' ),
					'suchbegriffe'       => kp_m( $p->ID, 'kp_synonyme' ),
					'geaendert'          => get_post_modified_time( 'c', false, $p ),
				);
			}
			break;
		case 'ansprechpersonen':
			foreach ( get_posts( array( 'post_type' => 'kp_person', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => 'kp_nachname', 'orderby' => 'meta_value', 'order' => 'ASC' ) ) as $p ) {
				$einheit  = (int) kp_m( $p->ID, 'kp_einheit' );
				$standort = (int) kp_m( $p->ID, 'kp_standort' );
				$zeilen[] = array(
					'id'                   => $p->ID,
					'name'                 => $p->post_title,
					'funktion'             => kp_m( $p->ID, 'kp_funktion' ),
					'organisationseinheit' => $einheit ? get_the_title( $einheit ) : '',
					'telefon'              => kp_m( $p->ID, 'kp_telefon' ),
					'email'                => kp_m( $p->ID, 'kp_email' ),
					'raum'                 => kp_m( $p->ID, 'kp_raum' ),
					'standort'             => $standort ? get_the_title( $standort ) : '',
					'sprechzeiten'         => implode( '; ', kp_zeilen( $p->ID, 'kp_sprechzeiten' ) ),
					'adresse'              => get_permalink( $p ),
				);
			}
			break;
		case 'organisationseinheiten':
			foreach ( get_posts( array( 'post_type' => 'kp_einheit', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) ) as $p ) {
				$leitung  = (int) kp_m( $p->ID, 'kp_leitung' );
				$zeilen[] = array(
					'id'           => $p->ID,
					'name'         => $p->post_title,
					'kurzname'     => kp_m( $p->ID, 'kp_kurzname' ),
					'art'          => kp_m( $p->ID, 'kp_art' ),
					'uebergeordnet' => $p->post_parent ? get_the_title( $p->post_parent ) : '',
					'leitung'      => ( $leitung && 'publish' === get_post_status( $leitung ) ) ? get_the_title( $leitung ) : '',
					'telefon'      => kp_m( $p->ID, 'kp_telefon' ),
					'email'        => kp_m( $p->ID, 'kp_email' ),
					'adresse'      => get_permalink( $p ),
				);
			}
			break;
	}
	return $zeilen;
}

add_action(
	'rest_api_init',
	static function (): void {
		foreach ( array( 'dienstleistungen', 'ansprechpersonen', 'organisationseinheiten' ) as $art ) {
			register_rest_route(
				'kreisportal/v1',
				'/' . $art,
				array(
					'methods'             => 'GET',
					'permission_callback' => '__return_true',
					'args'                => array(
						'format' => array( 'type' => 'string', 'enum' => array( 'json', 'csv' ), 'default' => 'json' ),
					),
					'callback'            => static function ( WP_REST_Request $anfrage ) use ( $art ) {
						$zeilen  = kp_export_daten( $art );
						$antwort = new WP_REST_Response(
							'csv' === $anfrage['format'] ? $zeilen : array(
								'quelle'   => 'Landkreis Lindenheide (erfunden, Beispieldaten)',
								'stand'    => wp_date( 'c' ),
								'anzahl'   => count( $zeilen ),
								'eintraege' => $zeilen,
							)
						);
						$antwort->header( 'Access-Control-Allow-Origin', '*' );
						if ( 'csv' === $anfrage['format'] ) {
							$antwort->header( 'Content-Type', 'text/csv; charset=utf-8' );
							$antwort->header( 'Content-Disposition', 'attachment; filename="' . $art . '.csv"' );
						}
						return $antwort;
					},
				)
			);
		}
	}
);

/** CSV statt JSON ausgeben (Semikolon, UTF-8 mit BOM, damit Tabellenprogramme Umlaute richtig lesen). */
add_filter(
	'rest_pre_serve_request',
	static function ( bool $erledigt, $antwort, WP_REST_Request $anfrage ) {
		if ( ! $antwort instanceof WP_REST_Response || ! str_starts_with( $anfrage->get_route(), '/kreisportal/v1/' ) || 'csv' !== $anfrage['format'] || $antwort->is_error() ) {
			return $erledigt;
		}
		$zeilen = (array) $antwort->get_data();
		$aus    = fopen( 'php://output', 'w' );
		echo "\xEF\xBB\xBF"; // phpcs:ignore
		if ( $zeilen ) {
			fputcsv( $aus, array_keys( $zeilen[0] ), ';', '"', '' );
			foreach ( $zeilen as $zeile ) {
				fputcsv( $aus, array_map( 'strval', $zeile ), ';', '"', '' );
			}
		}
		fclose( $aus ); // phpcs:ignore
		return true;
	},
	10,
	3
);

/** /llms.txt: Übersicht in Markdown für Sprachmodelle und Suchsysteme (GEO). */
add_action(
	'template_redirect',
	static function (): void {
		if ( ! get_query_var( 'kp_llms' ) ) {
			return;
		}
		header( 'Content-Type: text/plain; charset=utf-8' );
		$z   = array();
		$z[] = '# ' . KP_TRAEGER;
		$z[] = '';
		$z[] = '> Erfundener Landkreis: Prototyp eines Kreisportals mit Beispieldaten. Alle Angaben sind erfunden.';
		$z[] = '';
		$z[] = 'Dieses Portal bündelt Dienstleistungen der Kreisverwaltung, Ansprechpersonen, Organisationseinheiten, Standorte, Veranstaltungen, Stellenangebote und Ausschreibungen. Maschinenlesbare Daten: JSON und CSV unter /wp-json/kreisportal/v1/ (Dienstleistungen, Ansprechpersonen, Organisationseinheiten); XML-Sitemap unter /wp-sitemap.xml.';
		$z[] = '';
		$z[] = '## Dienstleistungen';
		foreach ( get_posts( array( 'post_type' => 'kp_dienstleistung', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
			$z[] = sprintf( '- [%s](%s): %s', $p->post_title, get_permalink( $p ), kp_kurztext( $p, 24 ) );
		}
		$z[] = '';
		$z[] = '## Wichtige Seiten';
		foreach ( array( 'dienstleistungen' => 'Dienstleistungen von A bis Z', 'verwaltung' => 'Verwaltung und Organisation', 'ansprechpersonen' => 'Ansprechpersonen', 'standorte' => 'Standorte und Öffnungszeiten', 'veranstaltungen' => 'Veranstaltungen', 'stellen' => 'Stellenangebote', 'ausschreibungen' => 'Ausschreibungen', 'aktuelles' => 'Aktuelles und Presse', 'leichte-sprache' => 'Leichte Sprache', 'barrierefreiheit' => 'Erklärung zur Barrierefreiheit' ) as $pfad => $name ) {
			$z[] = sprintf( '- [%s](%s)', $name, kp_seite_url( $pfad ) );
		}
		$z[] = '';
		$z[] = '## Optional';
		$z[] = '- [Dienstleistungen als CSV](' . rest_url( 'kreisportal/v1/dienstleistungen?format=csv' ) . ')';
		$z[] = '- [Ansprechpersonen als JSON](' . rest_url( 'kreisportal/v1/ansprechpersonen' ) . ')';
		echo implode( "\n", $z ) . "\n"; // phpcs:ignore -- text/plain
		exit;
	},
	1
);

/** Keine Weiterleitung auf „/llms.txt/“ oder „…/datei.pdf/“. */
add_filter(
	'redirect_canonical',
	static fn( $ziel ) => ( get_query_var( 'kp_llms' ) || get_query_var( 'kp_datei' ) ) ? false : $ziel
);
