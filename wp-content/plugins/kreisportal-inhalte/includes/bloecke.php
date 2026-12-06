<?php
/**
 * Dynamische Blöcke „kreisportal/…“. Sie rendern serverseitig (ohne JavaScript im Browser)
 * und erscheinen im Editor mit einer Vorschau (ServerSideRender).
 */

defined( 'ABSPATH' ) || exit;

/** Name => [Titel, Ausgabe, Attribute]. */
function kp_bloecke(): array {
	$zahl = static fn( int $vorgabe ) => array( 'type' => 'number', 'default' => $vorgabe );
	$ja   = static fn( bool $vorgabe ) => array( 'type' => 'boolean', 'default' => $vorgabe );
	return array(
		'brotkrumen'          => array( 'Brotkrumen', static fn() => kp_brotkrumen_html(), array() ),
		'suchfeld'            => array( 'Suchfeld', static fn( $a ) => kp_suchformular( array( 'gross' => $a['gross'], 'filter' => $a['filter'], 'name' => $a['gross'] ? 'Dienstleistungen und Informationen suchen' : 'Website durchsuchen' ) ), array( 'gross' => $ja( false ), 'filter' => $ja( false ) ) ),
		'beliebt'             => array( 'Oft gesucht', static fn() => kp_beliebte_suchen_html(), array() ),
		'lebenslagen'         => array( 'Lebenslagen', static fn() => kp_lebenslagen_html(), array() ),
		'top-dienstleistungen' => array( 'Häufig gesucht', static fn() => kp_top_dienstleistungen_html(), array() ),
		'termine'             => array( 'Termine', static fn( $a ) => kp_termine_html( (int) $a['anzahl'], (bool) $a['intern'], (int) $a['stufe'] ), array( 'anzahl' => $zahl( 3 ), 'intern' => $ja( false ), 'stufe' => $zahl( 3 ) ) ),
		'details'             => array( 'Angaben zum Eintrag', static fn( $a ) => kp_details_html( (string) $a['teil'] ), array( 'teil' => array( 'type' => 'string', 'default' => 'vor' ) ) ),
		'archiv'              => array( 'Übersicht', static fn() => kp_archiv_html(), array() ),
		'suche'               => array( 'Suchergebnisse', static fn() => kp_suche_html(), array() ),
		'organigramm'         => array( 'Organigramm', static fn( $a ) => kp_organigramm_html( (bool) $a['intern'] ), array( 'intern' => $ja( false ) ) ),
		'downloads'           => array( 'Downloads', static fn() => kp_downloads_html(), array() ),
		'intranet-begruessung' => array( 'Intranet: Begrüßung', static fn() => kp_intranet_begruessung_html(), array() ),
		'schnellzugriff'      => array( 'Intranet: Schnellzugriff', static fn() => kp_schnellzugriff_html(), array() ),
		'meldungen'           => array( 'Intranet: Meldungen', static fn( $a ) => kp_meldungen_html( (int) $a['anzahl'], (int) $a['stufe'] ), array( 'anzahl' => $zahl( 4 ), 'stufe' => $zahl( 3 ) ) ),
		'telefonverzeichnis'  => array( 'Intranet: Telefonverzeichnis', static fn() => kp_telefonverzeichnis_html(), array() ),
		'checkliste'          => array( 'Intranet: Checkliste', static fn() => kp_checkliste_html(), array() ),
		'dokumente'           => array( 'Intranet: Dokumente', static fn() => kp_dokumente_html(), array() ),
		'fachbereich-intern'  => array( 'Intranet: Fachbereich', static fn( $a ) => kp_fachbereich_intern_html( (string) $a['fachbereich'] ), array( 'fachbereich' => array( 'type' => 'string', 'default' => '' ) ) ),
		'fachbereiche'        => array( 'Intranet: Fachbereichsseiten', static fn() => kp_fachbereiche_liste_html(), array() ),
		'stellen-intern'      => array( 'Intranet: Stellen', static fn() => kp_stellen_liste( kp_offene_stellen( true ) ), array() ),
	);
}

add_action(
	'init',
	static function (): void {
		wp_register_script(
			'kp-bloecke-editor',
			KP_URL . 'assets/bloecke-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor' ),
			KP_VERSION,
			true
		);
		foreach ( kp_bloecke() as $name => [ $titel, $ausgabe, $attribute ] ) {
			register_block_type(
				'kreisportal/' . $name,
				array(
					'api_version'     => 3,
					'title'           => $titel,
					'category'        => 'kreisportal',
					'attributes'      => $attribute,
					'editor_script'   => 'kp-bloecke-editor',
					'supports'        => array( 'html' => false ),
					'render_callback' => static fn( $a = array() ) => $ausgabe( $a ),
				)
			);
		}
	}
);

add_filter(
	'block_categories_all',
	static function ( array $kategorien ): array {
		array_unshift( $kategorien, array( 'slug' => 'kreisportal', 'title' => 'Kreisportal' ) );
		return $kategorien;
	}
);
