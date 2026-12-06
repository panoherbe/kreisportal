<?php
/**
 * Theme „Kreisportal“: Darstellung, Kopf- und Fußbereich, Navigation.
 * Inhalte, Suche und Daten liefert das Plugin „Kreisportal – Inhalte“.
 */

defined( 'ABSPATH' ) || exit;

const KREISPORTAL_THEME_VERSION = '0.1.0';

add_action(
	'after_setup_theme',
	static function (): void {
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/kreisportal.css' );
		remove_theme_support( 'core-block-patterns' );
	}
);

add_action(
	'init',
	static function (): void {
		register_block_pattern_category( 'kreisportal', array( 'label' => 'Kreisportal' ) );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_enqueue_style( 'kreisportal', get_theme_file_uri( 'assets/kreisportal.css' ), array(), KREISPORTAL_THEME_VERSION );
		wp_enqueue_script( 'kreisportal-navigation', get_theme_file_uri( 'assets/navigation.js' ), array(), KREISPORTAL_THEME_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
);

/* Statische Vorschau: Dateiadressen ohne „?ver=“, damit die Dateinamen auch unter Windows gültig sind. */
function kreisportal_ohne_version( string $adresse ): string {
	return ( function_exists( 'kp_statisch' ) && kp_statisch() ) ? remove_query_arg( 'ver', $adresse ) : $adresse;
}
add_filter( 'style_loader_src', 'kreisportal_ohne_version', 20 );
add_filter( 'script_loader_src', 'kreisportal_ohne_version', 20 );

/* Eigener Sprunglink im HTML statt des per JavaScript eingefügten Kern-Sprunglinks. */
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_block_template_skip_link' );
remove_action( 'wp_footer', 'the_block_template_skip_link' );

/* Keine Anfragen an fremde Server, keine unnötigen Kopfzeilen. Keine Profilbilder (Gravatar). */
add_filter( 'pre_option_show_avatars', '__return_zero' );
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'rest_output_link_wp_head' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'feed_links', 2 );
remove_action( 'wp_head', 'feed_links_extra', 3 );
remove_action( 'template_redirect', 'rest_output_link_header', 11 );
add_filter( 'emoji_svg_url', '__return_false' );
add_filter(
	'wp_resource_hints',
	static fn( array $hinweise, string $art ) => 'dns-prefetch' === $art ? array() : $hinweise,
	10,
	2
);

/** Hauptbereich: Ziel des Sprunglinks („#inhalt“), per Tastatur fokussierbar. */
add_filter(
	'render_block_core/group',
	static function ( string $html ): string {
		if ( str_starts_with( ltrim( $html ), '<main' ) && ! str_contains( substr( $html, 0, 200 ), 'tabindex' ) ) {
			$html = preg_replace( '/^(\s*<main)\b/', '$1 tabindex="-1"', $html, 1 );
		}
		return $html;
	}
);

/** Seitentitel: „Seite – Landkreis Lindenheide“. */
add_filter(
	'document_title_separator',
	static fn() => '–'
);

/* ---------------------------------------------------------------------------------------
 * Kopf- und Fußbereich als serverseitige Blöcke
 * ------------------------------------------------------------------------------------- */

add_action(
	'init',
	static function (): void {
		register_block_type(
			'kreisportal/kopf',
			array(
				'api_version'     => 3,
				'title'           => 'Kopfbereich',
				'category'        => 'kreisportal',
				'editor_script'   => 'kp-bloecke-editor',
				'render_callback' => 'kreisportal_kopf',
			)
		);
		register_block_type(
			'kreisportal/fuss',
			array(
				'api_version'     => 3,
				'title'           => 'Fußbereich',
				'category'        => 'kreisportal',
				'editor_script'   => 'kp-bloecke-editor',
				'render_callback' => 'kreisportal_fuss',
			)
		);
	},
	20
);

function kreisportal_im_intranet(): bool {
	return function_exists( 'kp_ist_intranet' ) && kp_ist_intranet();
}

/** Pfad der aktuellen Anfrage ohne Abfrage (für aria-current). */
function kreisportal_pfad(): string {
	$pfad = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ); // phpcs:ignore
	return '/' . trim( $pfad, '/' ) . '/';
}

