<?php
/**
 * Uninstall. Data is removed only when "Remove all data" is enabled.
 *
 * @package MoreConvert Compare for WooCommerce
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove plugin data for the current site.
 *
 * @return void
 */
function moreconvert_compare_uninstall() {
	global $wpdb;
	if ( '1' !== (string) get_option( 'moreconvert_compare_remove_all_data' ) ) {
		return;
	}
	$name = $wpdb->prefix . 'moreconvert_compare_snapshots';
	$wpdb->query( "DROP TABLE IF EXISTS `{$name}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Table name from prefix.
	$wpdb->query( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- Placeholders only.
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			'moreconvert_compare_%',
			'moreconvert_appsero_moreconvert-compare%',
			'_transient_mc_compare_%',
			'_transient_timeout_mc_compare_%',
			'_transient_mc_resolve_rate_%',
			'_transient_timeout_mc_resolve_rate_%',
			'_transient_mc_share_rate_%'
		)
	);
	$wpdb->query( // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- Placeholders only.
		$wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", '_transient_timeout_mc_share_rate_%' )
	);
	wp_clear_scheduled_hook( 'moreconvert_compare_gc' );
	wp_cache_flush();
}

/**
 * Multisite uninstall.
 *
 * @return void
 */
function moreconvert_compare_multisite_uninstall() {
	global $wpdb;
	$blog_ids         = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- Core table.
	$original_blog_id = get_current_blog_id();
	foreach ( $blog_ids as $blog_id ) {
		switch_to_blog( (int) $blog_id );
		moreconvert_compare_uninstall();
	}
	switch_to_blog( $original_blog_id );
}

if ( ! is_multisite() ) {
	moreconvert_compare_uninstall();
} else {
	moreconvert_compare_multisite_uninstall();
}
