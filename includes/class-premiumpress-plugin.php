<?php
/**
 * Bootstrap. Decides once the theme has loaded whether to run or stand aside.
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PremiumPress_Plugin {

	/** Bump to force a one-time rewrite flush after the rules change. */
	const FLUSH_VERSION = '1';
	const FLUSH_OPT     = 'premiumpress_rewrite_version';

	/** @var PremiumPress_Plugin|null */
	private static $instance = null;

	public static function instance(): PremiumPress_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'after_setup_theme', array( $this, 'boot' ), 1 );
	}

	public function boot(): void {
		if ( PremiumPress_Compat::theme_active() ) {
			PremiumPress_Compat::register_paused_notice();
			// The theme now runs the site: give it this site's custom field list, once.
			add_action( 'admin_init', array( 'PremiumPress_Fields', 'hand_to_theme' ) );
			return;
		}

		( new PremiumPress_Post_Types() )->register();
		( new PremiumPress_Meta() )->register();
		( new PremiumPress_Settings() )->register();
		if ( is_admin() ) {
			( new PremiumPress_Admin_UI() )->register();
			( new PremiumPress_Admin_Listings() )->register();
			( new PremiumPress_Fields() )->register();
			( new PremiumPress_Admin_Editor() )->register();
			( new PremiumPress_Admin_Reviews() )->register();
		}
		( new PremiumPress_Frontend() )->register();
		( new PremiumPress_Design() )->register();
		( new PremiumPress_Listings_Grid() )->register();
		( new PremiumPress_Geo() )->register();
		( new PremiumPress_Map() )->register();
		( new PremiumPress_Search() )->register();
		( new PremiumPress_Emails() )->register();
		( new PremiumPress_Lifecycle() )->register();
		( new PremiumPress_Submit() )->register();
		( new PremiumPress_Engage() )->register();
		( new PremiumPress_Wizard() )->register();
		( new PremiumPress_Porting() )->register();
		( new PremiumPress_Switch() )->register();

		add_action( 'init', array( $this, 'maybe_flush' ), 999 );
		// Sites that had the plugin before profiles existed record theirs too.
		add_action( 'admin_init', array( 'PremiumPress_Profiles', 'remember_single' ) );
		// Coming back from a PremiumPress theme: our rules need rebuilding.
		add_action( 'after_switch_theme', array( __CLASS__, 'request_flush' ) );
	}

	public function maybe_flush(): void {
		if ( get_option( self::FLUSH_OPT ) === self::FLUSH_VERSION ) {
			return;
		}
		flush_rewrite_rules( false );
		update_option( self::FLUSH_OPT, self::FLUSH_VERSION );
	}

	public static function request_flush(): void {
		delete_option( self::FLUSH_OPT );
	}

	public static function activate(): void {
		self::request_flush();
		// Only when this plugin is in charge (no PremiumPress theme active).
		if ( ! PremiumPress_Compat::theme_active() ) {
			PremiumPress_Profiles::remember_single();
			PremiumPress_Pages::ensure();
			PremiumPress_Lifecycle::schedule();
			set_transient( PremiumPress_Settings::REDIRECT_T, 1, MINUTE_IN_SECONDS );
		}
	}

	public static function deactivate(): void {
		// Listings stay in the database (a PremiumPress theme can use them); only our
		// URLs go, so drop the rules that pointed at them.
		delete_option( self::FLUSH_OPT );
		flush_rewrite_rules( false );
		PremiumPress_Lifecycle::unschedule();
	}
}
