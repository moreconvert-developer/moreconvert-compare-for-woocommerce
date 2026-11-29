<?php
/**
 * Variation datasets, tolerant local resolution and strict cart validation.
 *
 * The browser receives a compact dataset once and resolves every later
 * selection locally. Add to cart keeps the strict WooCommerce rules.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Service;

use MoreConvert\McCompare\Load_Compare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Variation_Service
 */
class Variation_Service {

	/**
	 * Container.
	 *
	 * @var Load_Compare
	 */
	private $plugin;

	/**
	 * Per-request dataset memo.
	 *
	 * @var array
	 */
	private $data_memo = array();

	/**
	 * Per-request attribute index memo.
	 *
	 * @var array
	 */
	private $index_memo = array();

	/**
	 * Constructor.
	 *
	 * @param Load_Compare $plugin Container.
	 */
	public function __construct( Load_Compare $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Sanitize an attribute payload. Keys must be attribute_* .
	 *
	 * @param array $raw Raw attributes.
	 * @return array
	 */
	public function sanitize_attributes( $raw ) {
		$out = array();
		if ( ! is_array( $raw ) ) {
			return $out;
		}
		foreach ( $raw as $key => $value ) {
			$key = sanitize_text_field( (string) $key );
			if ( 0 !== strpos( $key, 'attribute_' ) || is_array( $value ) ) {
				continue;
			}
			$out[ $key ] = sanitize_text_field( (string) $value );
		}
		return $out;
	}

	/**
	 * Normalize attributes against the parent variation attribute names.
	 *
	 * @param \WC_Product $product    Parent product.
	 * @param array       $attributes Raw attributes.
	 * @return array
	 */
	private function normalize( $product, array $attributes ) {
		$out = array();
		foreach ( array_keys( $product->get_variation_attributes() ) as $name ) {
			$out[ 'attribute_' . sanitize_title( $name ) ] = '';
		}
		foreach ( $attributes as $key => $value ) {
			if ( is_array( $value ) ) {
				continue;
			}
			$clean = 'attribute_' . sanitize_title( str_replace( 'attribute_', '', (string) $key ) );
			if ( array_key_exists( $clean, $out ) ) {
				$out[ $clean ] = sanitize_text_field( (string) $value );
			}
		}
		return $out;
	}

	/**
	 * Strict validation used by add to cart only.
	 *
	 * @param int   $product_id   Parent product id.
	 * @param int   $variation_id Variation id.
	 * @param array $attributes   Selected attributes.
	 * @return array|\WP_Error
	 */
	public function validate( $product_id, $variation_id, array $attributes ) {
		$parent = wc_get_product( $product_id );
		if ( ! $parent || ! $parent->is_type( 'variable' ) ) {
			return new \WP_Error( 'moreconvert_compare_variation', __( 'This product has no variations.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 400 ) );
		}
		if ( 'publish' !== $parent->get_status() ) {
			return new \WP_Error( 'moreconvert_compare_variation', __( 'This product is not available.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 400 ) );
		}
		$variation = $variation_id ? wc_get_product( $variation_id ) : null;
		if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
			return new \WP_Error( 'moreconvert_compare_variation', __( 'Invalid variation.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 400 ) );
		}
		if ( (int) $variation->get_parent_id() !== (int) $product_id ) {
			return new \WP_Error( 'moreconvert_compare_variation', __( 'The variation does not belong to this product.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 400 ) );
		}
		if ( 'publish' !== $variation->get_status() ) {
			return new \WP_Error( 'moreconvert_compare_variation', __( 'The selected variation is no longer available. Please choose again.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 409 ) );
		}
		$child = array();
		foreach ( $variation->get_attributes() as $var_key => $var_value ) {
			$child[ sanitize_title( str_replace( 'attribute_', '', (string) $var_key ) ) ] = (string) $var_value;
		}
		$normalized = array();
		foreach ( $parent->get_variation_attributes() as $attribute_name => $options ) {
			$name     = sanitize_title( str_replace( 'attribute_', '', (string) $attribute_name ) );
			$key      = 'attribute_' . $name;
			$value    = isset( $attributes[ $key ] ) ? (string) $attributes[ $key ] : '';
			$expected = isset( $child[ $name ] ) ? $child[ $name ] : '';
			// An "Any" variation attribute (empty stored value) accepts every choice,
			// including none: the explicit variation id already identifies the child.
			if ( '' === $expected ) {
				$normalized[ $key ] = $value;
				continue;
			}
			if ( '' === $value ) {
				return new \WP_Error( 'moreconvert_compare_variation', __( 'Please select every option before adding to the cart.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 400 ) );
			}
			if ( ! $this->same_value( $expected, $value ) ) {
				return new \WP_Error( 'moreconvert_compare_variation', __( 'The selected options do not match this variation.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 400 ) );
			}
			// Always forward the canonical variation value to the WooCommerce cart API.
			$normalized[ $key ] = $expected;
		}
		return array(
			'variation'  => $variation,
			'attributes' => $normalized,
		);
	}

	/**
	 * Tolerant attribute value comparison (case, spacing, url-encoding).
	 *
	 * @param string $a Stored value.
	 * @param string $b Selected value.
	 * @return bool
	 */
	private function same_value( $a, $b ) {
		$a = (string) $a;
		$b = (string) $b;
		if ( $a === $b ) {
			return true;
		}
		$norm = static function ( $value ) {
			$value = rawurldecode( (string) $value );
			$value = function_exists( 'mb_strtolower' ) ? mb_strtolower( $value, 'UTF-8' ) : strtolower( $value );
			return preg_replace( '/\s+/u', ' ', trim( $value ) );
		};
		if ( $norm( $a ) === $norm( $b ) ) {
			return true;
		}
		// The symbol-insensitive tier must never merge distinct numeric
		// values such as "3.5" vs "35" (or term slugs "3-5" vs "35").
		if ( ! preg_match( '/\p{L}/u', $a ) || ! preg_match( '/\p{L}/u', $b ) ) {
			return false;
		}
		$loose = static function ( $value ) use ( $norm ) {
			return preg_replace( '/[^\p{L}\p{N}]+/u', '', $norm( $value ) );
		};
		$la    = $loose( $a );
		if ( '' === $la || $la !== $loose( $b ) ) {
			return false;
		}
		// The digit runs must match too: "3.5cm" and "35cm" both contain letters,
		// so the letter guard above lets them through and the loose tier would
		// otherwise merge two different numeric values.
		$digits = static function ( $value ) use ( $norm ) {
			preg_match_all( '/\d+/', $norm( $value ), $matches );
			return implode( '|', $matches[0] );
		};
		return $digits( $a ) === $digits( $b );
	}

	/**
	 * Cached attribute index of the published children.
	 *
	 * @param \WC_Product $product Parent product.
	 * @return array
	 */
	private function variation_index( $product ) {
		$id = (int) $product->get_id();
		if ( isset( $this->index_memo[ $id ] ) ) {
			return $this->index_memo[ $id ];
		}
		$cache = $this->plugin->cache();
		$key   = 'vindex_' . $id;
		$hit   = $cache->get( $key );
		if ( false !== $hit ) {
			$this->index_memo[ $id ] = $hit;
			return $hit;
		}
		$index = array();
		/**
		 * Reuse the compact dataset when it was already built this
		 * request instead of walking the children a second time.
		 */
		$memo = array();
		if ( ! empty( $this->data_memo[ $id ] ) ) {
			$memo = $this->data_memo[ $id ];
		} elseif ( ! empty( $this->data_memo[ 'full_' . $id ] ) ) {
			$memo = $this->data_memo[ 'full_' . $id ];
		}
		if ( $memo ) {
			foreach ( $memo as $entry ) {
				$attrs = array();
				foreach ( $entry['attributes'] as $name => $value ) {
					$attrs[ sanitize_title( str_replace( 'attribute_', '', (string) $name ) ) ] = (string) $value;
				}
				$index[ (int) $entry['variation_id'] ] = $attrs;
			}
		} else {
			foreach ( $product->get_children() as $child_id ) {
				$child = wc_get_product( $child_id );
				if ( ! $child || ! $child->is_type( 'variation' ) || 'publish' !== $child->get_status() ) {
					continue;
				}
				$attrs = array();
				foreach ( $child->get_attributes() as $name => $value ) {
					$attrs[ sanitize_title( str_replace( 'attribute_', '', (string) $name ) ) ] = (string) $value;
				}
				$index[ (int) $child_id ] = $attrs;
			}
		}
		$cache->set( $key, $index );
		$this->index_memo[ $id ] = $index;
		return $index;
	}

	/**
	 * Does a variation match every non-empty selected attribute?
	 *
	 * @param \WC_Product_Variation $variation  Variation.
	 * @param array                 $attributes Normalized attributes.
	 * @return bool
	 */
	private function variation_matches( $variation, array $attributes ) {
		$child = array();
		foreach ( $variation->get_attributes() as $key => $value ) {
			$child[ sanitize_title( str_replace( 'attribute_', '', (string) $key ) ) ] = (string) $value;
		}
		foreach ( $attributes as $key => $value ) {
			if ( '' === $value ) {
				continue;
			}
			$name     = sanitize_title( str_replace( 'attribute_', '', $key ) );
			$expected = isset( $child[ $name ] ) ? $child[ $name ] : '';
			if ( '' !== $expected && ! $this->same_value( $expected, $value ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Find a unique variation for a partial selection.
	 *
	 * @param \WC_Product $product    Parent product.
	 * @param array       $attributes Normalized attributes.
	 * @return \WC_Product_Variation|null
	 */
	private function match_variation( $product, array $attributes ) {
		$chosen = 0;
		foreach ( $attributes as $value ) {
			if ( '' !== $value ) {
				++$chosen;
			}
		}
		if ( 0 === $chosen ) {
			return null;
		}
		$best_id    = 0;
		$best_score = -1;
		foreach ( $this->variation_index( $product ) as $child_id => $child_attrs ) {
			$ok    = true;
			$score = 0;
			foreach ( $attributes as $key => $value ) {
				if ( '' === $value ) {
					continue;
				}
				$name     = sanitize_title( str_replace( 'attribute_', '', $key ) );
				$expected = isset( $child_attrs[ $name ] ) ? $child_attrs[ $name ] : '';
				if ( '' === $expected ) {
					continue; // "Any" value matches everything.
				}
				if ( ! $this->same_value( $expected, $value ) ) {
					$ok = false;
					break;
				}
				++$score;
			}
			if ( $ok && $score > $best_score ) {
				$best_id    = (int) $child_id;
				$best_score = $score;
			}
		}
		if ( ! $best_id ) {
			return null;
		}
		$variation = wc_get_product( $best_id );
		return ( $variation && $variation->is_type( 'variation' ) ) ? $variation : null;
	}

	/**
	 * Best-effort resolution. Never blocks the comparison table.
	 *
	 * @param int   $product_id   Parent product id.
	 * @param int   $variation_id Candidate variation id.
	 * @param array $attributes   Selected attributes.
	 * @return array
	 */
	public function resolve( $product_id, $variation_id, array $attributes ) {
		$product = wc_get_product( $product_id );
		$out     = array(
			'variation'  => null,
			'attributes' => array(),
			'state'      => 'not_applicable',
			'message'    => '',
		);
		if ( ! $product || ! $product->is_type( 'variable' ) ) {
			return $out;
		}
		$attrs             = $this->normalize( $product, $attributes );
		$out['attributes'] = $attrs;
		$required          = count( $product->get_variation_attributes() );
		$chosen            = 0;
		foreach ( $attrs as $value ) {
			if ( '' !== $value ) {
				++$chosen;
			}
		}
		$variation = null;
		$invalid   = false;
		$exact     = false;
		if ( $variation_id ) {
			$candidate = wc_get_product( (int) $variation_id );
			if ( $candidate && $candidate->is_type( 'variation' )
				&& (int) $candidate->get_parent_id() === (int) $product_id
				&& 'publish' === $candidate->get_status()
				&& $this->variation_matches( $candidate, $attrs ) ) {
				$variation = $candidate;
				$exact     = true;
			} else {
				$invalid = true;
			}
		}
		if ( ! $variation ) {
			$variation = $this->match_variation( $product, $attrs );
		}
		// An explicit variation id is a complete choice: fill the canonical attribute values.
		if ( $variation && $exact ) {
			foreach ( $variation->get_attributes() as $var_key => $var_value ) {
				$name = 'attribute_' . sanitize_title( str_replace( 'attribute_', '', (string) $var_key ) );
				if ( isset( $out['attributes'][ $name ] ) && '' === $out['attributes'][ $name ] && '' !== $var_value ) {
					$out['attributes'][ $name ] = (string) $var_value;
				}
			}
		}
		$out['variation'] = $variation;
		if ( $variation && ( $exact || $chosen >= $required || 0 === $required ) ) {
			$out['state'] = 'complete';
		} elseif ( $variation ) {
			$out['state']   = 'partial';
			$out['message'] = moreconvert_compare_get_option( 'variation_partial_text', __( 'Showing the closest matching variation. Choose every option to add it to the cart.', 'moreconvert-compare-for-woocommerce' ) );
		} elseif ( $invalid ) {
			$out['state']   = 'invalid';
			$out['message'] = moreconvert_compare_get_option( 'variation_invalid_text', __( 'That combination is unavailable. All other specifications are still shown.', 'moreconvert-compare-for-woocommerce' ) );
		} else {
			$out['state']   = 'incomplete';
			$out['message'] = moreconvert_compare_get_option( 'variation_incomplete_text', __( 'Choose options to fill the variation-specific values.', 'moreconvert-compare-for-woocommerce' ) );
		}
		return $out;
	}


	/**
	 * Short human readable variation label ("Red, L").
	 *
	 * @param \WC_Product_Variation $variation Variation.
	 * @return string
	 */
	public function variation_label( $variation ) {
		if ( ! $variation instanceof \WC_Product_Variation ) {
			return '';
		}
		$label = function_exists( 'wc_get_formatted_variation' ) ? wc_get_formatted_variation( $variation, true, false ) : '';
		$label = trim( wp_strip_all_tags( (string) $label ) );
		if ( '' !== $label ) {
			return $label;
		}
		$parts = array();
		foreach ( $variation->get_attributes() as $name => $value ) {
			if ( '' === $value ) {
				continue;
			}
			$parts[] = (string) $value;
		}
		return implode( ', ', $parts );
	}

	/**
	 * Canonical default variation attributes defined in the product editor.
	 *
	 * @param \WC_Product $product Parent product.
	 * @return array
	 */
	private function default_attributes( $product ) {
		if ( ! $product->is_type( 'variable' ) || ! method_exists( $product, 'get_default_attributes' ) ) {
			return array();
		}
		$defaults = (array) $product->get_default_attributes( 'view' );
		$out      = array();
		foreach ( array_keys( $product->get_variation_attributes() ) as $name ) {
			$short = sanitize_title( str_replace( 'attribute_', '', (string) $name ) );
			$key   = 'attribute_' . $short;
			$value = '';
			if ( isset( $defaults[ $short ] ) ) {
				$value = (string) $defaults[ $short ];
			} elseif ( isset( $defaults[ $key ] ) ) {
				$value = (string) $defaults[ $key ];
			}
			$out[ $key ] = sanitize_text_field( $value );
		}
		return $out;
	}
	/**
	 * Variation selector markup. Uses a cheap children check.
	 *
	 * @param \WC_Product $product Parent product.
	 * @return string
	 */
	public function selector_html( $product ) {
		if ( ! $product->is_type( 'variable' ) ) {
			return '';
		}
		$children = $product->get_children();
		$style    = (string) moreconvert_compare_get_option( 'variation_selector_style', 'compact' );
		if ( 'combination' === $style ) {
			$cap = (int) apply_filters( 'moreconvert_compare_combination_max', min( $this->dataset_cap(), 100 ) );
			if ( count( $children ) <= max( 1, $cap ) ) {
				$markup = $this->combination_html( $product, $children );
				if ( '' !== $markup ) {
					return $markup;
				}
			}
		}
		return (string) moreconvert_compare_get_template(
			'moreconvert-compare-variation-html.php',
			array(
				'product'                  => $product,
				'attributes'               => $product->get_variation_attributes(),
				'has_available_variations' => (bool) $children,
				'clear_text'               => moreconvert_compare_get_option( 'variation_clear_text', __( 'Clear', 'moreconvert-compare-for-woocommerce' ) ),
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce core filter, reused on purpose.
				'outofstock_message'       => apply_filters( 'woocommerce_out_of_stock_message', __( 'This product is currently out of stock and unavailable.', 'moreconvert-compare-for-woocommerce' ) ),
			),
			true
		);
	}

	/**
	 * One native select listing every published combination.
	 *
	 * @param \WC_Product $product  Parent product.
	 * @param int[]       $children Variation ids.
	 * @return string
	 */
	private function combination_html( $product, $children ) {
		$options = array();
		foreach ( (array) $children as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation || ! $variation->is_type( 'variation' ) || 'publish' !== $variation->get_status() ) {
				continue;
			}
			$label                      = $this->variation_label( $variation );
			$options[ (int) $child_id ] = '' !== $label ? $label : sprintf(
				/* translators: %d: variation id. */
				__( 'Variation #%d', 'moreconvert-compare-for-woocommerce' ),
				(int) $child_id
			);
		}
		if ( ! $options ) {
			return '';
		}
		return (string) moreconvert_compare_get_template(
			'moreconvert-compare-variation-combination.php',
			array(
				'product'     => $product,
				'options'     => $options,
				'placeholder' => moreconvert_compare_get_option( 'variation_combination_text', __( 'Choose a variation', 'moreconvert-compare-for-woocommerce' ) ),
				'clear_text'  => moreconvert_compare_get_option( 'variation_clear_text', __( 'Clear', 'moreconvert-compare-for-woocommerce' ) ),
			),
			true
		);
	}

	/**
	 * Dataset cap. Above it the browser asks the server to resolve.
	 *
	 * @return int
	 */
	private function dataset_cap() {
		return (int) apply_filters( 'moreconvert_compare_dataset_max', (int) moreconvert_compare_get_option( 'dataset_max', 300 ) );
	}

	/**
	 * Compact per-variation dataset for instant client-side updates.
	 *
	 * @param \WC_Product $product Parent product.
	 * @param bool        $force   Ignore the soft cap.
	 * @return array
	 */
	private function dataset( $product, $force = false ) {
		if ( ! $product->is_type( 'variable' ) ) {
			return array();
		}
		$id       = (int) $product->get_id();
		$memo_key = ( $force ? 'full_' : '' ) . $id;
		if ( isset( $this->data_memo[ $memo_key ] ) ) {
			return $this->data_memo[ $memo_key ];
		}
		$children = $product->get_children();
		if ( ! $force && count( $children ) > $this->dataset_cap() ) {
			$this->data_memo[ $memo_key ] = array();
			return array();
		}
		$cache = $this->plugin->cache();
		$key   = ( $force ? 'vdatafull_' : 'vdata_' ) . $id;
		$hit   = $cache->get( $key );
		if ( false !== $hit ) {
			$this->data_memo[ $memo_key ] = $hit;
			return $hit;
		}
		$image_size    = Catalog_Service::image_size();
		$quick_differs = moreconvert_compare_quick_fields_differ();
		$data          = array();
		foreach ( $children as $child_id ) {
			$variation = wc_get_product( $child_id );
			if ( ! $variation || ! $variation->is_type( 'variation' ) || 'publish' !== $variation->get_status() ) {
				continue;
			}
			$attrs = array();
			foreach ( $variation->get_attributes() as $name => $value ) {
				$attrs[ 'attribute_' . sanitize_title( str_replace( 'attribute_', '', (string) $name ) ) ] = (string) $value;
			}
			$entry = array(
				'variation_id'   => (int) $variation->get_id(),
				'attributes'     => $attrs,
				'label'          => $this->variation_label( $variation ),
				'image'          => moreconvert_compare_product_image( $variation, $product, $image_size ),
				'price_html'     => $variation->get_price_html(),
				'sku'            => $variation->get_sku(),
				'stock_html'     => wc_get_stock_html( $variation ),
				'is_purchasable' => $variation->is_purchasable() && $variation->is_in_stock(),
				'values'         => $this->plugin->fields()->variation_values( 0, $product, $variation ),
			);
			if ( $quick_differs ) {
				$entry['quick_values'] = $this->plugin->fields()->variation_values( 0, $product, $variation, 'quick' );
			}
			$data[] = $entry;
		}
		$cache->set( $key, $data );
		$this->data_memo[ $memo_key ] = $data;
		return $data;
	}

	/**
	 * Full variation dataset, fetched once when a product joins the list so
	 * every later variation change is resolved in the browser.
	 *
	 * @param int  $product_id   Parent product id.
	 * @param bool $allow_hidden Capability bypass (live share token).
	 * @return array|\WP_Error
	 */
	public function full_dataset( $product_id, $allow_hidden = false ) {
		$product = moreconvert_compare_parent_product( $product_id );
		if ( is_wp_error( $product ) ) {
			return $product;
		}
		// Hidden products stay out of the full dataset.
		if ( ! moreconvert_compare_is_discoverable( $product, $allow_hidden ) ) {
			return new \WP_Error( 'moreconvert_compare_product', __( 'Product not found.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 404 ) );
		}
		$product_id = (int) $product->get_id();
		if ( ! $product->is_type( 'variable' ) ) {
			return array(
				'id'             => (int) $product_id,
				'attributes'     => array(),
				'variation_data' => array(),
				'needs_resolve'  => false,
			);
		}
		$hard_cap = (int) apply_filters( 'moreconvert_compare_full_dataset_max', 2000 );
		$too_big  = count( $product->get_children() ) > max( 1, $hard_cap );
		return array(
			'id'             => (int) $product->get_id(),
			'attributes'     => $this->normalize( $product, array() ),
			'variation_data' => $too_big ? array() : $this->dataset( $product, true ),
			'needs_resolve'  => $too_big,
			'version'        => moreconvert_compare_catalog_version(),
			'nonce'          => wp_create_nonce( 'wp_rest' ),
		);
	}

	/**
	 * Full read-only product payload for the browser catalog.
	 *
	 * @param int  $product_id   Product id.
	 * @param bool $allow_hidden Capability bypass (live share token).
	 * @return array|\WP_Error
	 */
	public function product_payload( $product_id, $allow_hidden = false ) {
		$product = moreconvert_compare_parent_product( $product_id );
		if ( is_wp_error( $product ) ) {
			return $product;
		}
		$product_id = (int) $product->get_id();
		// Hidden products must not enter the public comparison catalog (discovery surfaces only;
		// direct purchase/share of hidden products keeps native WooCommerce behavior).
		if ( ! moreconvert_compare_is_discoverable( $product, $allow_hidden ) ) {
			return new \WP_Error( 'moreconvert_compare_product', __( 'Product not found.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 404 ) );
		}
		$is_variable  = $product->is_type( 'variable' );
		$image_size   = Catalog_Service::image_size();
		$image_id     = $product->get_image_id();
		$image        = moreconvert_compare_product_image( $product, null, $image_size );
		$image_srcset = $image_id ? (string) wp_get_attachment_image_srcset( $image_id, $image_size ) : '';
		$price_html   = $product->get_price_html();
		$sku          = $product->get_sku();
		$stock_html   = wc_get_stock_html( $product );
		$cats         = array();
		foreach ( $this->plugin->scope()->categories( $product_id ) as $term_id ) {
			$cats[] = array(
				'id'   => (int) $term_id,
				'name' => $this->plugin->scope()->label( $term_id ),
			);
		}
		$children       = $is_variable ? $product->get_children() : array();
		$quick_differs  = moreconvert_compare_quick_fields_differ();
		$compare_fields = (array) apply_filters( 'moreconvert_compare_fields_to_show', (array) moreconvert_compare_get_option( 'fields_to_show', moreconvert_compare_default_fields() ) );
		$quick_fields   = moreconvert_compare_quick_fields();
		$sidebar_flags  = moreconvert_compare_sidebar_flags();
		$need_selector  = in_array( 'variations_p', $compare_fields, true )
			|| in_array( 'variations_p', $quick_fields, true )
			|| ( moreconvert_compare_sidebar_active() && $sidebar_flags['variations'] );
		$payload        = array(
			'id'                 => (int) $product_id,
			'title'              => $product->get_name(),
			'url'                => get_permalink( $product_id ),
			'type'               => $product->get_type(),
			'image'              => $image,
			'image_srcset'       => $image_srcset,
			'price_html'         => $price_html,
			'sku'                => $sku,
			'stock_html'         => $stock_html,
			'is_purchasable'     => ! $is_variable && $product->is_purchasable() && $product->is_in_stock(),
			'has_variations'     => $is_variable,
			'cats'               => $cats,
			'terms'              => Catalog_Service::product_terms( $product_id ),
			'attributes'         => $is_variable ? $this->normalize( $product, array() ) : array(),
			'default_attributes' => $is_variable ? $this->default_attributes( $product ) : array(),
			'html_variations'    => $need_selector ? $this->selector_html( $product ) : '',
			'parent'             => array(
				'image'        => $image,
				'image_srcset' => $image_srcset,
				'price_html'   => $price_html,
				'sku'          => $sku,
				'stock_html'   => $stock_html,
			),
			'values'             => $this->plugin->fields()->values_for( 0, $product, null, 'not_applicable' ),
			'variation_data'     => $this->dataset( $product ),
			'needs_resolve'      => $is_variable && count( $children ) > $this->dataset_cap(),
		);
		if ( $quick_differs ) {
			$payload['quick_values'] = $this->plugin->fields()->values_for( 0, $product, null, 'not_applicable', 'quick' );
		}
		/**
		 * Filter the catalog payload of a product.
		 *
		 * @param array       $payload Payload.
		 * @param \WC_Product $product Product.
		 */
		return apply_filters( 'moreconvert_compare_product_data', $payload, $product );
	}

	/**
	 * Server-side selection payload (only used above the dataset cap).
	 *
	 * @param int   $product_id   Product id.
	 * @param int   $variation_id Variation id.
	 * @param array $attributes   Attributes.
	 * @param bool  $allow_hidden Capability bypass (live share token).
	 * @return array|\WP_Error
	 */
	public function selection_payload( $product_id, $variation_id, array $attributes, $allow_hidden = false ) {
		$product = wc_get_product( $product_id );
		if ( ! $product || 'publish' !== $product->get_status() ) {
			return new \WP_Error( 'moreconvert_compare_product', __( 'Product not found.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 404 ) );
		}
		// Hidden products stay out of selection payloads.
		if ( ! moreconvert_compare_is_discoverable( $product, $allow_hidden ) ) {
			return new \WP_Error( 'moreconvert_compare_product', __( 'Product not found.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 404 ) );
		}
		$resolved  = $this->resolve( $product_id, $variation_id, $attributes );
		$variation = $resolved['variation'];
		$target    = $variation ? $variation : $product;
		$state     = $resolved['state'];
		$payload   = array(
			'id'                  => (int) $product_id,
			'variation_id'        => $variation ? (int) $variation->get_id() : null,
			'variation_label'     => $variation ? $this->variation_label( $variation ) : '',
			'selected_attributes' => $resolved['attributes'],
			'selection_state'     => $state,
			'selection_message'   => $resolved['message'],
			'image'               => moreconvert_compare_product_image( $target, $product, Catalog_Service::image_size() ),
			'price_html'          => $target->get_price_html(),
			'sku'                 => $target->get_sku(),
			'stock_html'          => wc_get_stock_html( $target ),
			'is_purchasable'      => $variation && 'complete' === $state && $variation->is_purchasable() && $variation->is_in_stock(),
			'values'              => $this->plugin->fields()->values_for( 0, $product, $variation, $state ),
		);
		if ( moreconvert_compare_quick_fields_differ() ) {
			$payload['quick_values'] = $this->plugin->fields()->values_for( 0, $product, $variation, $state, 'quick' );
		}
		return $payload;
	}
}
