<?php
/**
 * Field provider contract.
 *
 * A provider ONLY reads a raw value. It must never mutate the comparison group,
 * bypass permissions or perform validation of comparison rules.
 *
 * Reserved for premium: data_type(), validate_config() and supports_variation()
 * are the full provider contract consumed by the premium add-on and custom
 * integrations. The free core reads values only.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Provider;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Interface Field_Provider
 */
interface Field_Provider {

	/**
	 * Stable provider id.
	 *
	 * @return string
	 */
	public function id();

	/**
	 * Declared data type for a given source identifier.
	 *
	 * @param string $source_identifier Source identifier.
	 * @return string
	 */
	public function data_type( $source_identifier );

	/**
	 * Validate a field configuration.
	 *
	 * @param string $source_identifier Source identifier.
	 * @param array  $config            Field config.
	 * @return true|\WP_Error
	 */
	public function validate_config( $source_identifier, array $config );

	/**
	 * Read the raw value.
	 *
	 * @param \WC_Product      $product           Parent product.
	 * @param \WC_Product|null $variation         Selected variation or null.
	 * @param string           $source_identifier Source identifier.
	 * @param array            $config            Field config.
	 * @return mixed Raw value or null when unavailable.
	 */
	public function read( $product, $variation, $source_identifier, array $config );

	/**
	 * Whether the provider can override the parent value with a variation value.
	 *
	 * @return bool
	 */
	public function supports_variation();
}
