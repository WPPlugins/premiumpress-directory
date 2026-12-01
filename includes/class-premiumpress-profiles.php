<?php
/**
 * Site types ("profiles"). One plugin serves every PremiumPress niche, the way the
 * themes do: a profile sets the labels, the listing fields, which sections apply
 * and which theme the Upgrade screen points to.
 *
 * The chosen site type and field data are stored in the same format as the
 * PremiumPress themes, so a site that upgrades keeps them.
 *
 * Only released profiles are enabled (filter `premiumpress_enabled_profiles`).
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PremiumPress_Profiles {

	/** Shared with the PremiumPress themes. */
	const OPTION = 'ppt_theme';

	/** @var array<string, array<string, mixed>>|null */
	private static $defs = null;

	/**
	 * Every profile the plugin knows.
	 *
	 * Field types: text, number, select (one option), checkbox (several options,
	 * stored comma-separated like the theme), url. `card` marks fields shown on
	 * listing cards.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all(): array {
		if ( null !== self::$defs ) {
			return self::$defs;
		}

		$money = self::currency_symbol();

		self::$defs = (array) apply_filters(
			'premiumpress_profiles',
			array(
				'directory'   => array(
					'label'       => __( 'Business directory', 'premiumpress-directory' ),
					'description' => __( 'Local businesses, services and places, with opening hours and contact details.', 'premiumpress-directory' ),
					'singular'    => __( 'Listing', 'premiumpress-directory' ),
					'plural'      => __( 'Listings', 'premiumpress-directory' ),
					'menu'        => __( 'Directory', 'premiumpress-directory' ),
					'theme_name'  => __( 'Directory theme', 'premiumpress-directory' ),
					'theme_url'   => 'https://www.premiumpress.com/wordpress-directory-theme/',
					'sections'    => array( 'contact', 'location', 'hours' ),
					'schema'      => 'LocalBusiness',
					'fields'      => array(
						'price_range'      => array(
							'label'   => __( 'Price range', 'premiumpress-directory' ),
							'type'    => 'select',
							'options' => array( $money, str_repeat( $money, 2 ), str_repeat( $money, 3 ), str_repeat( $money, 4 ) ),
							'card'    => true,
						),
						'established'      => array(
							'label' => __( 'Established', 'premiumpress-directory' ),
							'type'  => 'text',
							'help'  => __( 'The year this business opened, e.g. 2014.', 'premiumpress-directory' ),
						),
						'payment_methods'  => array(
							'label'   => __( 'Payment methods', 'premiumpress-directory' ),
							'type'    => 'checkbox',
							'options' => array( 'Cash', 'Credit / debit card', 'Contactless', 'Mobile payments', 'Bank transfer' ),
						),
						'parking'          => array(
							'label'   => __( 'Parking', 'premiumpress-directory' ),
							'type'    => 'select',
							'options' => array( 'Free on-site', 'Paid on-site', 'Street parking', 'None nearby' ),
						),
						'accessibility'    => array(
							'label'   => __( 'Accessibility', 'premiumpress-directory' ),
							'type'    => 'select',
							'options' => array( 'Step-free access', 'Partially accessible', 'Not accessible' ),
						),
						'wifi'             => array(
							'label'   => __( 'Wi-Fi', 'premiumpress-directory' ),
							'type'    => 'select',
							'options' => array( 'Free', 'For customers', 'None' ),
						),
						'appointments'     => array(
							'label'   => __( 'Appointments', 'premiumpress-directory' ),
							'type'    => 'select',
							'options' => array( 'Walk-ins welcome', 'Appointment only', 'Walk-ins and appointments' ),
						),
						'languages_spoken' => array(
							'label'   => __( 'Languages spoken', 'premiumpress-directory' ),
							'type'    => 'checkbox',
							'options' => array( 'English', 'Spanish', 'French', 'German', 'Polish', 'Urdu' ),
						),
					),
				),
				'classifieds' => array(
					'label'       => __( 'Classified ads', 'premiumpress-directory' ),
					'description' => __( 'People post items for sale with a price, condition and location.', 'premiumpress-directory' ),
					'singular'    => __( 'Ad', 'premiumpress-directory' ),
					'plural'      => __( 'Ads', 'premiumpress-directory' ),
					'menu'        => __( 'Classifieds', 'premiumpress-directory' ),
					'theme_name'  => __( 'Classifieds theme', 'premiumpress-directory' ),
					'theme_url'   => 'https://www.premiumpress.com/wordpress-classifieds-theme/',
					'sections'    => array( 'contact', 'location' ),
					'schema'      => '',
					'fields'      => array(
						'price'     => array(
							'label' => __( 'Price', 'premiumpress-directory' ),
							'type'  => 'number',
							'money' => true,
							'card'  => true,
						),
						'condition' => array(
							'label'   => __( 'Condition', 'premiumpress-directory' ),
							'type'    => 'select',
							'options' => array( 'New', 'Like new', 'Good', 'Fair', 'For parts' ),
							'card'    => true,
						),
					),
				),
			)
		);

		return self::$defs;
	}

	/** @return array<int, string> Keys of released profiles, in registry order. */
	public static function enabled(): array {
		$on = (array) apply_filters( 'premiumpress_enabled_profiles', array( 'directory' ) );
		return array_values( array_intersect( array_keys( self::all() ), $on ) );
	}

	/**
	 * The active profile key. The shared option wins when it names an enabled
	 * profile; with a single enabled profile that one is used; otherwise '' until
	 * the site owner chooses.
	 */
	public static function current_key(): string {
		$enabled = self::enabled();
		$saved   = (string) get_option( self::OPTION, '' );
		if ( in_array( $saved, $enabled, true ) ) {
			return $saved;
		}
		if ( 1 === count( $enabled ) ) {
			return $enabled[0];
		}
		return '';
	}

	/** The active profile, falling back to the first enabled one for rendering. */
	public static function current(): array {
		$key = self::current_key();
		if ( '' === $key ) {
			$enabled = self::enabled();
			$key     = $enabled ? $enabled[0] : 'directory';
		}
		$all = self::all();
		return $all[ $key ] + array( 'key' => $key );
	}

	/** Does the site owner still need to pick a site type? */
	public static function needs_choice(): bool {
		return '' === self::current_key() && count( self::enabled() ) > 1;
	}

	public static function set( string $key ): bool {
		if ( ! in_array( $key, self::enabled(), true ) ) {
			return false;
		}
		update_option( self::OPTION, $key );
		PremiumPress_Plugin::request_flush();
		return true;
	}

	/**
	 * Record the profile in the shared option when it is still empty, so a later
	 * theme upgrade opens in the same niche. Never overwrites a value the site
	 * already has.
	 */
	public static function remember_single(): void {
		if ( '' === (string) get_option( self::OPTION, '' ) && 1 === count( self::enabled() ) ) {
			update_option( self::OPTION, self::enabled()[0] );
		}
	}

	public static function has_section( string $section ): bool {
		return in_array( $section, (array) self::current()['sections'], true );
	}

	/** @return array<string, array<string, mixed>> */
	public static function fields(): array {
		// The owner's list from Custom Fields once saved, else the site type's own.
		return class_exists( 'PremiumPress_Fields' ) ? PremiumPress_Fields::active() : (array) self::current()['fields'];
	}

	/**
	 * Every field key any enabled profile uses — registered for all of them, so
	 * switching profile never hides stored data from the REST API.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all_fields(): array {
		$out = array();
		$all = self::all();
		foreach ( self::enabled() as $key ) {
			$out += (array) $all[ $key ]['fields'];
		}
		// Fields the owner added on Custom Fields.
		if ( class_exists( 'PremiumPress_Fields' ) ) {
			$out += PremiumPress_Fields::active();
		}
		return $out;
	}

	/** Upgrade link for the active profile, tagged for analytics. */
	public static function theme_url( string $anchor = '' ): string {
		$url = add_query_arg( 'src', 'plugin', (string) self::current()['theme_url'] );
		return '' !== $anchor ? $url . '#' . $anchor : $url;
	}

	/** Currency symbol from the site language: £ for en_GB, € for euro locales, else $. */
	public static function currency_symbol(): string {
		$locale = get_locale();
		$symbol = '$';
		if ( 'en_GB' === $locale ) {
			$symbol = '£';
		} elseif ( preg_match( '/^(de|fr|es|it|nl|pt_PT|fi|el|sk|sl|et|lv|lt|ga)(_|$)/', $locale ) ) {
			$symbol = '€';
		}
		return (string) apply_filters( 'premiumpress_currency_symbol', $symbol );
	}

	/**
	 * A field's value ready for display: comma-lists spaced, money prefixed.
	 *
	 * @param array<string, mixed> $field
	 */
	public static function display_value( array $field, string $value ): string {
		$value = trim( $value );
		if ( '' === $value || 'title' === ( $field['type'] ?? '' ) ) {
			return '';
		}
		if ( 'date' === ( $field['type'] ?? '' ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
			$ts = strtotime( $value . ' 12:00:00' );
			return $ts ? wp_date( (string) get_option( 'date_format' ), $ts ) : $value;
		}
		if ( ! empty( $field['money'] ) && is_numeric( $value ) ) {
			$n = (float) $value;
			return self::currency_symbol() . number_format_i18n( $n, floor( $n ) == $n ? 0 : 2 ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
		}
		if ( 'checkbox' === ( $field['type'] ?? '' ) ) {
			return implode( ', ', array_filter( array_map( 'trim', explode( ',', $value ) ) ) );
		}
		return $value;
	}
}