/** Menüeinträge: [Bezeichnung, Pfad]. */
function kreisportal_menue( bool $intranet ): array {
	if ( $intranet ) {
		return array(
			array( 'Intranet-Start', '/intranet/' ),
			array( 'Telefonverzeichnis', '/intranet/telefonverzeichnis/' ),
			array( 'Organigramm', '/intranet/organigramm/' ),
			array( 'Wissen', '/intranet/wissen/' ),
			array( 'Dokumente', '/intranet/dokumente/' ),
			array( 'Termine', '/intranet/termine/' ),
			array( 'Fachbereiche', '/intranet/fachbereiche/' ),
			array( 'Neu im Haus', '/intranet/neu-im-haus/' ),
		);
	}
	return array(
		array( 'Dienstleistungen', '/dienstleistungen/' ),
		array( 'Verwaltung', '/verwaltung/' ),
		array( 'Ansprechpersonen', '/ansprechpersonen/' ),
		array( 'Standorte', '/standorte/' ),
		array( 'Aktuelles', '/aktuelles/' ),
		array( 'Veranstaltungen', '/veranstaltungen/' ),
		array( 'Karriere', '/stellen/' ),
		array( 'Ausschreibungen', '/ausschreibungen/' ),
	);
}

function kreisportal_marke( bool $intranet = false ): string {
	$symbol = function_exists( 'kp_symbol' ) ? kp_symbol( 'linde', 'kp-marke-symbol' ) : '';
	$ziel   = $intranet ? home_url( '/intranet/' ) : home_url( '/' );
	return '<a class="kp-marke" href="' . esc_url( $ziel ) . '">' . $symbol . '<span><span class="kp-marke-name">Landkreis Lindenheide</span><span class="kp-marke-zusatz">' . ( $intranet ? 'Intranet der Kreisverwaltung' : 'Kreisverwaltung' ) . '</span></span></a>';
}

function kreisportal_kopf(): string {
	$intranet = kreisportal_im_intranet();
	$pfad     = kreisportal_pfad();
	$sprache  = function_exists( 'kp_aktuelle_sprache' ) ? kp_aktuelle_sprache() : 'de';
	$lang     = in_array( $sprache, array( 'de', 'de-ls' ), true ) ? '' : ' lang="de"';

	$html  = '<div class="kp-kopf' . ( $intranet ? ' kp-kopf--intranet' : '' ) . '"' . $lang . '>';
	$html .= '<a class="kp-sprunglink" href="#inhalt">Zum Inhalt springen</a>';
	$statisch = function_exists( 'kp_statisch' ) && kp_statisch();
	$html    .= '<div class="kp-prototyp"><p><strong>Prototyp:</strong> Der Landkreis Lindenheide ist erfunden. Alle Inhalte sind Beispieldaten.' . ( $statisch ? ' Statische Vorschau ohne Server: Suche, Filter und Intranet arbeiten nur in der laufenden Installation.' : '' ) . '</p></div>';

	// Servicezeile: Zugänge, Sprachen, Intranet.
	$html .= '<div class="kp-servicezeile"><div class="kp-breite">';
	if ( ! $intranet && function_exists( 'kp_sprachwahl_html' ) ) {
		$html .= '<nav class="kp-sprachen" aria-label="Sprachen">' . kp_sprachwahl_html() . '</nav>';
	}
	$html .= '<nav class="kp-zugaenge" aria-label="Zugänge"><ul>';
	if ( ! $intranet ) {
		$html .= '<li><a href="' . esc_url( home_url( '/gebaerdensprache/' ) ) . '">Gebärdensprache</a></li>';
	}
	if ( is_user_logged_in() && function_exists( 'kp_darf_intranet' ) && kp_darf_intranet() ) {
		$html .= $intranet
			? '<li><a href="' . esc_url( home_url( '/' ) ) . '">Zur Website</a></li>'
			: '<li><a href="' . esc_url( home_url( '/intranet/' ) ) . '">' . ( function_exists( 'kp_symbol' ) ? kp_symbol( 'schloss' ) : '' ) . 'Intranet</a></li>';
		$html .= '<li><a href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">Abmelden</a></li>';
	} elseif ( ! $statisch ) {
		$html .= '<li><a href="' . esc_url( home_url( '/intranet/' ) ) . '">' . ( function_exists( 'kp_symbol' ) ? kp_symbol( 'schloss' ) : '' ) . 'Intranet für Beschäftigte</a></li>';
	}
	$html .= '</ul></nav></div></div>';

	// Kopfzeile: Marke, Suche, Hauptmenü.
	$html .= '<div class="kp-kopfzeile"><div class="kp-breite">';
	$html .= kreisportal_marke( $intranet );
	if ( $intranet ) {
		$html .= '<p class="kp-bereich">' . ( function_exists( 'kp_symbol' ) ? kp_symbol( 'schloss' ) : '' ) . 'Intranet</p>';
	} elseif ( ! is_front_page() && ! is_search() && function_exists( 'kp_suchformular' ) ) {
		$html .= '<div class="kp-kopfsuche">' . kp_suchformular( array( 'name' => 'Website durchsuchen', 'label' => 'Suche' ) ) . '</div>';
	}
	$html .= '<nav class="kp-hauptnav" aria-label="' . ( $intranet ? 'Intranet-Menü' : 'Hauptmenü' ) . '">';
	$html .= '<button type="button" class="kp-menueknopf" aria-expanded="false" aria-controls="kp-hauptmenue" hidden>' . ( function_exists( 'kp_symbol' ) ? kp_symbol( 'menue' ) : '' ) . '<span>Menü</span></button>';
	$html .= '<ul id="kp-hauptmenue">';
	foreach ( kreisportal_menue( $intranet ) as [ $name, $ziel ] ) {
		$aktuell = $pfad === $ziel;
		$bereich = ! $aktuell && '/' !== $ziel && '/intranet/' !== $ziel && str_starts_with( $pfad, $ziel );
		if ( '/aktuelles/' === $ziel && is_singular( 'post' ) ) {
			$bereich = true;
		}
		$html .= '<li><a href="' . esc_url( home_url( $ziel ) ) . '"' . ( $aktuell ? ' aria-current="page"' : '' ) . ( $bereich ? ' class="kp-aktiv"' : '' ) . '>' . esc_html( $name ) . '</a></li>';
	}
	$html .= '</ul></nav></div></div></div>';
	return $html;
}

