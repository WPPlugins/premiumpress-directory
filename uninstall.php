<?php
/**
 * Uninstall: remove the plugin's own options only.
 *
 * Listings, terms, reviews and favourites are deliberately kept — they are the
 * site owner's content, and a PremiumPress theme reads the same data.
 *
 * @package PremiumPress
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'premiumpress_settings' );
delete_option( 'premiumpress_rewrite_version' );
delete_option( 'premiumpress_pages' );
delete_option( 'premiumpress_setup_done' );
delete_option( 'premiumpress_switch_failed' );
delete_option( 'premiumpress_import_failed_photos' );
delete_option( 'premiumpress_design' );
delete_option( 'premiumpress_brand' );
delete_option( 'premiumpress_niche' );
delete_option( 'premiumpress_niche_terms' );
delete_option( 'premiumpress_home_place' );
delete_option( 'premiumpress_home_answered' );
delete_option( 'premiumpress_fields_handed' );
delete_metadata( 'user', 0, 'premiumpress_setup_box_closed', '', true );
// Custom field definitions (premiumpress_fields) are kept: they describe the owner's listing details.
wp_clear_scheduled_hook( 'premiumpress_daily' );
