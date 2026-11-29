<?php
/**
 * Shared comparisons: the only server-side write in the whole plugin.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Service;

use MoreConvert\McCompare\Load_Compare;
use MoreConvert\McCompare\Support\Compare_Scope;
use MoreConvert\McCompare\Support\Token;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Share_Service
 */
class Share_Service {
	/**
	 * Container.
	 *
	 * @var Load_Compare
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Load_Compare $plugin Container.
	 */
	public function __construct( Load_Compare $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Is sharing enabled?
	 *
	 * @return bool
	 */
	public function enabled() {
		return moreconvert_compare_is_true( moreconvert_compare_get_option( 'share_enable', '1' ) );
	}

	/**
	 * Snapshot lifetime in seconds.
	 *
	 * @return int
	 */
	public function ttl() {
		$days = (int) moreconvert_compare_get_option( 'share_ttl_days', 30 );
		return max( 1, min( 365, $days ) ) * DAY_IN_SECONDS;
	}

	/**
	 * Maximum products per comparison.
	 *
	 * @return int
	 */
	public function max_products() {
		$max = (int) moreconvert_compare_get_option( 'max_products', 50 );
		return (int) apply_filters( 'moreconvert_compare_comparison_max_products', max( 1, min( 100, $max ) ) );
	}


	/**
	 * Configured comparison unit (parent|variation).
	 *
	 * @return string
	 */
	private function variation_unit() {
		$unit = (string) moreconvert_compare_get_option( 'variation_compare_unit', 'parent' );
		return in_array( $unit, array( 'parent', 'variation' ), true ) ? $unit : 'parent';
	}
	/**
	 * Normalize untrusted client items. Ids and attribute keys only.
	 *
	 * @param array    $raw Raw items.
	 * @param int|null $max Entry cap (null = live limit, 0 = keep every entry).
	 * @return array
	 */
	public function normalize_items( $raw, $max = null ) {
		$out       = array();
		$seen      = array();
		$max       = null === $max ? $this->max_products() : (int) $max;
		$variation = 'variation' === $this->variation_unit();
		foreach ( (array) $raw as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$id  = isset( $item['id'] ) ? (int) $item['id'] : 0;
			$vid = isset( $item['vid'] ) ? (int) $item['vid'] : 0;
			if ( $id <= 0 || ( $max > 0 && count( $out ) >= $max ) ) {
				continue;
			}
			$key = $variation ? $id . ':' . $vid : (string) $id;
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$out[]        = array(
				'id'    => $id,
				'vid'   => $vid,
				'attrs' => $this->plugin->variations()->sanitize_attributes( isset( $item['attrs'] ) ? (array) $item['attrs'] : array() ),
			);
		}
		return $out;
	}
	/**
	 * Lightweight per-IP / per-user throttle.
	 *
	 * @param int $user_id User id.
	 * @return true|\WP_Error
	 *
	 * @reserved-for-premium Throttle pattern for premium server-side writes.
	 */
	private function throttle( $user_id ) {
		$limit = (int) apply_filters( 'moreconvert_compare_share_rate_limit', (int) moreconvert_compare_get_option( 'share_rate_limit', 20 ) );
		if ( $limit <= 0 ) {
			return true;
		}
		$ip    = moreconvert_compare_client_ip();
		$key   = 'mc_share_rate_' . md5( $ip . '|' . (int) $user_id );
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return new \WP_Error( 'moreconvert_compare_rate', __( 'Too many share links were created. Please try again later.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 429 ) );
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return true;
	}

	/**
	 * Create a snapshot. Every id is re-validated server side.
	 *
	 * @param array $raw_items Client items.
	 * @param int   $user_id   User id.
	 * @return array|\WP_Error
	 */
	public function create( $raw_items, $user_id ) {
		if ( ! $this->enabled() ) {
			return new \WP_Error( 'moreconvert_compare_share_disabled', moreconvert_compare_get_option( 'share_disabled_text', __( 'Sharing is disabled.', 'moreconvert-compare-for-woocommerce' ) ), array( 'status' => 403 ) );
		}
		$throttled = $this->throttle( $user_id );
		if ( is_wp_error( $throttled ) ) {
			return $throttled;
		}
		$items = $this->normalize_items( $raw_items );
		$valid = array();
		$seen  = array();
		foreach ( $items as $item ) {
			$product = moreconvert_compare_parent_product( $item['id'] );
			if ( is_wp_error( $product ) ) {
				continue;
			}
			$item['id'] = (int) $product->get_id();
			// A shared variation id must belong to the shared parent and stay published.
			if ( $item['vid'] ) {
				$variation = wc_get_product( $item['vid'] );
				if ( ! $variation || ! $variation->is_type( 'variation' )
					|| (int) $variation->get_parent_id() !== (int) $item['id']
					|| 'publish' !== $variation->get_status() ) {
					// Drop only the stale id: the partial attribute choice is part of what
					// the visitor shared and must survive verbatim.
					$item['vid'] = 0;
				}
			}
			$key = 'variation' === $this->variation_unit() ? $item['id'] . ':' . $item['vid'] : (string) $item['id'];
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$valid[]      = $item;
		}
		if ( ! $valid ) {
			return new \WP_Error( 'moreconvert_compare_share_empty', __( 'There is nothing to share.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 400 ) );
		}
		$scope = $this->plugin->scope();
		$ids   = array_map( 'intval', wp_list_pluck( $valid, 'id' ) );
		if ( Compare_Scope::STRICT === $scope->mode() && count( $ids ) > 1 && ! $scope->shared( $ids ) ) {
			return new \WP_Error( 'moreconvert_compare_share_scope', moreconvert_compare_get_option( 'scope_blocked_text', __( 'Only products from the same category can be compared.', 'moreconvert-compare-for-woocommerce' ) ), array( 'status' => 400 ) );
		}
		$raw      = Token::generate();
		$payload  = (string) wp_json_encode( array( 'items' => $valid ) );
		$snapshot = $this->plugin->snapshots()->create( $raw, $user_id, $payload, $this->ttl() );
		if ( ! $snapshot ) {
			return new \WP_Error( 'moreconvert_compare_share_failed', moreconvert_compare_get_option( 'share_error_text', __( 'Could not create the share link.', 'moreconvert-compare-for-woocommerce' ) ), array( 'status' => 500 ) );
		}
		$base = apply_filters( 'moreconvert_compare_share_base_url', home_url( '/' ) );
		return array(
			'url'        => add_query_arg( 'mc_share', $raw, $base ),
			'expires_at' => $snapshot['expires_at'],
			'items'      => $valid,
		);
	}

	/**
	 * Read a snapshot.
	 *
	 * @param string $raw Raw token.
	 * @return array|\WP_Error
	 */
	public function read( $raw ) {
		$snapshot = $this->plugin->snapshots()->find_by_token( $raw );
		if ( ! $snapshot ) {
			return new \WP_Error( 'moreconvert_compare_share_missing', __( 'This shared comparison is no longer available.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 404 ) );
		}
		$decoded = json_decode( (string) $snapshot['payload'], true );
		// Never re-cap on read: the recipient must see exactly the list that was shared.
		$items = is_array( $decoded ) && isset( $decoded['items'] ) ? $this->normalize_items( $decoded['items'], 0 ) : array();
		return array(
			'items'      => $items,
			'expires_at' => $snapshot['expires_at'],
		);
	}

	/**
	 * Purge expired snapshots.
	 *
	 * @return int
	 */
	public function purge_expired() {
		return $this->plugin->snapshots()->purge_expired();
	}
}
