<?php
/** Versionen der laufenden Installation als JSON (wp eval-file). */
global $wpdb, $wp_version;
echo wp_json_encode(
	array(
		'wordpress' => $wp_version,
		'php'       => PHP_VERSION,
		'datenbank' => $wpdb->db_server_info(),
		'sprache'   => get_locale(),
		'theme'     => wp_get_theme()->get( 'Name' ) . ' ' . wp_get_theme()->get( 'Version' ),
		'plugins'   => array_values( array_map( static fn( $p ) => $p, (array) get_option( 'active_plugins' ) ) ),
		'inhalte'   => array_map( static fn( $t ) => (int) wp_count_posts( $t )->publish + (int) wp_count_posts( $t )->private, array_combine( array( 'kp_dienstleistung', 'kp_person', 'kp_einheit', 'kp_standort', 'kp_veranstaltung', 'kp_stelle', 'kp_ausschreibung', 'kp_meldung', 'kp_wissen', 'kp_intranet', 'post', 'page' ), array( 'kp_dienstleistung', 'kp_person', 'kp_einheit', 'kp_standort', 'kp_veranstaltung', 'kp_stelle', 'kp_ausschreibung', 'kp_meldung', 'kp_wissen', 'kp_intranet', 'post', 'page' ) ) ),
	),
	JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
);
