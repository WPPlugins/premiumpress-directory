<?php
/**
 * Front end: the single listing page and the shared stylesheet.
 *
 * The single page adds to the theme's own template instead of replacing it: the
 * theme keeps its header, title, featured image and footer, and the listing
 * details are wrapped around the content through `the_content`. That works the
 * same in block themes (the Post Content block) and classic themes.
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PremiumPress_Frontend {

	/** @var bool Set once the single view has been rendered, so it appears once. */
	private $rendered = false;

	public function register(): void {
		// Registered on init (before blocks) so block.json can name it as its style.
		add_action( 'init', array( $this, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_single' ) );
		add_filter( 'the_content', array( $this, 'single_content' ), 20 );
		add_action( 'wp_head', array( $this, 'schema' ) );
		add_action( 'init', array( $this, 'block_template' ) );
	}

	/**
	 * A single-listing template for block themes: header, title, main image, the
	 * listing, footer — without the blog-post extras (author line, "more posts",
	 * comments) a theme's generic single template adds. A theme that ships its own
	 * single-listing_type template still wins, and site owners can edit this one
	 * in the Site Editor.
	 */
	public function block_template(): void {
		if ( ! function_exists( 'register_block_template' ) || ! wp_is_block_theme() ) {
			return;
		}
		$p = PremiumPress_Profiles::current();
		register_block_template(
			'premiumpress//single-' . PremiumPress_Post_Types::TYPE,
			array(
				/* translators: %s: singular item name, e.g. Listing */
				'title'       => sprintf( __( 'Single %s', 'premiumpress-directory' ), (string) $p['singular'] ),
				'description' => __( 'Shows one directory item with its details, map and reviews.', 'premiumpress-directory' ),
				'content'     => (string) file_get_contents( PREMIUMPRESS_DIR . 'templates/block/single-listing.html' ), // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
				'post_types'  => array( PremiumPress_Post_Types::TYPE ),
			)
		);
	}

	public function register_assets(): void {
		wp_register_style( 'premiumpress-frontend', PREMIUMPRESS_URL . 'assets/css/frontend.css', array(), PREMIUMPRESS_VERSION );
	}

	public function enqueue_single(): void {
		if ( is_singular( PremiumPress_Post_Types::TYPE ) ) {
			wp_enqueue_style( 'premiumpress-frontend' );
		}
	}

	/**
	 * Load a template part. A theme can override it by copying the file to
	 * `yourtheme/premiumpress/<name>.php`.
	 *
	 * @param array<string, mixed> $args
	 */
	public static function template( string $name, array $args = array() ): string {
		$file = locate_template( 'premiumpress/' . $name . '.php' );
		if ( ! $file ) {
			$file = PREMIUMPRESS_DIR . 'templates/' . $name . '.php';
		}
		ob_start();
		load_template( $file, false, $args );
		return (string) ob_get_clean();
	}

	/**
	 * Wrap the listing's description with its gallery, contact details and hours.
	 *
	 * @param string $content
	 */
	public function single_content( $content ): string {
		$content = (string) $content;
		if ( $this->rendered || is_admin() || is_feed() || wp_is_serving_rest_request() || ! is_singular( PremiumPress_Post_Types::TYPE ) ) {
			return $content;
		}
		// Excerpts and SEO descriptions also run `the_content`; leave those plain.
		if ( doing_filter( 'get_the_excerpt' ) || doing_filter( 'wp_trim_excerpt' ) ) {
			return $content;
		}
		$post_id = (int) get_the_ID();
		if ( $post_id !== (int) get_queried_object_id() ) {
			return $content;
		}

		$this->rendered = true;
		wp_enqueue_style( 'premiumpress-frontend' );

		return self::template(
			'single-listing',
			array(
				'post_id' => $post_id,
				'content' => $content,
			)
		);
	}

	/** LocalBusiness structured data for the single listing page. */
	public function schema(): void {
		if ( ! is_singular( PremiumPress_Post_Types::TYPE ) || 'LocalBusiness' !== PremiumPress_Profiles::current()['schema'] ) {
			return;
		}
		$post_id = (int) get_queried_object_id();
		$data    = array(
			'@context' => 'https://schema.org',
			'@type'    => 'LocalBusiness',
			'name'     => get_the_title( $post_id ),
			'url'      => get_permalink( $post_id ),
		);

		$excerpt = has_excerpt( $post_id ) ? get_the_excerpt( $post_id ) : wp_trim_words( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ), 40, '' );
		if ( '' !== $excerpt ) {
			$data['description'] = $excerpt;
		}
		$image = PremiumPress_Listing::primary_image_id( $post_id );
		if ( $image ) {
			$data['image'] = wp_get_attachment_image_url( $image, 'large' );
		}
		$phone = (string) get_post_meta( $post_id, 'phone', true );
		if ( '' !== $phone ) {
			$data['telephone'] = $phone;
		}

		$address = array_filter(
			array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => (string) get_post_meta( $post_id, 'address', true ),
				'addressLocality' => (string) get_post_meta( $post_id, 'city', true ),
				'addressRegion'   => (string) get_post_meta( $post_id, 'region', true ),
				'postalCode'      => (string) get_post_meta( $post_id, 'postcode', true ),
				'addressCountry'  => (string) get_post_meta( $post_id, 'country', true ),
			)
		);
		if ( count( $address ) > 1 ) {
			$data['address'] = $address;
		}

		$coords = PremiumPress_Listing::coords( $post_id );
		if ( $coords ) {
			$data['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => $coords['lat'],
				'longitude' => $coords['lng'],
			);
		}

		$specs = array();
		$names = array(
			'mon' => 'Monday',
			'tue' => 'Tuesday',
			'wed' => 'Wednesday',
			'thu' => 'Thursday',
			'fri' => 'Friday',
			'sat' => 'Saturday',
			'sun' => 'Sunday',
		);
		foreach ( PremiumPress_Meta::hours( $post_id ) as $day => $d ) {
			if ( empty( $d['open'] ) ) {
				continue;
			}
			$ranges = ! empty( $d['h24'] ) ? array(
				array(
					'from' => '00:00',
					'to'   => '23:59',
				),
			) : $d['ranges'];
			foreach ( $ranges as $r ) {
				$specs[] = array(
					'@type'     => 'OpeningHoursSpecification',
					'dayOfWeek' => 'https://schema.org/' . $names[ $day ],
					'opens'     => $r['from'],
					'closes'    => $r['to'],
				);
			}
		}
		if ( $specs ) {
			$data['openingHoursSpecification'] = $specs;
		}

		$rating = (string) get_post_meta( $post_id, 'rating', true );
		$count  = (int) get_comments(
			array(
				'post_id' => $post_id,
				'type'    => 'review',
				'status'  => 'approve',
				'count'   => true,
			)
		);
		if ( is_numeric( $rating ) && $count > 0 ) {
			$data['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => (float) $rating,
				'reviewCount' => $count,
			);
		}

		echo '<script type="application/ld+json">' . wp_json_encode( $data ) . '</script>' . "\n";
	}
}
