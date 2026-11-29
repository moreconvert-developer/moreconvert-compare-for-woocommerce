<?php
/**
 * WooCommerce core field provider.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Provider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Core_Provider
 */
class Core_Provider implements Field_Provider {

	/**
	 * Provider id.
	 *
	 * @return string
	 */
	public function id() {
		return 'core';
	}

	/**
	 * Supported core identifiers.
	 *
	 * @return array
	 */
	public static function identifiers() {
		return array(
			'sku'               => __( 'SKU', 'moreconvert-compare-for-woocommerce' ),
			'weight'            => __( 'Weight', 'moreconvert-compare-for-woocommerce' ),
			'dimensions'        => __( 'Dimensions', 'moreconvert-compare-for-woocommerce' ),
			'stock'             => __( 'Availability', 'moreconvert-compare-for-woocommerce' ),
			'reviews'           => __( 'Reviews', 'moreconvert-compare-for-woocommerce' ),
			'short_description' => __( 'Description', 'moreconvert-compare-for-woocommerce' ),
			'price'             => __( 'Price', 'moreconvert-compare-for-woocommerce' ),
		);
	}

	/**
	 * Data type.
	 *
	 * @param string $source_identifier Identifier.
	 * @return string
	 */
	public function data_type( $source_identifier ) {
		return in_array( $source_identifier, array( 'weight', 'price', 'reviews' ), true ) ? 'number' : 'string';
	}

	/**
	 * Validate config.
	 *
	 * @param string $source_identifier Identifier.
	 * @param array  $config            Config.
	 * @return true|\WP_Error
	 */
	public function validate_config( $source_identifier, array $config ) {
		if ( ! array_key_exists( $source_identifier, self::identifiers() ) ) {
			return new \WP_Error( 'moreconvert_compare_provider', __( 'Unknown core field identifier.', 'moreconvert-compare-for-woocommerce' ) );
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
	 * Read a core value.
	 *
	 * @param \WC_Product      $product           Parent product.
	 * @param \WC_Product|null $variation         Variation.
	 * @param string           $source_identifier Identifier.
	 * @param array            $config            Config.
	 * @return mixed
	 */
	public function read( $product, $variation, $source_identifier, array $config ) {
		$fallback = ! empty( $config['fallback_to_parent'] );
		$target   = ( $variation instanceof \WC_Product_Variation ) ? $variation : $product;

		switch ( $source_identifier ) {
			case 'sku':
				$value = $target->get_sku();
				if ( '' === $value && $fallback && $target !== $product ) {
					$value = $product->get_sku();
				}
				return '' === $value ? null : $value;

			case 'weight':
				$value = $target->get_weight();
				if ( '' === $value && $fallback && $target !== $product ) {
					$value = $product->get_weight();
				}
				return '' === $value ? null : $value;

			case 'dimensions':
				$dimensions = $target->get_dimensions( false );
				$has        = ! empty( $dimensions['length'] ) || ! empty( $dimensions['width'] ) || ! empty( $dimensions['height'] );
				if ( ! $has && $fallback && $target !== $product ) {
					$dimensions = $product->get_dimensions( false );
					$has        = ! empty( $dimensions['length'] ) || ! empty( $dimensions['width'] ) || ! empty( $dimensions['height'] );
				}
				return $has ? wc_format_dimensions( $dimensions ) : null;

			case 'stock':
				$availability = $target->get_availability();
				$label        = $availability['availability'] ? $availability['availability'] : __( 'In stock', 'moreconvert-compare-for-woocommerce' );
				return $label;

			case 'reviews':
				return (string) $product->get_review_count();

			case 'short_description':
				if ( $target instanceof \WC_Product_Variation ) {
					$value = $target->get_description();
					if ( '' !== trim( (string) $value ) ) {
						return $value;
					}
					if ( ! $fallback ) {
						return null;
					}
				}
				$value = $product->get_short_description();
				return '' === trim( (string) $value ) ? null : $value;

			case 'price':
				return $target->get_price();
		}
		return null;
	}
}
