<?php
/**
 * Settings screens: General (site type, moderation, address lookup), Upgrade
 * (the plugin compared with the matching PremiumPress theme) and the first-run
 * site-type picker.
 *
 * Promotion lives only on these screens (wordpress.org guideline 11) and
 * describes a separate product — nothing in the plugin is locked (guideline 5).
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PremiumPress_Settings {

	const PAGE       = 'premiumpress-settings';
	const SETUP      = 'premiumpress-setup';
	const OPTION     = 'premiumpress_settings';
	const ACTION     = 'premiumpress_site_type';
	const REDIRECT_T = 'premiumpress_activation_redirect';
	const PAGES_ACTION = 'premiumpress_create_pages';
	const SAMPLE_ACTION = 'premiumpress_sample';

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'settings' ) );
		add_action( 'admin_init', array( $this, 'maybe_redirect' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'save_site_type' ) );
		add_action( 'admin_post_' . self::PAGES_ACTION, array( $this, 'create_pages' ) );
		add_action( 'admin_post_' . self::SAMPLE_ACTION, array( $this, 'sample_action' ) );
		add_action( 'admin_notices', array( $this, 'choose_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PREMIUMPRESS_FILE ), array( $this, 'action_links' ) );
	}

	/** @return array{moderate:bool, geocode:bool, maps:bool, units:string, emails:bool, duration:int, terms_page:int} */
	public static function get(): array {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		return array(
			'moderate' => isset( $saved['moderate'] ) ? (bool) $saved['moderate'] : true,
			'geocode'  => ! empty( $saved['geocode'] ),
			'maps'     => ! empty( $saved['maps'] ),
			// Miles where people think in miles (US, UK), kilometres elsewhere.
			'units'      => isset( $saved['units'] ) && in_array( $saved['units'], array( 'km', 'mi' ), true ) ? $saved['units'] : ( in_array( get_locale(), array( 'en_US', 'en_GB' ), true ) ? 'mi' : 'km' ),
			'emails'     => isset( $saved['emails'] ) ? (bool) $saved['emails'] : true,
			'duration'   => isset( $saved['duration'] ) ? max( 0, (int) $saved['duration'] ) : 0,
			'terms_page' => isset( $saved['terms_page'] ) ? (int) $saved['terms_page'] : 0,
		);
	}

	private static function base_url( string $page = self::PAGE ): string {
		return admin_url( 'edit.php?post_type=' . PremiumPress_Post_Types::TYPE . '&page=' . $page );
	}

	public function menu(): void {
		$parent = 'edit.php?post_type=' . PremiumPress_Post_Types::TYPE;
		add_submenu_page( $parent, __( 'Settings', 'premiumpress-directory' ), __( 'Settings', 'premiumpress-directory' ), 'manage_options', self::PAGE, array( $this, 'render' ) );
		// The picker has no menu entry of its own; it is reached from the notice,
		// the activation redirect and the General tab.
		$hook = add_submenu_page( $parent, __( 'Set up PremiumPress', 'premiumpress-directory' ), '', 'manage_options', self::SETUP, array( $this, 'render_setup' ) );
		remove_submenu_page( $parent, self::SETUP );
		// A page removed from the menu loses its title; give it back before the admin header prints.
		if ( $hook ) {
			add_action(
				'load-' . $hook,
				static function () {
					global $title;
					$title = __( 'Set up PremiumPress', 'premiumpress-directory' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the admin page title WordPress lost.
				}
			);
		}
	}

	public function settings(): void {
		register_setting(
			self::PAGE,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * @param mixed $in
	 * @return array{moderate:bool, geocode:bool, maps:bool, units:string, emails:bool, duration:int, terms_page:int}
	 */
	public function sanitize( $in ): array {
		$in = is_array( $in ) ? $in : array();
		return array(
			'moderate' => ! empty( $in['moderate'] ),
			'geocode'  => ! empty( $in['geocode'] ),
			'maps'     => ! empty( $in['maps'] ),
			'units'     => isset( $in['units'] ) && 'km' === $in['units'] ? 'km' : 'mi',
			'emails'     => ! empty( $in['emails'] ),
			'duration'   => isset( $in['duration'] ) ? min( 3650, max( 0, absint( $in['duration'] ) ) ) : 0,
			'terms_page' => isset( $in['terms_page'] ) && 'page' === get_post_type( absint( $in['terms_page'] ) ) ? absint( $in['terms_page'] ) : 0,
		);
	}

	/** Send the admin to the picker once, straight after activation, if a choice is needed. */
	public function maybe_redirect(): void {
		if ( ! get_transient( self::REDIRECT_T ) ) {
			return;
		}
		delete_transient( self::REDIRECT_T );
		if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		if ( ! get_option( PremiumPress_Wizard::DONE ) || PremiumPress_Profiles::needs_choice() ) {
			wp_safe_redirect( PremiumPress_Wizard::url() );
			exit;
		}
	}

	/** Reminder, only on the Plugins screen and our own screens, until a type is chosen. */
	public function choose_notice(): void {
		if ( ! PremiumPress_Profiles::needs_choice() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ( 'plugins' !== $screen->id && PremiumPress_Post_Types::TYPE !== $screen->post_type ) ) {
			return;
		}
		if ( isset( $_GET['page'] ) && self::SETUP === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		printf(
			'<div class="notice notice-info"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html__( 'PremiumPress is installed. Tell it what kind of site you are building.', 'premiumpress-directory' ),
			esc_url( self::base_url( self::SETUP ) ),
			esc_html__( 'Choose your site type', 'premiumpress-directory' )
		);
	}

	public function save_site_type(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'premiumpress-directory' ) );
		}
		check_admin_referer( self::ACTION );
		$key = isset( $_POST['site_type'] ) ? sanitize_key( wp_unslash( $_POST['site_type'] ) ) : '';
		$ok  = PremiumPress_Profiles::set( $key );
		wp_safe_redirect( add_query_arg( 'updated', $ok ? 'site-type' : 'error', self::base_url() ) );
		exit;
	}

	/**
	 * @param array<int|string, string> $links
	 * @return array<int|string, string>
	 */
	public function action_links( $links ): array {
		array_unshift( $links, '<a href="' . esc_url( self::base_url() ) . '">' . esc_html__( 'Settings', 'premiumpress-directory' ) . '</a>' );
		return $links;
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// Read-only tab switch; nothing is saved from the query string.
		$tab  = isset( $_GET['tab'] ) && 'upgrade' === $_GET['tab'] ? 'upgrade' : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$base = self::base_url();

		wp_enqueue_style( 'premiumpress-admin', PREMIUMPRESS_URL . 'assets/css/admin.css', array(), PREMIUMPRESS_VERSION );

		echo '<div class="wrap ppd-settings"><h1>' . esc_html__( 'PremiumPress Settings', 'premiumpress-directory' ) . '</h1>';
		if ( isset( $_GET['updated'] ) && 'site-type' === $_GET['updated'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Site type saved.', 'premiumpress-directory' ) . '</p></div>';
		}
		echo '<nav class="nav-tab-wrapper">';
		printf( '<a href="%s" class="nav-tab %s">%s</a>', esc_url( $base ), 'general' === $tab ? 'nav-tab-active' : '', esc_html__( 'General', 'premiumpress-directory' ) );
		printf( '<a href="%s" class="nav-tab %s">%s</a>', esc_url( add_query_arg( 'tab', 'upgrade', $base ) ), 'upgrade' === $tab ? 'nav-tab-active' : '', esc_html__( 'Upgrade', 'premiumpress-directory' ) );
		echo '</nav>';

		if ( 'upgrade' === $tab ) {
			$this->render_upgrade();
		} else {
			$this->render_general();
		}
		echo '</div>';
	}

	private function render_general(): void {
		$this->render_site_type();

		$s = self::get();
		echo '<h2>' . esc_html__( 'Options', 'premiumpress-directory' ) . '</h2>';
		echo '<form method="post" action="options.php">';
		settings_fields( self::PAGE );
		echo '<table class="form-table" role="presentation"><tbody>';

		printf(
			'<tr><th scope="row">%1$s</th><td><label><input type="checkbox" name="%2$s[moderate]" value="1" %3$s> %4$s</label></td></tr>',
			esc_html__( 'Moderation', 'premiumpress-directory' ),
			esc_attr( self::OPTION ),
			checked( $s['moderate'], true, false ),
			esc_html__( 'Hold items submitted from the front end for approval before they go live', 'premiumpress-directory' )
		);

		printf(
			'<tr><th scope="row"><label for="ppd-duration">%1$s</label></th><td><input type="number" id="ppd-duration" name="%2$s[duration]" value="%3$d" min="0" max="3650" class="small-text"> %4$s<p class="description">%5$s</p></td></tr>',
			esc_html__( 'Listing duration', 'premiumpress-directory' ),
			esc_attr( self::OPTION ),
			(int) $s['duration'],
			esc_html__( 'days', 'premiumpress-directory' ),
			esc_html__( '0 = never expires. Owners get a reminder a week before, and can renew from their page.', 'premiumpress-directory' )
		);

		printf(
			'<tr><th scope="row">%1$s</th><td><label><input type="checkbox" name="%2$s[emails]" value="1" %3$s> %4$s</label></td></tr>',
			esc_html__( 'Email notifications', 'premiumpress-directory' ),
			esc_attr( self::OPTION ),
			checked( $s['emails'], true, false ),
			esc_html__( 'Email the admin about new submissions, and owners when theirs is approved, rejected or about to expire', 'premiumpress-directory' )
		);

		echo '<tr><th scope="row"><label for="ppd-terms">' . esc_html__( 'Terms page', 'premiumpress-directory' ) . '</label></th><td>';
		wp_dropdown_pages(
			array(
				'name'              => self::OPTION . '[terms_page]', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				'id'                => 'ppd-terms',
				'selected'          => (int) $s['terms_page'],
				'show_option_none'  => esc_html__( '— None —', 'premiumpress-directory' ),
				'option_none_value' => '0',
			)
		);
		echo '<p class="description">' . esc_html__( 'When set, people must agree to this page before submitting.', 'premiumpress-directory' ) . '</p></td></tr>';

		if ( PremiumPress_Profiles::has_section( 'location' ) ) {
			printf(
				'<tr><th scope="row">%1$s</th><td><label><input type="checkbox" name="%2$s[maps]" value="1" %3$s> %4$s</label><p class="description">%5$s</p></td></tr>',
				esc_html__( 'Maps', 'premiumpress-directory' ),
				esc_attr( self::OPTION ),
				checked( $s['maps'], true, false ),
				esc_html__( 'Show maps', 'premiumpress-directory' ),
				esc_html__( 'Map images are loaded from OpenStreetMap\'s servers, which see the visitor\'s IP address. Off by default.', 'premiumpress-directory' )
			);
			printf(
				'<tr><th scope="row">%1$s</th><td><label><input type="checkbox" name="%2$s[geocode]" value="1" %3$s> %4$s</label><p class="description">%5$s</p></td></tr>',
				esc_html__( 'Address lookup', 'premiumpress-directory' ),
				esc_attr( self::OPTION ),
				checked( $s['geocode'], true, false ),
				esc_html__( 'Find map coordinates from an address automatically', 'premiumpress-directory' ),
				esc_html__( 'Sends the address to OpenStreetMap\'s Nominatim service. Off by default; without it, enter coordinates yourself.', 'premiumpress-directory' )
			);
			printf(
				'<tr><th scope="row"><label for="ppd-units">%1$s</label></th><td><select id="ppd-units" name="%2$s[units]"><option value="mi" %3$s>%4$s</option><option value="km" %5$s>%6$s</option></select></td></tr>',
				esc_html__( 'Distances in', 'premiumpress-directory' ),
				esc_attr( self::OPTION ),
				selected( $s['units'], 'mi', false ),
				esc_html__( 'Miles', 'premiumpress-directory' ),
				selected( $s['units'], 'km', false ),
				esc_html__( 'Kilometres', 'premiumpress-directory' )
			);
		} else {
			// Keep the saved values when the fields aren't shown.
			printf( '<input type="hidden" name="%1$s[geocode]" value="%2$s"><input type="hidden" name="%1$s[maps]" value="%4$s"><input type="hidden" name="%1$s[units]" value="%3$s">', esc_attr( self::OPTION ), $s['geocode'] ? '1' : '', esc_attr( $s['units'] ), $s['maps'] ? '1' : '' );
		}

		echo '</tbody></table>';
		submit_button();
		echo '</form>';

		$this->render_pages();
		$this->render_sample();
	}

	/** Add or remove the sample items; re-run setup. */
	private function render_sample(): void {
		echo '<h2>' . esc_html__( 'Sample content', 'premiumpress-directory' ) . '</h2>';
		$has = PremiumPress_Sample::has_sample();
		echo '<p>' . ( $has ? esc_html__( 'Sample items are installed. Remove them once you have your own.', 'premiumpress-directory' ) : esc_html__( 'Add a few example items with photos, map positions and opening hours.', 'premiumpress-directory' ) ) . '</p>';
		if ( $has || PremiumPress_Sample::items() ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( self::SAMPLE_ACTION );
			echo '<input type="hidden" name="action" value="' . esc_attr( self::SAMPLE_ACTION ) . '"><input type="hidden" name="do" value="' . ( $has ? 'remove' : 'add' ) . '">';
			submit_button( $has ? __( 'Remove sample content', 'premiumpress-directory' ) : __( 'Add sample content', 'premiumpress-directory' ), $has ? 'delete' : 'secondary', 'submit', false );
			echo '</form>';
		}
		echo '<p><a href="' . esc_url( PremiumPress_Wizard::url() ) . '">' . esc_html__( 'Run the setup again', 'premiumpress-directory' ) . '</a></p>';
	}

	public function sample_action(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'premiumpress-directory' ) );
		}
		check_admin_referer( self::SAMPLE_ACTION );
		if ( isset( $_POST['do'] ) && 'remove' === $_POST['do'] ) {
			PremiumPress_Sample::remove();
		} else {
			PremiumPress_Sample::import();
		}
		wp_safe_redirect( self::base_url() );
		exit;
	}

	/** The plugin's pages, with a button to recreate any that are missing. */
	private function render_pages(): void {
		echo '<h2>' . esc_html__( 'Pages', 'premiumpress-directory' ) . '</h2><table class="widefat striped ppd-pages"><tbody>';
		$missing = false;
		foreach ( PremiumPress_Pages::defs() as $key => $def ) {
			$id = PremiumPress_Pages::id( $key );
			$missing = $missing || ! $id;
			printf(
				'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
				esc_html( $def['title'] ),
				$id ? '<a href="' . esc_url( (string) get_permalink( $id ) ) . '">' . esc_html( (string) get_permalink( $id ) ) . '</a> &middot; <a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">' . esc_html__( 'Edit', 'premiumpress-directory' ) . '</a>' : '<em>' . esc_html__( 'Missing', 'premiumpress-directory' ) . '</em>'
			);
		}
		echo '</tbody></table>';
		if ( $missing ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( self::PAGES_ACTION );
			echo '<input type="hidden" name="action" value="' . esc_attr( self::PAGES_ACTION ) . '">';
			submit_button( __( 'Create missing pages', 'premiumpress-directory' ), 'secondary' );
			echo '</form>';
		}
	}

	public function create_pages(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'premiumpress-directory' ) );
		}
		check_admin_referer( self::PAGES_ACTION );
		PremiumPress_Pages::ensure();
		wp_safe_redirect( self::base_url() );
		exit;
	}

	/** Site type: a select when several are available, otherwise a plain statement. */
	private function render_site_type(): void {
		$enabled = PremiumPress_Profiles::enabled();
		$current = PremiumPress_Profiles::current();
		$all     = PremiumPress_Profiles::all();

		echo '<h2>' . esc_html__( 'Site type', 'premiumpress-directory' ) . '</h2>';
		if ( count( $enabled ) < 2 ) {
			echo '<p><strong>' . esc_html( (string) $current['label'] ) . '</strong> &mdash; ' . esc_html( (string) $current['description'] ) . '</p>';
			return;
		}

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="ppd-site-type">';
		wp_nonce_field( self::ACTION );
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		echo '<select name="site_type" aria-label="' . esc_attr__( 'Site type', 'premiumpress-directory' ) . '">';
		if ( '' === PremiumPress_Profiles::current_key() ) {
			echo '<option value="">' . esc_html__( '— Choose —', 'premiumpress-directory' ) . '</option>';
		}
		foreach ( $enabled as $key ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $key ), selected( $key, PremiumPress_Profiles::current_key(), false ), esc_html( (string) $all[ $key ]['label'] ) );
		}
		echo '</select> ';
		submit_button( __( 'Change site type', 'premiumpress-directory' ), 'secondary', 'submit', false );
		echo '<p class="description">' . esc_html__( 'Changing the site type changes the wording and fields. Nothing is deleted: details a site type doesn\'t use are kept and come back if you switch again.', 'premiumpress-directory' ) . '</p>';
		echo '</form>';
	}

	/** First-run setup (site type, basics, sample content). */
	public function render_setup(): void {
		PremiumPress_Wizard::render();
	}

	private function render_upgrade(): void {
		$p     = PremiumPress_Profiles::current();
		$theme = (string) $p['theme_name'];
		$many  = mb_strtolower( (string) $p['plural'] );

		$rows = array(
			/* translators: %s: plural item name, e.g. Listings */
			array( sprintf( __( '%s, categories, tags and locations', 'premiumpress-directory' ), (string) $p['plural'] ), true, true ),
			array( __( 'Search by keyword, category, location and distance', 'premiumpress-directory' ), true, true ),
			array( __( 'OpenStreetMap map', 'premiumpress-directory' ), true, true ),
			array( __( 'Front-end submission with moderation', 'premiumpress-directory' ), true, true ),
			array( __( 'Reviews and favourites', 'premiumpress-directory' ), true, true ),
			array( __( 'Ready-made homepage designs', 'premiumpress-directory' ), false, true ),
			/* translators: %s: plural item name, lowercase */
			array( sprintf( __( 'Paid and featured %s, with packages', 'premiumpress-directory' ), $many ), false, true ),
			array( __( 'Payment gateways', 'premiumpress-directory' ), false, true ),
			array( __( 'Unlimited custom fields', 'premiumpress-directory' ), false, true ),
			array( __( 'Country › City › Area locations', 'premiumpress-directory' ), false, true ),
			array( __( 'Search filters, saved searches and alerts', 'premiumpress-directory' ), false, true ),
			array( __( 'Google Maps and Mapbox', 'premiumpress-directory' ), false, true ),
			array( __( 'Member messaging and dashboard', 'premiumpress-directory' ), false, true ),
			array( __( 'AI site generator', 'premiumpress-directory' ), false, true ),
		);

		$yes = '<span class="ppd-yes" aria-label="' . esc_attr__( 'Included', 'premiumpress-directory' ) . '">&#10003;</span>';
		$no  = '<span class="ppd-no" aria-label="' . esc_attr__( 'Not included', 'premiumpress-directory' ) . '">&ndash;</span>';

		echo '<div class="ppd-upgrade">';
		/* translators: %s: theme name, e.g. Directory theme */
		echo '<h2>' . esc_html( sprintf( __( 'Ready for more? Switch to the PremiumPress %s', 'premiumpress-directory' ), $theme ) ) . '</h2>';
		/* translators: %s: plural item name, lowercase */
		echo '<p class="ppd-lead">' . esc_html( sprintf( __( 'The theme uses the same %s, reviews and favourites as this plugin. Activate it and everything is already there, with nothing to import.', 'premiumpress-directory' ), $many ) ) . '</p>';

		echo '<table class="widefat striped ppd-compare"><thead><tr><th>' . esc_html__( 'Feature', 'premiumpress-directory' ) . '</th><th>' . esc_html__( 'This plugin', 'premiumpress-directory' ) . '</th><th>' . esc_html( $theme ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			printf( '<tr><td>%1$s</td><td>%2$s</td><td>%3$s</td></tr>', esc_html( $row[0] ), $row[1] ? $yes : $no, $row[2] ? $yes : $no ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup built above.
		}
		echo '</tbody></table>';

		echo '<h3>' . esc_html__( 'How switching works', 'premiumpress-directory' ) . '</h3><ol class="ppd-steps">';
		/* translators: %s: theme name */
		echo '<li>' . esc_html( sprintf( __( 'Buy and install the %s.', 'premiumpress-directory' ), $theme ) ) . '</li>';
		/* translators: %s: plural item name, lowercase */
		echo '<li>' . esc_html( sprintf( __( 'Activate it. Your %s, categories, locations, reviews and favourites appear straight away.', 'premiumpress-directory' ), $many ) ) . '</li>';
		echo '<li>' . esc_html__( 'Deactivate this plugin; the theme now runs your site.', 'premiumpress-directory' ) . '</li>';
		echo '</ol>';

		printf(
			'<p><a class="button button-primary button-hero" href="%1$s" target="_blank" rel="noopener">%2$s</a> <a class="button button-hero" href="%3$s" target="_blank" rel="noopener">%4$s</a></p>',
			esc_url( PremiumPress_Profiles::theme_url() ),
			/* translators: %s: theme name */
			esc_html( sprintf( __( 'See the %s', 'premiumpress-directory' ), $theme ) ),
			esc_url( PremiumPress_Profiles::theme_url( 'demos' ) ),
			esc_html__( 'Browse the demos', 'premiumpress-directory' )
		);
		echo '</div>';
	}
}
