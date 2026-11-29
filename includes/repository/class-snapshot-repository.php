<?php
/**
 * Shared comparison snapshots. Insert on share, read by token, purge by TTL.
 *
 * Reserved for premium: the premium add-on reuses this storage layer for
 * server-side comparison lists. The free version only writes snapshots
 * on share.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Repository;

use MoreConvert\McCompare\Support\Token;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Snapshot_Repository
 */
class Snapshot_Repository {
	/**
	 * Table name.
	 *
	 * @return string
	 */
	public function table() {
		return moreconvert_compare_table( 'snapshots' );
	}

	/**
	 * Insert a snapshot.
	 *
	 * @param string $raw     Raw token.
	 * @param int    $user_id User id (0 for guests).
	 * @param string $payload JSON payload.
	 * @param int    $ttl     Lifetime seconds.
	 * @return array|null
	 */
	public function create( $raw, $user_id, $payload, $ttl ) {
		global $wpdb;
		$now      = moreconvert_compare_now();
		$expires  = gmdate( 'Y-m-d H:i:s', time() + $ttl );
		$inserted = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table.
			$this->table(),
			array(
				'token_hash' => Token::hash( $raw ),
				'user_id'    => $user_id ? (int) $user_id : null,
				'payload'    => $payload,
				'created_at' => $now,
				'expires_at' => $expires,
			),
			array( '%s', '%d', '%s', '%s', '%s' )
		);
		if ( false === $inserted ) {
			return null;
		}
		return array(
			'id'         => (int) $wpdb->insert_id,
			'payload'    => $payload,
			'expires_at' => $expires,
		);
	}

	/**
	 * Find a live snapshot by raw token.
	 *
	 * @param string $raw Raw token.
	 * @return array|null
	 */
	public function find_by_token( $raw ) {
		global $wpdb;
		if ( ! Token::is_valid_shape( $raw ) ) {
			return null;
		}
		$table = $this->table();
		$row   = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table.
			$wpdb->prepare(
				"SELECT id, payload, expires_at FROM `{$table}` WHERE token_hash = %s AND expires_at > %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Internal table name.
				Token::hash( $raw ),
				moreconvert_compare_now()
			),
			ARRAY_A
		);
		return $row ? $row : null;
	}

	/**
	 * Delete expired snapshots (bounded batch).
	 *
	 * @return int
	 */
	public function purge_expired() {
		global $wpdb;
		// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders
		// Table name is internal; $placeholders is a generated list of %d placeholders bound to $ids.
		$ids = (array) $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table cleanup.
			$wpdb->prepare(
				"SELECT id FROM {$this->table()} WHERE expires_at <= %s LIMIT 500",
				moreconvert_compare_now()
			)
		);
		if ( ! $ids ) {
			return 0;
		}
		$ids          = array_map( 'intval', $ids );
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Custom table cleanup.
			$wpdb->prepare(
				"DELETE FROM {$this->table()} WHERE id IN ({$placeholders})",
				$ids
			)
		);
		// phpcs:enable
		return count( $ids );
	}
}
