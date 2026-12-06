<?php
/**
 * Intranet: Zugangsschutz, interne Dateien, gespeicherte Checklisten.
 *
 * Entscheidung: Intranet und Website laufen in derselben Installation. Gründe:
 * Organisationseinheiten und Ansprechpersonen werden einmal gepflegt und speisen
 * Website, Telefonverzeichnis und Organigramm; ein Login, ein Rechtemodell, ein Update.
 * Der Schutz hängt am WordPress-Status „privat“ (siehe typen.php) und zusätzlich am
 * Pfad /intranet/: Wer dort nicht angemeldet ist, landet auf der Anmeldeseite.
 */

defined( 'ABSPATH' ) || exit;

/** Liegt die aktuelle Anfrage im Intranet? */
function kp_ist_intranet(): bool {
	$pfad  = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ); // phpcs:ignore
	$basis = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$pfad  = trim( substr( $pfad, strlen( rtrim( $basis, '/' ) ) ), '/' );
	if ( 'intranet' === $pfad || str_starts_with( $pfad, 'intranet/' ) ) {
		return true;
	}
	return is_singular( kp_interne_typen() ) || is_post_type_archive( kp_interne_typen() ) || is_tax( 'kp_wissensbereich' );
}

function kp_darf_intranet(): bool {
	return current_user_can( 'read_private_kp_inhalte' );
}

add_action(
	'template_redirect',
	static function (): void {
		if ( ! kp_ist_intranet() ) {
			return;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		if ( kp_darf_intranet() ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			$hier = home_url( add_query_arg( array() ) );
			wp_safe_redirect( wp_login_url( $hier ) );
			exit;
		}
		wp_die( esc_html__( 'Für das Intranet fehlt Ihrem Konto die Berechtigung.', 'kreisportal' ), 'Kein Zugang', array( 'response' => 403 ) );
	},
	0
);

add_filter(
	'wp_robots',
	static function ( array $robots ): array {
		if ( kp_ist_intranet() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}
);

/** Interne Dateien liegen außerhalb des öffentlichen Upload-Ordners. */
function kp_interner_ordner(): string {
	return WP_CONTENT_DIR . '/kreisportal-intern';
}

add_action(
	'template_redirect',
	static function (): void {
		$name = (string) get_query_var( 'kp_datei' );
		if ( '' === $name || ! kp_darf_intranet() ) {
			return;
		}
		$datei = kp_interner_ordner() . '/' . basename( $name );
		if ( ! preg_match( '/^[a-z0-9-]+\.pdf$/', basename( $name ) ) || ! is_readable( $datei ) ) {
			status_header( 404 );
			exit;
		}
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: inline; filename="' . basename( $name ) . '"' );
		header( 'Content-Length: ' . filesize( $datei ) );
		header( 'Cache-Control: private, no-store' );
		readfile( $datei ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	},
	1
);

/** Liste der internen Dateien (Name => Titel) aus der Begleitdatei. */
function kp_interne_dateien(): array {
	$liste = kp_interner_ordner() . '/dateien.json';
	if ( ! is_readable( $liste ) ) {
		return array();
	}
	$daten = json_decode( (string) file_get_contents( $liste ), true ); // phpcs:ignore
	return is_array( $daten ) ? $daten : array();
}

/** Checkliste (Onboarding): Fortschritt je Person speichern, ohne JavaScript (Formular mit Nonce). */
add_action(
	'template_redirect',
	static function (): void {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['kp_checkliste'] ) || ! kp_darf_intranet() ) { // phpcs:ignore
			return;
		}
		$seite = (int) $_POST['kp_checkliste']; // phpcs:ignore
		if ( ! wp_verify_nonce( sanitize_key( $_POST['kp_checkliste_nonce'] ?? '' ), 'kp_checkliste_' . $seite ) ) {
			wp_die( 'Die Sitzung ist abgelaufen. Bitte laden Sie die Seite neu.', 'Nicht gespeichert', array( 'response' => 400 ) );
		}
		$erledigt = array_map( 'intval', (array) ( $_POST['erledigt'] ?? array() ) ); // phpcs:ignore
		update_user_meta( get_current_user_id(), 'kp_checkliste_' . $seite, $erledigt );
		wp_safe_redirect( add_query_arg( 'gespeichert', '1', get_permalink( $seite ) ) . '#checkliste' );
		exit;
	},
	5
);
