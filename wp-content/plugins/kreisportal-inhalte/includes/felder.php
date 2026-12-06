<?php
/**
 * Felder je Inhaltstyp: eine Definition für Speicherung, Eingabemaske, Ausgabe und Export.
 * Ohne Zusatz-Plugins: WordPress-Metadaten plus ein eigener Kasten „Angaben“ im Editor.
 *
 * Feldarten: text, email, url, zahl, datum, datumzeit, liste (eine Angabe je Zeile),
 * auswahl, janein, beitrag (Verweis auf einen Eintrag), beitraege (mehrere Verweise).
 */

defined( 'ABSPATH' ) || exit;

function kp_felder(): array {
	$einheit  = array( 'Zuständige Organisationseinheit', 'beitrag', 'kp_einheit' );
	$standort = array( 'Standort', 'beitrag', 'kp_standort' );
	return array(
		'kp_dienstleistung' => array(
			'kp_voraussetzungen' => array( 'Voraussetzungen', 'liste' ),
			'kp_unterlagen'      => array( 'Erforderliche Unterlagen', 'liste' ),
			'kp_kosten'          => array( 'Kosten', 'text' ),
			'kp_dauer'           => array( 'Bearbeitungsdauer', 'text' ),
			'kp_fristen'         => array( 'Fristen', 'text' ),
			'kp_rechtsgrundlage' => array( 'Rechtsgrundlagen', 'liste' ),
			'kp_online_url'      => array( 'Online-Antrag (Adresse)', 'url' ),
			'kp_termin_url'      => array( 'Terminbuchung (Adresse im Terminsystem)', 'url' ),
			'kp_einheit'         => $einheit,
			'kp_personen'        => array( 'Ansprechpersonen', 'beitraege', 'kp_person' ),
			'kp_synonyme'        => array( 'Weitere Suchbegriffe (mit Komma getrennt)', 'text' ),
			'kp_top'             => array( 'Auf der Startseite unter „Häufig gesucht“ zeigen', 'janein' ),
		),
		'kp_person'         => array(
			'kp_vorname'          => array( 'Vorname', 'text' ),
			'kp_nachname'         => array( 'Nachname', 'text' ),
			'kp_funktion'         => array( 'Funktion', 'text' ),
			'kp_einheit'          => array( 'Organisationseinheit', 'beitrag', 'kp_einheit' ),
			'kp_telefon'          => array( 'Telefon', 'text' ),
			'kp_email'            => array( 'E-Mail', 'email' ),
			'kp_raum'             => array( 'Raum', 'text' ),
			'kp_standort'         => $standort,
			'kp_sprechzeiten'     => array( 'Sprechzeiten', 'liste' ),
			'kp_kurzwahl'         => array( 'Interne Kurzwahl', 'text', 'intern' => true ),
			'kp_vertretung'       => array( 'Vertretung', 'beitrag', 'kp_person', 'intern' => true ),
		),
		'kp_einheit'        => array(
			'kp_kurzname'        => array( 'Kurzbezeichnung', 'text' ),
			'kp_art'             => array( 'Art', 'auswahl', array( 'Verwaltungsleitung', 'Stabsstelle', 'Dezernat', 'Amt', 'Sachgebiet' ) ),
			'kp_leitung'         => array( 'Leitung', 'beitrag', 'kp_person' ),
			'kp_telefon'         => array( 'Telefon', 'text' ),
			'kp_email'           => array( 'E-Mail', 'email' ),
			'kp_standort'        => $standort,
			'kp_oeffnungszeiten' => array( 'Öffnungszeiten', 'liste' ),
		),
		'kp_standort'       => array(
			'kp_strasse'          => array( 'Straße und Hausnummer', 'text' ),
			'kp_plz'              => array( 'Postleitzahl', 'text' ),
			'kp_ort'              => array( 'Ort', 'text' ),
			'kp_oeffnungszeiten'  => array( 'Öffnungszeiten', 'liste' ),
			'kp_barrierefreiheit' => array( 'Barrierefreiheit vor Ort', 'liste' ),
			'kp_oepnv'            => array( 'Anfahrt mit Bus und Bahn', 'text' ),
			'kp_parken'           => array( 'Parken', 'text' ),
			'kp_karte_x'          => array( 'Lage auf der Übersichtskarte: waagerecht (0–100)', 'zahl' ),
			'kp_karte_y'          => array( 'Lage auf der Übersichtskarte: senkrecht (0–100)', 'zahl' ),
		),
		'kp_veranstaltung'  => array(
			'kp_beginn'        => array( 'Beginn', 'datumzeit' ),
			'kp_ende'          => array( 'Ende', 'datumzeit' ),
			'kp_ort'           => array( 'Ort (Raum, Gebäude)', 'text' ),
			'kp_standort'      => $standort,
			'kp_veranstalter'  => array( 'Veranstalter', 'beitrag', 'kp_einheit' ),
			'kp_eintritt'      => array( 'Eintritt', 'text' ),
			'kp_anmeldung_url' => array( 'Anmeldung (Adresse)', 'url' ),
			'kp_barrierefrei'  => array( 'Hinweise zur Barrierefreiheit', 'text' ),
		),
		'kp_stelle'         => array(
			'kp_kennziffer'     => array( 'Kennziffer', 'text' ),
			'kp_entgelt'        => array( 'Entgelt- oder Besoldungsgruppe', 'text' ),
			'kp_entgelt_min'    => array( 'Monatsentgelt von (Euro, brutto)', 'zahl' ),
			'kp_entgelt_max'    => array( 'Monatsentgelt bis (Euro, brutto)', 'zahl' ),
			'kp_umfang'         => array( 'Umfang', 'auswahl', array( 'Vollzeit', 'Teilzeit', 'Vollzeit oder Teilzeit' ) ),
			'kp_befristung'     => array( 'Befristung', 'text' ),
			'kp_beginn_text'    => array( 'Beginn', 'text' ),
			'kp_frist'          => array( 'Bewerbungsfrist', 'datum' ),
			'kp_einsatzort'     => array( 'Einsatzort', 'beitrag', 'kp_standort' ),
			'kp_einheit'        => array( 'Organisationseinheit', 'beitrag', 'kp_einheit' ),
			'kp_bewerbung_url'  => array( 'Bewerbung (Adresse im Bewerbungsportal)', 'url' ),
		),
		'kp_ausschreibung'  => array(
			'kp_aktenzeichen'  => array( 'Aktenzeichen', 'text' ),
			'kp_vergabeart'    => array( 'Verfahrensart', 'auswahl', array( 'Öffentliche Ausschreibung', 'Beschränkte Ausschreibung', 'Verhandlungsvergabe', 'Offenes Verfahren (EU)' ) ),
			'kp_leistungsart'  => array( 'Leistungsart', 'auswahl', array( 'Bauleistung', 'Lieferleistung', 'Dienstleistung' ) ),
			'kp_frist'         => array( 'Angebotsfrist', 'datumzeit' ),
			'kp_ausfuehrung'   => array( 'Ausführungszeitraum', 'text' ),
			'kp_plattform_url' => array( 'Unterlagen auf der Vergabeplattform (Adresse)', 'url' ),
			'kp_einheit'       => array( 'Vergabestelle', 'beitrag', 'kp_einheit' ),
		),
		'kp_meldung'        => array(
			'kp_wichtig' => array( 'Als „Wichtig“ hervorheben', 'janein' ),
		),
		'kp_wissen'         => array(),
		'kp_intranet'       => array(
			'kp_aufgaben' => array( 'Checkliste (eine Aufgabe je Zeile; nur für Checklisten-Seiten)', 'liste' ),
		),
	);
}

