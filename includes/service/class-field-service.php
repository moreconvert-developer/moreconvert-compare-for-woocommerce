<?php
/**
 * Comparison rows derived from real WooCommerce product data.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Service;

use MoreConvert\McCompare\Load_Compare;
use MoreConvert\McCompare\Domain\Comparison_Rules;
use MoreConvert\McCompare\Provider\Attribute_Provider;
use MoreConvert\McCompare\Provider\Core_Provider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Field_Service
 */
class Field_Service {
	/**
	 * Core identifiers that follow the selected variation.
	 *
	 * @var string[]
	 */
	private $variation_core = array( 'price', 'sku', 'stock', 'weight', 'dimensions', 'short_description' );

	/**
	 * Container.
	 *
	 * @var Load_Compare
	 */
	private $plugin;

	/**
	 * Provider registry.
	 *
	 * @var array|null
	 */
	private $providers = null;

	/**
	 * Excluded attributes memo.
	 *
	 * @var array|null
	 */
	private $excluded = null;

	/**
	 * Definitions memo.
	 *
	 * @var array
	 */
	private $definitions_memo = array();

	/**
	 * Constructor.
	 *
	 * @param Load_Compare $plugin Container.
	 */
	public function __construct( Load_Compare $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Provider registry.
	 *
	 * @return array
	 */
	public function providers() {
		if ( null === $this->providers ) {
			$providers = array( new Attribute_Provider(), new Core_Provider() );
			/**
			 * Register custom comparison value readers.
			 *
			 * @param array $providers Provider instances implementing Field_Provider.
			 */
			$providers = apply_filters( 'moreconvert_compare_field_providers', $providers );
			$map       = array();
			foreach ( (array) $providers as $provider ) {
				if ( $provider instanceof \MoreConvert\McCompare\Provider\Field_Provider ) {
					$map[ $provider->id() ] = $provider;
				}
			}
			$this->providers = $map;
		}
		return $this->providers;
	}

	/**
	 * Get a provider.
	 *
	 * @param string $id Provider id.
	 * @return object|null
	 */
	public function provider( $id ) {
		$providers = $this->providers();
		return isset( $providers[ $id ] ) ? $providers[ $id ] : null;
	}

	/**
	 * Enabled table sections.
	 *
	 * @param string $context compare|quick.
	 * @return array
	 */
	private function sections( $context = 'compare' ) {
		if ( 'quick' === $context ) {
			return moreconvert_compare_quick_fields();
		}
		return (array) apply_filters( 'moreconvert_compare_fields_to_show', (array) moreconvert_compare_get_option( 'fields_to_show', moreconvert_compare_default_fields() ) );
	}

	/**
	 * Excluded attribute slugs.
	 *
	 * @return string[]
	 */
	private function excluded_attributes() {
		if ( null === $this->excluded ) {
			$raw            = (array) moreconvert_compare_get_option( 'excluded_attributes', array() );
			$this->excluded = array_values( array_filter( array_map( 'sanitize_title', $raw ) ) );
		}
		return $this->excluded;
	}

	/**
	 * Real attributes of a product: slug => label.
	 *
	 * @param \WC_Product $product Product.
	 * @return array
	 */
	private function product_attributes( $product ) {
		$out = array();
		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! is_object( $attribute ) || ! method_exists( $attribute, 'get_name' ) ) {
				continue;
			}
			$is_variation = method_exists( $attribute, 'get_variation' ) && $attribute->get_variation();
			$is_visible   = method_exists( $attribute, 'get_visible' ) && $attribute->get_visible();
			if ( ! $is_visible && ! $is_variation ) {
				continue;
			}
			$name         = (string) $attribute->get_name();
			$slug         = sanitize_title( $name );
			$label        = function_exists( 'wc_attribute_label' ) ? wc_attribute_label( $name, $product ) : $name;
			$out[ $slug ] = '' !== trim( (string) $label ) ? $label : $name;
		}
		return $out;
	}
	/**
	 * Row definitions for a product (memoized per request).
	 *
	 * $category_id is always 0 in the free client-first flow; it is kept
	 * because it is passed to the moreconvert_compare_field_definitions
	 * filter and consumed by the premium add-on.
	 *
	 * @param int              $category_id Anchor category id.
	 * @param \WC_Product|null $product     Product.
	 * @param string           $context     compare|quick.
	 * @return array
	 *
	 * @reserved-for-premium Anchor category for premium/server field definitions.
	 */
	public function definitions( $category_id, $product = null, $context = 'compare' ) {
		$memo_key = ( $product instanceof \WC_Product ? (int) $product->get_id() : 0 ) . ':' . (int) $category_id . ':' . $context;
		if ( isset( $this->definitions_memo[ $memo_key ] ) ) {
			return $this->definitions_memo[ $memo_key ];
		}
		$sections = $this->sections( $context );
		$out      = array();
		$core     = array(
			'weight'            => array(
				'label'  => moreconvert_compare_get_option( 'weight_text', __( 'Weight', 'moreconvert-compare-for-woocommerce' ) ),
				'format' => 'weight',
				'type'   => 'number',
			),
			'dimensions'        => array(
				'label'  => moreconvert_compare_get_option( 'dimensions_text', __( 'Dimensions', 'moreconvert-compare-for-woocommerce' ) ),
				'format' => '',
				'type'   => 'string',
			),
			'reviews'           => array(
				'label'  => moreconvert_compare_get_option( 'reviews_text', __( 'Reviews', 'moreconvert-compare-for-woocommerce' ) ),
				'format' => 'integer',
				'type'   => 'number',
			),
			'short_description' => array(
				'label'  => moreconvert_compare_get_option( 'short_description_text', __( 'Description', 'moreconvert-compare-for-woocommerce' ) ),
				'format' => '',
				'type'   => 'string',
			),
		);
		$order    = 10;
		foreach ( $core as $identifier => $meta ) {
			if ( ! in_array( $identifier, $sections, true ) ) {
				continue;
			}
			$out[]  = array(
				'field_key'         => $identifier,
				'field_source'      => 'core',
				'source_identifier' => $identifier,
				'display_label'     => $meta['label'],
				'data_type'         => $meta['type'],
				'display_format'    => $meta['format'],
				'unit'              => '',
				'display_order'     => $order,
				'show_if_empty'     => false,
				'field_config'      => array(),
			);
			$order += 10;
		}
		if ( $product instanceof \WC_Product && in_array( 'attributes_p', $sections, true ) ) {
			$excluded = $this->excluded_attributes();
			foreach ( $this->product_attributes( $product ) as $slug => $label ) {
				if ( in_array( $slug, $excluded, true ) ) {
					continue;
				}
				$out[] = array(
					'field_key'         => 'attr_' . $slug,
					'field_source'      => 'attribute',
					'source_identifier' => $slug,
					'display_label'     => $label,
					'data_type'         => 'string',
					'display_format'    => '',
					'unit'              => '',
					'display_order'     => 1000,
					'show_if_empty'     => false,
					'field_config'      => array(),
				);
			}
		}
		/**
		 * Filter the auto-generated comparison rows.
		 *
		 * @param array            $out         Row definitions.
		 * @param int              $category_id Anchor category id.
		 * @param \WC_Product|null $product     Product.
		 * @param string           $context     compare|quick.
		 */
		$out                                 = apply_filters( 'moreconvert_compare_field_definitions', $out, $category_id, $product, $context );
		$this->definitions_memo[ $memo_key ] = $out;
		return $out;
	}

	/**
	 * Is this row driven by the variation choice?
	 *
	 * @param array $definition      Row definition.
	 * @param array $variation_names Sanitized variation attribute names.
	 * @return bool
	 */
	private function is_variation_dependent( array $definition, array $variation_names ) {
		$source     = isset( $definition['field_source'] ) ? $definition['field_source'] : '';
		$identifier = isset( $definition['source_identifier'] ) ? (string) $definition['source_identifier'] : '';
		$config     = isset( $definition['field_config'] ) && is_array( $definition['field_config'] ) ? $definition['field_config'] : array();
		if ( ! empty( $config['variation_only'] ) ) {
			return true;
		}
		if ( 'core' === $source ) {
			return in_array( $identifier, $this->variation_core, true );
		}
		if ( 'attribute' === $source ) {
			return in_array( sanitize_title( $identifier ), $variation_names, true );
		}
		return false;
	}

	/**
	 * Read a raw value through its provider.
	 *
	 * @param array            $definition Row definition.
	 * @param \WC_Product      $product    Parent product.
	 * @param \WC_Product|null $variation  Variation.
	 * @return mixed
	 */
	private function read_value( array $definition, $product, $variation ) {
		$provider = $this->provider( $definition['field_source'] );
		if ( ! $provider ) {
			return null;
		}
		$config = is_array( $definition['field_config'] ) ? $definition['field_config'] : array();
		if ( ! isset( $config['fallback_to_parent'] ) ) {
			$config['fallback_to_parent'] = moreconvert_compare_is_true( moreconvert_compare_get_option( 'variation_fallback_parent', '1' ) );
		}
		try {
			return $provider->read( $product, $variation, $definition['source_identifier'], $config );
		} catch ( \Throwable $e ) {
			return null;
		}
	}

	/**
	 * Variation attribute names of a product.
	 *
	 * @param \WC_Product $product Product.
	 * @return array
	 */
	private function variation_names( $product ) {
		$names = array();
		if ( $product->is_type( 'variable' ) ) {
			foreach ( array_keys( $product->get_variation_attributes() ) as $name ) {
				$names[] = sanitize_title( str_replace( 'attribute_', '', (string) $name ) );
			}
		}
		return $names;
	}

	/**
	 * Values of every row for a product.
	 *
	 * @param int              $category_id Anchor category id.
	 * @param \WC_Product      $product     Parent product.
	 * @param \WC_Product|null $variation   Selected variation.
	 * @param string           $selection   Selection state.
	 * @param string           $context     compare|quick.
	 * @return array[]
	 *
	 * @reserved-for-premium $selection is consumed by the premium server-side
	 *                       renderer (incomplete/partial states).
	 */
	public function values_for( $category_id, $product, $variation = null, $selection = 'not_applicable', $context = 'compare' ) {
		$is_variable = $product->is_type( 'variable' );
		$names       = $this->variation_names( $product );
		$out         = array();
		foreach ( $this->definitions( $category_id, $product, $context ) as $definition ) {
			$variation_driven = $this->is_variation_dependent( $definition, $names );
			$pending          = $is_variable && null === $variation && $variation_driven;
			$raw              = $pending ? null : $this->read_value( $definition, $product, $variation );
			$normalized       = $this->normalize( $raw, $definition['data_type'] );
			$out[]            = array(
				'key'              => $definition['field_key'],
				'label'            => '' !== $definition['display_label'] ? $definition['display_label'] : $definition['field_key'],
				'display_value'    => $this->format( $raw, $normalized, $definition ),
				'normalized_value' => $normalized,
				'order'            => (int) $definition['display_order'],
				'show_if_empty'    => (bool) $definition['show_if_empty'],
				'pending'          => $pending,
				'variation_driven' => $variation_driven,
			);
		}
		return $out;
	}

	/**
	 * Variation-driven values only (shipped inside the dataset).
	 *
	 * @param int                   $category_id Anchor category id.
	 * @param \WC_Product           $product     Parent product.
	 * @param \WC_Product_Variation $variation   Variation.
	 * @param string                $context     compare|quick.
	 * @return array
	 */
	public function variation_values( $category_id, $product, $variation, $context = 'compare' ) {
		$names = $this->variation_names( $product );
		$out   = array();
		foreach ( $this->definitions( $category_id, $product, $context ) as $definition ) {
			if ( ! $this->is_variation_dependent( $definition, $names ) ) {
				continue;
			}
			$raw                             = $this->read_value( $definition, $product, $variation );
			$normalized                      = $this->normalize( $raw, $definition['data_type'] );
			$out[ $definition['field_key'] ] = array(
				'display_value'    => $this->format( $raw, $normalized, $definition ),
				'normalized_value' => $normalized,
			);
		}
		return $out;
	}

	/**
	 * Normalize a raw value for difference detection.
	 *
	 * @param mixed  $raw       Raw value.
	 * @param string $data_type Data type.
	 * @return string|null
	 */
	public function normalize( $raw, $data_type = 'string' ) {
		if ( null === $raw || '' === $raw ) {
			return null;
		}
		$value = is_scalar( $raw ) ? (string) $raw : wp_json_encode( $raw );
		if ( 'number' === $data_type && is_numeric( $value ) ) {
			return (string) ( 0 + $value );
		}
		return trim( $value );
	}
	/**
	 * Format a value for display.
	 *
	 * Reserved for premium: the price/boolean/number branches are unused by
	 * the built-in rows but are the display contract for custom/premium
	 * field providers.
	 *
	 * @param mixed $raw        Raw value.
	 * @param mixed $normalized Normalized value.
	 * @param array $definition Row definition.
	 * @return string
	 */
	public function format( $raw, $normalized, array $definition ) {
		if ( Comparison_Rules::is_empty_value( $raw ) ) {
			return '';
		}
		$format = $definition['display_format'];
		$unit   = $definition['unit'];
		if ( 'weight' === $format && function_exists( 'wc_format_weight' ) ) {
			return wc_format_weight( $raw );
		}
		if ( 'price' === $format && function_exists( 'wc_price' ) ) {
			return wc_price( $raw );
		}
		if ( 'boolean' === $format ) {
			return moreconvert_compare_is_true( $raw ) ? __( 'Yes', 'moreconvert-compare-for-woocommerce' ) : __( 'No', 'moreconvert-compare-for-woocommerce' );
		}
		if ( 'integer' === $format && is_numeric( $normalized ) ) {
			return number_format_i18n( (float) $normalized, 0 );
		}
		if ( 'number' === $format && is_numeric( $normalized ) ) {
			return number_format_i18n( (float) $normalized, 2 );
		}
		$value = is_scalar( $raw ) ? (string) $raw : wp_json_encode( $raw );
		$value = wp_kses_post( $value );
		if ( '' !== $unit ) {
			$value .= ' ' . esc_html( $unit );
		}
		return $value;
	}
}
