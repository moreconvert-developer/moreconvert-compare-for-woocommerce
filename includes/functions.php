<?php
/**
 * Helper functions.
 *
 * @package MoreConvert Compare for WooCommerce
 */

use MoreConvert\McCompare\Load_Compare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Container accessor.
 *
 * @return Load_Compare
 */
function moreconvert_compare() {
	return Load_Compare::get_instance();
}

/**
 * Fully qualified custom table name.
 *
 * @param string $name Short table name (snapshots).
 * @return string
 */
function moreconvert_compare_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'moreconvert_compare_' . $name;
}

/**
 * Read a plugin setting.
 *
 * @param string $key           Option key.
 * @param mixed  $default_value Default value.
 * @return mixed
 */
function moreconvert_compare_get_option( $key, $default_value = '' ) {
	return moreconvert_compare()->options()->get_option( $key, $default_value );
}

/**
 * Global catalog version. Bumped whenever a product changes.
 *
 * @return int
 */
function moreconvert_compare_catalog_version() {
	return moreconvert_compare()->cache()->version();
}

if ( ! function_exists( 'moreconvert_compare_default_fields' ) ) {
	/**
	 * Default comparison table sections (single source of truth).
	 *
	 * @return string[]
	 */
	function moreconvert_compare_default_fields() {
		return array( 'image', 'title', 'price', 'sku', 'reviews', 'stock', 'attributes_p', 'variations_p', 'add_to_cart', 'short_description' );
	}
}

if ( ! function_exists( 'moreconvert_compare_locate_template' ) ) {
	/**
	 * Locate a template, allowing theme overrides.
	 *
	 * @param string $path Template file name.
	 * @return string
	 */
	function moreconvert_compare_locate_template( $path ) {
		$woocommerce_base = function_exists( 'WC' ) ? WC()->template_path() : 'woocommerce/';
		$plugin_path      = MORECONVERT_COMPARE_DIR . 'templates/' . $path;
		$located          = locate_template( array( $woocommerce_base . $path, '/' . $path ) );
		if ( ! $located && file_exists( $plugin_path ) ) {
			$located = $plugin_path;
		}
		return apply_filters( 'moreconvert_compare_locate_template', $located, $path );
	}
}

if ( ! function_exists( 'moreconvert_compare_get_template' ) ) {
	/**
	 * Retrieve a template file.
	 *
	 * @param string $path          Template file name.
	 * @param mixed  $var           Variables for the template.
	 * @param bool   $should_return Return instead of printing.
	 * @return string|void
	 */
	function moreconvert_compare_get_template( $path, $var = null, $should_return = false ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames
		$located = moreconvert_compare_locate_template( $path );
		if ( ! $located ) {
			return $should_return ? '' : null;
		}
		if ( $var && is_array( $var ) ) {
			extract( $var, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract -- Template variables.
		}
		if ( $should_return ) {
			ob_start();
			include $located;
			return ob_get_clean();
		}
		include $located;
	}
}

if ( ! function_exists( 'moreconvert_compare_is_true' ) ) {
	/**
	 * Loose boolean check used across settings.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	function moreconvert_compare_is_true( $value ): bool {
		if ( is_bool( $value ) ) {
			return $value;
		}
		if ( is_int( $value ) ) {
			return 1 === $value;
		}
		if ( ! is_string( $value ) ) {
			return false;
		}
		return in_array( strtolower( $value ), array( 'yes', 'true', '1', 'on' ), true );
	}
}

if ( ! function_exists( 'moreconvert_compare_now' ) ) {
	/**
	 * Current UTC datetime in MySQL format.
	 *
	 * @return string
	 */
	function moreconvert_compare_now() {
		return gmdate( 'Y-m-d H:i:s' );
	}
}

if ( ! function_exists( 'moreconvert_compare_client_ip' ) ) {
	/**
	 * Client IP for rate limiting. Defaults to REMOTE_ADDR (spoof-safe).
	 * Proxy setups must opt in via the filter, e.g. Cloudflare:
	 * return $_SERVER['HTTP_CF_CONNECTING_IP'].
	 *
	 * @return string Validated IP or empty string.
	 */
	function moreconvert_compare_client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ip = (string) apply_filters( 'moreconvert_compare_client_ip', $ip );
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
	}
}


