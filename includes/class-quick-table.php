<?php
/**
 * Quick comparison table on the single product page: the current product
 * plus related products. Rendered client-side from the shared catalog;
 * it never touches the visitor comparison list.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Quick_Table
 */
class Quick_Table {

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
	 * Register the single-product hook (the shortcode works regardless).
	 *
	 * @return void
	 */
	public function register() {
		$options = $this->plugin->options();
		if ( ! moreconvert_compare_is_true( $options->get_option( 'compare_enable', '1' ) ) ) {
			return;
		}
		if ( ! moreconvert_compare_is_true( $options->get_option( 'quick_table_enable', '0' ) ) ) {
			return;
		}
		$position = (string) apply_filters( 'moreconvert_compare_quick_table_position', (string) $options->get_option( 'quick_table_position', 'above_related' ) );
		if ( ! in_array( $position, array( 'above_related', 'under_related', 'replace_related' ), true ) ) {
			$position = 'above_related';
		}
		if ( 'replace_related' === $position ) {
			remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
			add_action( 'woocommerce_after_single_product_summary', array( $this, 'render' ), 20 );
			return;
		}
		add_action( 'woocommerce_after_single_product_summary', array( $this, 'render' ), 'under_related' === $position ? 21 : 19 );
	}

	/**
	 * Single product hook callback.
	 *
	 * @return void
	 */
	public function render() {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		echo $this->container( (int) $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped internally.
	}

	/**
	 * Shortcode: [moreconvert_compare_quick_table product_id="0" limit="0"].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		global $product;
		$atts       = shortcode_atts(
			array(
				'product_id' => 0,
				'limit'      => 0,
			),
			$atts,
			'moreconvert_compare_quick_table'
		);
		$product_id = absint( $atts['product_id'] );
		if ( ! $product_id && $product instanceof \WC_Product ) {
			$product_id = (int) $product->get_id();
		}
		if ( ! $product_id ) {
			return '';
		}
		return $this->container( $product_id, absint( $atts['limit'] ) );
	}

	/**
	 * Current product id + related ids (shared with the REST /related route).
	 *
	 * @param int $product_id Product id.
	 * @param int $limit      Related products limit (0 = setting).
	 * @return int[]|\WP_Error
	 */
	public function related_ids( $product_id, $limit = 0 ) {
		$product = moreconvert_compare_parent_product( $product_id );
		if ( is_wp_error( $product ) ) {
			return $product;
		}
		// Hidden products never seed the quick table.
		if ( ! moreconvert_compare_is_discoverable( $product ) ) {
			return new \WP_Error( 'moreconvert_compare_product', __( 'Product not found.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 404 ) );
		}
		$limit = $limit ? absint( $limit ) : absint( $this->plugin->options()->get_option( 'quick_table_limit', 5 ) );
		/**
		 * Filter the number of related products in the quick table.
		 *
		 * @param int $limit      Limit.
		 * @param int $product_id Parent product id.
		 */
		$limit   = (int) apply_filters( 'moreconvert_compare_quick_table_limit', $limit, (int) $product->get_id() );
		$limit   = max( 1, min( 12, $limit ) );
		$related = function_exists( 'wc_get_related_products' ) ? wc_get_related_products( $product->get_id(), $limit ) : array();
		return array_values( array_unique( array_map( 'absint', array_merge( array( (int) $product->get_id() ), (array) $related ) ) ) );
	}

	/**
	 * Client container. The browser fetches the ids through the catalog and
	 * renders the table with local column models (separate from the Store).
	 *
	 * @param int $product_id Parent product id.
	 * @param int $limit      Related products limit.
	 * @return string
	 */
	private function container( $product_id, $limit = 0 ) {
		$ids = $this->related_ids( $product_id, $limit );
		if ( is_wp_error( $ids ) || count( $ids ) < 2 ) {
			return '';
		}
		Frontend::enqueue_scripts();
		$title = $this->plugin->options()->get_option( 'quick_table_title_text', __( 'Compare with similar products', 'moreconvert-compare-for-woocommerce' ) );
		/**
		 * Filter the quick table wrapper class.
		 *
		 * @param string $class      CSS class.
		 * @param int    $product_id Parent product id.
		 */
		$class  = (string) apply_filters( 'moreconvert_compare_quick_table_class', 'mc-compare-quick', $product_id );
		$class .= ' mc-compare-scope';
		$label  = moreconvert_compare_is_true( $this->plugin->options()->get_option( 'quick_table_label', '0' ) ) ? '1' : '0';

		ob_start();
		/**
		 * Fires before the quick table wrapper.
		 *
		 * @param int $product_id Parent product id.
		 */
		do_action( 'moreconvert_compare_before_quick_table', $product_id );
		echo '<section class="' . esc_attr( $class ) . '" data-mc-quick="' . esc_attr( implode( ',', $ids ) ) . '" data-mc-quick-label="' . esc_attr( $label ) . '">';
		if ( '' !== trim( (string) $title ) ) {
			echo '<h2 class="mc-compare-quick__title">' . esc_html( $title ) . '</h2>';
		}
		/**
		 * Fires before the quick table products container.
		 *
		 * @param int[] $ids Product ids.
		 */
		do_action( 'moreconvert_compare_before_quick_table_products', $ids );
		echo '<div class="mc-compare-quick__table"><noscript><p class="moreconvert-compare-message">' . esc_html__( 'JavaScript is required to compare these products.', 'moreconvert-compare-for-woocommerce' ) . '</p></noscript></div>';
		/**
		 * Fires after the quick table products container.
		 *
		 * @param int[] $ids Product ids.
		 */
		do_action( 'moreconvert_compare_after_quick_table_products', $ids );
		echo '</section>';
		/**
		 * Fires after the quick table wrapper.
		 *
		 * @param int $product_id Parent product id.
		 */
		do_action( 'moreconvert_compare_after_quick_table', $product_id );
		return (string) ob_get_clean();
	}
}
