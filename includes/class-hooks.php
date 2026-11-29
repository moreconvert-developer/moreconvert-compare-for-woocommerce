<?php
/**
 * Lifecycle listeners: catalog invalidation and snapshot garbage collection.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Hooks
 */
class Hooks {
	/**
	 * Container.
	 *
	 * @var Load_Compare
	 */
	private $plugin;

	/**
	 * Per-request invalidation guard (bulk imports write once).
	 *
	 * @var bool
	 */
	private $bumped = false;

	/**
	 * Constructor.
	 *
	 * @param Load_Compare $plugin Container.
	 */
	public function __construct( Load_Compare $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'woocommerce_updated_product_stock', array( $this, 'invalidate' ), 20, 0 );
		add_action( 'woocommerce_product_set_stock_status', array( $this, 'invalidate' ), 20, 0 );
		add_action( 'woocommerce_variation_set_stock_status', array( $this, 'invalidate' ), 20, 0 );
		add_action( 'woocommerce_product_set_stock', array( $this, 'invalidate' ), 20, 0 );
		add_action( 'woocommerce_variation_set_stock', array( $this, 'invalidate' ), 20, 0 );
		add_action( 'set_object_terms', array( $this, 'on_terms_changed' ), 20, 4 );
		add_action( 'edited_term', array( $this, 'on_term_changed' ), 20, 3 );
		add_action( 'delete_term', array( $this, 'on_term_changed' ), 20, 3 );
		add_action( 'woocommerce_update_product', array( $this, 'invalidate' ), 20, 0 );
		add_action( 'woocommerce_update_product_variation', array( $this, 'invalidate' ), 20, 0 );
		add_action( 'woocommerce_save_product_variation', array( $this, 'invalidate' ), 20, 0 );
		add_action( 'woocommerce_new_product', array( $this, 'invalidate' ), 20, 0 );
		add_action( 'trashed_post', array( $this, 'on_remove' ), 20, 1 );
		add_action( 'before_delete_post', array( $this, 'on_remove' ), 20, 1 );
		add_action( Install::GC_HOOK, array( $this, 'run_gc' ) );
	}

	/**
	 * Product taxonomy terms changed (categories, attributes, visibility): bump once.
	 *
	 * @param int    $object_id Post id.
	 * @param array  $terms     Terms.
	 * @param array  $tt_ids    Term taxonomy ids.
	 * @param string $taxonomy  Taxonomy slug.
	 * @return void
	 */
	public function on_terms_changed( $object_id, $terms, $tt_ids, $taxonomy ) {
		if ( 'product' === get_post_type( $object_id ) && is_object_in_taxonomy( 'product', $taxonomy ) ) {
			$this->invalidate();
		}
	}

	/**
	 * A product taxonomy term was edited or deleted (label / membership changed).
	 *
	 * @param int    $term_id  Term id.
	 * @param int    $tt_id    Term taxonomy id.
	 * @param string $taxonomy Taxonomy slug.
	 * @return void
	 */
	public function on_term_changed( $term_id, $tt_id, $taxonomy ) {
		if ( is_object_in_taxonomy( 'product', $taxonomy ) ) {
			$this->invalidate();
		}
	}


	/**
	 * Product changed: bump the global catalog version once per request.
	 *
	 * @return void
	 */
	public function invalidate() {
		if ( $this->bumped ) {
			return;
		}
		// Coalesce cross-request bursts (order storms, bulk imports) into
		// at most one catalog bump per window. Return 0 from the filter to disable.
		$window = (int) apply_filters( 'moreconvert_compare_invalidation_window', 5 );
		if ( $window > 0 ) {
			if ( get_transient( 'moreconvert_compare_bump_lock' ) ) {
				return;
			}
			set_transient( 'moreconvert_compare_bump_lock', 1, $window );
		}
		$this->bumped = true;
		$this->plugin->cache()->flush();
	}

	/**
	 * Product / variation removed.
	 *
	 * @param int $post_id Post id.
	 * @return void
	 */
	public function on_remove( $post_id ) {
		$type = get_post_type( $post_id );
		if ( in_array( $type, array( 'product', 'product_variation' ), true ) ) {
			$this->invalidate();
		}
	}

	/**
	 * Daily garbage collection of expired share snapshots (time-boxed).
	 *
	 * @return void
	 */
	public function run_gc() {
		$start = time();
		do {
			$purged = $this->plugin->shares()->purge_expired();
		} while ( 500 === $purged && time() - $start < 20 );
	}
}
