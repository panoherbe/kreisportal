<?php
/**
 * Inhaltstypen und Taxonomien.
 *
 * Alle eigenen Typen teilen sich die Berechtigungsgruppe „kp_inhalt“. Interne Inhalte
 * (Intranet) sind Einträge mit dem WordPress-Status „privat“: Der Kern blendet sie dann
 * in Abfragen, Suche, Feeds, Sitemaps und REST-API für alle aus, die nicht
 * „read_private_kp_inhalte“ haben. Das ist die eine Stelle, an der der Schutz hängt.
 */

defined( 'ABSPATH' ) || exit;

/** Inhaltstypen: Schlüssel => [Einzahl, Mehrzahl, Pfad, Optionen]. Reihenfolge = Reihenfolge der URL-Regeln. */
function kp_typen(): array {
	return array(
		'kp_dienstleistung' => array( 'Dienstleistung', 'Dienstleistungen', 'dienstleistungen', array( 'auszug' => true, 'symbol' => 'dashicons-clipboard' ) ),
		'kp_person'         => array( 'Ansprechperson', 'Ansprechpersonen', 'ansprechpersonen', array( 'editor' => false, 'symbol' => 'dashicons-id' ) ),
		'kp_einheit'        => array( 'Organisationseinheit', 'Organisationseinheiten', 'verwaltung', array( 'hierarchisch' => true, 'auszug' => true, 'symbol' => 'dashicons-networking' ) ),
		'kp_standort'       => array( 'Standort', 'Standorte', 'standorte', array( 'auszug' => true, 'symbol' => 'dashicons-location' ) ),
		'kp_veranstaltung'  => array( 'Veranstaltung', 'Veranstaltungen', 'veranstaltungen', array( 'auszug' => true, 'symbol' => 'dashicons-calendar-alt' ) ),
		'kp_stelle'         => array( 'Stellenangebot', 'Stellenangebote', 'stellen', array( 'auszug' => true, 'symbol' => 'dashicons-businessperson' ) ),
		'kp_ausschreibung'  => array( 'Ausschreibung', 'Ausschreibungen', 'ausschreibungen', array( 'auszug' => true, 'symbol' => 'dashicons-media-document' ) ),
		'kp_meldung'        => array( 'Interne Meldung', 'Interne Meldungen', 'intranet/meldungen', array( 'intern' => true, 'auszug' => true, 'symbol' => 'dashicons-megaphone' ) ),
		'kp_wissen'         => array( 'Wissensartikel', 'Wissensdatenbank', 'intranet/wissen', array( 'intern' => true, 'auszug' => true, 'symbol' => 'dashicons-lightbulb' ) ),
		'kp_intranet'       => array( 'Intranet-Seite', 'Intranet', 'intranet', array( 'intern' => true, 'hierarchisch' => true, 'symbol' => 'dashicons-lock' ) ),
	);
}

/** Typen, die nur im Intranet erscheinen (immer privat). */
function kp_interne_typen(): array {
	return array( 'kp_meldung', 'kp_wissen', 'kp_intranet' );
}

/** Öffentliche eigene Typen. */
function kp_oeffentliche_typen(): array {
	return array_values( array_diff( array_keys( kp_typen() ), kp_interne_typen() ) );
}

function kp_taxonomie_rechte(): array {
	return array(
		'manage_terms' => 'manage_kp_begriffe',
		'edit_terms'   => 'manage_kp_begriffe',
		'delete_terms' => 'manage_kp_begriffe',
		'assign_terms' => 'edit_kp_inhalte',
	);
}

