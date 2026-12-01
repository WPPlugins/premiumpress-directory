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
		add_action( 'admin_init', array( $this, 'old_pages_link' ) );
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
		// Hidden from the menu only after WordPress has checked access (admin_head).
		add_action(
			'admin_head',
			static function () use ( $parent ) {
				remove_submenu_page( $parent, self::SETUP );
			}
		);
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
		wp_safe_redirect( add_query_arg( 'updated', $ok ? 'site-type' : 'error', self::section_url( 'listings' ) ) );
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

	/**
	 * The settings groups, theme style: group => rows; each row opens its own panel.
	 *
	 * @return array<string, array{title:string, desc:string, icon:string, group:string, find:array<int, string>}>
	 */
	public static function sections(): array {
		$out = array(
			'listings' => array(
				'title' => __( 'Listings & moderation', 'premiumpress-directory' ),
				'desc'  => __( 'Approval before going live, how long items stay up, and the terms people agree to', 'premiumpress-directory' ),
				'icon'  => 'shield',
				'group' => 'general',
				'find'  => array( __( 'Moderation', 'premiumpress-directory' ), __( 'Listing duration', 'premiumpress-directory' ), __( 'Terms page', 'premiumpress-directory' ), __( 'Site type', 'premiumpress-directory' ) ),
			),
			'email'    => array(
				'title' => __( 'Email notifications', 'premiumpress-directory' ),
				'desc'  => __( 'Emails to you about new submissions, and to owners when theirs is approved, rejected or about to expire', 'premiumpress-directory' ),
				'icon'  => 'mail',
				'group' => 'general',
				'find'  => array( __( 'Emails', 'premiumpress-directory' ) ),
			),
			'maps'     => array(
				'title' => __( 'Maps & location', 'premiumpress-directory' ),
				'desc'  => __( 'OpenStreetMap maps, looking up map positions from an address, and miles or kilometres', 'premiumpress-directory' ),
				'icon'  => 'map',
				'group' => 'maps',
				'find'  => array( __( 'Maps', 'premiumpress-directory' ), __( 'Address lookup', 'premiumpress-directory' ), __( 'Distances in', 'premiumpress-directory' ) ),
			),
			'pages'    => array(
				'title' => __( 'Pages & sample content', 'premiumpress-directory' ),
				'desc'  => __( 'The pages the plugin made for you, and the example items from setup', 'premiumpress-directory' ),
				'icon'  => 'file',
				'group' => 'content',
				'find'  => array( __( 'Pages', 'premiumpress-directory' ), __( 'Sample content', 'premiumpress-directory' ), __( 'Create missing pages', 'premiumpress-directory' ) ),
			),
			'updates'  => array(
				'title' => __( 'Plugin & updates', 'premiumpress-directory' ),
				'desc'  => __( 'Check for updates, see the version you have, and turn on automatic updates', 'premiumpress-directory' ),
				'icon'  => 'box',
				'group' => 'plugin',
				'find'  => array( __( 'Check for updates', 'premiumpress-directory' ), __( 'Automatic updates', 'premiumpress-directory' ), __( 'Version', 'premiumpress-directory' ) ),
			),
		);
		if ( ! PremiumPress_Profiles::has_section( 'location' ) ) {
			unset( $out['maps'] );
		}
		return $out;
	}

	public static function section_url( string $section ): string {
		if ( 'pages' === $section ) {
			return PremiumPress_Design::url( array( 'view' => 'pages' ) ); // Lives under Design.
		}
		return add_query_arg( 'section', $section, self::base_url() );
	}

	/** Old Settings links to the pages screen go to its home under Design. */
	public function old_pages_link(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a redirect only.
		if ( isset( $_GET['page'], $_GET['section'] ) && self::PAGE === $_GET['page'] && 'pages' === $_GET['section'] ) {
			wp_safe_redirect( self::section_url( 'pages' ) );
			exit;
		}
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// Read-only screen switches; nothing is saved from the query string.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$tab     = isset( $_GET['tab'] ) && 'upgrade' === $_GET['tab'] ? 'upgrade' : 'general';
		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
		$saved   = isset( $_GET['settings-updated'] ) && 'true' === $_GET['settings-updated'];
		$typed   = isset( $_GET['updated'] ) && 'site-type' === $_GET['updated'];
		// phpcs:enable

		if ( 'upgrade' === $tab ) {
			$p = PremiumPress_Profiles::current();
			/* translators: %s: theme name, e.g. Directory theme */
			PremiumPress_Admin_UI::open( 'upgrade', __( 'Upgrade', 'premiumpress-directory' ), sprintf( __( 'Add more features with the PremiumPress %s.', 'premiumpress-directory' ), (string) $p['theme_name'] ) );
			$this->render_upgrade();
			PremiumPress_Admin_UI::close();
			return;
		}

		$sections = self::sections();
		if ( isset( $sections[ $section ] ) ) {
			// The theme's settings page: "All settings / Maps", the topic on the left, its rows on the right.
			PremiumPress_Admin_UI::open( 'settings', __( 'Settings', 'premiumpress-directory' ), __( 'Configure how your directory behaves.', 'premiumpress-directory' ) );
			echo '<nav class="ppd-a-crumbs"><a href="' . esc_url( self::base_url() ) . '">';
			PremiumPress_Admin_UI::e_icon( 'back', 16 );
			echo esc_html__( 'All settings', 'premiumpress-directory' ) . '</a><span>/</span><strong>' . esc_html( $sections[ $section ]['title'] ) . '</strong></nav>';
			if ( $saved || $typed ) {
				echo '<div class="ppd-a-note ppd-a-note--ok">' . esc_html( $typed ? __( 'Site type saved.', 'premiumpress-directory' ) : __( 'Settings saved.', 'premiumpress-directory' ) ) . '</div>';
			}
			$this->render_section( $section, $sections[ $section ] );
			PremiumPress_Admin_UI::close();
			return;
		}

		PremiumPress_Admin_UI::open( 'settings', __( 'Settings', 'premiumpress-directory' ), __( 'Configure how your directory behaves.', 'premiumpress-directory' ) );
		if ( $saved ) {
			echo '<div class="ppd-a-note ppd-a-note--ok">' . esc_html__( 'Settings saved.', 'premiumpress-directory' ) . '</div>';
		}
		$groups = array(
			'general' => array( __( 'General', 'premiumpress-directory' ), __( 'Core settings that control how listings are added and kept.', 'premiumpress-directory' ) ),
			'maps'    => array( __( 'Maps', 'premiumpress-directory' ), __( 'Where things are, and how far away.', 'premiumpress-directory' ) ),
			'content' => array( __( 'Pages & content', 'premiumpress-directory' ), __( 'The pages visitors use and the sample items.', 'premiumpress-directory' ) ),
			'plugin'  => array( __( 'Plugin & updates', 'premiumpress-directory' ), __( 'The version you have and its updates.', 'premiumpress-directory' ) ),
		);
		foreach ( $groups as $gkey => $g ) {
			$rows = array_filter(
				$sections,
				static function ( $s ) use ( $gkey ) {
					return $s['group'] === $gkey && 'content' !== $s['group']; // Directory pages are under Design.
				}
			);
			if ( ! $rows ) {
				continue;
			}
			echo '<section class="ppd-a-group"><div class="ppd-a-group-copy"><h2>' . esc_html( $g[0] ) . '</h2><p>' . esc_html( $g[1] ) . '</p></div><div class="ppd-a-card ppd-a-rowlist">';
			foreach ( $rows as $key => $row ) {
				echo '<a class="ppd-a-setrow" href="' . esc_url( self::section_url( $key ) ) . '"><span class="ppd-a-setrow-ic">';
				PremiumPress_Admin_UI::e_icon( $row['icon'] );
				echo '</span><span class="ppd-a-setrow-copy"><strong>' . esc_html( $row['title'] ) . '</strong><span>' . esc_html( $row['desc'] ) . '</span></span>';
				PremiumPress_Admin_UI::e_icon( 'chev', 18 );
				echo '</a>';
			}
			echo '</div></section>';
		}
		PremiumPress_Admin_UI::close();
	}

	/**
	 * Hidden copies of every setting this panel does not show, so saving one panel
	 * never switches off a setting that lives on another.
	 *
	 * @param array<int, string> $shown
	 */
	private static function hidden_rest( array $shown ): void {
		foreach ( self::get() as $key => $value ) {
			if ( in_array( $key, $shown, true ) ) {
				continue;
			}
			if ( is_bool( $value ) ) {
				$value = $value ? '1' : '';
			}
			printf( '<input type="hidden" name="%1$s[%2$s]" value="%3$s">', esc_attr( self::OPTION ), esc_attr( $key ), esc_attr( (string) $value ) );
		}
	}

	/** A setting row with a switch on the right (the theme's settings rows). */
	private static function switch_row( string $key, string $label, bool $on, string $text, string $help = '' ): void {
		printf(
			'<div class="ppd-a-srow"><div class="ppd-a-srow-copy"><strong>%1$s</strong><span>%5$s</span>%6$s</div><label class="ppd-a-switch ppd-a-switch--only"><input type="checkbox" name="%2$s[%3$s]" value="1" %4$s><span class="ppd-a-switch-ui" aria-hidden="true"></span><span class="screen-reader-text">%1$s</span></label></div>',
			esc_html( $label ),
			esc_attr( self::OPTION ),
			esc_attr( $key ),
			checked( $on, true, false ),
			esc_html( $text ),
			'' !== $help ? '<span class="ppd-a-srow-help">' . esc_html( $help ) . '</span>' : ''
		);
	}

	/** Start a stacked row (title and help above its control). */
	private static function stack_row( string $label, string $help = '', string $for = '' ): void {
		echo '<div class="ppd-a-srow ppd-a-srow--stack"><div class="ppd-a-srow-copy"><strong>' . ( '' !== $for ? '<label for="' . esc_attr( $for ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</strong>' . ( '' !== $help ? '<span>' . esc_html( $help ) . '</span>' : '' ) . '</div><div class="ppd-a-srow-ctl">';
	}

	/**
	 * Plugin & updates. Updates come from WordPress.org through WordPress's own
	 * updater; nothing here downloads code itself (wordpress.org guideline 8).
	 */
	private function render_updates(): void {
		$file    = plugin_basename( PREMIUMPRESS_FILE );
		$t       = get_site_transient( 'update_plugins' );
		$new     = ( is_object( $t ) && isset( $t->response[ $file ]->new_version ) ) ? (string) $t->response[ $file ]->new_version : '';
		$checked = is_object( $t ) && ! empty( $t->last_checked ) ? (int) $t->last_checked : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$just = isset( $_GET['checked'] );

		echo '<div class="ppd-a-upd"><div class="ppd-a-upd-row"><span class="ppd-a-setrow-ic">';
		PremiumPress_Admin_UI::e_icon( 'box' );
		/* translators: %s: version number */
		echo '</span><span class="ppd-a-setrow-copy"><strong>' . esc_html( sprintf( __( 'Version %s', 'premiumpress-directory' ), PREMIUMPRESS_VERSION ) ) . '</strong><span>';
		if ( '' !== $new ) {
			/* translators: %s: version number */
			echo esc_html( sprintf( __( 'Version %s is available.', 'premiumpress-directory' ), $new ) );
		} else {
			echo esc_html__( 'You have the latest version.', 'premiumpress-directory' );
		}
		if ( $checked ) {
			/* translators: %s: time span, e.g. 5 minutes */
			echo ' ' . esc_html( $just ? __( 'Checked just now.', 'premiumpress-directory' ) : sprintf( __( 'Last checked %s ago.', 'premiumpress-directory' ), human_time_diff( $checked ) ) );
		}
		echo '</span></span>';
		echo wp_kses_post( PremiumPress_Admin_UI::pill( '' !== $new ? __( 'Update available', 'premiumpress-directory' ) : __( 'Up to date', 'premiumpress-directory' ), '' !== $new ? 'orange' : 'green' ) );
		echo '</div><div class="ppd-a-upd-actions">';
		if ( '' !== $new && current_user_can( 'update_plugins' ) ) {
			echo '<a class="ppd-a-btn ppd-a-btn--primary" href="' . esc_url( wp_nonce_url( self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( $file ) ), 'upgrade-plugin_' . $file ) ) . '">';
			PremiumPress_Admin_UI::e_icon( 'download', 16 );
			echo ' ' . esc_html__( 'Update now', 'premiumpress-directory' ) . '</a>';
		}
		if ( current_user_can( 'update_plugins' ) ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( PremiumPress_Admin_UI::A_CHECK ) . '">';
			wp_nonce_field( PremiumPress_Admin_UI::A_CHECK );
			echo '<button type="submit" class="ppd-a-btn">';
			PremiumPress_Admin_UI::e_icon( 'refresh', 16 );
			echo ' ' . esc_html__( 'Check for updates', 'premiumpress-directory' ) . '</button></form>';
		}
		echo '<a class="ppd-a-btn" href="https://wordpress.org/plugins/premiumpress-directory/#developers" target="_blank" rel="noopener">' . esc_html__( 'What\'s new', 'premiumpress-directory' ) . '</a>';
		echo '</div>';

		// Automatic updates are WordPress's own switch, on the Plugins screen.
		if ( current_user_can( 'update_plugins' ) ) {
			echo '<div class="ppd-a-upd-row ppd-a-upd-auto"><span class="ppd-a-setrow-ic">';
			PremiumPress_Admin_UI::e_icon( 'refresh' );
			echo '</span><span class="ppd-a-setrow-copy"><strong>' . esc_html__( 'Automatic updates', 'premiumpress-directory' ) . '</strong><span>' . esc_html__( 'WordPress can install new versions of this plugin for you. Turn it on or off next to the plugin on the Plugins screen.', 'premiumpress-directory' ) . '</span></span>';
			echo '<a class="ppd-a-btn" href="' . esc_url( self_admin_url( 'plugins.php?plugin_status=all#' . sanitize_title( 'premiumpress-directory' ) ) ) . '">' . esc_html__( 'Open Plugins', 'premiumpress-directory' ) . '</a></div>';
		}
		echo '</div>';
	}

	/**
	 * One settings page: the topic on the left, its rows in a card on the right,
	 * and the Cancel / Save bar along the bottom.
	 *
	 * @param array<string, mixed> $meta
	 */
	private function render_section( string $section, array $meta ): void {
		$copy = '<div class="ppd-a-sect-copy"><h2>' . esc_html( (string) $meta['title'] ) . '</h2><p>' . esc_html( (string) $meta['desc'] ) . '</p></div>';
		if ( 'updates' === $section ) {
			echo '<div class="ppd-a-sect">' . wp_kses_post( $copy ) . '<div class="ppd-a-card ppd-a-sect-card ppd-a-pad">';
			$this->render_updates();
			echo '</div></div>';
			return;
		}
		$s = self::get();
		if ( 'listings' === $section && count( PremiumPress_Profiles::enabled() ) > 1 ) {
			// Its own form (it posts elsewhere), above the settings form.
			echo '<div class="ppd-a-sect"><div class="ppd-a-sect-copy"></div><div class="ppd-a-card ppd-a-sect-card ppd-a-pad">';
			$this->render_site_type();
			echo '</div></div>';
		}
		echo '<form method="post" action="options.php" class="ppd-a-sect">';
		settings_fields( self::PAGE ); // Its referer field brings the save back to this page.
		echo wp_kses_post( $copy ) . '<div class="ppd-a-card ppd-a-sect-card">';

		if ( 'listings' === $section ) {
			self::hidden_rest( array( 'moderate', 'duration', 'terms_page' ) );
			if ( count( PremiumPress_Profiles::enabled() ) < 2 ) {
				$p = PremiumPress_Profiles::current();
				self::stack_row( __( 'Site type', 'premiumpress-directory' ), (string) $p['description'] );
				echo '<span class="ppd-a-pill ppd-a-pill--blue">' . esc_html( (string) $p['label'] ) . '</span></div></div>';
			}
			self::switch_row( 'moderate', __( 'Approve new listings', 'premiumpress-directory' ), $s['moderate'], __( 'Hold items submitted from the front end for approval before they go live.', 'premiumpress-directory' ) );
			self::stack_row( __( 'Listing duration', 'premiumpress-directory' ), __( '0 = never expires. Owners get a reminder a week before, and can renew from their page.', 'premiumpress-directory' ), 'ppd-duration' );
			printf( '<span class="ppd-a-inline"><input type="number" id="ppd-duration" class="ppd-a-input ppd-a-input--num" name="%1$s[duration]" value="%2$d" min="0" max="3650"> %3$s</span></div></div>', esc_attr( self::OPTION ), (int) $s['duration'], esc_html__( 'days', 'premiumpress-directory' ) );
			self::stack_row( __( 'Terms page', 'premiumpress-directory' ), __( 'When set, people must agree to this page before submitting.', 'premiumpress-directory' ), 'ppd-terms' );
			wp_dropdown_pages(
				array(
					'name'              => self::OPTION . '[terms_page]', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					'id'                => 'ppd-terms',
					'class'             => 'ppd-a-input ppd-a-input--wide', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					'selected'          => (int) $s['terms_page'],
					'show_option_none'  => esc_html__( '— None —', 'premiumpress-directory' ),
					'option_none_value' => '0',
				)
			);
			echo '</div></div>';
		} elseif ( 'email' === $section ) {
			self::hidden_rest( array( 'emails' ) );
			self::switch_row( 'emails', __( 'Email notifications', 'premiumpress-directory' ), $s['emails'], __( 'Email the admin about new submissions, and owners when theirs is approved, rejected or about to expire.', 'premiumpress-directory' ) );
		} elseif ( 'maps' === $section ) {
			self::hidden_rest( array( 'maps', 'geocode', 'units' ) );
			self::switch_row( 'maps', __( 'Maps', 'premiumpress-directory' ), $s['maps'], __( 'Show OpenStreetMap maps on listing and search pages.', 'premiumpress-directory' ), __( 'Map images are loaded from OpenStreetMap\'s servers, which see the visitor\'s IP address. Off by default.', 'premiumpress-directory' ) );
			self::switch_row( 'geocode', __( 'Address lookup', 'premiumpress-directory' ), $s['geocode'], __( 'Find map positions from an address automatically.', 'premiumpress-directory' ), __( 'Sends the address to OpenStreetMap\'s Nominatim service. Off by default; without it, enter the position yourself.', 'premiumpress-directory' ) );
			self::stack_row( __( 'Distances in', 'premiumpress-directory' ), __( 'Used for "near me" searches and the distance on each result.', 'premiumpress-directory' ), 'ppd-units' );
			printf(
				'<select id="ppd-units" class="ppd-a-input ppd-a-input--wide" name="%1$s[units]"><option value="mi" %2$s>%3$s</option><option value="km" %4$s>%5$s</option></select></div></div>',
				esc_attr( self::OPTION ),
				selected( $s['units'], 'mi', false ),
				esc_html__( 'Miles', 'premiumpress-directory' ),
				selected( $s['units'], 'km', false ),
				esc_html__( 'Kilometres', 'premiumpress-directory' )
			);
		}

		echo '</div><div class="ppd-a-savebar"><a class="ppd-a-btn" href="' . esc_url( self::base_url() ) . '">' . esc_html__( 'Cancel', 'premiumpress-directory' ) . '</a><button type="submit" class="ppd-a-btn ppd-a-btn--primary">' . esc_html__( 'Save changes', 'premiumpress-directory' ) . '</button></div></form>';
	}

	/** Add or remove the sample items; re-run setup. */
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
		wp_safe_redirect( self::section_url( 'pages' ) );
		exit;
	}

	/**
	 * The Directory pages screen (shown under Design): each page the plugin made,
	 * what visitors do there, whether it is live, and the sample listings.
	 */
	public static function render_pages_screen(): void {
		$p     = PremiumPress_Profiles::current();
		$many  = mb_strtolower( (string) $p['plural'] );
		$one   = mb_strtolower( (string) $p['singular'] );
		$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		$what  = array(
			/* translators: %s: plural item name, lowercase */
			'directory' => array( 'search', sprintf( __( 'Visitors search and browse all your %s here.', 'premiumpress-directory' ), $many ) ),
			/* translators: %s: singular item name, lowercase */
			'submit'    => array( 'plus', sprintf( __( 'People fill in a short form here to add their own %s.', 'premiumpress-directory' ), $one ) ),
			/* translators: %s: plural item name, lowercase */
			'account'   => array( 'person', sprintf( __( 'Members see, change and renew their own %s here.', 'premiumpress-directory' ), $many ) ),
		);

		// Pages.
		echo '<section class="ppd-a-sect"><div class="ppd-a-sect-copy"><h2>' . esc_html__( 'Your directory pages', 'premiumpress-directory' ) . '</h2>';
		echo '<p>' . esc_html__( 'When you installed the plugin it made these three pages and added them to your site menu. Each one shows part of your directory.', 'premiumpress-directory' ) . '</p>';
		echo '<p>' . esc_html__( 'You can rename them or add your own text, like any page. Just keep the directory box that is on each one.', 'premiumpress-directory' ) . '</p></div>';
		echo '<div class="ppd-a-card ppd-pg-list">';
		$missing = false;
		foreach ( PremiumPress_Pages::defs() as $key => $def ) {
			$id      = PremiumPress_Pages::id( $key );
			$missing = $missing || ! $id;
			echo '<div class="ppd-pg"><span class="ppd-pg-ic">';
			PremiumPress_Admin_UI::e_icon( $what[ $key ][0] ?? 'file', 20 );
			echo '</span><span class="ppd-pg-copy"><strong>' . esc_html( $id ? get_the_title( $id ) : $def['title'] );
			if ( $id ) {
				echo ' ' . PremiumPress_Admin_UI::pill( __( 'Live', 'premiumpress-directory' ), 'green' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pill().
				if ( $id === $front ) {
					echo ' ' . PremiumPress_Admin_UI::pill( __( 'Your homepage', 'premiumpress-directory' ), 'blue' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pill().
				}
			} else {
				echo ' ' . PremiumPress_Admin_UI::pill( __( 'Missing', 'premiumpress-directory' ), 'orange' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pill().
			}
			echo '</strong><span>' . esc_html( $what[ $key ][1] ?? '' ) . '</span>';
			if ( $id ) {
				echo '<small>' . esc_html( (string) preg_replace( '#^https?://#', '', (string) get_permalink( $id ) ) ) . '</small>';
			} else {
				echo '<small>' . esc_html__( 'This page was deleted or unpublished, so visitors can\'t reach it.', 'premiumpress-directory' ) . '</small>';
			}
			echo '</span><span class="ppd-pg-actions">';
			if ( $id ) {
				echo '<a class="ppd-a-btn" href="' . esc_url( (string) get_permalink( $id ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View', 'premiumpress-directory' ) . '</a>';
				echo '<a class="ppd-a-btn" href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">' . esc_html__( 'Edit', 'premiumpress-directory' ) . '</a>';
			} else {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( self::PAGES_ACTION ) . '">';
				wp_nonce_field( self::PAGES_ACTION );
				echo '<button type="submit" class="ppd-a-btn ppd-a-btn--primary">' . esc_html__( 'Create it again', 'premiumpress-directory' ) . '</button></form>';
			}
			echo '</span></div>';
		}
		echo '</div></section>';

		// Sample listings.
		$samples = get_posts(
			array(
				'post_type'      => PremiumPress_Post_Types::TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 50,
				'meta_key'       => PremiumPress_Sample::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin only, small.
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		$n = count( $samples );
		echo '<section class="ppd-a-sect ppd-pg-gap"><div class="ppd-a-sect-copy"><h2>' . esc_html__( 'Sample listings', 'premiumpress-directory' ) . '</h2>';
		echo '<p>' . esc_html__( 'Examples with photos, opening hours and map positions, so you can see how your directory looks before you have real listings.', 'premiumpress-directory' ) . '</p></div>';
		echo '<div class="ppd-a-card ppd-a-pad ppd-pg-sample">';
		if ( $n ) {
			/* translators: %d: number of sample listings */
			echo '<strong class="ppd-pg-count">' . esc_html( sprintf( _n( '%d sample listing is on your site', '%d sample listings are on your site', $n, 'premiumpress-directory' ), $n ) ) . '</strong>';
			echo '<ul class="ppd-pg-names">';
			foreach ( $samples as $sp ) {
				echo '<li>' . esc_html( get_the_title( $sp ) ) . '</li>';
			}
			echo '</ul><p class="ppd-a-muted">' . esc_html__( 'Remove them once your own listings are in. Only the samples are removed: your own listings, categories and pages are never touched.', 'premiumpress-directory' ) . '</p>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( self::SAMPLE_ACTION ) . '"><input type="hidden" name="do" value="remove">';
			wp_nonce_field( self::SAMPLE_ACTION );
			/* translators: %d: number of sample listings */
			echo '<button type="submit" class="ppd-a-btn ppd-a-btn--danger" data-ppd-confirm-submit="' . esc_attr( sprintf( _n( 'Remove %d sample listing? Your own listings are not affected.', 'Remove all %d sample listings? Your own listings are not affected.', $n, 'premiumpress-directory' ), $n ) ) . '">' . esc_html( sprintf( _n( 'Remove the %d sample listing', 'Remove the %d sample listings', $n, 'premiumpress-directory' ), $n ) ) . '</button></form>';
		} else {
			echo '<strong class="ppd-pg-count">' . esc_html__( 'No sample listings are on your site', 'premiumpress-directory' ) . '</strong>';
			$items = count( PremiumPress_Sample::items() );
			if ( $items ) {
				/* translators: %d: number of sample listings */
				echo '<p class="ppd-a-muted">' . esc_html( sprintf( __( 'Want to see how it looks? Add %d examples. They are marked as samples, so you can remove them in one go later.', 'premiumpress-directory' ), $items ) ) . '</p>';
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( self::SAMPLE_ACTION ) . '"><input type="hidden" name="do" value="add">';
				wp_nonce_field( self::SAMPLE_ACTION );
				/* translators: %d: number of sample listings */
				echo '<button type="submit" class="ppd-a-btn ppd-a-btn--primary">' . esc_html( sprintf( __( 'Add %d sample listings', 'premiumpress-directory' ), $items ) ) . '</button></form>';
			}
		}
		echo '</div></section>';

		// Start again.
		echo '<section class="ppd-a-sect ppd-pg-gap"><div class="ppd-a-sect-copy"><h2>' . esc_html__( 'Start again', 'premiumpress-directory' ) . '</h2></div>';
		echo '<div class="ppd-a-card ppd-a-pad ppd-pg-again"><span><strong>' . esc_html__( 'Run the setup wizard again', 'premiumpress-directory' ) . '</strong><span class="ppd-a-muted">' . esc_html__( 'Change what your directory is about, the town, the homepage or the design. Your listings stay as they are.', 'premiumpress-directory' ) . '</span></span>';
		echo '<a class="ppd-a-btn" href="' . esc_url( PremiumPress_Wizard::url() ) . '">' . esc_html__( 'Open the setup wizard', 'premiumpress-directory' ) . '</a></div></section>';
	}

	public function create_pages(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'premiumpress-directory' ) );
		}
		check_admin_referer( self::PAGES_ACTION );
		PremiumPress_Pages::ensure();
		wp_safe_redirect( self::section_url( 'pages' ) );
		exit;
	}

	/** Site type: a select when several are available, otherwise a plain statement. */
	private function render_site_type(): void {
		$enabled = PremiumPress_Profiles::enabled();
		$current = PremiumPress_Profiles::current();
		$all     = PremiumPress_Profiles::all();

		echo '<h2 class="ppd-a-h2">' . esc_html__( 'Site type', 'premiumpress-directory' ) . '</h2>';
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
		$url   = PremiumPress_Profiles::theme_url();
		$yes   = '<span class="ppd-up-yes" role="img" aria-label="' . esc_attr__( 'Included', 'premiumpress-directory' ) . '">&#10003;</span>';
		$no    = '<span class="ppd-up-no" role="img" aria-label="' . esc_attr__( 'Not included', 'premiumpress-directory' ) . '">&ndash;</span>';

		// icon, title, description, in this plugin.
		$rows = array(
			array( 'list', __( 'Listings & reviews', 'premiumpress-directory' ), __( 'Create listings, collect reviews and let users favourite listings.', 'premiumpress-directory' ), true ),
			array( 'map', __( 'Search & maps', 'premiumpress-directory' ), __( 'Search by keyword, category, location and distance with maps.', 'premiumpress-directory' ), true ),
			array( 'monitor', __( 'Ready-made designs', 'premiumpress-directory' ), __( 'Launch faster with professional directory homepage designs.', 'premiumpress-directory' ), false ),
			array( 'layers', __( 'Paid listing packages', 'premiumpress-directory' ), __( 'Create listing packages and accept paid submissions.', 'premiumpress-directory' ), false ),
			array( 'card', __( 'Payment gateways', 'premiumpress-directory' ), __( 'Accept payments for listings and upgrades.', 'premiumpress-directory' ), false ),
			array( 'search', __( 'Advanced search & alerts', 'premiumpress-directory' ), __( 'Add advanced filters, saved searches and email alerts.', 'premiumpress-directory' ), false ),
			array( 'chat', __( 'Member messaging', 'premiumpress-directory' ), __( 'Let members message each other from their account dashboard.', 'premiumpress-directory' ), false ),
			array( 'sparkle', __( 'AI site generator', 'premiumpress-directory' ), __( 'Get a head start with an AI-powered site setup for your directory.', 'premiumpress-directory' ), false ),
		);

		echo '<div class="ppd-up">';
		echo '<header class="ppd-up-hero">';
		/* translators: %s: theme name, e.g. Directory theme (shown highlighted) */
		$title = sprintf( esc_html__( 'See what the %s adds', 'premiumpress-directory' ), '<span>' . esc_html( $theme ) . '</span>' );
		echo '<h2>' . wp_kses( $title, array( 'span' => array() ) ) . '</h2>';
		echo '<p>' . esc_html__( 'A more powerful, business-ready version of your directory with modern designs, paid listings and advanced member tools.', 'premiumpress-directory' ) . '</p>';
		/* translators: %s: theme name, e.g. Directory theme */
		echo '<a class="ppd-a-btn ppd-a-btn--primary ppd-up-btn" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( sprintf( __( 'Upgrade to the %s', 'premiumpress-directory' ), $theme ) ) . ' ';
		PremiumPress_Admin_UI::e_icon( 'arrow', 16 );
		echo '</a></header>';

		echo '<div class="ppd-a-card ppd-up-table"><table><thead><tr><th scope="col">' . esc_html__( 'Feature', 'premiumpress-directory' ) . '</th><th scope="col">' . esc_html__( 'This plugin', 'premiumpress-directory' ) . '</th><th scope="col" class="ppd-up-pro">' . esc_html( $theme ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			echo '<tr><th scope="row"><span class="ppd-up-feat"><span class="ppd-up-ic">';
			PremiumPress_Admin_UI::e_icon( $r[0], 20 );
			echo '</span><span><strong>' . esc_html( $r[1] ) . '</strong><small>' . esc_html( $r[2] ) . '</small></span></span></th>';
			echo '<td>' . ( $r[3] ? $yes : $no ) . '</td><td class="ppd-up-pro">' . $yes . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup built above.
		}
		echo '</tbody></table></div>';

		echo '<div class="ppd-up-cta"><span class="ppd-up-ic ppd-up-ic--lg">';
		PremiumPress_Admin_UI::e_icon( 'layers', 22 );
		/* translators: %s: theme name, e.g. Directory theme */
		echo '</span><span class="ppd-up-cta-copy"><strong>' . esc_html__( 'Ready to unlock more features?', 'premiumpress-directory' ) . '</strong><span>' . esc_html( sprintf( __( 'Upgrade to the %s and start building a more powerful directory site today.', 'premiumpress-directory' ), $theme ) ) . '</span></span>';
		/* translators: %s: theme name, e.g. Directory theme */
		echo '<a class="ppd-a-btn ppd-a-btn--primary" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( sprintf( __( 'Upgrade to %s', 'premiumpress-directory' ), $theme ) ) . ' ';
		PremiumPress_Admin_UI::e_icon( 'arrow', 16 );
		echo '</a></div>';
		echo '</div>';
	}
}
