<?php
/**
 * Shortcode, front-end layouts, category filter, pagination, asset loading.
 *
 * @package SimpleCustomPortfolio
 */

defined( 'ABSPATH' ) || exit;

/**
 * [simple_portfolio style="grid|masonry|cards" per_page="9" columns="3"
 *                   type="web-design" category="branding,ecommerce"
 *                   filter="yes" orderby="date" order="DESC"]
 */
final class SCP_Shortcode {

	const TAG     = 'simple_portfolio';
	const ALIAS   = 'portfolio';
	const QV_CAT  = 'scp_cat';
	const QV_PAGE = 'scp_page';
	const STYLES  = array( 'grid', 'masonry', 'cards' );

	/**
	 * Counter so several shortcodes on one page get unique IDs.
	 *
	 * @var int
	 */
	private static $instance = 0;

	/**
	 * Whether we own the [portfolio] alias (false if a theme already had it).
	 *
	 * @var bool
	 */
	private static $owns_alias = false;

	/**
	 * Hook everything up.
	 *
	 * @return void
	 */
	public static function init() {
		// Priority 20: runs after themes/plugins register their own shortcodes,
		// so shortcode_exists() can detect a clash with [portfolio].
		add_action( 'init', array( __CLASS__, 'register_shortcodes' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Register [simple_portfolio] and, only if free, the [portfolio] alias.
	 *
	 * @return void
	 */
	public static function register_shortcodes() {
		add_shortcode( self::TAG, array( __CLASS__, 'render' ) );

		if ( apply_filters( 'scp_register_shortcode_alias', true ) && ! shortcode_exists( self::ALIAS ) ) {
			add_shortcode( self::ALIAS, array( __CLASS__, 'render' ) );
			self::$owns_alias = true;
		}
	}

	/**
	 * Register (not enqueue) assets. They are enqueued only when the
	 * shortcode actually renders.
	 *
	 * @return void
	 */
	public static function register_assets() {
		wp_register_style( 'scp-frontend', SCP_URL . 'assets/css/scp-frontend.css', array(), SCP_VERSION );

		wp_register_script(
			'scp-lightbox',
			SCP_URL . 'assets/js/scp-lightbox.js',
			array(), // No jQuery, no third-party library.
			SCP_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_add_inline_script(
			'scp-lightbox',
			'window.scpLightboxL10n = ' . wp_json_encode(
				array(
					'close'   => __( 'Close', 'simple-custom-portfolio' ),
					'prev'    => __( 'Previous image', 'simple-custom-portfolio' ),
					'next'    => __( 'Next image', 'simple-custom-portfolio' ),
					'visit'   => __( 'Visit link ↗', 'simple-custom-portfolio' ),
					/* translators: 1: current image number, 2: total images. */
					'counter' => __( '%1$s of %2$s', 'simple-custom-portfolio' ),
				)
			) . ';',
			'before'
		);

		// If the shortcode is in the current post content, enqueue the CSS
		// now so it is printed in <head> (avoids a flash of unstyled content).
		if ( is_singular() ) {
			$post = get_post();
			if ( $post instanceof WP_Post && (
				has_shortcode( $post->post_content, self::TAG ) ||
				( self::$owns_alias && has_shortcode( $post->post_content, self::ALIAS ) )
			) ) {
				wp_enqueue_style( 'scp-frontend' );
			}
		}
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array|string $atts Raw attributes.
	 * @return string
	 */
	public static function render( $atts ) {
		++self::$instance;

		$atts = shortcode_atts(
			array(
				'style'    => 'grid',
				'per_page' => 9,
				'columns'  => 3,
				'type'     => '',
				'category' => '',
				'filter'   => 'yes',
				'orderby'  => 'date',
				'order'    => 'DESC',
			),
			(array) $atts,
			self::TAG
		);

		/* ---- Validate attributes (whitelists + ranges) ---- */
		$style = sanitize_key( $atts['style'] );
		if ( in_array( $style, array( 'gallery', 'simple' ), true ) ) {
			$style = 'grid';
		}
		if ( ! in_array( $style, self::STYLES, true ) ) {
			$style = 'grid';
		}

		$per_page    = min( 100, max( 1, absint( $atts['per_page'] ) ) );
		$columns     = min( 6, max( 1, absint( $atts['columns'] ) ) );
		$orderby     = in_array( $atts['orderby'], array( 'date', 'title', 'menu_order', 'modified', 'rand' ), true ) ? $atts['orderby'] : 'date';
		$order       = 'ASC' === strtoupper( (string) $atts['order'] ) ? 'ASC' : 'DESC';
		$types       = self::parse_slugs( $atts['type'] );
		$cats        = self::parse_slugs( $atts['category'] );
		$show_filter = filter_var( $atts['filter'], FILTER_VALIDATE_BOOLEAN );

		/* ---- Read public, read-only URL params (sanitized + validated) ---- */
		$current_cat = sanitize_title( self::get_param( self::QV_CAT ) );
		$paged       = max( 1, absint( self::get_param( self::QV_PAGE ) ) );

		if ( '' !== $current_cat && (
			! term_exists( $current_cat, SCP_Post_Types::TAX_CAT ) ||
			( $cats && ! in_array( $current_cat, $cats, true ) )
		) ) {
			$current_cat = '';
		}

		/* ---- Query ---- */
		$tax_query = array();
		if ( $types ) {
			$tax_query[] = array(
				'taxonomy' => SCP_Post_Types::TAX_TYPE,
				'field'    => 'slug',
				'terms'    => $types,
			);
		}
		if ( '' !== $current_cat || $cats ) {
			$tax_query[] = array(
				'taxonomy' => SCP_Post_Types::TAX_CAT,
				'field'    => 'slug',
				'terms'    => '' !== $current_cat ? array( $current_cat ) : $cats,
			);
		}
		if ( count( $tax_query ) > 1 ) {
			$tax_query['relation'] = 'AND';
		}

		$query_args = array(
			'post_type'           => SCP_Post_Types::POST_TYPE,
			'post_status'         => 'publish',
			'posts_per_page'      => $per_page,
			'paged'               => $paged,
			'orderby'             => $orderby,
			'order'               => $order,
			'ignore_sticky_posts' => true,
		);
		if ( $tax_query ) {
			$query_args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		$query = new WP_Query( apply_filters( 'scp_query_args', $query_args, $atts ) );

		// Prime attachment caches in one query instead of one per image.
		self::prime_attachment_cache( $query );

		/* ---- Assets: only now that we know the shortcode is on the page ---- */
		wp_enqueue_style( 'scp-frontend' );
		wp_enqueue_script( 'scp-lightbox' );

		$wrapper_id = 'scp-portfolio-' . self::$instance;
		$base_url   = remove_query_arg( array( self::QV_CAT, self::QV_PAGE ) );
		$classes    = array( 'scp-portfolio', 'scp-style-' . $style, 'scp-cols-' . $columns );

		ob_start();
		?>
		<div id="<?php echo esc_attr( $wrapper_id ); ?>" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" style="--scp-columns: <?php echo esc_attr( (string) $columns ); ?>;">
			<?php
			if ( $show_filter ) {
				self::render_filter( $wrapper_id, $base_url, $cats, $current_cat );
			}

			if ( $query->have_posts() ) :
				?>
				<div class="scp-items scp-items--<?php echo esc_attr( $style ); ?>">
					<?php
					while ( $query->have_posts() ) :
						$query->the_post();
						self::render_item( $style );
					endwhile;
					?>
				</div>
				<?php
				self::render_pagination( $query, $paged, $wrapper_id, $base_url, $current_cat );
			else :
				?>
				<p class="scp-empty"><?php echo esc_html( self::empty_message( $current_cat ) ); ?></p>
				<?php
			endif;
			?>
		</div>
		<?php
		wp_reset_postdata();

		return (string) ob_get_clean();
	}

	/* =====================================================================
	 * Rendering helpers
	 * ================================================================== */

	/**
	 * Category filter bar. Plain links (?scp_cat=slug) so it works without JS
	 * and every filtered view is shareable/bookmarkable.
	 *
	 * @param string   $wrapper_id  Anchor to jump back to.
	 * @param string   $base_url    Current URL without our params.
	 * @param string[] $cats        Optional category whitelist from the shortcode.
	 * @param string   $current_cat Active slug.
	 * @return void
	 */
	private static function render_filter( $wrapper_id, $base_url, $cats, $current_cat ) {
		$args = array(
			'taxonomy'   => SCP_Post_Types::TAX_CAT,
			'hide_empty' => true,
		);
		if ( $cats ) {
			$args['slug'] = $cats;
		}

		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return;
		}

		$anchor = '#' . $wrapper_id;
		?>
		<nav class="scp-filter" aria-label="<?php esc_attr_e( 'Filter projects by category', 'simple-custom-portfolio' ); ?>">
			<ul class="scp-filter__list">
				<li>
					<a class="scp-filter__link<?php echo '' === $current_cat ? ' is-active' : ''; ?>"
						href="<?php echo esc_url( $base_url . $anchor ); ?>"
						<?php echo '' === $current_cat ? 'aria-current="true"' : ''; ?>>
						<?php esc_html_e( 'All', 'simple-custom-portfolio' ); ?>
					</a>
				</li>
				<?php foreach ( $terms as $term ) : ?>
					<?php $active = ( $term->slug === $current_cat ); ?>
					<li>
						<a class="scp-filter__link<?php echo $active ? ' is-active' : ''; ?>"
							href="<?php echo esc_url( add_query_arg( self::QV_CAT, $term->slug, $base_url ) . $anchor ); ?>"
							<?php echo $active ? 'aria-current="true"' : ''; ?>>
							<?php echo esc_html( $term->name ); ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<?php
	}

	/**
	 * One portfolio item. Markup varies slightly per layout.
	 *
	 * @param string $style grid|masonry|cards.
	 * @return void
	 */
	private static function render_item( $style ) {
		$post_id  = get_the_ID();
		$gallery  = SCP_Meta_Boxes::get_items( $post_id );
		$images   = self::lightbox_images( $post_id, $gallery );
		$title    = wp_strip_all_tags( get_the_title( $post_id ) );
		$types    = self::term_names( $post_id, SCP_Post_Types::TAX_TYPE );
		$thumb_id = (int) get_post_thumbnail_id( $post_id );

		if ( ! $thumb_id && ! empty( $gallery[0]['id'] ) ) {
			$thumb_id = (int) $gallery[0]['id']; // First gallery image as cover.
		}

		$sizes = array(
			'grid'    => 'scp-square',
			'masonry' => 'medium_large',
			'cards'   => 'scp-card',
		);

		// No-JS / lightbox-failed fallback: the link opens the first full image,
		// or the single project page if the item has no images at all.
		$href = $images ? $images[0]['src'] : get_permalink( $post_id );

		// Project description (block or classic content), filtered through
		// wp_kses_post. Shortcodes are not executed here, which also prevents
		// a portfolio item that contains [simple_portfolio] from recursing.
		$content     = (string) get_post_field( 'post_content', $post_id );
		$description = has_blocks( $content ) ? do_blocks( $content ) : wpautop( $content );

		/* translators: %s: project title. */
		$open_label = sprintf( __( 'Open project: %s', 'simple-custom-portfolio' ), $title );
		?>
		<article class="scp-item"
			data-scp-title="<?php echo esc_attr( $title ); ?>"
			data-scp-types="<?php echo esc_attr( $types ); ?>"
			data-scp-images="<?php echo esc_attr( wp_json_encode( $images ) ); ?>">

			<a class="scp-item__link" href="<?php echo esc_url( $href ); ?>" data-scp-open aria-label="<?php echo esc_attr( $open_label ); ?>">
				<span class="scp-item__media">
					<?php
					if ( $thumb_id ) {
						// Core escapes attributes and adds srcset/sizes + lazy loading.
						echo wp_get_attachment_image( $thumb_id, $sizes[ $style ], false, array( 'class' => 'scp-item__img' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					} else {
						echo '<span class="scp-item__placeholder" aria-hidden="true"></span>';
					}
					?>
				</span>

				<?php if ( 'cards' !== $style ) : ?>
					<span class="scp-item__overlay">
						<span class="scp-item__title"><?php echo esc_html( $title ); ?></span>
						<?php if ( $types ) : ?>
							<span class="scp-item__meta"><?php echo esc_html( $types ); ?></span>
						<?php endif; ?>
					</span>
				<?php endif; ?>
			</a>

			<?php if ( 'cards' === $style ) : ?>
				<div class="scp-item__body">
					<?php if ( $types ) : ?>
						<p class="scp-item__meta"><?php echo esc_html( $types ); ?></p>
					<?php endif; ?>
					<h3 class="scp-item__title">
						<a href="<?php echo esc_url( $href ); ?>" data-scp-open><?php echo esc_html( $title ); ?></a>
					</h3>
					<p class="scp-item__excerpt"><?php echo esc_html( self::excerpt( $post_id, $content ) ); ?></p>
					<a class="scp-item__more" href="<?php echo esc_url( $href ); ?>" data-scp-open aria-label="<?php echo esc_attr( $open_label ); ?>">
						<?php esc_html_e( 'View project', 'simple-custom-portfolio' ); ?>
					</a>
				</div>
			<?php endif; ?>

			<div class="scp-item__description" hidden>
				<?php echo wp_kses_post( $description ); ?>
			</div>
		</article>
		<?php
	}

	/**
	 * Pagination with paginate_links(), using our own ?scp_page= param so it
	 * never conflicts with the page's own /page/2/ pagination.
	 *
	 * @param WP_Query $query       The query.
	 * @param int      $paged       Current page.
	 * @param string   $wrapper_id  Anchor.
	 * @param string   $base_url    URL without our params.
	 * @param string   $current_cat Active category (kept across pages).
	 * @return void
	 */
	private static function render_pagination( $query, $paged, $wrapper_id, $base_url, $current_cat ) {
		if ( $query->max_num_pages < 2 ) {
			return;
		}

		$base = '' !== $current_cat ? add_query_arg( self::QV_CAT, $current_cat, $base_url ) : $base_url;

		$links = paginate_links(
			array(
				'base'         => add_query_arg( self::QV_PAGE, '%#%', $base ),
				'format'       => '',
				'current'      => $paged,
				'total'        => (int) $query->max_num_pages,
				'type'         => 'list',
				'prev_text'    => __( '&larr; Previous', 'simple-custom-portfolio' ),
				'next_text'    => __( 'Next &rarr;', 'simple-custom-portfolio' ),
				'add_fragment' => '#' . $wrapper_id,
			)
		);

		if ( $links ) {
			printf(
				'<nav class="scp-pagination" aria-label="%1$s">%2$s</nav>',
				esc_attr__( 'Portfolio pages', 'simple-custom-portfolio' ),
				wp_kses_post( $links )
			);
		}
	}

	/* =====================================================================
	 * Data helpers
	 * ================================================================== */

	/**
	 * Build the image list consumed by the lightbox (JSON in a data attribute).
	 *
	 * @param int   $post_id Post ID.
	 * @param array $gallery Saved gallery rows.
	 * @return array<int,array<string,mixed>>
	 */
	private static function lightbox_images( $post_id, $gallery ) {
		$size   = apply_filters( 'scp_lightbox_image_size', 'large' );
		$images = array();

		foreach ( $gallery as $row ) {
			$id  = absint( $row['id'] ?? 0 );
			$src = $id ? wp_get_attachment_image_src( $id, $size ) : false;
			if ( ! $src ) {
				continue; // Attachment was deleted.
			}
			$images[] = array(
				'src'     => esc_url_raw( $src[0] ),
				'alt'     => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
				'caption' => (string) ( $row['description'] ?? '' ),
				'link'    => esc_url_raw( (string) ( $row['link'] ?? '' ), array( 'http', 'https' ) ),
			);
		}

		// No gallery? Fall back to the featured image.
		if ( ! $images && has_post_thumbnail( $post_id ) ) {
			$thumb_id = (int) get_post_thumbnail_id( $post_id );
			$src      = wp_get_attachment_image_src( $thumb_id, $size );
			if ( $src ) {
				$images[] = array(
					'src'     => esc_url_raw( $src[0] ),
					'alt'     => (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ),
					'caption' => '',
					'link'    => '',
				);
			}
		}

		return $images;
	}

	/**
	 * Load every attachment used on this page in a single query.
	 *
	 * @param WP_Query $query The query.
	 * @return void
	 */
	private static function prime_attachment_cache( $query ) {
		$ids = array();
		foreach ( $query->posts as $post ) {
			$thumb = (int) get_post_thumbnail_id( $post );
			if ( $thumb ) {
				$ids[] = $thumb;
			}
			foreach ( SCP_Meta_Boxes::get_items( $post->ID ) as $row ) {
				$ids[] = absint( $row['id'] ?? 0 );
			}
		}
		$ids = array_filter( array_unique( $ids ) );
		if ( $ids ) {
			_prime_post_caches( $ids, false, true );
		}
	}

	/**
	 * Comma-separated term names for a post.
	 *
	 * @param int    $post_id  Post ID.
	 * @param string $taxonomy Taxonomy.
	 * @return string
	 */
	private static function term_names( $post_id, $taxonomy ) {
		$terms = get_the_terms( $post_id, $taxonomy );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		return implode( ', ', wp_list_pluck( $terms, 'name' ) );
	}

	/**
	 * Card excerpt: manual excerpt, else trimmed plain-text content.
	 * Avoids running the_content filters inside our loop.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $content Raw content.
	 * @return string Plain text.
	 */
	private static function excerpt( $post_id, $content ) {
		$text = has_excerpt( $post_id ) ? get_the_excerpt( $post_id ) : wp_strip_all_tags( strip_shortcodes( $content ) );
		return wp_trim_words( $text, (int) apply_filters( 'scp_excerpt_words', 22 ) );
	}

	/**
	 * Friendly empty-state text.
	 *
	 * @param string $current_cat Active category.
	 * @return string
	 */
	private static function empty_message( $current_cat ) {
		$message = '' !== $current_cat
			? __( 'No projects in this category yet – try another one.', 'simple-custom-portfolio' )
			: __( 'No portfolio projects yet. New work is on the way – check back soon!', 'simple-custom-portfolio' );

		return (string) apply_filters( 'scp_empty_message', $message, $current_cat );
	}

	/**
	 * "a, b ,c" → ['a','b','c'] as sanitized slugs.
	 *
	 * @param mixed $value Attribute value.
	 * @return string[]
	 */
	private static function parse_slugs( $value ) {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return array();
		}
		return array_values( array_filter( array_map( 'sanitize_title', explode( ',', $value ) ) ) );
	}

	/**
	 * Safely read a scalar GET param. These params only change which public
	 * posts are listed (no state change), so a nonce is not appropriate – it
	 * would also break page caching and shareable URLs.
	 *
	 * @param string $key Param name.
	 * @return string
	 */
	private static function get_param( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET[ $key ] ) || ! is_string( $_GET[ $key ] ) ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return sanitize_text_field( wp_unslash( $_GET[ $key ] ) );
	}
}
