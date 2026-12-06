<?php
/**
 * Rollen und Rechte.
 *
 * - Administration (WordPress „administrator“): alles.
 * - Zentrale Redaktion: alle Inhalte aller Fachbereiche, veröffentlichen, Begriffe pflegen.
 * - Fachredaktion: nur Inhalte des eigenen Fachbereichs (Benutzerfeld „kp_fachbereich“);
 *   neue Inhalte gehen zur Freigabe an die zentrale Redaktion („Ausstehender Review“).
 * - Mitarbeitende: lesen das Intranet, bearbeiten nichts.
 */

defined( 'ABSPATH' ) || exit;

function kp_alle_rechte(): array {
	return array(
		'edit_kp_inhalte',
		'edit_others_kp_inhalte',
		'edit_published_kp_inhalte',
		'edit_private_kp_inhalte',
		'publish_kp_inhalte',
		'read_private_kp_inhalte',
		'delete_kp_inhalte',
		'delete_others_kp_inhalte',
		'delete_published_kp_inhalte',
		'delete_private_kp_inhalte',
		'manage_kp_begriffe',
		'kp_alle_fachbereiche',
	);
}

function kp_rollen_einrichten(): void {
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( kp_alle_rechte() as $recht ) {
			$admin->add_cap( $recht );
		}
	}
	$editor     = get_role( 'editor' );
	$redaktion  = array_merge( $editor ? $editor->capabilities : array( 'read' => true ), array_fill_keys( kp_alle_rechte(), true ) );
	$rollen     = array(
		'kp_zentrale_redaktion' => array( 'Zentrale Redaktion', $redaktion ),
		'kp_fachredaktion'      => array(
			'Fachredaktion',
			array(
				'read'                      => true,
				'upload_files'              => true,
				'edit_kp_inhalte'           => true,
				'edit_others_kp_inhalte'    => true,
				'edit_published_kp_inhalte' => true,
				'edit_private_kp_inhalte'   => true,
				'read_private_kp_inhalte'   => true,
				'delete_kp_inhalte'         => true,
			),
		),
		'kp_mitarbeitende'      => array(
			'Mitarbeitende',
			array(
				'read'                    => true,
				'read_private_kp_inhalte' => true,
			),
		),
	);
	foreach ( $rollen as $name => [ $titel, $rechte ] ) {
		remove_role( $name );
		add_role( $name, $titel, $rechte );
	}
	update_option( 'kp_rollen_version', KP_VERSION );
}

add_action(
	'init',
	static function (): void {
		if ( get_option( 'kp_rollen_version' ) !== KP_VERSION ) {
			kp_rollen_einrichten();
		}
	},
	1
);

/** Fachredaktion: Bearbeiten nur im eigenen Fachbereich. */
add_filter(
	'map_meta_cap',
	static function ( array $rechte, string $recht, int $user_id, array $args ): array {
		if ( ! in_array( $recht, array( 'edit_post', 'delete_post', 'publish_post' ), true ) || empty( $args[0] ) ) {
			return $rechte;
		}
		$post = get_post( (int) $args[0] );
		if ( ! $post || ! str_starts_with( $post->post_type, 'kp_' ) || 'auto-draft' === $post->post_status ) {
			return $rechte;
		}
		if ( user_can( $user_id, 'kp_alle_fachbereiche' ) ) {
			return $rechte;
		}
		$fachbereich = (string) get_user_meta( $user_id, 'kp_fachbereich', true );
		if ( '' === $fachbereich ) {
			// Ohne zugewiesenen Fachbereich darf die Fachredaktion nichts bearbeiten.
			$rechte[] = 'do_not_allow';
			return $rechte;
		}
		$begriffe = wp_get_object_terms( $post->ID, 'kp_fachbereich', array( 'fields' => 'slugs' ) );
		if ( is_wp_error( $begriffe ) || ! in_array( $fachbereich, $begriffe, true ) ) {
			$rechte[] = 'do_not_allow';
		}
		return $rechte;
	},
	10,
	4
);

/** Neue Einträge der Fachredaktion bekommen automatisch ihren Fachbereich. */
add_action(
	'wp_after_insert_post',
	static function ( int $post_id, WP_Post $post ): void {
		if ( ! str_starts_with( $post->post_type, 'kp_' ) || 'auto-draft' === $post->post_status ) {
			return;
		}
		$fachbereich = (string) get_user_meta( get_current_user_id(), 'kp_fachbereich', true );
		if ( '' === $fachbereich || current_user_can( 'kp_alle_fachbereiche' ) ) {
			return;
		}
		if ( ! wp_get_object_terms( $post_id, 'kp_fachbereich', array( 'fields' => 'ids' ) ) ) {
			wp_set_object_terms( $post_id, $fachbereich, 'kp_fachbereich' );
		}
	},
	10,
	2
);

/** Mitarbeitende landen nach der Anmeldung im Intranet und sehen keine Werkzeugleiste. */
add_filter(
	'login_redirect',
	static function ( $ziel, $angefragt, $user ) {
		if ( $user instanceof WP_User && ! $user->has_cap( 'edit_kp_inhalte' ) && $user->has_cap( 'read_private_kp_inhalte' ) ) {
			return ( $angefragt && ! str_contains( $angefragt, 'wp-admin' ) ) ? $angefragt : home_url( '/intranet/' );
		}
		return $ziel;
	},
	10,
	3
);

add_filter(
	'show_admin_bar',
	static fn( bool $zeigen ): bool => $zeigen && current_user_can( 'edit_kp_inhalte' )
);

add_action(
	'admin_init',
	static function (): void {
		if ( wp_doing_ajax() || current_user_can( 'edit_kp_inhalte' ) || current_user_can( 'edit_posts' ) ) {
			return;
		}
		global $pagenow;
		if ( 'profile.php' !== $pagenow ) {
			wp_safe_redirect( home_url( '/intranet/' ) );
			exit;
		}
	}
);

/** Anmeldeseite im Stil des Portals, ohne Sprachauswahl (die Oberfläche ist deutsch). */
add_filter( 'login_display_language_dropdown', '__return_false' );
add_filter( 'login_headerurl', static fn() => home_url( '/' ) );
add_filter( 'login_headertext', static fn() => 'Landkreis Lindenheide – Anmeldung' );
add_action(
	'login_enqueue_scripts',
	static function (): void {
		echo '<style>body.login{background:#eef3f4;color:#1b2426}.login h1 a{background:none!important;width:auto!important;height:auto!important;text-indent:0!important;font-size:1.5rem;line-height:1.3;color:#0b5866!important;font-weight:700}.login #nav a,.login #backtoblog a{color:#0b5866!important}.wp-core-ui .button-primary{background:#0b5866;border-color:#0b5866}.login form{border-radius:8px}</style>';
	}
);
add_filter(
	'login_message',
	static fn( $nachricht ) => $nachricht . '<p class="message">Intranet des erfundenen Landkreises Lindenheide (Prototyp). Die Testzugänge stehen in der Anleitung des Prototyps.</p>'
);
