<?php
/**
 * Add to cart using the official WooCommerce Cart API.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Service;

use MoreConvert\McCompare\Load_Compare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Cart_Service
 */
class Cart_Service {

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
	 * Add a product / selected variation to the cart.
	 *
	 * @param int    $product_id   Parent product id.
	 * @param int    $variation_id Variation id (0 for simple).
	 * @param array  $attributes   Selected attributes.
	 * @param int    $quantity     Quantity.
	 * @param string $surface      Surface identifier (compare|sidebar|quick).
	 * @return array|\WP_Error
	 */
	public function add( $product_id, $variation_id = 0, array $attributes = array(), $quantity = 1, $surface = 'compare' ) {
		if ( ! moreconvert_compare_surface_allows_cart( $surface ) ) {
			return new \WP_Error( 'moreconvert_compare_cart_disabled', __( 'Adding to cart from the comparison table is disabled.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 403 ) );
		}
		$product = wc_get_product( $product_id );
		if ( ! $product || 'publish' !== $product->get_status() ) {
			return new \WP_Error( 'moreconvert_compare_cart_product', __( 'Product is not available.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 400 ) );
		}
		$quantity             = max( 1, (int) $quantity );
		$variation_attributes = array();
		if ( $product->is_type( 'variable' ) ) {
			$valid = $this->plugin->variations()->validate( $product_id, $variation_id, $attributes );
			if ( is_wp_error( $valid ) ) {
				return $valid;
			}
			$variation_id = (int) $valid['variation']->get_id();
			foreach ( $valid['attributes'] as $key => $value ) {
				$variation_attributes[ $key ] = $value;
			}
		} else {
			$variation_id = 0;
		}
		if ( function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
		if ( ! WC()->cart ) {
			return new \WP_Error( 'moreconvert_compare_cart', __( 'Cart is not available.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 500 ) );
		}
		wc_clear_notices();
		// Official API: applies stock, sold-individually, min/max, backorders and all filters.
		$added = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation_attributes );
		if ( ! $added ) {
			$notices = wc_get_notices( 'error' );
			$message = '';
			foreach ( (array) $notices as $notice ) {
				$message .= wp_strip_all_tags( is_array( $notice ) ? ( $notice['notice'] ?? '' ) : $notice ) . ' ';
			}
			wc_clear_notices();
			return new \WP_Error(
				'moreconvert_compare_cart_failed',
				trim( $message ) ? trim( $message ) : __( 'This product could not be added to the cart.', 'moreconvert-compare-for-woocommerce' ),
				array( 'status' => 400 )
			);
		}
		wc_clear_notices();
		return array(
			'cart_item_key' => $added,
			'product_id'    => (int) $product_id,
			'variation_id'  => (int) $variation_id,
			'quantity'      => $quantity,
			'cart_count'    => WC()->cart->get_cart_contents_count(),
			'cart_total'    => WC()->cart->get_cart_total(),
			'message'       => moreconvert_compare_get_option( 'cart_added_text', __( 'Added to cart.', 'moreconvert-compare-for-woocommerce' ) ),
			'cart_url'      => wc_get_cart_url(),
		);
	}
}
