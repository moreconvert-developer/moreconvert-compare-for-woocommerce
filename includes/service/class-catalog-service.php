<?php
/**
 * Read-only product catalog for the browser. No groups, no tokens, no writes.
 * Also hosts the shared image-size and taxonomy-terms helpers used by the
 * variation payloads (single source of truth for the whole catalog).
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Service;

use MoreConvert\McCompare\Load_Compare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Catalog_Service
 */
class Catalog_Service {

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
	 * Configured comparison image size.
	 *
	 * @return string
	 */
	public static function image_size() {
		$size = sanitize_text_field( (string) moreconvert_compare_get_option( 'image_size', 'woocommerce_thumbnail' ) );
		return '' !== $size ? $size : 'woocommerce_thumbnail';
	}

	/**
	 * Public taxonomy term slugs of a product, grouped by taxonomy.
	 * Used by the smart filter; cached inside the product payload.
	 *
	 * @param int $product_id Product id.
	 * @return array taxonomy => string[]
	 */
	public static function product_terms( $product_id ) {
		$out = array();
		// Ship only the taxonomy the client actually filters on to keep
		// queries, payload and localStorage small.
		$tax        = sanitize_key( (string) apply_filters( 'moreconvert_compare_filter_taxonomy', (string) moreconvert_compare_get_option( 'filter_taxonomy', 'none' ) ) );
		$taxonomies = ( '' === $tax || 'none' === $tax ) ? array() : array( $tax );
		/**
		 * Filter the taxonomies shipped in the catalog terms map.
		 *
		 * @param string[] $taxonomies Taxonomy slugs.
		 * @param int      $product_id Product id.
		 */
		$taxonomies = (array) apply_filters( 'moreconvert_compare_payload_taxonomies', $taxonomies, (int) $product_id );
		foreach ( $taxonomies as $taxonomy_name ) {
			$taxonomy_name = sanitize_key( (string) $taxonomy_name );
			if ( '' === $taxonomy_name || ! taxonomy_exists( $taxonomy_name ) ) {
				continue;
			}
			$slugs = wp_get_post_terms( (int) $product_id, $taxonomy_name, array( 'fields' => 'slugs' ) );
			if ( ! is_wp_error( $slugs ) && $slugs ) {
				$out[ $taxonomy_name ] = array_values( array_map( 'sanitize_title', (array) $slugs ) );
			}
		}
		return $out;
	}

	/**
	 * Cached payload of a single product.
	 *
	 * @param int  $product_id   Product id.
	 * @param bool $allow_hidden Capability bypass (live share token).
	 * @return array|null
	 */
	public function product( $product_id, $allow_hidden = false ) {
		$product_id = (int) $product_id;
		if ( $product_id <= 0 ) {
			return null;
		}
		$cache = $this->plugin->cache();
		// Capability reads live in their own namespace so a hidden payload can
		// never be served to a visitor without the share token.
		$key = 'catalog_' . $product_id . '_' . $this->viewer_scope() . ( $allow_hidden ? '_h' : '' );
		$hit = $cache->get( $key );
		if ( false !== $hit ) {
			return is_array( $hit ) ? $hit : null;
		}
		$payload = $this->plugin->variations()->product_payload( $product_id, $allow_hidden );
		if ( is_wp_error( $payload ) ) {
			$cache->set( $key, 0, 60 );
			return null;
		}
		$cache->set( $key, $payload );
		return $payload;
	}
	/**
	 * Cache scope of the current viewer.
	 *
	 * Price_html / stock_html can be role dependent (wholesale plugins). One
	 * shared entry would serve restricted prices to the wrong audience, so the
	 * key is scoped exactly like Search_Service scopes its results.
	 *
	 * @return string
	 */
	private function viewer_scope() {
		$scope = is_user_logged_in() ? (array) wp_get_current_user()->roles : array();
		/**
		 * Filter the viewer scope used for the catalog cache key.
		 *
		 * Return a per-user value for user-specific pricing, or an empty array to
		 * share one entry across every visitor. Stores with role-based pricing can
		 * also disable the cache entirely via moreconvert_compare_cache_enabled.
		 *
		 * @param string[] $scope Role slugs of the current viewer.
		 */
		$scope = apply_filters( 'moreconvert_compare_catalog_cache_scope', $scope );
		return $scope ? md5( (string) wp_json_encode( array_values( (array) $scope ) ) ) : 'public';
	}

	/**
	 * Batch payloads.
	 *
	 * @param int[] $ids          Product ids.
	 * @param int[] $allow_hidden Ids unlocked by a live share token.
	 * @return array
	 */
	public function batch( array $ids, array $allow_hidden = array() ) {
		$limit        = (int) apply_filters( 'moreconvert_compare_catalog_batch_limit', max( 24, $this->plugin->shares()->max_products() ) );
		$ids          = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
		$ids          = array_slice( $ids, 0, max( 1, $limit ) );
		$products     = array();
		$unavailable  = array();
		$allow_hidden = array_map( 'intval', $allow_hidden );
		foreach ( $ids as $id ) {
			$payload = $this->product( $id, in_array( (int) $id, $allow_hidden, true ) );
			if ( ! $payload ) {
				$unavailable[] = $id;
				continue;
			}
			$products[ $id ] = $payload;
		}
		return array(
			'products'    => $products,
			'unavailable' => $unavailable,
			'version'     => moreconvert_compare_catalog_version(),
			'nonce'       => wp_create_nonce( 'wp_rest' ),
			'max'         => $this->plugin->shares()->max_products(),
			'scope'       => $this->plugin->scope()->mode(),
			'logged_in'   => is_user_logged_in(),
		);
	}
}