if ( ! function_exists( 'moreconvert_compare_parent_product' ) ) {
	/**
	 * Resolve a product/variation id to its published parent product.
	 *
	 * Shared by the catalog payload, the full variation dataset, the quick
	 * table and share normalization so the variation-to-parent block lives once.
	 *
	 * @param int $product_id Product or variation id.
	 * @return \WC_Product|\WP_Error
	 */
	function moreconvert_compare_parent_product( $product_id ) {
		$product = wc_get_product( absint( $product_id ) );
		if ( ! $product || 'publish' !== $product->get_status() ) {
			return new \WP_Error( 'moreconvert_compare_product', __( 'Product not found.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 404 ) );
		}
		if ( $product->is_type( 'variation' ) ) {
			$parent = wc_get_product( $product->get_parent_id() );
			if ( ! $parent || 'publish' !== $parent->get_status() ) {
				return new \WP_Error( 'moreconvert_compare_product', __( 'Product not found.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 404 ) );
			}
			return $parent;
		}
		return $product;
	}
}

if ( ! function_exists( 'moreconvert_compare_is_discoverable' ) ) {
	/**
	 * Shared discovery gate: hidden products never enter read-only
	 * discovery surfaces (catalog, full variation dataset, resolve, quick
	 * table). Direct purchase/share keeps native WooCommerce behavior.
	 *
	 * @param \WC_Product $product      Product.
	 * @param bool        $allow_hidden Capability bypass (live share token).
	 * @return bool
	 */
	function moreconvert_compare_is_discoverable( $product, $allow_hidden = false ) {
		if ( ! $product instanceof \WC_Product ) {
			return false;
		}
		// A live share capability unlocks exactly the shared ids for its holder.
		if ( $allow_hidden ) {
			return true;
		}
		return 'hidden' !== $product->get_catalog_visibility()
			|| (bool) apply_filters( 'moreconvert_compare_allow_hidden_product', false, $product );
	}
}
if ( ! function_exists( 'moreconvert_compare_product_image' ) ) {
	/**
	 * Product image URL with parent fallback and placeholder.
	 *
	 * @param \WC_Product      $product  Product whose image is preferred.
	 * @param \WC_Product|null $fallback Parent product or null.
	 * @param string           $size     Registered image size (empty = setting).
	 * @return string
	 */
	function moreconvert_compare_product_image( $product, $fallback = null, $size = '' ) {
		$size     = $size ? $size : \MoreConvert\McCompare\Service\Catalog_Service::image_size();
		$image_id = $product->get_image_id();
		if ( ! $image_id && $fallback instanceof \WC_Product ) {
			$image_id = $fallback->get_image_id();
		}
		return $image_id ? (string) wp_get_attachment_image_url( $image_id, $size ) : wc_placeholder_img_src();
	}
}

if ( ! function_exists( 'moreconvert_compare_sidebar_active' ) ) {
	/**
	 * The sidebar has no dedicated switch: it exists whenever a configured
	 * action opens it (compare button behavior or menu/counter-link action).
	 *
	 * @return bool
	 */
	function moreconvert_compare_sidebar_active() {
		$behavior = (string) moreconvert_compare_get_option( 'compare_open_behavior', 'sticky' );
		$action   = (string) moreconvert_compare_get_option( 'menu_action', 'popup' );
		$active   = 'sidebar' === $behavior || 'sidebar' === $action;
		return (bool) apply_filters( 'moreconvert_compare_sidebar_active', $active );
	}
}

if ( ! function_exists( 'moreconvert_compare_sidebar_flags' ) ) {
	/**
	 * Sidebar row flags. The variation selector is mandatory while the
	 * add-to-cart button is shown, because buying requires a complete choice.
	 *
	 * @return array
	 */
	function moreconvert_compare_sidebar_flags() {
		$add_to_cart = moreconvert_compare_is_true( moreconvert_compare_get_option( 'sidebar_add_to_cart', '1' ) );
		$variations  = moreconvert_compare_is_true( moreconvert_compare_get_option( 'sidebar_variations', '1' ) );
		if ( $add_to_cart ) {
			$variations = true;
		}
		return array(
			'add_to_cart' => $add_to_cart,
			'variations'  => $variations,
			'stock'       => moreconvert_compare_is_true( moreconvert_compare_get_option( 'sidebar_stock', '1' ) ),
			'price'       => moreconvert_compare_is_true( moreconvert_compare_get_option( 'sidebar_price', '1' ) ),
		);
	}
}

if ( ! function_exists( 'moreconvert_compare_quick_fields' ) ) {
	/**
	 * Quick table sections, independent from the comparison table sections.
	 *
	 * @return array
	 */
	function moreconvert_compare_quick_fields() {
		return (array) apply_filters( 'moreconvert_compare_quick_fields_to_show', (array) moreconvert_compare_get_option( 'quick_table_fields', moreconvert_compare_default_fields() ) );
	}
}

if ( ! function_exists( 'moreconvert_compare_quick_fields_differ' ) ) {
	/**
	 * Does the quick table use a different section set than the comparison?
	 *
	 * @return bool
	 */
	function moreconvert_compare_quick_fields_differ() {
		$compare = (array) apply_filters( 'moreconvert_compare_fields_to_show', (array) moreconvert_compare_get_option( 'fields_to_show', moreconvert_compare_default_fields() ) );
		$quick   = moreconvert_compare_quick_fields();
		return (bool) ( array_diff( $compare, $quick ) || array_diff( $quick, $compare ) );
	}
}

if ( ! function_exists( 'moreconvert_compare_surface_allows_cart' ) ) {
	/**
	 * Per-surface add-to-cart gate. Each surface owns its own configuration.
	 *
	 * @param string $surface compare|sidebar|quick.
	 * @return bool
	 */
	function moreconvert_compare_surface_allows_cart( $surface = 'compare' ) {
		if ( 'sidebar' === $surface ) {
			return moreconvert_compare_is_true( moreconvert_compare_get_option( 'sidebar_add_to_cart', '1' ) );
		}
		if ( 'quick' === $surface ) {
			return in_array( 'add_to_cart', moreconvert_compare_quick_fields(), true );
		}
		return in_array( 'add_to_cart', (array) apply_filters( 'moreconvert_compare_fields_to_show', (array) moreconvert_compare_get_option( 'fields_to_show', moreconvert_compare_default_fields() ) ), true );
	}
}

if ( ! function_exists( 'moreconvert_compare_normalize_sidebar_options' ) ) {
	/**
	 * Drop the removed enable switch and force the variation selector on
	 * while the sidebar add-to-cart button is enabled.
	 *
	 * @return void
	 */
	function moreconvert_compare_normalize_sidebar_options() {
		$options = get_option( 'moreconvert_compare_options', array() );
		if ( ! isset( $options['compare'] ) || ! is_array( $options['compare'] ) ) {
			return;
		}
		$changed = false;
		if ( array_key_exists( 'sidebar_enable', $options['compare'] ) ) {
			unset( $options['compare']['sidebar_enable'] );
			$changed = true;
		}
		$cart = isset( $options['compare']['sidebar_add_to_cart'] ) ? $options['compare']['sidebar_add_to_cart'] : '1';
		$vars = isset( $options['compare']['sidebar_variations'] ) ? $options['compare']['sidebar_variations'] : '1';
		if ( moreconvert_compare_is_true( $cart ) && ! moreconvert_compare_is_true( $vars ) ) {
			$options['compare']['sidebar_variations'] = '1';
			$changed                                  = true;
		}
		if ( $changed ) {
			update_option( 'moreconvert_compare_options', $options );
		}
	}
}

if ( ! function_exists( 'moreconvert_compare_share_capability_ids' ) ) {
	/**
	 * Product ids unlocked by a live share capability.
	 *
	 * A share link is an explicit capability, not a discovery surface: the ids
	 * inside the snapshot stay readable (hidden products included) so the
	 * recipient sees exactly what the author shared. Ids outside the snapshot
	 * are never unlocked.
	 *
	 * @param string $raw Raw token.
	 * @return int[]
	 */
	function moreconvert_compare_share_capability_ids( $raw ) {
		$raw = (string) $raw;
		if ( 1 !== preg_match( '/^[a-f0-9]{32}$/', $raw ) ) {
			return array();
		}
		$snapshot = moreconvert_compare()->snapshots()->find_by_token( $raw );
		if ( ! $snapshot ) {
			return array();
		}
		$decoded = json_decode( (string) $snapshot['payload'], true );
		$items   = is_array( $decoded ) && isset( $decoded['items'] ) ? (array) $decoded['items'] : array();
		$ids     = array();
		foreach ( $items as $item ) {
			if ( is_array( $item ) && ! empty( $item['id'] ) ) {
				$ids[] = (int) $item['id'];
			}
		}
		return array_values( array_unique( array_filter( $ids ) ) );
	}
}
