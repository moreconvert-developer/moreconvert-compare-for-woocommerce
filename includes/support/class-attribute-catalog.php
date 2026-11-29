<?php
/**
 * Catalog of real product attributes, used by the excluded-attributes picker.
 *
 * Global taxonomies come from WooCommerce. Local (per product) attributes are
 * discovered with a bounded, cached scan so the admin form never loads the
 * whole catalogue.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Attribute_Catalog
 */
class Attribute_Catalog {

	/**
	 * Attribute options: slug => label.
	 *
	 * @return array
	 */
	public static function options() {
		$cache = moreconvert_compare()->cache();
		$key   = 'attribute_catalog';
		$hit   = $cache->get( $key );
		if ( false !== $hit ) {
			return $hit;
		}

		$options = array();

		if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
			foreach ( (array) wc_get_attribute_taxonomies() as $taxonomy ) {
				$slug                               = function_exists( 'wc_attribute_taxonomy_name' )
					? wc_attribute_taxonomy_name( $taxonomy->attribute_name )
					: 'pa_' . $taxonomy->attribute_name;
				$label                              = '' !== trim( (string) $taxonomy->attribute_label ) ? $taxonomy->attribute_label : $taxonomy->attribute_name;
				$options[ sanitize_title( $slug ) ] = $label;
			}
		}

		foreach ( self::local_attributes() as $slug => $label ) {
			if ( isset( $options[ $slug ] ) ) {
				continue;
			}
			$options[ $slug ] = $label . ' — ' . __( 'local', 'moreconvert-compare-for-woocommerce' );
		}

		asort( $options );
		$cache->set( $key, $options, 600 );
		return $options;
	}

	/**
	 * Discover local attribute names with a bounded, cached scan.
	 *
	 * @return array slug => label
	 */
	private static function local_attributes() {
		global $wpdb;
		/**
		 * Filter the bounded local-attribute scan size (newest products first).
		 *
		 * @param int $limit Maximum products scanned. Default 300.
		 */
		$limit = max( 1, (int) apply_filters( 'moreconvert_compare_local_attribute_scan', 300 ) );
		$rows  = (array) $wpdb->get_col( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				"SELECT pm.meta_value FROM {$wpdb->postmeta} pm
 				 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
 				 WHERE p.post_type = 'product' AND p.post_status = 'publish' AND pm.meta_key = '_product_attributes'
 				 ORDER BY p.ID DESC LIMIT %d",
				$limit
			)
		);
		$out   = array();
		foreach ( $rows as $row ) {
			$attributes = maybe_unserialize( $row );
			if ( ! is_array( $attributes ) ) {
				continue;
			}
			foreach ( $attributes as $name => $attribute ) {
				if ( ! is_array( $attribute ) || ! empty( $attribute['is_taxonomy'] ) ) {
					continue;
				}
				$slug = sanitize_title( (string) $name );
				if ( '' === $slug ) {
					continue;
				}
				$out[ $slug ] = ( isset( $attribute['name'] ) && '' !== trim( (string) $attribute['name'] ) )
					? (string) $attribute['name']
					: (string) $name;
			}
		}
		asort( $out );
		return $out;
	}
}
