<?php
/**
 * WP-CLI: wp kreisportal beispieldaten <datei.json>
 *
 * Legt die erfundenen Beispieldaten an oder aktualisiert sie (idempotent: jeder Eintrag
 * trägt den Schlüssel „kp_seed“ und wird beim nächsten Lauf wiedergefunden).
 * Zeitangaben sind relativ zum Tag des Laufs („+12 18:00“ = in 12 Tagen um 18 Uhr),
 * damit Termine und Fristen immer in der Zukunft liegen.
 */

defined( 'ABSPATH' ) || exit;

class KP_Beispieldaten {

	private array $ids = array();
	private array $zaehler = array();

	/**
	 * Beispieldaten anlegen oder aktualisieren.
	 *
	 * ## OPTIONS
	 *
	 * <datei>
	 * : Pfad zur JSON-Datei mit den Beispieldaten.
	 *
	 * @when after_wp_load
	 */
	public function beispieldaten( array $args ): void {
		$daten = json_decode( (string) file_get_contents( $args[0] ), true ); // phpcs:ignore
		if ( ! is_array( $daten ) ) {
			WP_CLI::error( 'JSON nicht lesbar: ' . json_last_error_msg() );
		}
		wp_set_current_user( 1 );
		kp_rollen_einrichten();
		$this->aufraeumen();

		foreach ( $daten['begriffe'] as $taxonomie => $liste ) {
			foreach ( $liste as $i => $b ) {
				$this->begriff( $taxonomie, $b, $i );
			}
		}
		foreach ( $daten['standorte'] as $i => $s ) {
			$this->eintrag( 'kp_standort', $s, array( 'menu_order' => $i ) );
		}
		foreach ( $daten['einheiten'] as $i => $e ) {
			$this->eintrag( 'kp_einheit', $e, array( 'menu_order' => $i, 'post_parent' => $this->id( 'kp_einheit', $e['eltern'] ?? '' ) ) );
		}
		foreach ( $daten['personen'] as $p ) {
			$p['titel'] = $p['vorname'] . ' ' . $p['nachname'];
			$p['meta']  = array_merge( $p['meta'] ?? array(), array( 'kp_vorname' => $p['vorname'], 'kp_nachname' => $p['nachname'] ) );
			$this->eintrag( 'kp_person', $p );
		}
		// Zweiter Durchgang: Verweise, die erst jetzt aufgelöst werden können.
		foreach ( $daten['einheiten'] as $e ) {
			$this->eintrag( 'kp_einheit', $e, array( 'post_parent' => $this->id( 'kp_einheit', $e['eltern'] ?? '' ) ) );
		}
		foreach ( $daten['personen'] as $p ) {
			$p['titel'] = $p['vorname'] . ' ' . $p['nachname'];
			$p['meta']  = array_merge( $p['meta'] ?? array(), array( 'kp_vorname' => $p['vorname'], 'kp_nachname' => $p['nachname'] ) );
			$this->eintrag( 'kp_person', $p );
		}
		foreach ( array( 'dienstleistungen' => 'kp_dienstleistung', 'veranstaltungen' => 'kp_veranstaltung', 'stellen' => 'kp_stelle', 'ausschreibungen' => 'kp_ausschreibung' ) as $schluessel => $typ ) {
			foreach ( $daten[ $schluessel ] as $e ) {
				$this->eintrag( $typ, $e );
			}
		}
		foreach ( $daten['meldungen'] as $e ) {
			$this->eintrag( 'post', $e );
		}
		foreach ( $daten['seiten'] as $i => $e ) {
			$this->eintrag( 'page', $e, array( 'menu_order' => $i, 'post_parent' => $this->id( 'page', $e['eltern'] ?? '' ) ) );
		}
		foreach ( $daten['seiten'] as $e ) {
			if ( ! empty( $e['original'] ) ) {
				update_post_meta( $this->id( 'page', $e['slug'] ), 'kp_original', (string) $this->id( 'page', $e['original'] ) );
			}
		}
		foreach ( $daten['intranet']['seiten'] as $i => $e ) {
			$this->eintrag( 'kp_intranet', $e, array( 'menu_order' => $i, 'post_parent' => $this->id( 'kp_intranet', $e['eltern'] ?? '' ) ) );
		}
		foreach ( $daten['intranet']['meldungen'] as $e ) {
			$this->eintrag( 'kp_meldung', $e );
		}
		foreach ( $daten['intranet']['wissen'] as $e ) {
			$this->eintrag( 'kp_wissen', $e );
		}
		$this->downloads( $daten['downloads'] );
		$this->interne_dateien( $daten['intranet']['dateien'] );
		$this->benutzer( $daten['benutzer'] );

		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $this->id( 'page', 'startseite' ) );
		update_option( 'page_for_posts', $this->id( 'page', 'aktuelles' ) );
		update_option( 'posts_per_page', 10 );
		update_option( 'default_comment_status', 'closed' );
		update_option( 'default_ping_status', 'closed' );
		delete_transient( 'kp_wortschatz' );
		flush_rewrite_rules( false );

