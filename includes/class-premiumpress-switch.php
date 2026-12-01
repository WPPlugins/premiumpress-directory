<?php
/**
 * Switch from another directory plugin: copy the listings Directorist, GeoDirectory
 * or Business Directory Plugin left in this site's database into this plugin.
 *
 * The other plugin can be active or switched off; its data is read straight from
 * the database. Nothing of it is changed or deleted: its photos are copied into the
 * new listings, never moved. Each listing is copied once, so the import can be run again to pick up
 * listings added since. It runs in small batches so big directories don't time out.
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PremiumPress_Switch {

	const ACTION = 'premiumpress_switch';
	const BATCH  = 20;

	public function register(): void {
		add_action( 'wp_ajax_' . self::ACTION, array( $this, 'ajax' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'fallback' ) );
	}

	/** @return array<string, string> source => name */
	public static function names(): array {
		return array(
			'directorist' => 'Directorist',
			'geodirectory' => 'GeoDirectory',
			'bdp'          => 'Business Directory Plugin',
		);
	}

	private static function post_type( string $source ): string {
		$types = array(
			'directorist'  => 'at_biz_dir',
			'geodirectory' => 'gd_place',
			'bdp'          => 'wpbdp_listing',
		);
		return $types[ $source ] ?? '';
	}

	/** Source listings that could not be copied, per source, so a run never retries them forever. */
	const FAILED_OPTION = 'premiumpress_switch_failed';

	/** @return array<int, int> */
	private static function failed( string $source ): array {
		$all = get_option( self::FAILED_OPTION, array() );
		return is_array( $all ) && isset( $all[ $source ] ) ? array_map( 'intval', (array) $all[ $source ] ) : array();
	}

	private static function mark_failed( string $source, int $sid ): void {
		$all = get_option( self::FAILED_OPTION, array() );
		$all = is_array( $all ) ? $all : array();
		$all[ $source ] = array_values( array_unique( array_merge( self::failed( $source ), array( $sid ) ) ) );
		update_option( self::FAILED_OPTION, $all, false );
	}

	/**
	 * Listing ids of a source that haven't been copied yet (leaving out ones that failed before).
	 *
	 * @return array<int, int>
	 */
	private static function pending_ids( string $source, int $limit ): array {
		global $wpdb;
		$type = self::post_type( $source );
		if ( '' === $type ) {
			return array();
		}
		$failed = self::failed( $source );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- reads another plugin's rows, which WP_Query can't see while that plugin is switched off.
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT p.ID FROM {$wpdb->posts} p
				WHERE p.post_type = %s AND p.post_status IN ('publish','pending','draft','private','future','expired','gd-closed')
				AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} m WHERE m.meta_key = %s AND m.meta_value = CONCAT( %s, p.ID ) )
				ORDER BY p.ID ASC LIMIT %d",
				$type,
				PremiumPress_Porting::SOURCE_META,
				$source . ':',
				$limit + count( $failed )
			)
		);
		return array_slice( array_values( array_diff( array_map( 'intval', (array) $ids ), $failed ) ), 0, $limit );
	}

	/** @return array{total:int, left:int, failed:int} */
	public static function counts( string $source ): array {
		global $wpdb;
		$type = self::post_type( $source );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- counts another plugin's rows for the import screen.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ('publish','pending','draft','private','future','expired','gd-closed')", $type ) );
		// Same rule as pending_ids(): not copied yet, whatever has happened to earlier copies.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- as above.
		$waiting = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->posts} p
				WHERE p.post_type = %s AND p.post_status IN ('publish','pending','draft','private','future','expired','gd-closed')
				AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} m WHERE m.meta_key = %s AND m.meta_value = CONCAT( %s, p.ID ) )",
				$type,
				PremiumPress_Porting::SOURCE_META,
				$source . ':'
			)
		);
		$failed = count( self::failed( $source ) );
		return array(
			'total'  => $total,
			'left'   => max( 0, $waiting - $failed ),
			'failed' => $failed,
		);
	}

	/**
	 * Copy the next batch. Returns what is left.
	 *
	 * @return array{left:int, copied:int, failed:int, busy:bool}
	 */
	public static function run( string $source ): array {
		$lock = 'premiumpress_switch_lock_' . $source;
		if ( get_transient( $lock ) ) {
			// Another tab is copying this source right now: don't copy the same listings twice.
			return array(
				'left'   => self::counts( $source )['left'],
				'copied' => 0,
				'failed' => 0,
				'busy'   => true,
			);
		}
		set_transient( $lock, 1, 2 * MINUTE_IN_SECONDS );
		$copied = 0;
		$failed = 0;
		try {
			foreach ( self::pending_ids( $source, self::BATCH ) as $sid ) {
				$data = self::read( $source, $sid );
				if ( ! $data ) {
					$data = array( 'status' => 'draft' );
				}
				if ( '' === trim( (string) ( $data['title'] ?? '' ) ) ) {
					$data['title'] = __( '(no title)', 'premiumpress-directory' );
				}
				$data['source'] = $source . ':' . $sid;
				if ( PremiumPress_Porting::write_listing( $data ) ) {
					++$copied;
				} else {
					self::mark_failed( $source, $sid );
					++$failed;
				}
			}
		} finally {
			delete_transient( $lock );
		}
		return array(
			'left'   => self::counts( $source )['left'],
			'copied' => $copied,
			'failed' => $failed,
			'busy'   => false,
		);
	}

	/**
	 * One source listing → the writer's data.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function read( string $source, int $sid ): ?array {
		$post = get_post( $sid );
		if ( ! $post ) {
			return null;
		}
		$status = in_array( $post->post_status, array( 'publish', 'pending', 'draft', 'private', 'future' ), true ) ? $post->post_status : 'draft';
		$d      = array(
			'title'    => html_entity_decode( (string) $post->post_title, ENT_QUOTES, 'UTF-8' ),
			'content'  => (string) $post->post_content,
			'excerpt'  => (string) $post->post_excerpt,
			'status'   => $status,
			'author'   => (int) $post->post_author,
			'date'     => (string) $post->post_date,
			'date_gmt' => (string) $post->post_date_gmt,
			'slug'     => (string) $post->post_name,
			'meta'     => array(),
			// Never expires unless the other plugin set a date; this site's own
			// listing duration is not applied to copied listings.
			'expires'  => 0,
			// Photos attached to the other plugin's listing are copied, not moved, so its listing keeps them.
			'copy_images' => true,
		);
		if ( 'directorist' === $source ) {
			return self::directorist( $sid, $post, $d );
		}
		if ( 'geodirectory' === $source ) {
			return self::geodirectory( $sid, $post, $d );
		}
		if ( 'bdp' === $source ) {
			return self::bdp( $sid, $d );
		}
		return null;
	}

	/* ===== Directorist ===== */

	/**
	 * @param array<string, mixed> $d
	 * @return array<string, mixed>
	 */
	private static function directorist( int $sid, WP_Post $post, array $d ): array {
		$m = static function ( string $k ) use ( $sid ): string {
			$v = get_post_meta( $sid, $k, true );
			return is_scalar( $v ) ? trim( (string) $v ) : '';
		};
		$d['categories'] = self::term_paths( $sid, 'at_biz_dir-category' );
		$d['tags']       = self::term_paths( $sid, 'at_biz_dir-tags' );
		$d['locations']  = self::term_paths( $sid, 'at_biz_dir-location' );
		$d['meta']       = array_filter(
			array(
				'phone'    => $m( '_phone' ),
				'email'    => $m( '_email' ),
				'website'  => $m( '_website' ),
				'address'  => $m( '_address' ),
				'postcode' => $m( '_zip' ),
			),
			'strlen'
		);
		if ( in_array( $m( '_hide_map' ), array( '', '0' ), true ) && is_numeric( $m( '_manual_lat' ) ) && is_numeric( $m( '_manual_lng' ) ) ) {
			$d['lat'] = $m( '_manual_lat' );
			$d['lng'] = $m( '_manual_lng' );
		}
		$d['featured'] = '1' === $m( '_featured' );
		if ( '' !== $m( '_never_expire' ) && '0' !== $m( '_never_expire' ) ) {
			$d['expires'] = 0;
		} elseif ( '' !== $m( '_expiry_date' ) ) {
			$t            = strtotime( get_gmt_from_date( $m( '_expiry_date' ) ) . ' UTC' );
			$d['expires'] = $t ? $t : 0;
		}
		if ( 'expired' === $post->post_status ) {
			$d['status']  = 'draft';
			$d['expired'] = true;
		}
		// Photos: the preview image first, then the gallery.
		$gallery = get_post_meta( $sid, '_listing_img', true );
		$ids     = array_merge( array( (int) $m( '_listing_prv_img' ), (int) get_post_thumbnail_id( $sid ) ), is_array( $gallery ) ? array_map( 'intval', $gallery ) : wp_parse_id_list( (string) $gallery ) );
		$d['image_ids'] = array_values( array_unique( array_filter( $ids ) ) );

		$hours = self::directorist_hours( $sid );
		if ( null !== $hours ) {
			$d['hours_days'] = $hours;
		}
		$d['reviews'] = self::comment_reviews( $sid, 'directorist', static function ( WP_Comment $c ): float {
			return 'review' === $c->comment_type ? (float) get_comment_meta( (int) $c->comment_ID, 'rating', true ) : 0.0;
		} );
		return $d;
	}

	/** @return array<string, array<string, mixed>>|null */
	private static function directorist_hours( int $sid ): ?array {
		if ( get_post_meta( $sid, '_disable_bz_hour_listing', true ) ) {
			return null;
		}
		$days = array(
			'monday'    => 'mon',
			'tuesday'   => 'tue',
			'wednesday' => 'wed',
			'thursday'  => 'thu',
			'friday'    => 'fri',
			'saturday'  => 'sat',
			'sunday'    => 'sun',
		);
		if ( 'always' === get_post_meta( $sid, '_enable247hour', true ) ) {
			$out = array();
			foreach ( $days as $k ) {
				$out[ $k ] = array( 'open' => true, 'h24' => true, 'ranges' => array() );
			}
			return $out;
		}
		$bdbh = get_post_meta( $sid, '_bdbh', true );
		if ( ! is_array( $bdbh ) || ! $bdbh ) {
			return null;
		}
		$out = array();
		foreach ( $days as $long => $k ) {
			$day = isset( $bdbh[ $long ] ) && is_array( $bdbh[ $long ] ) ? $bdbh[ $long ] : array();
			$on  = ! empty( $day['enable'] );
			$all = in_array( (string) ( $day['remain_close'] ?? '' ), array( 'open', 'always_open', 'all_day' ), true );
			$st  = array_values( (array) ( $day['start'] ?? array() ) );
			$cl  = array_values( (array) ( $day['close'] ?? array() ) );
			$ranges = array();
			foreach ( $st as $i => $from ) {
				// Read with the import's clock, so "9:00", "09:00" and "9:00 am" all work.
				$a = PremiumPress_Porting::clock( (string) $from );
				$b = isset( $cl[ $i ] ) ? PremiumPress_Porting::clock( (string) $cl[ $i ] ) : '';
				if ( '' !== $a && '' !== $b ) {
					$ranges[] = array( 'from' => $a, 'to' => $b );
				}
			}
			$out[ $k ] = array(
				'open'   => $on && ( $all || $ranges ),
				'h24'    => $on && $all,
				'ranges' => $all ? array() : $ranges,
			);
		}
		return $out;
	}

	/* ===== GeoDirectory ===== */

	/**
	 * @param array<string, mixed> $d
	 * @return array<string, mixed>|null
	 */
	private static function geodirectory( int $sid, WP_Post $post, array $d ): ?array {
		global $wpdb;
		$table = $wpdb->prefix . 'geodir_gd_place_detail';
		$row   = null;
		if ( self::table_exists( $table ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- GeoDirectory keeps listing details in its own table.
			$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE post_id = %d', $table, $sid ), ARRAY_A );
		}
		$row = is_array( $row ) ? $row : array();
		$g   = static function ( string $k ) use ( $row ): string {
			return isset( $row[ $k ] ) && is_scalar( $row[ $k ] ) ? trim( (string) $row[ $k ] ) : '';
		};
		$d['categories'] = self::term_paths( $sid, 'gd_placecategory' );
		$d['tags']       = self::term_paths( $sid, 'gd_place_tags' );
		$street          = trim( $g( 'street' ) . ( '' !== $g( 'street2' ) ? ', ' . $g( 'street2' ) : '' ), ', ' );
		$d['meta']       = array_filter(
			array(
				'phone'    => $g( 'phone' ),
				'email'    => $g( 'email' ),
				'website'  => $g( 'website' ),
				'address'  => $street,
				'city'     => $g( 'city' ),
				'region'   => $g( 'region' ),
				'postcode' => $g( 'zip' ),
				'country'  => $g( 'country' ),
			),
			'strlen'
		);
		if ( '' !== $g( 'city' ) ) {
			$d['locations'] = array( array( $g( 'city' ) ) );
		}
		if ( is_numeric( $g( 'latitude' ) ) && is_numeric( $g( 'longitude' ) ) ) {
			$d['lat'] = $g( 'latitude' );
			$d['lng'] = $g( 'longitude' );
		}
		if ( '' !== $g( 'featured' ) ) {
			$d['featured'] = '1' === $g( 'featured' );
		}
		if ( 'gd-closed' === $post->post_status ) {
			$d['status'] = 'draft';
		}
		if ( '' !== $g( 'business_hours' ) ) {
			$hours = self::geodir_hours( $g( 'business_hours' ) );
			if ( null !== $hours ) {
				$d['hours_days'] = $hours;
			}
		}
		// Photos: the main image is a Media Library item; the rest are files GeoDirectory
		// tracks itself, which are copied in from disk (or fetched, when stored as a web address).
		$ids  = array( (int) get_post_thumbnail_id( $sid ) );
		$urls = array();
		$att   = $wpdb->prefix . 'geodir_attachments';
		$files = array();
		if ( self::table_exists( $att ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- GeoDirectory's own gallery table.
			$files = $wpdb->get_col( $wpdb->prepare( "SELECT file FROM %i WHERE post_id = %d AND type = 'post_images' AND is_approved = 1 ORDER BY featured DESC, menu_order ASC", $att, $sid ) );
		}
		$up    = wp_get_upload_dir();
		foreach ( (array) $files as $file ) {
			$file = (string) $file;
			if ( preg_match( '#^https?://#i', $file ) ) {
				$urls[] = $file;
				continue;
			}
			$rel   = ltrim( $file, '/' );
			$local = attachment_url_to_postid( trailingslashit( $up['baseurl'] ) . $rel );
			if ( $local ) {
				$ids[] = $local;
			} elseif ( '' !== $rel && file_exists( trailingslashit( $up['basedir'] ) . $rel ) ) {
				$ids[] = PremiumPress_Porting::copy_local_file( trailingslashit( $up['basedir'] ) . $rel );
			}
		}
		$d['image_ids']  = array_values( array_unique( array_filter( $ids ) ) );
		$d['image_urls'] = $urls;

		$review = $wpdb->prefix . 'geodir_post_review';
		if ( ! self::table_exists( $review ) ) {
			return $d;
		}
		$d['reviews'] = self::comment_reviews( $sid, 'geodirectory', static function ( WP_Comment $c ) use ( $wpdb, $review ): float {
			if ( (int) $c->comment_parent ) {
				return 0.0;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- GeoDirectory keeps ratings in its own table.
			return (float) $wpdb->get_var( $wpdb->prepare( 'SELECT rating FROM %i WHERE comment_id = %d', $review, (int) $c->comment_ID ) );
		} );
		return $d;
	}

	/**
	 * GeoDirectory hours: '["Mo 09:00-17:00","Tu 09:00-12:00,13:00-17:00"],["UTC":"+0"]'.
	 * A day it doesn't list is closed; 00:00-00:00 is open all day.
	 *
	 * @return array<string, array<string, mixed>>|null
	 */
	public static function geodir_hours( string $raw ): ?array {
		$raw = trim( wp_unslash( $raw ) );
		if ( ! preg_match( '/^\s*(\[.*?\])/s', $raw, $m ) ) {
			return null;
		}
		$list = json_decode( $m[1], true );
		if ( ! is_array( $list ) ) {
			return null;
		}
		$codes = array( 'mo' => 'mon', 'tu' => 'tue', 'we' => 'wed', 'th' => 'thu', 'fr' => 'fri', 'sa' => 'sat', 'su' => 'sun' );
		$keys  = array_values( $codes );
		$out   = array();
		foreach ( $keys as $k ) {
			$out[ $k ] = array( 'open' => false, 'h24' => false, 'ranges' => array() );
		}
		$any = false;
		foreach ( $list as $entry ) {
			if ( ! is_string( $entry ) || ! preg_match( '/^\s*([a-z]{2})(?:\s*-\s*([a-z]{2}))?\s+(.+)$/i', $entry, $e ) ) {
				continue;
			}
			$from = strtolower( $e[1] );
			$to   = '' !== $e[2] ? strtolower( $e[2] ) : $from;
			if ( ! isset( $codes[ $from ], $codes[ $to ] ) ) {
				continue;
			}
			$ranges = array();
			$h24    = false;
			foreach ( explode( ',', $e[3] ) as $slot ) {
				if ( ! preg_match( '/^\s*(\d{1,2}:\d{2})\s*-\s*(\d{1,2}:\d{2})\s*$/', $slot, $s ) ) {
					continue;
				}
				$a = sprintf( '%05s', $s[1] );
				$b = sprintf( '%05s', $s[2] );
				if ( '00:00' === $a && in_array( $b, array( '00:00', '24:00', '23:59' ), true ) ) {
					$h24 = true;
					continue;
				}
				$ranges[] = array( 'from' => $a, 'to' => '24:00' === $b ? '00:00' : $b );
			}
			$day = array( 'open' => $h24 || (bool) $ranges, 'h24' => $h24, 'ranges' => $h24 ? array() : $ranges );
			$i   = array_search( $codes[ $from ], $keys, true );
			$end = array_search( $codes[ $to ], $keys, true );
			for ( $n = 0; $n < 7; $n++ ) {
				$out[ $keys[ $i ] ] = $day;
				if ( $i === $end ) {
					break;
				}
				$i = ( $i + 1 ) % 7;
			}
			$any = true;
		}
		return $any ? $out : null;
	}

	/* ===== Business Directory Plugin ===== */

	/**
	 * @param array<string, mixed> $d
	 * @return array<string, mixed>
	 */
	private static function bdp( int $sid, array $d ): array {
		global $wpdb;
		$d['categories'] = self::term_paths( $sid, 'wpbdp_category' );
		$d['tags']       = self::term_paths( $sid, 'wpbdp_tag' );

		// Fields are defined in its own table; values live in "_wpbdp[fields][<id>]" post meta.
		$table  = $wpdb->prefix . 'wpbdp_form_fields';
		$fields = array();
		if ( self::table_exists( $table ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Business Directory Plugin's field list.
			$fields = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, tag, association, field_type FROM %i', $table ), ARRAY_A );
		}
		$map    = array(
			'phone'   => 'phone',
			'email'   => 'email',
			'website' => 'website',
			'address' => 'address',
			'zip'     => 'postcode',
		);
		foreach ( $fields as $f ) {
			$tag = strtolower( (string) ( $f['tag'] ?? '' ) );
			if ( ! isset( $map[ $tag ] ) || 'meta' !== ( $f['association'] ?? '' ) ) {
				continue;
			}
			$v = get_post_meta( $sid, '_wpbdp[fields][' . (int) $f['id'] . ']', true );
			if ( is_array( $v ) ) {
				$v = (string) reset( $v ); // A website field is stored as [ url, link text ].
			}
			$v = trim( (string) $v );
			if ( '' !== $v ) {
				$d['meta'][ $map[ $tag ] ] = 'address' === $tag ? preg_replace( '/\s*\n\s*/', ', ', $v ) : $v;
			}
		}

		$listing = $wpdb->prefix . 'wpbdp_listings';
		$row     = null;
		if ( self::table_exists( $listing ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- its own listings table holds featured and expiry.
			$row = $wpdb->get_row( $wpdb->prepare( 'SELECT expiration_date, is_sticky, listing_status FROM %i WHERE listing_id = %d', $listing, $sid ), ARRAY_A );
		}
		if ( is_array( $row ) ) {
			$d['featured'] = ! empty( $row['is_sticky'] );
			$exp           = (string) ( $row['expiration_date'] ?? '' );
			$d['expires']  = '' !== $exp && '0000-00-00 00:00:00' !== $exp ? (int) strtotime( $exp . ' UTC' ) : 0;
			if ( 'expired' === ( $row['listing_status'] ?? '' ) ) {
				$d['status']  = 'draft';
				$d['expired'] = true;
			}
		}

		$images = get_post_meta( $sid, '_wpbdp[images]', true );
		$ids    = array( (int) get_post_thumbnail_id( $sid ), (int) get_post_meta( $sid, '_wpbdp[thumbnail_id]', true ) );
		$ids    = array_merge( $ids, is_array( $images ) ? array_map( 'intval', $images ) : array() );
		foreach ( get_children( array( 'post_parent' => $sid, 'post_type' => 'attachment', 'post_mime_type' => 'image', 'fields' => 'ids' ) ) as $child ) {
			$ids[] = (int) $child;
		}
		$d['image_ids'] = array_values( array_unique( array_filter( $ids ) ) );
		return $d;
	}

	/* ===== Shared ===== */

	/** Does one of the other plugin's tables exist? (Older or partial installs may lack some.) */
	private static function table_exists( string $table ): bool {
		global $wpdb;
		static $seen = array();
		if ( ! isset( $seen[ $table ] ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a one-off check for another plugin's table.
			$seen[ $table ] = $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		}
		return $seen[ $table ];
	}

	/**
	 * A listing's terms as name paths, read from the database so it works while the
	 * other plugin (and so its taxonomy) is switched off.
	 *
	 * @return array<int, array<int, string>>
	 */
	private static function term_paths( int $sid, string $tax ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the taxonomy may not be registered while its plugin is off.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT tt.term_id, tt.parent, t.name FROM {$wpdb->term_relationships} r
				JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = r.term_taxonomy_id
				JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
				WHERE r.object_id = %d AND tt.taxonomy = %s",
				$sid,
				$tax
			)
		);
		$out = array();
		foreach ( (array) $rows as $r ) {
			$names  = array( html_entity_decode( (string) $r->name, ENT_QUOTES, 'UTF-8' ) );
			$parent = (int) $r->parent;
			$guard  = 0;
			while ( $parent && $guard++ < 10 ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- as above.
				$p = $wpdb->get_row( $wpdb->prepare( "SELECT tt.parent, t.name FROM {$wpdb->term_taxonomy} tt JOIN {$wpdb->terms} t ON t.term_id = tt.term_id WHERE tt.term_id = %d AND tt.taxonomy = %s", $parent, $tax ) );
				if ( ! $p ) {
					break;
				}
				array_unshift( $names, html_entity_decode( (string) $p->name, ENT_QUOTES, 'UTF-8' ) );
				$parent = (int) $p->parent;
			}
			$out[] = $names;
		}
		return $out;
	}

	/**
	 * Top-level comments on the source listing that carry a 1–5 rating.
	 *
	 * @param callable(WP_Comment):float $rating
	 * @return array<int, array<string, mixed>>
	 */
	private static function comment_reviews( int $sid, string $source, callable $rating ): array {
		$out = array();
		foreach ( get_comments( array( 'post_id' => $sid, 'status' => 'all', 'parent' => 0 ) ) as $c ) {
			if ( ! $c instanceof WP_Comment || in_array( $c->comment_approved, array( 'spam', 'trash' ), true ) ) {
				continue;
			}
			$r = $rating( $c );
			if ( $r < 1 ) {
				continue;
			}
			$out[] = array(
				'source'   => $source . ':' . (int) $c->comment_ID,
				'rating'   => min( 5, $r ),
				'content'  => (string) $c->comment_content,
				'author'   => (string) $c->comment_author,
				'email'    => (string) $c->comment_author_email,
				'user_id'  => (int) $c->user_id,
				'date'     => (string) $c->comment_date,
				'date_gmt' => (string) $c->comment_date_gmt,
				'approved' => '1' === (string) $c->comment_approved,
			);
		}
		return $out;
	}

	/* ===== Screen and handlers ===== */

	/** The "Switch from another plugin" block on the Import / Export screen. Only shows sources that have listings. */
	public static function render_section(): void {
		$rows = array();
		foreach ( self::names() as $key => $name ) {
			$c = self::counts( $key );
			if ( $c['total'] > 0 ) {
				$rows[ $key ] = $c + array( 'name' => $name );
			}
		}
		if ( ! $rows ) {
			return;
		}
		echo '<section class="ppd-a-card ppd-a-pad ppd-port-switch"><h2 class="ppd-a-h2">' . esc_html__( 'Move from another directory plugin', 'premiumpress-directory' ) . '</h2>';
		echo '<p>' . esc_html__( 'Listings from these directory plugins were found on this site. Copy them in with their categories, contact details, map position, opening hours, photos and reviews. The other plugin\'s data is not changed, and each listing is copied only once, so you can run this again later.', 'premiumpress-directory' ) . '</p>';
		echo '<table class="widefat striped ppd-switch"><tbody>';
		foreach ( $rows as $key => $c ) {
			echo '<tr><th scope="row">' . esc_html( $c['name'] ) . '</th><td>';
			/* translators: %d: number of listings found */
			echo esc_html( sprintf( _n( '%d listing found', '%d listings found', $c['total'], 'premiumpress-directory' ), $c['total'] ) ) . ', ';
			/* translators: %d: number of listings still to copy */
			echo esc_html( sprintf( _n( '%d still to copy', '%d still to copy', $c['left'], 'premiumpress-directory' ), $c['left'] ) );
			if ( $c['failed'] ) {
				/* translators: %d: number of listings that could not be copied */
				echo '<br><span class="description">' . esc_html( sprintf( _n( '%d listing could not be copied and was skipped.', '%d listings could not be copied and were skipped.', $c['failed'], 'premiumpress-directory' ), $c['failed'] ) ) . '</span>';
			}
			echo '</td><td>';
			if ( $c['left'] > 0 ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '"><input type="hidden" name="source" value="' . esc_attr( $key ) . '">';
				wp_nonce_field( self::ACTION );
				echo '<button type="submit" class="ppd-a-btn ppd-a-btn--primary" data-ppd-run="' . esc_attr( self::ACTION ) . '" data-source="' . esc_attr( $key ) . '" data-nonce="' . esc_attr( wp_create_nonce( self::ACTION ) ) . '">';
				/* translators: %s: plugin name */
				echo esc_html( sprintf( __( 'Copy from %s', 'premiumpress-directory' ), $c['name'] ) ) . '</button> <span class="ppd-run-status" role="status"></span></form>';
			} else {
				echo esc_html__( 'All copied.', 'premiumpress-directory' );
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></section>';
	}

	private static function source_from_request(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by the caller.
		$s = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : '';
		return isset( self::names()[ $s ] ) ? $s : '';
	}

	public function ajax(): void {
		check_ajax_referer( self::ACTION );
		$source = self::source_from_request();
		if ( ! current_user_can( 'manage_options' ) || '' === $source ) {
			wp_send_json_error( null, 403 );
		}
		wp_send_json_success( self::run( $source ) );
	}

	public function fallback(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'premiumpress-directory' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION );
		$source = self::source_from_request();
		if ( '' !== $source ) {
			self::run( $source );
		}
		wp_safe_redirect( PremiumPress_Porting::url() );
		exit;
	}
}
