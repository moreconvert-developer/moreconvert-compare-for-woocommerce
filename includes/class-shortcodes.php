<?php
/**
 * Shortcodes: button, counter link, list surface, quick table.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare;

use MoreConvert\McCompare\MCTOptions\Sanitizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Shortcodes
 */
class Shortcodes {

	/**
	 * Container.
	 *
	 * @var Load_Compare
	 */
	private $plugin;

	/**
	 * Sanitized icon markup, computed once per request.
	 *
	 * @var string|null
	 */
	private static $icon_markup = null;

	/**
	 * Constructor.
	 *
	 * @param Load_Compare $plugin Container.
	 */
	public function __construct( Load_Compare $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register shortcodes.
	 *
	 * @return void
	 */
	public function register() {
		add_shortcode( 'moreconvert_compare_button', array( $this, 'compare_button_shortcode' ) );
		add_shortcode( 'moreconvert_compare_link', array( $this, 'link_shortcode' ) );
		add_shortcode( 'moreconvert_compare_list', array( $this, 'list_shortcode' ) );
		add_shortcode( 'moreconvert_compare_quick_table', array( $this, 'quick_table_shortcode' ) );
	}

	/**
	 * Render the compare button (button or link).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function compare_button_shortcode( $atts ) {
		global $post, $product;
		$atts = shortcode_atts(
			array(
				'product_id' => 0,
				'class'      => 'moreconvert-compare-button button',
				'is_single'  => false,
				'type'       => '',
				'text'       => '',
				'text_added' => '',
				'icon'       => '',
			),
			$atts,
			'moreconvert_compare_button'
		);
		if ( ! moreconvert_compare_is_true( $this->plugin->options()->get_option( 'compare_enable', '1' ) ) ) {
			return '';
		}
		$wc_product = $atts['product_id'] ? wc_get_product( (int) $atts['product_id'] ) : false;
		$wc_product = $wc_product ? $wc_product : ( $product instanceof \WC_Product ? $product : false );
		$wc_product = $wc_product ? $wc_product : ( $post instanceof \WP_Post ? wc_get_product( $post->ID ) : false );
		if ( $wc_product instanceof \WC_Product_Variation ) {
			$parent = wc_get_product( $wc_product->get_parent_id() );
			if ( $parent ) {
				$wc_product = $parent;
			}
		}
		if ( ! $wc_product instanceof \WC_Product || 'publish' !== $wc_product->get_status() ) {
			return '';
		}
		// Hidden products are not a discovery surface: a button the catalog refuses
		// to load would be a dead end.
		if ( ! moreconvert_compare_is_discoverable( $wc_product ) ) {
			return '';
		}
		$product_id = (int) $wc_product->get_id();

		$gate_categories = (array) apply_filters( 'moreconvert_compare_button_categories', (array) $this->plugin->options()->get_option( 'button_categories', array() ), $product_id );
		$gate_categories = array_values( array_filter( array_map( 'absint', $gate_categories ) ) );
		if ( $gate_categories && ! has_term( $gate_categories, 'product_cat', $product_id ) ) {
			return '';
		}

		$type = (string) apply_filters( 'moreconvert_compare_button_type', $atts['type'] ? $atts['type'] : $this->plugin->options()->get_option( 'button_type', 'button' ), $product_id );
		if ( ! in_array( $type, array( 'button', 'link' ), true ) ) {
			$type = 'button';
		}

		$icon_mode = (string) $this->plugin->options()->get_option( 'button_icon_mode', 'left' );
		if ( ! in_array( $icon_mode, array( 'left', 'right', 'only', 'none' ), true ) ) {
			$icon_mode = 'left';
		}
		if ( 'none' === strtolower( (string) $atts['icon'] ) ) {
			$icon_mode = 'none';
		}

		$is_single = moreconvert_compare_is_true( $atts['is_single'] );
		Frontend::enqueue_scripts();

		$icon = '';
		if ( 'none' !== $icon_mode ) {
			if ( null === self::$icon_markup ) {
				$raw               = '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M13 3.99976H6C4.89543 3.99976 4 4.89519 4 5.99976V17.9998C4 19.1043 4.89543 19.9998 6 19.9998H13M17 3.99976H18C19.1046 3.99976 20 4.89519 20 5.99976V6.99976M20 16.9998V17.9998C20 19.1043 19.1046 19.9998 18 19.9998H17M20 10.9998V12.9998M12 1.99976V21.9998" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/></svg>';
				self::$icon_markup = (string) Sanitizer::sanitize_svg( $raw );
			}
			$icon = (string) apply_filters( 'moreconvert_compare_button_icon', self::$icon_markup, $product_id );
		}

		$button_text  = '' !== trim( (string) $atts['text'] ) ? sanitize_text_field( $atts['text'] ) : $this->plugin->options()->get_option( 'add_to_compare_text', __( 'Add to Compare', 'moreconvert-compare-for-woocommerce' ) );
		$text_added   = '' !== trim( (string) $atts['text_added'] ) ? sanitize_text_field( $atts['text_added'] ) : $this->plugin->options()->get_option( 'in_compare_text', __( 'View comparison', 'moreconvert-compare-for-woocommerce' ) );
		$button_class = $atts['class'] . ( $is_single ? ' moreconvert-compare-single-position' : ' moreconvert-compare-loop-position' );
		if ( 'link' === $type ) {
			$button_class .= ' moreconvert-compare-type-link';
		}
		if ( 'only' === $icon_mode ) {
			$button_class .= ' moreconvert-compare-icon-only';
		}

		$mc_cats = array_map( 'intval', moreconvert_compare()->scope()->categories( $product_id ) );
		return moreconvert_compare_get_template(
			'moreconvert-compare-button.php',
			array(
				'product_id'        => $product_id,
				'product_cats'      => $mc_cats,
				'is_variable'       => $wc_product->is_type( 'variable' ),
				'button_class'      => $button_class,
				'button_type'       => $type,
				'button_href'       => 'link' === $type ? add_query_arg( 'add-to-moreconvert_compare', $product_id ) : '',
				'icon'              => $icon,
				'is_svg_icon'       => 'none' !== $icon_mode,
				'icon_position'     => $icon_mode,
				'button_text'       => $button_text,
				'button_text_added' => $text_added,
			),
			true
		);
	}

	/**
	 * Standalone counter link: [moreconvert_compare_link text="" class=""].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function link_shortcode( $atts ) {
		if ( ! moreconvert_compare_is_true( $this->plugin->options()->get_option( 'compare_enable', '1' ) ) ) {
			return '';
		}
		$atts = shortcode_atts(
			array(
				'text'  => '',
				'class' => 'moreconvert-compare-link',
			),
			$atts,
			'moreconvert_compare_link'
		);
		Frontend::enqueue_scripts();
		$label  = '' !== trim( (string) $atts['text'] ) ? sanitize_text_field( $atts['text'] ) : $this->plugin->options()->get_option( 'menu_label_text', __( 'Compare', 'moreconvert-compare-for-woocommerce' ) );
		$label  = (string) apply_filters( 'moreconvert_compare_menu_item_label', $label );
		$action = (string) $this->plugin->options()->get_option( 'menu_action', 'popup' );
		if ( ! in_array( $action, array( 'page', 'popup', 'sidebar' ), true ) ) {
			$action = 'popup';
		}
		return sprintf(
			'<a href="%1$s" class="%2$s mc-compare-scope" data-mc-menu-action="%3$s"><span class="moreconvert-compare-link-label">%4$s</span><span class="mc-compare-count" data-mc-count="0">0</span></a>',
			esc_url( Menu::page_url() ),
			esc_attr( $atts['class'] ),
			esc_attr( $action ),
			esc_html( $label )
		);
	}

	/**
	 * Comparison list surface (My Account tab or any page). Rendered client-side.
	 *
	 * @return string
	 */
	public function list_shortcode() {
		if ( ! moreconvert_compare_is_true( $this->plugin->options()->get_option( 'compare_enable', '1' ) ) ) {
			return '';
		}
		Frontend::enqueue_scripts();
		return '<div class="moreconvert-compare-list-surface mc-compare-scope" data-mc-list="1"><noscript><p class="moreconvert-compare-message">' . esc_html__( 'JavaScript is required to view the comparison list.', 'moreconvert-compare-for-woocommerce' ) . '</p></noscript></div>';
	}

	/**
	 * Quick related-products table.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function quick_table_shortcode( $atts ) {
		if ( ! moreconvert_compare_is_true( $this->plugin->options()->get_option( 'compare_enable', '1' ) ) ) {
			return '';
		}
		return $this->plugin->quick()->shortcode( $atts );
	}
}