		foreach ( $this->zaehler as $typ => $anzahl ) {
			WP_CLI::log( sprintf( '%-20s %3d', $typ, $anzahl ) );
		}
		WP_CLI::success( 'Beispieldaten angelegt oder aktualisiert.' );
	}

	/** Mitgelieferte Beispielinhalte von WordPress entfernen. */
	private function aufraeumen(): void {
		foreach ( array( 'hello-world', 'hallo-welt', 'sample-page', 'beispiel-seite', 'privacy-policy', 'datenschutzerklaerung' ) as $slug ) {
			foreach ( get_posts( array( 'name' => $slug, 'post_type' => array( 'post', 'page' ), 'post_status' => 'any', 'numberposts' => -1 ) ) as $p ) {
				if ( ! get_post_meta( $p->ID, 'kp_seed', true ) ) {
					wp_delete_post( $p->ID, true );
				}
			}
		}
		$standard = get_term_by( 'slug', 'allgemein', 'category' ) ?: get_term_by( 'slug', 'uncategorized', 'category' );
		if ( $standard ) {
			wp_update_term( $standard->term_id, 'category', array( 'name' => 'Aktuelles', 'slug' => 'aktuelles-allgemein' ) );
		}
	}

	private function id( string $typ, string $slug ): int {
		if ( '' === $slug ) {
			return 0;
		}
		if ( isset( $this->ids[ $typ ][ $slug ] ) ) {
			return $this->ids[ $typ ][ $slug ];
		}
		$treffer = get_posts( array( 'post_type' => $typ, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'kp_seed', 'meta_value' => $typ . ':' . $slug ) );
		return $this->ids[ $typ ][ $slug ] = $treffer ? (int) $treffer[0] : 0;
	}

	/** „+12 18:00“ → Datum in 12 Tagen um 18:00; „-3“ → vor drei Tagen. */
	private function zeit( string $angabe, bool $mit_uhrzeit = true ): string {
		if ( ! preg_match( '/^([+-]\d+)(?:\s+(\d{1,2}:\d{2}))?$/', trim( $angabe ), $m ) ) {
			return $angabe;
		}
		$t = ( new DateTimeImmutable( 'today', wp_timezone() ) )->modify( $m[1] . ' days' );
		if ( ! empty( $m[2] ) ) {
			[ $h, $min ] = explode( ':', $m[2] );
			$t           = $t->setTime( (int) $h, (int) $min );
		}
		return $t->format( $mit_uhrzeit && ! empty( $m[2] ) ? 'Y-m-d H:i' : 'Y-m-d' );
	}

	private function begriff( string $taxonomie, array $b, int $reihenfolge ): void {
		$vorhanden = get_term_by( 'slug', $b['slug'], $taxonomie );
		$args      = array( 'slug' => $b['slug'], 'description' => $b['text'] ?? '' );
		$ergebnis  = $vorhanden ? wp_update_term( $vorhanden->term_id, $taxonomie, array_merge( $args, array( 'name' => $b['name'] ) ) ) : wp_insert_term( $b['name'], $taxonomie, $args );
		if ( is_wp_error( $ergebnis ) ) {
			WP_CLI::warning( $taxonomie . ': ' . $ergebnis->get_error_message() );
			return;
		}
		update_term_meta( $ergebnis['term_id'], 'kp_reihenfolge', $reihenfolge );
		if ( ! empty( $b['symbol'] ) ) {
			update_term_meta( $ergebnis['term_id'], 'kp_symbol', $b['symbol'] );
		}
		$this->zaehler[ 'Begriff ' . $taxonomie ] = ( $this->zaehler[ 'Begriff ' . $taxonomie ] ?? 0 ) + 1;
	}

	/** Einen Eintrag anlegen oder aktualisieren. */
	private function eintrag( string $typ, array $e, array $extra = array() ): int {
		$id     = $this->id( $typ, $e['slug'] );
		$status = ( $e['intern'] ?? false ) || in_array( $typ, kp_interne_typen(), true ) ? 'private' : 'publish';
		$post   = array_merge(
			array(
				'post_type'    => $typ,
				'post_title'   => $e['titel'],
				'post_name'    => $e['slug'],
				'post_status'  => $status,
				'post_content' => $this->inhalt( (string) ( $e['inhalt'] ?? '' ) ),
				'post_excerpt' => $e['kurz'] ?? '',
				'post_author'  => 1,
			),
			$extra
		);
		if ( ! empty( $e['datum'] ) ) {
			$datum                 = $this->zeit( $e['datum'] . ' 09:30' );
			$post['post_date']     = $datum . ':00';
			$post['post_date_gmt'] = get_gmt_from_date( $post['post_date'] );
		}
		if ( $id ) {
			$post['ID'] = $id;
			$ergebnis   = wp_update_post( wp_slash( $post ), true );
		} else {
			$ergebnis = wp_insert_post( wp_slash( $post ), true );
		}
		if ( is_wp_error( $ergebnis ) ) {
			WP_CLI::warning( $typ . ' ' . $e['slug'] . ': ' . $ergebnis->get_error_message() );
			return 0;
		}
		$id                              = (int) $ergebnis;
		$this->ids[ $typ ][ $e['slug'] ] = $id;
		update_post_meta( $id, 'kp_seed', $typ . ':' . $e['slug'] );

		foreach ( $e['meta'] ?? array() as $schluessel => $wert ) {
			update_post_meta( $id, $schluessel, wp_slash( $this->meta_wert( $schluessel, $wert ) ) );
		}
		foreach ( $e['verweise'] ?? array() as $schluessel => [ $zieltyp, $ziele ] ) {
			$ids = array_filter( array_map( fn( $slug ) => $this->id( $zieltyp, $slug ), (array) $ziele ) );
			update_post_meta( $id, $schluessel, implode( ',', $ids ) );
		}
		foreach ( $e['begriffe'] ?? array() as $taxonomie => $slugs ) {
			wp_set_object_terms( $id, (array) $slugs, $taxonomie );
		}
		if ( ! empty( $e['vorlage'] ) ) {
			update_post_meta( $id, '_wp_page_template', $e['vorlage'] );
		}
		$this->zaehler[ $typ ] = count( $this->ids[ $typ ] );
		return $id;
	}

	/** Klartext wird zu Absatz-Blöcken; {{datum:+16}} wird zum Datum in 16 Tagen. */
	private function inhalt( string $text ): string {
		$text = (string) preg_replace_callback(
			'/\{\{datum:([+-]\d+)\}\}/',
			fn( array $m ): string => wp_date( 'd.m.Y', ( new DateTimeImmutable( $this->zeit( $m[1] ), wp_timezone() ) )->getTimestamp() ),
			$text
		);
		if ( '' === trim( $text ) || str_contains( $text, '<!-- wp:' ) ) {
			return $text;
		}
		$bloecke = array();
		foreach ( preg_split( '/\n\s*\n/', trim( $text ) ) as $absatz ) {
			$bloecke[] = "<!-- wp:paragraph -->\n<p>" . esc_html( trim( $absatz ) ) . "</p>\n<!-- /wp:paragraph -->";
		}
		return implode( "\n\n", $bloecke );
	}

	private function meta_wert( string $schluessel, $wert ): string {
		if ( is_array( $wert ) ) {
			return implode( "\n", $wert );
		}
		$wert = (string) $wert;
		if ( in_array( $schluessel, array( 'kp_beginn', 'kp_ende', 'kp_frist' ), true ) ) {
			return $this->zeit( $wert );
		}
		return $wert;
	}

	/** Kleine PDF-Datei (eine Seite, Helvetica) ohne Zusatzbibliothek. */
	public static function pdf( string $titel, array $zeilen ): string {
		$text   = static fn( string $s ): string => str_replace( array( '\\', '(', ')' ), array( '\\\\', '\\(', '\\)' ), (string) mb_convert_encoding( $s, 'Windows-1252', 'UTF-8' ) );
		$stream = 'BT /F1 17 Tf 56 770 Td (' . $text( $titel ) . ") Tj ET\n";
		$stream .= 'BT /F1 10 Tf 56 748 Td (' . $text( 'Beispieldokument eines Prototyps. Landkreis Lindenheide ist erfunden.' ) . ") Tj ET\n";
		$y       = 712;
		foreach ( $zeilen as $zeile ) {
			$stream .= 'BT /F1 11 Tf 56 ' . $y . ' Td (' . $text( $zeile ) . ") Tj ET\n";
			$y      -= 20;
		}
		$objekte = array(
			'<< /Type /Catalog /Pages 2 0 R /Lang (de-DE) >>',
			'<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
			'<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
			'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
			'<< /Length ' . strlen( $stream ) . " >>\nstream\n" . $stream . 'endstream',
			'<< /Title (' . $text( $titel ) . ') /Producer (Kreisportal-Prototyp) >>',
		);
		$pdf     = "%PDF-1.4\n";
		$stellen = array();
		foreach ( $objekte as $i => $objekt ) {
			$stellen[] = strlen( $pdf );
			$pdf      .= ( $i + 1 ) . " 0 obj\n" . $objekt . "\nendobj\n";
		}
		$xref = strlen( $pdf );
		$pdf .= "xref\n0 " . ( count( $objekte ) + 1 ) . "\n0000000000 65535 f \n";
		foreach ( $stellen as $stelle ) {
			$pdf .= sprintf( "%010d 00000 n \n", $stelle );
		}
		return $pdf . 'trailer << /Size ' . ( count( $objekte ) + 1 ) . " /Root 1 0 R /Info 6 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
	}

	/** Öffentliche Downloads als Anhänge in der Mediathek. */
	private function downloads( array $liste ): void {
		$uploads = wp_upload_dir();
		foreach ( $liste as $d ) {
			$name   = $d['datei'];
			$pfad   = trailingslashit( $uploads['path'] ) . $name;
			file_put_contents( $pfad, self::pdf( $d['titel'], $d['zeilen'] ) ); // phpcs:ignore
			$treffer = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'kp_seed', 'meta_value' => 'download:' . $name ) );
			$post    = array(
				'post_title'     => $d['titel'],
				'post_content'   => $d['text'],
				'post_mime_type' => 'application/pdf',
				'post_status'    => 'inherit',
			);
			if ( $treffer ) {
				$post['ID'] = $treffer[0];
				wp_update_post( $post );
				$id = $treffer[0];
				update_attached_file( $id, $pfad );
			} else {
				$id = wp_insert_attachment( $post, $pfad );
			}
			update_post_meta( $id, 'kp_seed', 'download:' . $name );
			update_post_meta( $id, 'kp_download', $d['gruppe'] );
		}
		$this->zaehler['Downloads'] = count( $liste );
	}

	/** Interne Dateien außerhalb des Upload-Ordners, nur über /intranet/datei/ erreichbar. */
	private function interne_dateien( array $liste ): void {
		$ordner = kp_interner_ordner();
		wp_mkdir_p( $ordner );
		file_put_contents( $ordner . '/.htaccess', "Require all denied\n" ); // phpcs:ignore
		file_put_contents( $ordner . '/index.php', "<?php // Kein Verzeichnis.\n" ); // phpcs:ignore
		$verzeichnis = array();
		foreach ( $liste as $d ) {
			file_put_contents( $ordner . '/' . $d['datei'], self::pdf( $d['titel'], $d['zeilen'] ) ); // phpcs:ignore
			$verzeichnis[] = array( 'datei' => $d['datei'], 'titel' => $d['titel'], 'gruppe' => $d['gruppe'], 'text' => $d['text'] );
		}
		file_put_contents( $ordner . '/dateien.json', wp_json_encode( $verzeichnis, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ); // phpcs:ignore
		$this->zaehler['Interne Dateien'] = count( $liste );
	}

	/** Testkonten je Rolle. Passwort aus der Umgebung (KP_DEMO_PASSWORT), nur für den lokalen Betrieb. */
	private function benutzer( array $liste ): void {
		$passwort = (string) getenv( 'KP_DEMO_PASSWORT' );
		if ( '' === $passwort ) {
			WP_CLI::warning( 'KP_DEMO_PASSWORT fehlt: Testkonten nicht angelegt.' );
			return;
		}
		foreach ( $liste as $b ) {
			$nutzer = get_user_by( 'login', $b['login'] );
			$daten  = array(
				'user_login'   => $b['login'],
				'user_pass'    => $passwort,
				'user_email'   => $b['login'] . '@lindenheide.example',
				'display_name' => $b['name'],
				'first_name'   => $b['vorname'] ?? '',
				'last_name'    => $b['nachname'] ?? '',
				'role'         => $b['rolle'],
			);
			if ( $nutzer ) {
				$daten['ID'] = $nutzer->ID;
				$id          = wp_update_user( $daten );
			} else {
				$id = wp_insert_user( $daten );
			}
			if ( is_wp_error( $id ) ) {
				WP_CLI::warning( $b['login'] . ': ' . $id->get_error_message() );
				continue;
			}
			update_user_meta( $id, 'kp_fachbereich', $b['fachbereich'] ?? '' );
			// Editor ohne Begrüßungsfenster öffnen (für Vorführung und Messung).
			update_user_meta( $id, $GLOBALS['wpdb']->get_blog_prefix() . 'persisted_preferences', array( 'core/edit-post' => array( 'welcomeGuide' => false ), 'core' => array( 'enableChoosePatternModal' => false ), '_modified' => gmdate( 'c' ) ) );
			if ( ! empty( $b['person'] ) ) {
				update_user_meta( $id, 'kp_person', $this->id( 'kp_person', $b['person'] ) );
			}
		}
		$this->zaehler['Testkonten'] = count( $liste );
	}
}

WP_CLI::add_command( 'kreisportal', 'KP_Beispieldaten' );