function kreisportal_fuss(): string {
	$sprache = function_exists( 'kp_aktuelle_sprache' ) ? kp_aktuelle_sprache() : 'de';
	$lang    = in_array( $sprache, array( 'de', 'de-ls' ), true ) ? '' : ' lang="de"';
	$link    = static fn( string $pfad, string $name ) => '<li><a href="' . esc_url( home_url( $pfad ) ) . '">' . esc_html( $name ) . '</a></li>';

	$html  = '<div class="kp-fuss"' . $lang . '><div class="kp-breite kp-fuss-raster">';
	$html .= '<section aria-labelledby="kp-fuss-kontakt"><h2 id="kp-fuss-kontakt">Kreisverwaltung Lindenheide</h2><p>Am Lindenplatz 1<br>00815 Haselfurt</p>';
	$html .= '<p>Telefon: <a href="tel:+493023125100">030 23125-100</a><br>E-Mail: <a href="mailto:post@lindenheide.example">post@lindenheide.example</a></p></section>';
	$html .= '<nav aria-labelledby="kp-fuss-service"><h2 id="kp-fuss-service">Service</h2><ul>' . $link( '/dienstleistungen/', 'Dienstleistungen von A bis Z' ) . $link( '/ansprechpersonen/', 'Ansprechpersonen' ) . $link( '/standorte/', 'Standorte und Öffnungszeiten' ) . $link( '/downloads/', 'Formulare und Downloads' ) . $link( '/ueber-den-landkreis/', 'Über den Landkreis' ) . '</ul></nav>';
	$html .= '<nav aria-labelledby="kp-fuss-recht"><h2 id="kp-fuss-recht">Barrierefreiheit und Rechtliches</h2><ul>' . $link( '/barrierefreiheit/', 'Erklärung zur Barrierefreiheit' ) . '<li><a href="mailto:barrierefreiheit@lindenheide.example">Barriere melden</a></li>' . $link( '/leichte-sprache/', 'Leichte Sprache' ) . $link( '/gebaerdensprache/', 'Gebärdensprache' ) . $link( '/impressum/', 'Impressum' ) . $link( '/datenschutz/', 'Datenschutz' ) . '</ul></nav>';
	$html .= '</div><div class="kp-breite kp-fuss-unten"><p>Prototyp mit erfundenen Beispieldaten. Quelltext unter AGPL-3.0-or-later: <a href="https://github.com/panoherbe/kreisportal">Quelltext</a>. Umsetzung: <a href="https://panoherbe.com">panoherbe.com</a></p></div></div>';
	return $html;
}
