<?php
/**
 * Custom post type, taxonomies and image sizes.
 *
 * @package SimpleCustomPortfolio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the "Portfolio" post type plus the "Project Type" and
 * "Project Category" taxonomies.
 *
 * All machine names are prefixed (scp_) so they never collide with a theme
 * or another plugin that already registers "portfolio" / "portfolio_category".
 */
final class SCP_Post_Types {

	const POST_TYPE = 'scp_portfolio';
	const TAX_TYPE  = 'scp_portfolio_type';
	const TAX_CAT   = 'scp_portfolio_cat';

	/**
	 * Hook everything up.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'init', array( __CLASS__, 'register_image_sizes' ) );
	}

	/**
	 * Register the post type and both taxonomies.
	 * Public + static so the activation hook can call it directly.
	 *
	 * @return void
	 */
	public static function register() {
		/**
		 * Filter the public URL base (default /portfolio/). Change it if your
		 * theme already uses that slug.
		 */
		$slug = sanitize_title( apply_filters( 'scp_portfolio_slug', 'portfolio' ) );

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'               => _x( 'Portfolio', 'post type general name', 'simple-custom-portfolio' ),
					'singular_name'      => _x( 'Portfolio Item', 'post type singular name', 'simple-custom-portfolio' ),
					'menu_name'          => __( 'Portfolio', 'simple-custom-portfolio' ),
					'add_new'            => __( 'Add Project', 'simple-custom-portfolio' ),
					'add_new_item'       => __( 'Add New Project', 'simple-custom-portfolio' ),
					'edit_item'          => __( 'Edit Project', 'simple-custom-portfolio' ),
					'new_item'           => __( 'New Project', 'simple-custom-portfolio' ),
					'view_item'          => __( 'View Project', 'simple-custom-portfolio' ),
					'all_items'          => __( 'All Projects', 'simple-custom-portfolio' ),
					'search_items'       => __( 'Search Projects', 'simple-custom-portfolio' ),
					'not_found'          => __( 'No projects found.', 'simple-custom-portfolio' ),
					'not_found_in_trash' => __( 'No projects found in Trash.', 'simple-custom-portfolio' ),
				),
				'public'          => true,
				'has_archive'     => false, // The shortcode is the listing page.
				'menu_icon'       => 'dashicons-portfolio',
				'menu_position'   => 20,
				'show_in_rest'    => true, // Block editor + REST API.
				'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
				'rewrite'         => array(
					'slug'       => $slug,
					'with_front' => false,
				),
				'capability_type' => 'post',
			)
		);

		// "Type" – a small, fixed set (Web Design, Photography, Apps…).
		register_taxonomy(
			self::TAX_TYPE,
			self::POST_TYPE,
			array(
				'labels'            => self::tax_labels( __( 'Project Types', 'simple-custom-portfolio' ), __( 'Project Type', 'simple-custom-portfolio' ) ),
				'hierarchical'      => true, // Checkbox UI in the editor.
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array(
					'slug'       => $slug . '-type',
					'with_front' => false,
				),
			)
		);

		// "Category" – the front-end filter bar is built from these.
		register_taxonomy(
			self::TAX_CAT,
			self::POST_TYPE,
			array(
				'labels'            => self::tax_labels( __( 'Project Categories', 'simple-custom-portfolio' ), __( 'Project Category', 'simple-custom-portfolio' ) ),
				'hierarchical'      => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array(
					'slug'       => $slug . '-category',
					'with_front' => false,
				),
			)
		);
	}

	/**
	 * Image sizes used by the layouts. Existing uploads fall back to the
	 * nearest size until thumbnails are regenerated.
	 *
	 * @return void
	 */
	public static function register_image_sizes() {
		add_image_size( 'scp-square', 600, 600, true ); // Grid.
		add_image_size( 'scp-card', 720, 480, true );   // Cards.
	}

	/**
	 * Seed default Type terms on activation (skipped if they already exist).
	 *
	 * @return void
	 */
	public static function create_default_terms() {
		$defaults = array(
			__( 'Web Design', 'simple-custom-portfolio' ),
			__( 'Photography', 'simple-custom-portfolio' ),
			__( 'Apps', 'simple-custom-portfolio' ),
		);

		foreach ( $defaults as $name ) {
			if ( ! term_exists( $name, self::TAX_TYPE ) ) {
				wp_insert_term( $name, self::TAX_TYPE );
			}
		}
	}

	/**
	 * Build a taxonomy label array.
	 *
	 * @param string $plural   Plural name.
	 * @param string $singular Singular name.
	 * @return array<string,string>
	 */
	private static function tax_labels( $plural, $singular ) {
		return array(
			'name'          => $plural,
			'singular_name' => $singular,
			'menu_name'     => $plural,
			/* translators: %s: taxonomy singular name. */
			'add_new_item'  => sprintf( __( 'Add New %s', 'simple-custom-portfolio' ), $singular ),
			/* translators: %s: taxonomy singular name. */
			'edit_item'     => sprintf( __( 'Edit %s', 'simple-custom-portfolio' ), $singular ),
			/* translators: %s: taxonomy plural name. */
			'search_items'  => sprintf( __( 'Search %s', 'simple-custom-portfolio' ), $plural ),
			/* translators: %s: taxonomy plural name. */
			'all_items'     => sprintf( __( 'All %s', 'simple-custom-portfolio' ), $plural ),
		);
	}
}
