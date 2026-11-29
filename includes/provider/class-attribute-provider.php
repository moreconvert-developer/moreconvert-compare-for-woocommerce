<?php
/**
 * WooCommerce attribute field provider (global taxonomy + local attributes).
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Provider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Attribute_Provider
 */
class Attribute_Provider implements Field_Provider {

	/**
	 * Provider id.
	 *
	 * @return string
	 */
	public function id() {
		return 'attribute';
	}

	/**
	 * Data type.
	 *
	 * @param string $source_identifier Attribute taxonomy or local name.
	 * @return string
	 */
	public function data_type( $source_identifier ) {
		return 'string';
	}

	/**
	 * Validate config.
	 *
	 * @param string $source_identifier Attribute identifier.
	 * @param array  $config            Config.
	 * @return true|\WP_Error
	 */
	public function validate_config( $source_identifier, array $config ) {
		if ( '' === trim( (string) $source_identifier ) ) {
			return new \WP_Error( 'moreconvert_compare_provider', __( 'Attribute identifier is required (e.g. pa_color).', 'moreconvert-compare-for-woocommerce' ) );
		}
		return true;
	}

	/**
	 * Variation override supported.
	 *
	 * @return bool
	 */
	public function supports_variation() {
		return true;
	}

	/**
	 * Read the attribute value.
	 *
	 * @param \WC_Product      $product           Parent product.
	 * @param \WC_Product|null $variation         Variation.
	 * @param string           $source_identifier Attribute identifier.
	 * @param array            $config            Config.
	 * @return string|null
	 */
	public function read( $product, $variation, $source_identifier, array $config ) {
		$identifier = (string) $source_identifier;

		// Variation-specific attribute value wins when present.
		if ( $variation instanceof \WC_Product_Variation ) {
			$var_attrs = $variation->get_attributes();
			$key       = isset( $var_attrs[ $identifier ] ) ? $identifier : 'attribute_' . $identifier;
			// Attribute key normalization for mixed-case local attribute names.
			if ( ! isset( $var_attrs[ $key ] ) ) {
				$sanitized_id = sanitize_title( $identifier );
				if ( isset( $var_attrs[ $sanitized_id ] ) ) {
					$key = $sanitized_id;
				} elseif ( isset( $var_attrs[ 'attribute_' . $sanitized_id ] ) ) {
					$key = 'attribute_' . $sanitized_id;
				}
			}
			if ( isset( $var_attrs[ $key ] ) && '' !== $var_attrs[ $key ] ) {
				return $this->term_label( $identifier, $var_attrs[ $key ] );
			}
			if ( empty( $config['fallback_to_parent'] ) ) {
				return null;
			}
		}

		$attributes = $product->get_attributes();
		if ( isset( $attributes[ $identifier ] ) ) {
			$attribute = $attributes[ $identifier ];
			if ( is_object( $attribute ) && method_exists( $attribute, 'is_taxonomy' ) ) {
				if ( $attribute->is_taxonomy() ) {
					$terms = wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) );
					return $terms ? implode( ', ', $terms ) : null;
				}
				$options = $attribute->get_options();
				return $options ? implode( ', ', $options ) : null;
			}
		}

		// Local attributes are sometimes stored under the sanitized name.
		$sanitized = sanitize_title( $identifier );
		if ( isset( $attributes[ $sanitized ] ) ) {
			$attribute = $attributes[ $sanitized ];
			if ( is_object( $attribute ) && method_exists( $attribute, 'get_options' ) ) {
				$options = $attribute->get_options();
				return $options ? implode( ', ', $options ) : null;
			}
		}
		return null;
	}

	/**
	 * Convert a term slug to its label when the attribute is a taxonomy.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @param string $value    Slug or raw value.
	 * @return string
	 */
	private function term_label( $taxonomy, $value ) {
		if ( taxonomy_exists( $taxonomy ) ) {
			$term = get_term_by( 'slug', $value, $taxonomy );
			if ( $term && ! is_wp_error( $term ) ) {
				return $term->name;
			}
		}
		return (string) $value;
	}
}
