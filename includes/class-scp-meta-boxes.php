<?php
/**
 * "Project Images" meta box: multiple images, each with a description and
 * an optional external link.
 *
 * @package SimpleCustomPortfolio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin UI + secure saving of the gallery meta.
 *
 * Stored in one protected post meta key (leading underscore hides it from
 * the Custom Fields box) as an ordered array:
 *   [ [ 'id' => 123, 'description' => '...', 'link' => 'https://...' ], ... ]
 */
final class SCP_Meta_Boxes {

	const META_KEY     = '_scp_gallery';
	const NONCE_ACTION = 'scp_save_gallery';
	const NONCE_NAME   = 'scp_gallery_nonce';
	const FIELD        = 'scp_gallery';

	/**
	 * Hook everything up (admin only).
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add' ) );
		add_action( 'save_post_' . SCP_Post_Types::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Read the gallery for a post. Always returns an array.
	 *
	 * @param int $post_id Post ID.
	 * @return array<int,array{id:int,description:string,link:string}>
	 */
	public static function get_items( $post_id ) {
		$items = get_post_meta( (int) $post_id, self::META_KEY, true );
		return is_array( $items ) ? $items : array();
	}

	/**
	 * Register the meta box.
	 *
	 * @return void
	 */
	public static function add() {
		add_meta_box(
			'scp-gallery',
			__( 'Project Images', 'simple-custom-portfolio' ),
			array( __CLASS__, 'render' ),
			SCP_Post_Types::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Load the media modal + our admin script ONLY on the portfolio edit screen.
	 *
	 * @param string $hook Current admin page.
	 * @return void
	 */
	public static function enqueue( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || SCP_Post_Types::POST_TYPE !== $screen->post_type ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'scp-admin', SCP_URL . 'assets/css/scp-admin.css', array(), SCP_VERSION );
		wp_enqueue_script( 'scp-admin', SCP_URL . 'assets/js/scp-admin.js', array( 'jquery', 'jquery-ui-sortable' ), SCP_VERSION, true );
		wp_localize_script(
			'scp-admin',
			'scpAdmin',
			array(
				'frameTitle'  => __( 'Select project images', 'simple-custom-portfolio' ),
				'frameButton' => __( 'Add to project', 'simple-custom-portfolio' ),
			)
		);
	}

	/**
	 * Meta box markup.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render( $post ) {
		// Nonce: proves the save request came from this form.
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$items = self::get_items( $post->ID );
		?>
		<p class="description">
			<?php esc_html_e( 'Add one or more images. Drag rows to reorder. The project description itself goes in the main editor above – it is shown beside the images in the lightbox.', 'simple-custom-portfolio' ); ?>
		</p>

		<ul id="scp-gallery-list" class="scp-gallery-list">
			<?php
			foreach ( $items as $index => $item ) {
				self::render_row( (string) $index, $item );
			}
			?>
		</ul>

		<p class="scp-gallery-empty"<?php echo $items ? ' hidden' : ''; ?>>
			<?php esc_html_e( 'No images yet.', 'simple-custom-portfolio' ); ?>
		</p>

		<p>
			<button type="button" class="button button-primary" id="scp-gallery-add">
				<?php esc_html_e( 'Add images', 'simple-custom-portfolio' ); ?>
			</button>
		</p>

		<?php // Row template cloned by scp-admin.js; __INDEX__ is replaced with a unique key. ?>
		<script type="text/html" id="tmpl-scp-gallery-row">
			<?php self::render_row( '__INDEX__', array() ); ?>
		</script>
		<?php
	}

	/**
	 * One repeatable row. Every value is escaped for its context.
	 *
	 * @param string $key  Array key used in the field names.
	 * @param array  $item Saved values.
	 * @return void
	 */
	private static function render_row( $key, $item ) {
		$id          = absint( $item['id'] ?? 0 );
		$description = (string) ( $item['description'] ?? '' );
		$link        = (string) ( $item['link'] ?? '' );
		$name        = self::FIELD . '[' . $key . ']';
		?>
		<li class="scp-gallery-row">
			<span class="scp-gallery-handle dashicons dashicons-move" title="<?php esc_attr_e( 'Drag to reorder', 'simple-custom-portfolio' ); ?>"></span>

			<div class="scp-gallery-thumb">
				<?php
				// Core returns an escaped <img> tag.
				echo $id ? wp_get_attachment_image( $id, 'thumbnail' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			</div>

			<input type="hidden" class="scp-gallery-id" name="<?php echo esc_attr( $name ); ?>[id]" value="<?php echo esc_attr( (string) $id ); ?>">

			<div class="scp-gallery-fields">
				<label>
					<span><?php esc_html_e( 'Image description', 'simple-custom-portfolio' ); ?></span>
					<textarea class="widefat scp-gallery-desc" rows="2" name="<?php echo esc_attr( $name ); ?>[description]"><?php echo esc_textarea( $description ); ?></textarea>
				</label>
				<label>
					<span><?php esc_html_e( 'External link (optional)', 'simple-custom-portfolio' ); ?></span>
					<input type="url" class="widefat" placeholder="https://" name="<?php echo esc_attr( $name ); ?>[link]" value="<?php echo esc_url( $link ); ?>">
				</label>
			</div>

			<button type="button" class="button-link button-link-delete scp-gallery-remove">
				<?php esc_html_e( 'Remove', 'simple-custom-portfolio' ); ?>
			</button>
		</li>
		<?php
	}

	/**
	 * Save handler: nonce → autosave → capability → sanitize every field.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public static function save( $post_id, $post ) {
		// 1. Nonce. (The block editor's REST save has no nonce and is skipped;
		// the classic meta-box POST that follows it does have one.)
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ||
			! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return;
		}

		// 2. Ignore autosaves and revisions.
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		// 3. Capability.
		if ( ! current_user_can( 'edit_post', $post_id ) || SCP_Post_Types::POST_TYPE !== $post->post_type ) {
			return;
		}

		// 4. Sanitize. Raw input is unslashed here and every value is sanitized in the loop.
		$raw = isset( $_POST[ self::FIELD ] ) && is_array( $_POST[ self::FIELD ] )
			? wp_unslash( $_POST[ self::FIELD ] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			: array();

		$clean = array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$id = absint( $row['id'] ?? 0 );

			// Must be a real image attachment.
			if ( ! $id || ! wp_attachment_is_image( $id ) ) {
				continue;
			}

			$description = isset( $row['description'] ) && is_string( $row['description'] ) ? $row['description'] : '';
			$link        = isset( $row['link'] ) && is_string( $row['link'] ) ? $row['link'] : '';

			$clean[] = array(
				'id'          => $id,
				'description' => sanitize_textarea_field( $description ),
				'link'        => esc_url_raw( trim( $link ), array( 'http', 'https' ) ),
			);
		}

		if ( $clean ) {
			update_post_meta( $post_id, self::META_KEY, $clean );
		} else {
			delete_post_meta( $post_id, self::META_KEY );
		}
	}
}