/** Metadaten registrieren (REST nur für nicht interne Felder). */
add_action(
	'init',
	static function (): void {
		foreach ( kp_felder() as $typ => $felder ) {
			foreach ( $felder as $schluessel => $f ) {
				register_post_meta(
					$typ,
					$schluessel,
					array(
						'type'          => 'string',
						'single'        => true,
						'default'       => '',
						'show_in_rest'  => empty( $f['intern'] ),
						'auth_callback' => static fn( $erlaubt, $key, $post_id ) => current_user_can( 'edit_post', $post_id ),
					)
				);
			}
		}
		foreach ( array( 'kp_sprache', 'kp_original' ) as $schluessel ) {
			register_post_meta( 'page', $schluessel, array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => static fn( $e, $k, $id ) => current_user_can( 'edit_post', $id ) ) );
		}
	},
	20
);

/** Eingabekasten „Angaben“ in jedem eigenen Inhaltstyp. */
add_action(
	'add_meta_boxes',
	static function ( string $typ ): void {
		$felder = kp_felder()[ $typ ] ?? array();
		if ( ! $felder ) {
			return;
		}
		add_meta_box( 'kp_angaben', 'Angaben', 'kp_angaben_kasten', $typ, 'normal', 'high' );
	}
);

function kp_angaben_kasten( WP_Post $post ): void {
	wp_nonce_field( 'kp_angaben_' . $post->ID, 'kp_angaben_nonce' );
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( kp_felder()[ $post->post_type ] as $schluessel => $f ) {
		[ $label, $art ] = $f;
		$wert = (string) get_post_meta( $post->ID, $schluessel, true );
		$id   = 'kp-feld-' . $schluessel;
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . ( ! empty( $f['intern'] ) ? ' <em>(nur intern sichtbar)</em>' : '' ) . '</label></th><td>';
		switch ( $art ) {
			case 'liste':
				echo '<textarea class="large-text" rows="4" id="' . esc_attr( $id ) . '" name="' . esc_attr( $schluessel ) . '">' . esc_textarea( $wert ) . '</textarea><p class="description">Eine Angabe je Zeile.</p>';
				break;
			case 'auswahl':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $schluessel ) . '"><option value="">–</option>';
				foreach ( $f[2] as $option ) {
					echo '<option' . selected( $wert, $option, false ) . '>' . esc_html( $option ) . '</option>';
				}
				echo '</select>';
				break;
			case 'janein':
				echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $schluessel ) . '" value="1"' . checked( $wert, '1', false ) . '>';
				break;
			case 'beitrag':
			case 'beitraege':
				$ziele    = get_posts( array( 'post_type' => $f[2], 'post_status' => array( 'publish', 'private' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
				$gewaehlt = array_map( 'intval', explode( ',', $wert ) );
				$mehrfach = 'beitraege' === $art;
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $schluessel ) . ( $mehrfach ? '[]" multiple size="6' : '' ) . '">';
				if ( ! $mehrfach ) {
					echo '<option value="">–</option>';
				}
				foreach ( $ziele as $ziel ) {
					echo '<option value="' . (int) $ziel->ID . '"' . ( in_array( $ziel->ID, $gewaehlt, true ) ? ' selected' : '' ) . '>' . esc_html( $ziel->post_title ) . '</option>';
				}
				echo '</select>';
				break;
			default:
				$typen = array( 'email' => 'email', 'url' => 'url', 'zahl' => 'number', 'datum' => 'date', 'datumzeit' => 'datetime-local' );
				$html  = $typen[ $art ] ?? 'text';
				$anzeige = 'datumzeit' === $art ? str_replace( ' ', 'T', $wert ) : $wert;
				echo '<input class="regular-text" type="' . esc_attr( $html ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $schluessel ) . '" value="' . esc_attr( $anzeige ) . '">';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';
}

add_action(
	'save_post',
	static function ( int $post_id, WP_Post $post ): void {
		$felder = kp_felder()[ $post->post_type ] ?? array();
		if ( ! $felder || ! isset( $_POST['kp_angaben_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( $_POST['kp_angaben_nonce'] ), 'kp_angaben_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		foreach ( $felder as $schluessel => $f ) {
			$roh = $_POST[ $schluessel ] ?? ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$wert = kp_feld_bereinigen( $f[1], wp_unslash( $roh ) );
			update_post_meta( $post_id, $schluessel, $wert );
		}
	},
	10,
	2
);

function kp_feld_bereinigen( string $art, $roh ): string {
	switch ( $art ) {
		case 'liste':
			return sanitize_textarea_field( (string) $roh );
		case 'email':
			return sanitize_email( (string) $roh );
		case 'url':
			return esc_url_raw( (string) $roh );
		case 'zahl':
			return '' === $roh ? '' : (string) (float) $roh;
		case 'janein':
			return $roh ? '1' : '';
		case 'beitraege':
			return implode( ',', array_filter( array_map( 'intval', (array) $roh ) ) );
		case 'beitrag':
			return (string) (int) $roh ?: '';
		case 'datumzeit':
			return str_replace( 'T', ' ', substr( sanitize_text_field( (string) $roh ), 0, 16 ) );
		default:
			return sanitize_text_field( (string) $roh );
	}
}
