<?php
/**
 * Comparability policy: products are comparable when they share a product category.
 *
 * Category membership is read from the WordPress term index.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Compare_Scope
 */
class Compare_Scope {

	const ANY    = 'any';
	const SOFT   = 'soft';
	const STRICT = 'strict';

	/**
	 * Per-request memo of product categories.
	 *
	 * @var array
	 */
	private $memo = array();

	/**
	 * Per-request memo of ignored category ids.
	 *
	 * @var int[]|null
	 */
	private $ignored = null;

	/**
	 * Configured scope mode.
	 *
	 * @return string any|soft|strict
	 */
	public function mode() {
		$mode = (string) moreconvert_compare_get_option( 'compare_scope', self::SOFT );
		return in_array( $mode, array( self::ANY, self::SOFT, self::STRICT ), true ) ? $mode : self::SOFT;
	}

	/**
	 * Effective product categories (cached by WordPress core).
	 *
	 * Ignored categories are removed only while at least one real category
	 * remains. A product whose every category is ignored keeps its raw
	 * categories, so ignoring can never make a product non-comparable.
	 *
	 * @param int $product_id Product id.
	 * @return int[]
	 */
	public function categories( $product_id ) {
		$product_id = (int) $product_id;
		if ( isset( $this->memo[ $product_id ] ) ) {
			return $this->memo[ $product_id ];
		}
		$terms   = wp_get_object_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
		$ids     = is_wp_error( $terms ) ? array() : array_map( 'intval', (array) $terms );
		$ignored = $this->ignored();
		if ( $ignored ) {
			$filtered = array_values( array_diff( $ids, $ignored ) );
			// Fallback: never let ignoring leave a product with zero categories.
			$ids = $filtered ? $filtered : array_values( $ids );
		}
		$this->memo[ $product_id ] = $ids;
		return $ids;
	}

	/**
	 * Category ids excluded from comparability (promotional / SEO categories).
	 *
	 * @return int[]
	 */
	public function ignored() {
		if ( null === $this->ignored ) {
			$raw           = (array) moreconvert_compare_get_option( 'ignored_categories', array() );
			$this->ignored = array_values( array_filter( array_map( 'intval', $raw ) ) );
		}
		return $this->ignored;
	}

	/**
	 * Categories every given product has (intersection).
	 *
	 * @param int[] $product_ids Product ids.
	 * @return int[]
	 */
	public function shared( array $product_ids ) {
		$sets = array();
		foreach ( $product_ids as $product_id ) {
			$cats = $this->categories( $product_id );
			if ( ! $cats ) {
				return array();
			}
			$sets[] = $cats;
		}
		if ( ! $sets ) {
			return array();
		}
		return array_values( array_intersect( ...$sets ) );
	}

	/**
	 * Anchor category used for search suggestions and the toolbar label.
	 *
	 * @param int[] $product_ids Product ids.
	 * @return int
	 */
	public function anchor( array $product_ids ) {
		$shared = $this->shared( $product_ids );
		if ( $shared ) {
			return (int) $shared[0];
		}
		$first = $product_ids ? $this->categories( $product_ids[0] ) : array();
		return $first ? (int) $first[0] : 0;
	}

	/**
	 * Human label of a category.
	 *
	 * @param int $category_id Term id.
	 * @return string
	 */
	public function label( $category_id ) {
		$term = $category_id ? get_term( (int) $category_id, 'product_cat' ) : null;
		return ( $term && ! is_wp_error( $term ) ) ? $term->name : '';
	}
	/**
	 * May this product join the given list?
	 *
	 * Reserved for premium: the free client checks scope in the browser;
	 * the premium add-on calls this for server-side list writes.
	 *
	 * @param int[] $group_product_ids Current items.
	 * @param int   $product_id        Incoming product.
	 * @return bool
	 *
	 * @reserved-for-premium Server-side scope policy for premium lists.
	 */
	public function allows( array $group_product_ids, $product_id ) {
		if ( self::ANY === $this->mode() || ! $group_product_ids ) {
			return true;
		}
		$all = array_merge( $group_product_ids, array( (int) $product_id ) );
		if ( $this->shared( $all ) ) {
			return true;
		}
		// Uncategorized products are comparable with each other.
		foreach ( $all as $id ) {
			if ( $this->categories( $id ) ) {
				return false;
			}
		}
		return true;
	}
}
