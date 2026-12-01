<?php
/**
 * Detects a PremiumPress theme. The plugin stores listings exactly the way the
 * theme does (same post type, taxonomies and meta keys), so when a PremiumPress
 * theme is active it already owns all of that data and the plugin stands aside.
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PremiumPress_Compat {

	/**
	 * Is a PremiumPress theme running? Only reliable from `after_setup_theme`
	 * onwards, because plugins load before the theme's functions.php.
	 */
	public static function theme_active(): bool {
		return defined( 'PPT_DIR' ) || class_exists( '\\Ppt\\Theme' );
	}

	/** Explain on the Plugins screen why nothing is happening. */
	public static function register_paused_notice(): void {
		add_action( 'admin_notices', array( __CLASS__, 'paused_notice' ) );
	}

	public static function paused_notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-info is-dismissible"><p>';
		echo esc_html__( 'PremiumPress Directory is paused because your PremiumPress theme now manages your listings, reviews and favourites. Nothing has been lost — you can deactivate this plugin.', 'premiumpress-directory' );
		echo '</p></div>';
	}
}
