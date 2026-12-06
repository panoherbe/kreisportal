<?php
/**
 * Rechte der Testkonten als JSON (wp eval-file /werkzeuge/messen/rechte.php).
 * Prüft mit WordPress selbst (user_can), was jede Rolle darf.
 */
$id = static fn( string $typ, string $slug ): int => (int) ( get_posts( array( 'post_type' => $typ, 'name' => $slug, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) )[0] ?? 0 );
$bau     = $id( 'kp_dienstleistung', 'bauantrag' );
$kfz     = $id( 'kp_dienstleistung', 'fahrzeug-zulassen' );
$meldung = $id( 'kp_meldung', 'phishing-warnung' );
$wissen  = $id( 'kp_wissen', 'anhoerung-bauantrag' );
$pruefungen = array(
	'Dienstleistung „Bauantrag“ bearbeiten (Fachbereich Bauen)'       => static fn( $u ) => user_can( $u, 'edit_post', $bau ),
	'Dienstleistung „Fahrzeug zulassen“ bearbeiten (Fachbereich Ordnung)' => static fn( $u ) => user_can( $u, 'edit_post', $kfz ),
	'Inhalte veröffentlichen'                                          => static fn( $u ) => user_can( $u, 'publish_kp_inhalte' ),
	'Interne Meldung lesen'                                            => static fn( $u ) => user_can( $u, 'read_post', $meldung ),
	'Interne Meldung (Zentrale Dienste) bearbeiten'                    => static fn( $u ) => user_can( $u, 'edit_post', $meldung ),
	'Wissensartikel (Fachbereich Bauen) bearbeiten'                    => static fn( $u ) => user_can( $u, 'edit_post', $wissen ),
	'Lebenslagen und Fachbereiche pflegen'                             => static fn( $u ) => user_can( $u, 'manage_kp_begriffe' ),
	'Plugins oder Theme ändern'                                        => static fn( $u ) => user_can( $u, 'activate_plugins' ) || user_can( $u, 'switch_themes' ),
	'Benutzerkonten verwalten'                                         => static fn( $u ) => user_can( $u, 'edit_users' ),
);
$matrix = array();
foreach ( array( 'admin', 'redaktion', 'fachredaktion', 'mitarbeiterin' ) as $login ) {
	$u    = get_user_by( 'login', $login );
	$zeile = array( 'rolle' => implode( ',', $u->roles ) );
	foreach ( $pruefungen as $name => $f ) {
		$zeile[ $name ] = (bool) $f( $u->ID );
	}
	$matrix[ $login ] = $zeile;
}
$zeile = array( 'rolle' => '(nicht angemeldet)' );
foreach ( $pruefungen as $name => $f ) {
	$zeile[ $name ] = (bool) $f( 0 );
}
$matrix['besucher'] = $zeile;
echo wp_json_encode( $matrix, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
