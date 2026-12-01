<?php
/**
 * Search: the "Directory Search" block and `[premiumpress_search]` shortcode.
 *
 * One form (keyword, category, location, near + radius, "use my location")
 * submitted by GET to the same page, then the results as a map plus a card grid.
 * Everything is read from the query string, so result pages can be linked and
 * bookmarked. Radius search uses the listings' `lat`/`lng` meta; listings
 * without coordinates are left out of radius results but appear otherwise.
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PremiumPress_Search {

	const PAGE_VAR = 'pp_page';
	const RADII    = array( 5, 10, 25, 50, 100 );

	public function register(): void {
		add_shortcode( 'premiumpress_search', array( $this, 'shortcode' ) );
		add_action( 'init', array( $this, 'block' ) );
		add_filter( 'posts_clauses', array( $this, 'radius_clauses' ), 10, 2 );
	}

	public function block(): void {
		register_block_type(
			PREMIUMPRESS_DIR . 'blocks/search',
			array( 'render_callback' => array( __CLASS__, 'render_block' ) )
		);
	}

	/** @param array<string, mixed> $attributes */
	public static function render_block( $attributes ): string {
		return '<div ' . get_block_wrapper_attributes() . '>' . self::render( is_array( $attributes ) ? $attributes : array() ) . '</div>';
	}

	/** @param array<string, mixed>|string $atts */
	public function shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'number'  => 12,
				'columns' => 3,
				'map'     => 'true',
			),
			is_array( $atts ) ? $atts : array(),
			'premiumpress_search'
		);
		$atts['map'] = filter_var( $atts['map'], FILTER_VALIDATE_BOOLEAN );
		return self::render( $atts );
	}

	/**
	 * The visitor's search, read from the query string and cleaned.
	 *
	 * On a category, location or tag page, that term is the starting filter.
	 *
	 * @return array{q:string, cat:string, loc:string, tag:string, near:string, lat:?float, lng:?float, radius:int, sort:string, page:int}
	 */
	public static function request(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a public, read-only search form.
		$get    = wp_unslash( $_GET );
		$radius = isset( $get['pp_radius'] ) ? absint( $get['pp_radius'] ) : 25;
		$lat    = isset( $get['pp_lat'] ) && is_numeric( $get['pp_lat'] ) ? (float) $get['pp_lat'] : null;
		$lng    = isset( $get['pp_lng'] ) && is_numeric( $get['pp_lng'] ) ? (float) $get['pp_lng'] : null;
		if ( null === $lat || null === $lng || abs( $lat ) > 90 || abs( $lng ) > 180 ) {
			$lat = null;
			$lng = null;
		}
		$out = array(
			'q'      => isset( $get['pp_q'] ) ? sanitize_text_field( (string) $get['pp_q'] ) : '',
			'cat'    => isset( $get['pp_cat'] ) ? sanitize_title( (string) $get['pp_cat'] ) : '',
			'loc'    => isset( $get['pp_loc'] ) ? sanitize_title( (string) $get['pp_loc'] ) : '',
			'near'   => isset( $get['pp_near'] ) ? sanitize_text_field( (string) $get['pp_near'] ) : '',
			'lat'    => $lat,
			'lng'    => $lng,
			'radius' => in_array( $radius, self::RADII, true ) ? $radius : 25,
			'sort'   => isset( $get['pp_sort'] ) && in_array( $get['pp_sort'], array( 'nearest', 'newest', 'title', 'rating' ), true ) ? (string) $get['pp_sort'] : '',
			'page'   => isset( $get[ self::PAGE_VAR ] ) ? max( 1, absint( $get[ self::PAGE_VAR ] ) ) : 1,
			'tag'    => '',
		);
		// phpcs:enable
		$term = self::archive_term();
		if ( $term ) {
			if ( PremiumPress_Post_Types::TAX_CATEGORY === $term->taxonomy && ! isset( $get['pp_cat'] ) ) {
				$out['cat'] = $term->slug;
			} elseif ( PremiumPress_Post_Types::TAX_LOCATION === $term->taxonomy && ! isset( $get['pp_loc'] ) ) {
				$out['loc'] = $term->slug;
			} elseif ( PremiumPress_Post_Types::TAX_TAG === $term->taxonomy ) {
				$out['tag'] = $term->slug;
			}
		}
		return $out;
	}

	/** The category, location or tag whose page this is, if any. */
	public static function archive_term(): ?WP_Term {
		if ( ! is_tax( array( PremiumPress_Post_Types::TAX_CATEGORY, PremiumPress_Post_Types::TAX_LOCATION, PremiumPress_Post_Types::TAX_TAG ) ) ) {
			return null;
		}
		$t = get_queried_object();
		return $t instanceof WP_Term ? $t : null;
	}

	/** @param array<string, mixed> $atts */
	public static function render( array $atts ): string {
		$number   = max( 1, min( 48, (int) ( $atts['number'] ?? 12 ) ) );
		$columns  = max( 1, min( 4, (int) ( $atts['columns'] ?? 3 ) ) );
		$show_map = ! isset( $atts['map'] ) || ! empty( $atts['map'] );
		$places   = PremiumPress_Profiles::has_section( 'location' );
		$r        = self::request();

		wp_enqueue_style( 'premiumpress-frontend' );

		// Where to measure from: the browser's position wins, then a typed place.
		$origin  = null;
		$notice  = '';
		if ( $places && null !== $r['lat'] ) {
			$origin = array(
				'lat' => $r['lat'],
				'lng' => $r['lng'],
			);
		} elseif ( $places && '' !== $r['near'] && PremiumPress_Geo::lookup_enabled() ) {
			$found = PremiumPress_Geo::geocode_for_visitor( $r['near'] );
			if ( $found ) {
				$origin = $found;
			} else {
				/* translators: %s: the place the visitor typed */
				$notice = sprintf( __( 'We couldn\'t find "%s", so these results aren\'t sorted by distance.', 'premiumpress-directory' ), $r['near'] );
			}
		}

		$args = array(
			'post_type'           => PremiumPress_Post_Types::TYPE,
			'post_status'         => 'publish',
			'posts_per_page'      => $number,
			'paged'               => $r['page'],
			'ignore_sticky_posts' => true,
			'orderby'             => 'date',
			'order'               => 'DESC',
		);
		if ( '' !== $r['q'] ) {
			$args['s'] = $r['q'];
		}
		// Default order: nearest when searching near a place, otherwise newest.
		$sort = '' !== $r['sort'] ? $r['sort'] : ( $origin ? 'nearest' : 'newest' );
		if ( 'nearest' === $sort && ! $origin ) {
			$sort = 'newest';
		}
		if ( 'title' === $sort ) {
			$args['orderby'] = 'title';
			$args['order']   = 'ASC';
		} elseif ( 'rating' === $sort ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'relation' => 'OR',
				'rated'    => array(
					'key'  => 'rating',
					'type' => 'DECIMAL(3,1)',
				),
				'unrated'  => array(
					'key'     => 'rating',
					'compare' => 'NOT EXISTS',
				),
			);
			$args['orderby']    = array(
				'rated' => 'DESC',
				'date'  => 'DESC',
			);
		} elseif ( '' !== $r['q'] && 'newest' === $sort && '' === $r['sort'] ) {
			$args['orderby'] = 'relevance';
		}
		$tax = array();
		if ( '' !== $r['cat'] ) {
			$tax[] = array(
				'taxonomy' => PremiumPress_Post_Types::TAX_CATEGORY,
				'field'    => 'slug',
				'terms'    => $r['cat'],
			);
		}
		if ( '' !== $r['loc'] ) {
			$tax[] = array(
				'taxonomy' => PremiumPress_Post_Types::TAX_LOCATION,
				'field'    => 'slug',
				'terms'    => $r['loc'],
			);
		}
		if ( '' !== $r['tag'] ) {
			$tax[] = array(
				'taxonomy' => PremiumPress_Post_Types::TAX_TAG,
				'field'    => 'slug',
				'terms'    => $r['tag'],
			);
		}
		if ( $tax ) {
			$args['tax_query'] = $tax; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}
		if ( $origin ) {
			// Read by radius_clauses(); only this query is affected.
			$args['premiumpress_near'] = array(
				'lat' => (float) $origin['lat'],
				'lng' => (float) $origin['lng'],
				'km'  => PremiumPress_Geo::to_km( (float) $r['radius'] ),
				'by'  => 'nearest' === $sort,
			);
		}

		$args['premiumpress_featured_first'] = 'newest' === $sort;
		$query = new WP_Query( $args );

		$distances = array();
		$points    = array();
		foreach ( $query->posts as $post ) {
			$point = $places ? PremiumPress_Map::point( (int) $post->ID ) : null;
			if ( ! $point ) {
				continue;
			}
			$points[] = $point;
			if ( $origin ) {
				$distances[ (int) $post->ID ] = PremiumPress_Geo::distance_km( (float) $origin['lat'], (float) $origin['lng'], (float) $point['lat'], (float) $point['lng'] );
			}
		}

		$out  = '<div class="ppd ppd-search">';
		$out .= self::form( $r, $places );
		if ( '' !== $notice ) {
			$out .= '<p class="ppd-notice">' . esc_html( $notice ) . '</p>';
		}

		$total = (int) $query->found_posts;
		/* translators: %s: number of results */
		$count = sprintf( _n( '%s result', '%s results', $total, 'premiumpress-directory' ), number_format_i18n( $total ) );
		if ( $origin ) {
			/* translators: 1: number of results, e.g. "3 results", 2: distance, e.g. "25 mi" */
			$count = sprintf( __( '%1$s within %2$s', 'premiumpress-directory' ), $count, PremiumPress_Geo::format_radius( $r['radius'] ) );
		}
		$out .= '<div class="ppd-search__bar"><p class="ppd-search__count" role="status">' . esc_html( $count ) . '</p>' . ( $total > 1 ? self::sort_control( $sort, (bool) $origin ) : '' ) . '</div>';

		if ( ! $query->have_posts() ) {
			$out .= '<p class="ppd-empty">' . esc_html__( 'Nothing matches your search. Try fewer words, another category or a bigger distance.', 'premiumpress-directory' ) . '</p>';
			return $out . '</div>';
		}

		if ( $show_map && $points ) {
			$out .= PremiumPress_Map::markup( $points, 'ppd-map--results', __( 'Map of results', 'premiumpress-directory' ) );
		}
		$out .= PremiumPress_Listings_Grid::cards( $query, true, $columns, $distances );
		$out .= PremiumPress_Listings_Grid::pagination( $query, $r['page'], self::PAGE_VAR );

		return $out . '</div>';
	}

	/**
	 * The search form. Submits to the current page and keeps unrelated query args.
	 *
	 * @param array<string, mixed> $r
	 */
	private static function form( array $r, bool $places ): string {
		$uid     = wp_unique_id( 'ppd-s-' );
		$lookup  = $places && PremiumPress_Geo::lookup_enabled();
		$action  = remove_query_arg( array( 'pp_q', 'pp_cat', 'pp_loc', 'pp_near', 'pp_lat', 'pp_lng', 'pp_radius', 'pp_sort', self::PAGE_VAR ) );
		// On a category or location page, a new search goes to the main directory
		// page (the term is already picked in the form), so filters never clash.
		$dir = self::archive_term() ? PremiumPress_Pages::url( 'directory' ) : '';
		if ( '' !== $dir ) {
			$action = $dir;
		}
		$units   = 'mi' === PremiumPress_Geo::units() ? __( 'miles', 'premiumpress-directory' ) : __( 'km', 'premiumpress-directory' );
		$has_geo = null !== $r['lat'];

		ob_start();
		?>
		<form class="ppd-search__form" method="get" action="<?php echo esc_url( $action ); ?>" role="search">
			<?php
			// Keep query args the page itself needs (e.g. ?page_id=12 on plain permalinks).
			foreach ( wp_parse_args( (string) wp_parse_url( $action, PHP_URL_QUERY ) ) as $k => $v ) {
				if ( is_string( $v ) ) {
					printf( '<input type="hidden" name="%1$s" value="%2$s">', esc_attr( (string) $k ), esc_attr( $v ) );
				}
			}
			?>
			<div class="ppd-search__field ppd-search__field--q">
				<label for="<?php echo esc_attr( $uid ); ?>-q"><?php esc_html_e( 'What', 'premiumpress-directory' ); ?></label>
				<input type="search" id="<?php echo esc_attr( $uid ); ?>-q" name="pp_q" value="<?php echo esc_attr( $r['q'] ); ?>" placeholder="<?php esc_attr_e( 'Name or keyword', 'premiumpress-directory' ); ?>">
			</div>

			<?php echo self::terms_select( $uid . '-cat', 'pp_cat', PremiumPress_Post_Types::TAX_CATEGORY, $r['cat'], __( 'Category', 'premiumpress-directory' ), __( 'All categories', 'premiumpress-directory' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in terms_select(). ?>

			<?php if ( $places ) : ?>
				<?php echo self::terms_select( $uid . '-loc', 'pp_loc', PremiumPress_Post_Types::TAX_LOCATION, $r['loc'], __( 'Location', 'premiumpress-directory' ), __( 'Anywhere', 'premiumpress-directory' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in terms_select(). ?>

				<div class="ppd-search__field ppd-search__field--near">
					<label for="<?php echo esc_attr( $uid ); ?>-near"><?php esc_html_e( 'Near', 'premiumpress-directory' ); ?></label>
					<div class="ppd-search__near">
						<?php if ( $lookup ) : ?>
							<input type="text" id="<?php echo esc_attr( $uid ); ?>-near" name="pp_near" value="<?php echo esc_attr( $has_geo ? '' : $r['near'] ); ?>" placeholder="<?php echo esc_attr( $has_geo ? __( 'Your location', 'premiumpress-directory' ) : __( 'Town or postcode', 'premiumpress-directory' ) ); ?>" data-ppd-near>
						<?php endif; ?>
						<button type="button" class="ppd-locate<?php echo $has_geo ? ' is-active' : ''; ?>" data-ppd-locate data-label-idle="<?php esc_attr_e( 'Use my location', 'premiumpress-directory' ); ?>" aria-pressed="<?php echo $has_geo ? 'true' : 'false'; ?>"<?php echo $lookup ? '' : ' id="' . esc_attr( $uid ) . '-near"'; ?>>
							<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Zm9 3h-2.07A7 7 0 0 0 13 5.07V3h-2v2.07A7 7 0 0 0 5.07 11H3v2h2.07A7 7 0 0 0 11 18.93V21h2v-2.07A7 7 0 0 0 18.93 13H21v-2Zm-9 6a5 5 0 1 1 0-10 5 5 0 0 1 0 10Z"/></svg>
							<span><?php echo $has_geo ? esc_html__( 'Using your location', 'premiumpress-directory' ) : esc_html__( 'Use my location', 'premiumpress-directory' ); ?></span>
						</button>
						<input type="hidden" name="pp_lat" value="<?php echo esc_attr( null === $r['lat'] ? '' : (string) $r['lat'] ); ?>" data-ppd-lat>
						<input type="hidden" name="pp_lng" value="<?php echo esc_attr( null === $r['lng'] ? '' : (string) $r['lng'] ); ?>" data-ppd-lng>
					</div>
				</div>

				<div class="ppd-search__field ppd-search__field--radius">
					<label for="<?php echo esc_attr( $uid ); ?>-radius"><?php esc_html_e( 'Within', 'premiumpress-directory' ); ?></label>
					<select id="<?php echo esc_attr( $uid ); ?>-radius" name="pp_radius">
						<?php foreach ( self::RADII as $radius ) : ?>
							<option value="<?php echo esc_attr( (string) $radius ); ?>" <?php selected( $radius, $r['radius'] ); ?>><?php echo esc_html( $radius . ' ' . $units ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>

			<div class="ppd-search__actions">
				<button type="submit" class="ppd-button wp-element-button"><?php esc_html_e( 'Search', 'premiumpress-directory' ); ?></button>
				<?php if ( '' === $dir && ( '' !== $r['q'] || '' !== $r['cat'] || '' !== $r['loc'] || '' !== $r['near'] || $has_geo ) ) : ?>
					<a class="ppd-search__reset" href="<?php echo esc_url( $action ); ?>"><?php esc_html_e( 'Clear', 'premiumpress-directory' ); ?></a>
				<?php endif; ?>
			</div>
		</form>
		<?php
		if ( $places ) {
			PremiumPress_Map::enqueue(); // map.js also drives "Use my location".
		}
		return (string) ob_get_clean();
	}

	/**
	 * Sort menu for the results. A tiny GET form so it works without JavaScript;
	 * map.js submits it on change. Keeps every other search parameter.
	 */
	private static function sort_control( string $sort, bool $has_origin ): string {
		$options = array(
			'newest' => __( 'Newest', 'premiumpress-directory' ),
			'title'  => __( 'Name A–Z', 'premiumpress-directory' ),
			'rating' => __( 'Highest rated', 'premiumpress-directory' ),
		);
		if ( $has_origin ) {
			$options = array( 'nearest' => __( 'Nearest', 'premiumpress-directory' ) ) + $options;
		}
		$id   = wp_unique_id( 'ppd-sort-' );
		$html = '<form class="ppd-sort" method="get" action="' . esc_url( remove_query_arg( array( 'pp_sort', self::PAGE_VAR ) ) ) . '">';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- carrying the public search forward.
		foreach ( wp_unslash( $_GET ) as $k => $v ) {
			if ( is_string( $v ) && ! in_array( $k, array( 'pp_sort', self::PAGE_VAR ), true ) ) {
				$html .= '<input type="hidden" name="' . esc_attr( sanitize_key( $k ) ) . '" value="' . esc_attr( sanitize_text_field( $v ) ) . '">';
			}
		}
		$html .= '<label for="' . esc_attr( $id ) . '">' . esc_html__( 'Sort by', 'premiumpress-directory' ) . '</label> <select id="' . esc_attr( $id ) . '" name="pp_sort" data-ppd-autosubmit>';
		foreach ( $options as $value => $label ) {
			$html .= '<option value="' . esc_attr( $value ) . '"' . selected( $value, $sort, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $html . '</select> <noscript><button type="submit">' . esc_html__( 'Sort', 'premiumpress-directory' ) . '</button></noscript></form>';
	}

	private static function terms_select( string $id, string $name, string $taxonomy, string $current, string $label, string $any ): string {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
			)
		);
		if ( ! is_array( $terms ) || ! $terms ) {
			return '';
		}
		$html = '<div class="ppd-search__field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"><option value="">' . esc_html( $any ) . '</option>';
		foreach ( $terms as $term ) {
			$html .= '<option value="' . esc_attr( $term->slug ) . '"' . selected( $term->slug, $current, false ) . '>' . esc_html( $term->name ) . '</option>';
		}
		return $html . '</select></div>';
	}

	/**
	 * Radius filter + nearest-first order for queries carrying `premiumpress_near`.
	 *
	 * @param array<string, string> $clauses
	 * @param WP_Query              $query
	 * @return array<string, string>
	 */
	public function radius_clauses( $clauses, $query ): array {
		$near = $query instanceof WP_Query ? $query->get( 'premiumpress_near' ) : null;
		if ( ! is_array( $near ) || ! isset( $near['lat'], $near['lng'], $near['km'] ) ) {
			return (array) $clauses;
		}
		global $wpdb;
		$dist = PremiumPress_Geo::distance_sql( (float) $near['lat'], (float) $near['lng'] );

		$clauses['join']   .= " INNER JOIN {$wpdb->postmeta} ppdlat ON (ppdlat.post_id = {$wpdb->posts}.ID AND ppdlat.meta_key = 'lat')";
		$clauses['join']   .= " INNER JOIN {$wpdb->postmeta} ppdlng ON (ppdlng.post_id = {$wpdb->posts}.ID AND ppdlng.meta_key = 'lng')";
		$clauses['where']  .= $wpdb->prepare( " AND {$dist} <= %f", (float) $near['km'] ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $dist is built with prepare().
		if ( ! empty( $near['by'] ) ) {
			$clauses['orderby'] = "{$dist} ASC";
		}
		$clauses['groupby'] = "{$wpdb->posts}.ID";
		return $clauses;
	}
}
