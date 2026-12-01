<?php
/**
 * Plugin Name:       Simple Custom Portfolio
 * Plugin URI:        https://thegeeklygal.com/
 * Description:       Portfolio post type with project types, categories, multi-image galleries, three layouts (grid, masonry, cards), category filtering, pagination and a swipeable lightbox. Display it with [simple_portfolio].
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      8.0
 * Author:            The Geekly Gal
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       simple-custom-portfolio
 * Domain Path:       /languages
 *
 * @package SimpleCustomPortfolio
 */

// Block direct access to the file.
defined( 'ABSPATH' ) || exit;

/*
 * -------------------------------------------------------------------------
 * Constants
 * -------------------------------------------------------------------------
 */
define( 'SCP_VERSION', '1.0.0' );
define( 'SCP_FILE', __FILE__ );
define( 'SCP_PATH', plugin_dir_path( __FILE__ ) );
define( 'SCP_URL', plugin_dir_url( __FILE__ ) );

/*
 * -------------------------------------------------------------------------
 * Includes – one class per responsibility.
 * -------------------------------------------------------------------------
 */
require_once SCP_PATH . 'includes/class-scp-post-types.php';
require_once SCP_PATH . 'includes/class-scp-meta-boxes.php';
require_once SCP_PATH . 'includes/class-scp-shortcode.php';

/*
 * -------------------------------------------------------------------------
 * Activation / deactivation
 * -------------------------------------------------------------------------
 */

/**
 * Activation: register the CPT + taxonomies so their rewrite rules exist,
 * seed a few default "Type" terms, then flush permalinks once.
 *
 * @return void
 */
function scp_activate() {
	SCP_Post_Types::register();
	SCP_Post_Types::create_default_terms();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'scp_activate' );

/**
 * Deactivation: unregister the CPT + taxonomies and flush permalinks so no
 * dead /portfolio/ URLs remain. Content is intentionally NOT deleted – the
 * projects reappear as soon as the plugin is re-activated.
 *
 * @return void
 */
function scp_deactivate() {
	unregister_taxonomy( SCP_Post_Types::TAX_TYPE );
	unregister_taxonomy( SCP_Post_Types::TAX_CAT );
	unregister_post_type( SCP_Post_Types::POST_TYPE );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'scp_deactivate' );

/*
 * -------------------------------------------------------------------------
 * Bootstrap
 * -------------------------------------------------------------------------
 */

/**
 * Wire every component to its hooks.
 *
 * @return void
 */
function scp_init() {
	SCP_Post_Types::init();
	SCP_Shortcode::init();

	// Meta boxes are only needed in wp-admin.
	if ( is_admin() ) {
		SCP_Meta_Boxes::init();
	}
}
add_action( 'plugins_loaded', 'scp_init' );

/**
 * Load translations (on init, as required since WP 6.7).
 *
 * @return void
 */
function scp_load_textdomain() {
	load_plugin_textdomain( 'simple-custom-portfolio', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'scp_load_textdomain', 0 );
