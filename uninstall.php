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

delete_option( 'ppclassifieds_settings' );
delete_option( 'ppclassifieds_rewrite_version' );
delete_option( 'ppclassifieds_pages' );
delete_option( 'ppclassifieds_setup_done' );
wp_clear_scheduled_hook( 'ppclassifieds_daily' );
