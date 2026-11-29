<?php
/**
 * Schema: one table for shared comparison snapshots. Nothing else is persisted.
 *
 * Reserved for premium: schema upgrades, the GC schedule and the activation
 * lifecycle are reused by the premium add-on (server + localStorage lists).
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Install
 */
class Install {
	const DB_VERSION_OPTION = 'moreconvert_compare_db_version';
	const GC_HOOK           = 'moreconvert_compare_gc';

	/**
	 * Activation.
	 *
	 * @return void
	 */
	public static function activate() {
		$result = self::create_tables();
		if ( is_wp_error( $result ) ) {
			update_option( 'moreconvert_compare_migration_error', $result->get_error_message(), false );
			return;
		}
		delete_option( 'moreconvert_compare_migration_error' );
		update_option( self::DB_VERSION_OPTION, MORECONVERT_COMPARE_DB_VERSION );
		update_option( 'moreconvert_compare_version', MORECONVERT_COMPARE_VERSION );
		self::schedule_gc();
		// Register the default My Account endpoint and flush once so it resolves immediately after activation.
		add_rewrite_endpoint( 'compare', EP_PAGES );
		flush_rewrite_rules( false );
		do_action( 'moreconvert_compare_installed' );
	}

	/**
	 * Deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::GC_HOOK );
		flush_rewrite_rules( false );
		do_action( 'moreconvert_compare_deactivated' );
	}

	/**
	 * Admin-only, locked schema upgrade.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		self::schedule_gc();
		if ( version_compare( (string) get_option( self::DB_VERSION_OPTION, '' ), MORECONVERT_COMPARE_DB_VERSION, '>=' ) ) {
			return;
		}
		if ( get_transient( 'moreconvert_compare_upgrading' ) ) {
			return;
		}
		set_transient( 'moreconvert_compare_upgrading', 1, 2 * MINUTE_IN_SECONDS );
		$result = self::create_tables();
		delete_transient( 'moreconvert_compare_upgrading' );
		if ( is_wp_error( $result ) ) {
			update_option( 'moreconvert_compare_migration_error', $result->get_error_message(), false );
			return;
		}
		delete_option( 'moreconvert_compare_migration_error' );
		update_option( self::DB_VERSION_OPTION, MORECONVERT_COMPARE_DB_VERSION );
		update_option( 'moreconvert_compare_version', MORECONVERT_COMPARE_VERSION );
		moreconvert_compare_normalize_sidebar_options();
		moreconvert_compare()->cache()->flush();
		do_action( 'moreconvert_compare_updated' );
	}

	/**
	 * Create the snapshots table.
	 *
	 * @return true|\WP_Error
	 */
	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$name   = $wpdb->prefix . 'moreconvert_compare_snapshots';
		$suffix = ' ENGINE=InnoDB ' . $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$name} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				token_hash char(64) NOT NULL,
				user_id bigint(20) unsigned NULL,
				payload longtext NOT NULL,
				created_at datetime NOT NULL,
				expires_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY token_hash (token_hash),
				KEY expires_at (expires_at)
			){$suffix};"
		);
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $name ) ) !== $name ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Table existence check.
			return new \WP_Error( 'moreconvert_compare_schema', __( 'Could not create the comparison table.', 'moreconvert-compare-for-woocommerce' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
		}
		return true;
	}

	/**
	 * Ensure the daily GC event exists.
	 *
	 * @return void
	 */
	private static function schedule_gc() {
		if ( ! wp_next_scheduled( self::GC_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::GC_HOOK );
		}
	}
}