function kp_typen_registrieren(): void {
	$alle = array_keys( kp_typen() );

	// Taxonomien zuerst: ihre URL-Regeln müssen vor denen der Inhaltstypen stehen.
	$taxonomien = array(
		'kp_lebenslage'        => array( 'Lebenslage', 'Lebenslagen', 'lebenslagen', array( 'kp_dienstleistung' ), true ),
		'kp_fachbereich'       => array( 'Fachbereich', 'Fachbereiche', 'fachbereiche', $alle, true ),
		'kp_veranstaltungsart' => array( 'Veranstaltungsart', 'Veranstaltungsarten', 'veranstaltungen/art', array( 'kp_veranstaltung' ), true ),
		'kp_wissensbereich'    => array( 'Wissensbereich', 'Wissensbereiche', 'intranet/wissen/bereich', array( 'kp_wissen' ), false ),
	);
	foreach ( $taxonomien as $name => [ $ein, $mehr, $pfad, $typen, $oeffentlich ] ) {
		register_taxonomy(
			$name,
			$typen,
			array(
				'labels'            => array(
					'name'          => $mehr,
					'singular_name' => $ein,
					'search_items'  => "$mehr durchsuchen",
					'all_items'     => "Alle $mehr",
					'edit_item'     => "$ein bearbeiten",
					'add_new_item'  => "$ein hinzufügen",
					'menu_name'     => $mehr,
				),
				'public'            => true,
				'publicly_queryable' => true,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'show_in_nav_menus' => $oeffentlich,
				'rewrite'           => array( 'slug' => $pfad, 'with_front' => false ),
				'capabilities'      => kp_taxonomie_rechte(),
			)
		);
	}

	foreach ( kp_typen() as $typ => [ $ein, $mehr, $pfad, $o ] ) {
		$hierarchisch = ! empty( $o['hierarchisch'] );
		$intern       = ! empty( $o['intern'] );
		$unterstuetzt = array( 'title', 'revisions', 'custom-fields' );
		if ( $o['editor'] ?? true ) {
			$unterstuetzt[] = 'editor';
		}
		if ( ! empty( $o['auszug'] ) ) {
			$unterstuetzt[] = 'excerpt';
		}
		if ( $hierarchisch ) {
			$unterstuetzt[] = 'page-attributes';
		}
		register_post_type(
			$typ,
			array(
				'labels'              => array(
					'name'               => $mehr,
					'singular_name'      => $ein,
					'add_new'            => 'Neu anlegen',
					'add_new_item'       => "$ein anlegen",
					'edit_item'          => "$ein bearbeiten",
					'new_item'           => "Neu: $ein",
					'view_item'          => "$ein ansehen",
					'view_items'         => "$mehr ansehen",
					'search_items'       => "$mehr durchsuchen",
					'not_found'          => 'Nichts gefunden',
					'not_found_in_trash' => 'Nichts im Papierkorb',
					'all_items'          => "Alle $mehr",
					'archives'           => $mehr,
					'menu_name'          => $mehr,
				),
				'description'         => $intern ? 'Nur für angemeldete Mitarbeitende sichtbar.' : '',
				'public'              => true,
				'exclude_from_search' => $intern,
				'show_in_nav_menus'   => ! $intern,
				'show_in_rest'        => true,
				'hierarchical'        => $hierarchisch,
				'has_archive'         => $pfad,
				'rewrite'             => array( 'slug' => $pfad, 'with_front' => false ),
				'supports'            => $unterstuetzt,
				'menu_icon'           => $o['symbol'],
				'menu_position'       => $intern ? 26 : 21,
				'capability_type'     => array( 'kp_inhalt', 'kp_inhalte' ),
				'map_meta_cap'        => true,
			)
		);
	}

	// Interne Dateien: /intranet/datei/<name>.pdf, ausgeliefert nur nach Anmeldung.
	add_rewrite_rule( '^intranet/datei/([a-z0-9-]+\.pdf)$', 'index.php?kp_datei=$matches[1]', 'top' );
	// Maschinenlesbare Übersicht für Sprachmodelle.
	add_rewrite_rule( '^llms\.txt$', 'index.php?kp_llms=1', 'top' );
}
add_action( 'init', 'kp_typen_registrieren', 5 );

add_filter(
	'query_vars',
	static function ( array $vars ): array {
		$vars[] = 'kp_datei';
		$vars[] = 'kp_llms';
		return $vars;
	}
);

/** Interne Typen immer privat speichern (auch wenn jemand „Veröffentlichen“ wählt). */
add_filter(
	'wp_insert_post_data',
	static function ( array $daten ): array {
		if ( in_array( $daten['post_type'], kp_interne_typen(), true ) && in_array( $daten['post_status'], array( 'publish', 'future' ), true ) ) {
			$daten['post_status'] = 'private';
		}
		return $daten;
	}
);

/** Kein „Privat:“ vor Titeln eigener Typen; stattdessen zeigt die Ansicht ein Etikett „Intern“. */
add_filter(
	'private_title_format',
	static function ( string $format, $post = null ): string {
		$typ = $post ? get_post_type( $post ) : '';
		return ( $typ && str_starts_with( $typ, 'kp_' ) ) ? '%s' : $format;
	},
	10,
	2
);

/** Archive zeigen alle Einträge auf einer Seite (Listen rendert das Plugin selbst). */
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ): void {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		if ( $q->is_post_type_archive( array_keys( kp_typen() ) ) || $q->is_tax( array( 'kp_lebenslage', 'kp_fachbereich', 'kp_veranstaltungsart', 'kp_wissensbereich' ) ) ) {
			$q->set( 'posts_per_page', 1 );
			$q->set( 'no_found_rows', true );
		}
	}
);
