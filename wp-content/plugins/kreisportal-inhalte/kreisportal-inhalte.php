<?php
/**
 * Plugin Name:       Kreisportal – Inhalte
 * Description:       Inhaltstypen, Dienstleistungssuche, strukturierte Daten, Schnittstellen, Sprachfassungen und Intranet für ein Kreis- oder Kommunalportal (Prototyp).
 * Version:           0.1.0
 * Requires at least: 7.0
 * Requires PHP:      8.3
 * Author:            Panagiotis Herbe
 * Author URI:        https://panoherbe.com
 * License:           AGPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/agpl-3.0.html
 * Text Domain:       kreisportal
 */

defined( 'ABSPATH' ) || exit;

const KP_VERSION = '0.1.0';
define( 'KP_DIR', __DIR__ );
define( 'KP_URL', plugin_dir_url( __FILE__ ) );

require_once KP_DIR . '/includes/hilfen.php';
require_once KP_DIR . '/includes/typen.php';
require_once KP_DIR . '/includes/felder.php';
require_once KP_DIR . '/includes/rollen.php';
require_once KP_DIR . '/includes/intranet.php';
require_once KP_DIR . '/includes/sprachen.php';
require_once KP_DIR . '/includes/suche.php';
require_once KP_DIR . '/includes/seo.php';
require_once KP_DIR . '/includes/schnittstellen.php';
require_once KP_DIR . '/includes/ansichten.php';
require_once KP_DIR . '/includes/ansichten-intranet.php';
require_once KP_DIR . '/includes/bloecke.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once KP_DIR . '/includes/beispieldaten.php';
}

register_activation_hook(
	__FILE__,
	static function () {
		kp_typen_registrieren();
		kp_rollen_einrichten();
		flush_rewrite_rules();
	}
);
