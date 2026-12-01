<?php
/**
 * Sample content: a handful of realistic example items (with photos, real map
 * positions, hours and details) so a new site can see how everything works.
 * Everything created is tagged, so "Remove sample content" takes it all away
 * again — items, their photos, and any categories or places it added.
 *
 * The photos in assets/sample/ were made for this plugin and are GPL-licensed
 * with it.
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PremiumPress_Sample {

	const FLAG = '_premiumpress_sample';

	/**
	 * Sample items for the active site type (filter `premiumpress_sample_items`).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function items(): array {
		$items = array();
		if ( 'directory' === PremiumPress_Profiles::current()['key'] ) {
			$week = static function ( string $from, string $to, array $closed = array() ): array {
				$out = array();
				foreach ( array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ) as $d ) {
					$out[ $d ] = array(
						'open'   => ! in_array( $d, $closed, true ),
						'h24'    => false,
						'ranges' => array(
							array(
								'from' => $from,
								'to'   => $to,
							),
						),
					);
				}
				return $out;
			};
			$items = array(
				array(
					'title'    => __( 'The Corner Cup', 'premiumpress-directory' ),
					'content'  => __( 'A friendly neighbourhood coffee shop serving single-origin espresso, fresh pastries and simple lunches. Plenty of seats by the window and free Wi-Fi for laptops.', 'premiumpress-directory' ),
					'category' => __( 'Cafés', 'premiumpress-directory' ),
					'image'    => 'cafe',
					'meta'     => array(
						'address'          => '14 Exmouth Market',
						'city'             => 'London',
						'postcode'         => 'EC1R 4QE',
						'lat'              => '51.52608',
						'lng'              => '-0.10967',
						'phone'            => '020 7946 0101',
						'price_range'      => str_repeat( PremiumPress_Profiles::currency_symbol(), 1 ),
						'wifi'             => 'Free',
						'payment_methods'  => 'Credit / debit card,Contactless',
						'accessibility'    => 'Step-free access',
					),
					'hours'    => $week( '07:30', '17:00' ),
				),
				array(
					'title'    => __( 'Rise & Crumb Bakery', 'premiumpress-directory' ),
					'content'  => __( 'Slow-fermented sourdough, crusty baguettes and croissants baked every morning. Arrive early at weekends — the cinnamon buns sell out fast.', 'premiumpress-directory' ),
					'category' => __( 'Bakeries', 'premiumpress-directory' ),
					'image'    => 'bakery',
					'meta'     => array(
						'address'         => '52 Lamb\'s Conduit Street',
						'city'            => 'London',
						'postcode'        => 'WC1N 3LW',
						'lat'             => '51.52180',
						'lng'             => '-0.11860',
						'phone'           => '020 7946 0102',
						'price_range'     => str_repeat( PremiumPress_Profiles::currency_symbol(), 2 ),
						'payment_methods' => 'Cash,Contactless',
						'established'     => '2016',
					),
					'hours'    => $week( '07:00', '15:00', array( 'mon' ) ),
				),
				array(
					'title'    => __( 'Chapter & Verse Books', 'premiumpress-directory' ),
					'content'  => __( 'An independent bookshop with new and second-hand fiction, a children\'s corner and monthly author evenings. Staff picks change every week.', 'premiumpress-directory' ),
					'category' => __( 'Bookshops', 'premiumpress-directory' ),
					'image'    => 'bookshop',
					'meta'     => array(
						'address'          => '8 Cecil Court',
						'city'             => 'London',
						'postcode'         => 'WC2N 4HE',
						'lat'              => '51.51078',
						'lng'              => '-0.12731',
						'phone'            => '020 7946 0103',
						'established'      => '1998',
						'payment_methods'  => 'Cash,Credit / debit card,Contactless',
						'languages_spoken' => 'English,French',
					),
					'hours'    => $week( '10:00', '19:00' ),
				),
				array(
					'title'    => __( 'Sharp & Co. Barbers', 'premiumpress-directory' ),
					'content'  => __( 'Classic cuts, skin fades and hot-towel shaves in a relaxed shop. Book ahead or drop in — walk-ins are welcome most afternoons.', 'premiumpress-directory' ),
					'category' => __( 'Barbers', 'premiumpress-directory' ),
					'image'    => 'barber',
					'meta'     => array(
						'address'      => '101 Brick Lane',
						'city'         => 'London',
						'postcode'     => 'E1 6SE',
						'lat'          => '51.52150',
						'lng'          => '-0.07170',
						'phone'        => '020 7946 0104',
						'price_range'  => str_repeat( PremiumPress_Profiles::currency_symbol(), 2 ),
						'appointments' => 'Walk-ins and appointments',
					),
					'hours'    => $week( '09:00', '18:30', array( 'sun' ) ),
				),
				array(
					'title'    => __( 'Petal Street Florist', 'premiumpress-directory' ),
					'content'  => __( 'Seasonal bouquets, wedding flowers and same-day local delivery. Tell us the occasion and we\'ll make something beautiful.', 'premiumpress-directory' ),
					'category' => __( 'Florists', 'premiumpress-directory' ),
					'image'    => 'florist',
					'meta'     => array(
						'address'         => '27 Columbia Road',
						'city'            => 'London',
						'postcode'        => 'E2 7RG',
						'lat'             => '51.52960',
						'lng'             => '-0.07140',
						'phone'           => '020 7946 0105',
						'price_range'     => str_repeat( PremiumPress_Profiles::currency_symbol(), 3 ),
						'payment_methods' => 'Credit / debit card,Contactless',
					),
					'hours'    => $week( '08:00', '16:00', array( 'mon' ) ),
				),
				array(
					'title'    => __( 'Still Point Yoga', 'premiumpress-directory' ),
					'content'  => __( 'Small, friendly yoga classes for every level, from gentle morning flow to evening yin. Mats and blocks provided; your first class is free.', 'premiumpress-directory' ),
					'category' => __( 'Fitness', 'premiumpress-directory' ),
					'image'    => 'yoga',
					'meta'     => array(
						'address'       => '3 Leonard Street',
						'city'          => 'London',
						'postcode'      => 'EC2A 4AQ',
						'lat'           => '51.52490',
						'lng'           => '-0.08520',
						'phone'         => '020 7946 0106',
						'appointments'  => 'Appointment only',
						'accessibility' => 'Partially accessible',
					),
					'hours'    => $week( '06:30', '21:00' ),
				),
			);
		}
		return (array) apply_filters( 'premiumpress_sample_items', $items, PremiumPress_Profiles::current()['key'] );
	}

	public static function has_sample(): bool {
		return (bool) get_posts(
			array(
				'post_type'      => PremiumPress_Post_Types::TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);
	}

	/** Create the sample items. Returns how many were added. */
	public static function import(): int {
		if ( self::has_sample() ) {
			return 0;
		}
		$count = 0;
		$place = self::term( __( 'London', 'premiumpress-directory' ), PremiumPress_Post_Types::TAX_LOCATION );
		foreach ( self::items() as $item ) {
			$id = wp_insert_post(
				array(
					'post_type'    => PremiumPress_Post_Types::TYPE,
					'post_status'  => 'publish',
					'post_title'   => (string) $item['title'],
					'post_content' => '<!-- wp:paragraph --><p>' . esc_html( (string) $item['content'] ) . '</p><!-- /wp:paragraph -->',
					'post_author'  => get_current_user_id(),
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				continue;
			}
			update_post_meta( $id, self::FLAG, '1' );
			foreach ( (array) $item['meta'] as $key => $value ) {
				update_post_meta( $id, $key, $value );
			}
			if ( ! empty( $item['hours'] ) ) {
				update_post_meta( $id, PremiumPress_Meta::HOURS_META, $item['hours'] );
			}
			$cat = self::term( (string) $item['category'], PremiumPress_Post_Types::TAX_CATEGORY );
			if ( $cat ) {
				wp_set_object_terms( $id, array( $cat ), PremiumPress_Post_Types::TAX_CATEGORY );
			}
			if ( $place && ! empty( $item['meta']['city'] ) ) {
				wp_set_object_terms( $id, array( $place ), PremiumPress_Post_Types::TAX_LOCATION );
			}
			if ( ! empty( $item['image'] ) ) {
				$att = self::image( (string) $item['image'], (int) $id, (string) $item['title'] );
				if ( $att ) {
					set_post_thumbnail( $id, $att );
				}
			}
			++$count;
		}
		return $count;
	}

	/** Existing term id by name, or a new one tagged as sample content. */
	private static function term( string $name, string $taxonomy ): int {
		$found = term_exists( $name, $taxonomy );
		if ( $found ) {
			return (int) ( is_array( $found ) ? $found['term_id'] : $found );
		}
		$made = wp_insert_term( $name, $taxonomy );
		if ( is_wp_error( $made ) ) {
			return 0;
		}
		update_term_meta( (int) $made['term_id'], self::FLAG, '1' );
		return (int) $made['term_id'];
	}

	/** Copy a bundled photo into the media library, attached to the item. */
	private static function image( string $name, int $post_id, string $title ): int {
		$src = PREMIUMPRESS_DIR . 'assets/sample/' . sanitize_file_name( $name ) . '.webp';
		if ( ! is_readable( $src ) ) {
			return 0;
		}
		$upload = wp_upload_bits( 'premiumpress-sample-' . $name . '.webp', null, (string) file_get_contents( $src ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local bundled file.
		if ( ! empty( $upload['error'] ) ) {
			return 0;
		}
		$att = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/webp',
				'post_title'     => $title,
				'post_status'    => 'inherit',
			),
			$upload['file'],
			$post_id
		);
		if ( is_wp_error( $att ) || ! $att ) {
			return 0;
		}
		update_post_meta( $att, self::FLAG, '1' );
		wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $upload['file'] ) );
		return (int) $att;
	}

	/** Delete every sample item, photo and sample-created term. Returns items removed. */
	public static function remove(): int {
		$posts = get_posts(
			array(
				'post_type'      => array( PremiumPress_Post_Types::TYPE, 'attachment' ),
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);
		$count = 0;
		foreach ( $posts as $id ) {
			if ( 'attachment' === get_post_type( $id ) ) {
				wp_delete_attachment( (int) $id, true );
			} else {
				wp_delete_post( (int) $id, true );
				++$count;
			}
		}
		foreach ( array( PremiumPress_Post_Types::TAX_CATEGORY, PremiumPress_Post_Types::TAX_LOCATION ) as $tax ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $tax,
					'hide_empty' => false,
					'meta_key'   => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'fields'     => 'ids',
				)
			);
			foreach ( is_array( $terms ) ? $terms : array() as $term_id ) {
				// Keep a sample-created term the site owner has since used for real items.
				$term = get_term( (int) $term_id, $tax );
				if ( $term instanceof WP_Term && 0 === (int) $term->count ) {
					wp_delete_term( (int) $term_id, $tax );
				}
			}
		}
		return $count;
	}
}
