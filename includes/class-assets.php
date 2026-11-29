<?php
/**
 * Asset registration. The bootstrap is site-wide cacheable: the REST nonce
 * self-heals through the 403 retry, and the login state is derived client-side
 * (logged-in cookie) and reconciled from the /catalog response.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Assets
 */
class Assets {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 10 );
		add_action( 'wp_ajax_moreconvert_compare_nonce', array( $this, 'ajax_nonce' ) );
		add_action( 'wp_ajax_nopriv_moreconvert_compare_nonce', array( $this, 'ajax_nonce' ) );
	}

	/**
	 * Fresh REST nonce for the actual current user (page-cache safe recovery).
	 */
	public function ajax_nonce() {
		wp_send_json_success(
			array(
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'logged_in' => is_user_logged_in(),
			)
		);
	}

	/**
	 * Register (not enqueue) assets.
	 *
	 * @return void
	 */
	public function register_assets() {
		if ( ! moreconvert_compare_is_true( moreconvert_compare_get_option( 'compare_enable', '1' ) ) ) {
			return;
		}
		$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
		$css    = file_exists( MORECONVERT_COMPARE_DIR . 'assets/css/compare' . $suffix . '.css' ) ? $suffix : '';
		$js     = file_exists( MORECONVERT_COMPARE_DIR . 'assets/js/compare' . $suffix . '.js' ) ? $suffix : '';
		wp_register_style( 'moreconvert-compare', MORECONVERT_COMPARE_URL . 'assets/css/compare' . $css . '.css', array(), MORECONVERT_COMPARE_VERSION );
		wp_register_script( 'moreconvert-compare', MORECONVERT_COMPARE_URL . 'assets/js/compare' . $js . '.js', array( 'jquery', 'wp-util' ), MORECONVERT_COMPARE_VERSION, true );
		wp_localize_script( 'moreconvert-compare', 'moreconvertCompare', $this->script_data() );
		$custom_css = Frontend::build_custom_css();
		if ( $custom_css ) {
			wp_add_inline_style( 'moreconvert-compare', $custom_css );
		}
		add_action( 'wp_enqueue_scripts', array( $this, 'late_style_dependencies' ), 999 );
	}

	/**
	 * Print the compare stylesheet after page-builder / WooCommerce CSS so
	 * equal-specificity ties resolve in the plugin's favor. Elementor prints
	 * its kit CSS inline against `elementor-frontend`, so depending on that
	 * handle also puts us after the kit.
	 *
	 * @return void
	 */
	public function late_style_dependencies() {
		global $wp_styles;
		if ( ! isset( $wp_styles->registered['moreconvert-compare'] ) ) {
			return;
		}
		$deps = (array) $wp_styles->registered['moreconvert-compare']->deps;
		foreach ( array( 'elementor-frontend', 'elementor-pro-frontend', 'elementor-icons', 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'wc-blocks-style' ) as $handle ) {
			if ( wp_style_is( $handle, 'registered' ) && ! in_array( $handle, $deps, true ) ) {
				$deps[] = $handle;
			}
		}
		$wp_styles->registered['moreconvert-compare']->deps = array_values( array_unique( $deps ) );
	}

	/**
	 * Cache-safe bootstrap data.
	 *
	 * @return array
	 */
	private function script_data() {
		$options = moreconvert_compare()->options();
		$ttl     = (int) moreconvert_compare_get_option( 'cache_ttl', 300 );

		$display = array(
			'show_empty'     => moreconvert_compare_is_true( $options->get_option( 'show_empty_fields', '0' ) ),
			'only_diff'      => moreconvert_compare_is_true( $options->get_option( 'show_only_differences', '0' ) ),
			'highlight'      => moreconvert_compare_is_true( $options->get_option( 'highlight_differences', '1' ) ),
			'fields_to_show' => array_values( (array) apply_filters( 'moreconvert_compare_fields_to_show', (array) $options->get_option( 'fields_to_show', moreconvert_compare_default_fields() ) ) ),
		);

		$bar_bg     = (string) $options->get_option( 'bar_bg_color', '#2b2e33' );
		$bar_btn    = (string) $options->get_option( 'bar_btn_color', '#0369a1' );
		$bar_colors = apply_filters(
			'moreconvert_compare_bar_colors',
			array(
				'bg'  => $bar_bg,
				'btn' => $bar_btn,
			)
		);

		$layout = (string) apply_filters( 'moreconvert_compare_table_layout', (string) $options->get_option( 'table_layout', 'user' ) );
		if ( ! in_array( $layout, array( 'grid', 'table', 'user' ), true ) ) {
			$layout = 'user';
		}

		$link_mode = (string) $options->get_option( 'product_link', 'same' );
		if ( ! in_array( $link_mode, array( 'same', 'new_tab', 'none' ), true ) ) {
			$link_mode = 'same';
		}

		$width      = (array) $options->get_option(
			'sidebar_width',
			array(
				'size' => '460',
				'unit' => 'px',
			)
		);
		$width_unit = isset( $width['unit'] ) && in_array( $width['unit'], array( 'px', '%', 'vw' ), true ) ? $width['unit'] : 'px';
		$width_size = isset( $width['size'] ) && '' !== $width['size'] ? (float) $width['size'] : 460;

		$click_outside = (string) $options->get_option( 'bar_click_outside', 'yes' );
		if ( ! in_array( $click_outside, array( 'yes', 'yes_empty', 'no' ), true ) ) {
			$click_outside = 'yes';
		}

		$behavior = (string) apply_filters( 'moreconvert_compare_open_behavior', (string) $options->get_option( 'compare_open_behavior', 'sticky' ) );
		if ( ! in_array( $behavior, array( 'sticky', 'popup', 'sidebar', 'message', 'none' ), true ) ) {
			$behavior = 'sticky';
		}

		$variation_unit = (string) $options->get_option( 'variation_compare_unit', 'parent' );
		if ( ! in_array( $variation_unit, array( 'parent', 'variation' ), true ) ) {
			$variation_unit = 'parent';
		}
		$variation_place = (string) $options->get_option( 'variation_selection_place', 'table' );
		if ( ! in_array( $variation_place, array( 'table', 'product', 'both' ), true ) ) {
			$variation_place = 'table';
		}
		$variation_style = (string) $options->get_option( 'variation_selector_style', 'compact' );
		if ( ! in_array( $variation_style, array( 'compact', 'combination', 'inline' ), true ) ) {
			$variation_style = 'compact';
		}
		$variation_missing = (string) $options->get_option( 'variation_add_without_selection', 'ask' );
		if ( ! in_array( $variation_missing, array( 'ask', 'parent', 'block' ), true ) ) {
			$variation_missing = 'ask';
		}
		// An unlocked entry must stay editable somewhere, otherwise it is a dead end.
		if ( 'variation' === $variation_unit && 'parent' === $variation_missing && 'product' === $variation_place ) {
			$variation_place = 'both';
		}
		$menu_action = (string) $options->get_option( 'menu_action', 'popup' );
		if ( ! in_array( $menu_action, array( 'page', 'popup', 'sidebar' ), true ) ) {
			$menu_action = 'popup';
		}

		$sidebar_flags = moreconvert_compare_sidebar_flags();
		return array(
			'rest_url'        => esc_url_raw( rest_url( 'moreconvert-compare/v1' ) ),
			'ajax_url'        => admin_url( 'admin-ajax.php' ),
			'wc_ajax_url'     => class_exists( 'WC_AJAX' ) ? \WC_AJAX::get_endpoint( 'get_refreshed_fragments' ) : '',
			'nonce'           => wp_create_nonce( 'wp_rest' ),
			'catalog_version' => moreconvert_compare_catalog_version(),
			'catalog_ttl'     => max( 30, $ttl ),
			'max_products'    => moreconvert_compare()->shares()->max_products(),
			'limit'           => max( 1, min( 100, (int) apply_filters( 'moreconvert_compare_search_product_limit', (int) $options->get_option( 'search_limit', 10 ) ) ) ),
			'behavior'        => $behavior,
			'adding_order'    => ( 'prepend' === $options->get_option( 'adding_order', 'append' ) ) ? 'prepend' : 'append',
			'click_again'     => $options->get_option( 'click_again', 'open' ),
			'scope'           => moreconvert_compare()->scope()->mode(),
			'display'         => $display,
			'quick_fields'    => array_values( moreconvert_compare_quick_fields() ),
			'bar'             => array(
				'bubble'         => moreconvert_compare_is_true( $options->get_option( 'bar_bubble', '0' ) ),
				'position'       => ( 'top' === $options->get_option( 'bar_position', 'bottom' ) ) ? 'top' : 'bottom',
				'align'          => ( 'left' === $options->get_option( 'bar_align', 'right' ) ) ? 'left' : 'right',
				'colors'         => array(
					'bg'  => ! empty( $bar_colors['bg'] ) ? (string) $bar_colors['bg'] : $bar_bg,
					'btn' => ! empty( $bar_colors['btn'] ) ? (string) $bar_colors['btn'] : $bar_btn,
				),
				'open_now'       => moreconvert_compare_is_true( $options->get_option( 'bar_open_now', '0' ) ),
				'click_outside'  => $click_outside,
				'hide_closed'    => moreconvert_compare_is_true( $options->get_option( 'bar_hide_closed', '0' ) ),
				'reorder'        => moreconvert_compare_is_true( $options->get_option( 'bar_reorder', '1' ) ),
				'remove_confirm' => moreconvert_compare_is_true( $options->get_option( 'bar_remove_confirm', '1' ) ),
				'search_button'  => moreconvert_compare_is_true( $options->get_option( 'bar_search_button', '1' ) ),
				'print'          => moreconvert_compare_is_true( $options->get_option( 'print_enable', '1' ) ),
			),
			'sidebar'         => array(
				'enabled'     => moreconvert_compare_sidebar_active(),
				'position'    => ( 'left' === $options->get_option( 'sidebar_position', 'right' ) ) ? 'left' : 'right',
				'width'       => $width_size . $width_unit,
				'add_to_cart' => $sidebar_flags['add_to_cart'],
				'variations'  => $sidebar_flags['variations'],
				'stock'       => $sidebar_flags['stock'],
				'price'       => $sidebar_flags['price'],
			),
			'table'           => array(
				'layout'            => $layout,
				'layout_fallback'   => ( 'table' === $options->get_option( 'table_layout_fallback', 'grid' ) ) ? 'table' : 'grid',
				'freeze_row'        => moreconvert_compare_is_true( $options->get_option( 'table_freeze_row', '1' ) ),
				'freeze_column'     => moreconvert_compare_is_true( $options->get_option( 'table_freeze_column', '1' ) ),
				'scrollbar'         => moreconvert_compare_is_true( $options->get_option( 'table_scrollbar', '1' ) ),
				'min_columns'       => max( 2, min( 12, (int) $options->get_option( 'table_min_columns', 3 ) ) ),
				'product_link'      => $link_mode,
				'filter_taxonomy'   => sanitize_key( (string) apply_filters( 'moreconvert_compare_filter_taxonomy', (string) $options->get_option( 'filter_taxonomy', 'none' ) ) ),
				'filter_hide_empty' => moreconvert_compare_is_true( $options->get_option( 'filter_hide_empty_rows', '1' ) ),
				'prefs_enabled'     => moreconvert_compare_is_true( $options->get_option( 'user_prefs_enable', '1' ) ),
				'print_shortcut'    => moreconvert_compare_is_true( $options->get_option( 'print_shortcut', '1' ) ),
			),
			'variations'      => array(
				'unit'    => $variation_unit,
				'place'   => $variation_place,
				'style'   => $variation_style,
				'missing' => $variation_missing,
			),
			'prefs'           => array(
				'defaults' => apply_filters(
					'moreconvert_compare_user_prefs_defaults',
					array(
						'fields' => array(),
						'hidden' => array(),
						'tools'  => array(
							'only_diff'  => $display['only_diff'],
							'highlight'  => $display['highlight'],
							'show_empty' => $display['show_empty'],
						),
						'layout' => 'user',
					)
				),
			),
			'visibility'      => apply_filters(
				'moreconvert_compare_visibility_rules',
				array(
					'hide_checkout'  => moreconvert_compare_is_true( $options->get_option( 'hide_checkout', '1' ) ),
					'hide_empty'     => moreconvert_compare_is_true( $options->get_option( 'hide_empty', '0' ) ),
					'disable_guests' => moreconvert_compare_is_true( $options->get_option( 'disable_guests', '0' ) ),
				)
			),
			'menu'            => array(
				'action'              => $menu_action,
				'custom_selector'     => (string) $options->get_option( 'menu_custom_selector', '' ),
				'page_url'            => Menu::page_url(),
				'page_requires_login' => Menu::page_requires_login(),
				'has_page'            => (bool) Menu::page_id(),
			),
			'share'           => array(
				'enabled' => moreconvert_compare()->shares()->enabled(),
			),
			'sticky'          => array(
				'thumbnails'   => moreconvert_compare_is_true( $options->get_option( 'bar_thumbnails', '1' ) ),
				'clear'        => moreconvert_compare_is_true( $options->get_option( 'bar_clear_button', '1' ) ),
				'title'        => $options->get_option( 'sticky_bar_title_text', __( 'Comparison list', 'moreconvert-compare-for-woocommerce' ) ),
				'compare_text' => $options->get_option( 'compare_now_text', __( 'Compare now', 'moreconvert-compare-for-woocommerce' ) ),
				'clear_text'   => $options->get_option( 'clear_list_text', __( 'Clear list', 'moreconvert-compare-for-woocommerce' ) ),
				'count_text'   => $options->get_option( 'sticky_bar_count_text', __( '{count} of {max} products', 'moreconvert-compare-for-woocommerce' ) ),
			),
			'texts'           => array(
				'add_to_compare'            => $options->get_option( 'add_to_compare_text', __( 'Add to Compare', 'moreconvert-compare-for-woocommerce' ) ),
				'select_product'            => $options->get_option( 'select_product_text', __( 'Select a Product', 'moreconvert-compare-for-woocommerce' ) ),
				'search_products'           => $options->get_option( 'search_product_text', __( 'Search a Product', 'moreconvert-compare-for-woocommerce' ) ),
				'no_products'               => $options->get_option( 'no_products_text', __( 'No products found.', 'moreconvert-compare-for-woocommerce' ) ),
				'product_count_template'    => $options->get_option( 'product_count_template_text', __( 'Showing {loaded} products', 'moreconvert-compare-for-woocommerce' ) ),
				'error'                     => $options->get_option( 'error_text', __( 'An error occurred.', 'moreconvert-compare-for-woocommerce' ) ),
				'add_to_cart'               => $options->get_option( 'add_to_cart_text', __( 'Add to Cart', 'moreconvert-compare-for-woocommerce' ) ),
				'specifications'            => $options->get_option( 'specifications_text', __( 'Specifications', 'moreconvert-compare-for-woocommerce' ) ),
				'image'                     => $options->get_option( 'image_text', __( 'Image', 'moreconvert-compare-for-woocommerce' ) ),
				'price'                     => $options->get_option( 'price_text', __( 'Price', 'moreconvert-compare-for-woocommerce' ) ),
				'stock'                     => $options->get_option( 'stock_text', __( 'Stock', 'moreconvert-compare-for-woocommerce' ) ),
				'sku'                       => $options->get_option( 'sku_text', __( 'SKU', 'moreconvert-compare-for-woocommerce' ) ),
				'top_products'              => $options->get_option( 'top_products_text', __( 'Top Products for Comparison', 'moreconvert-compare-for-woocommerce' ) ),
				'type_mismatch'             => $options->get_option( 'type_mismatch_text', __( 'These products are in different categories. Replace the current list?', 'moreconvert-compare-for-woocommerce' ) ),
				'scope_blocked'             => $options->get_option( 'scope_blocked_text', __( 'Only products from the same category can be compared.', 'moreconvert-compare-for-woocommerce' ) ),
				'limit_reached'             => $options->get_option( 'limit_reached_text', __( 'You reached the maximum number of products.', 'moreconvert-compare-for-woocommerce' ) ),
				'added'                     => $options->get_option( 'added_text', __( 'Added to the comparison list.', 'moreconvert-compare-for-woocommerce' ) ),
				'removed'                   => $options->get_option( 'removed_text', __( 'Removed from the comparison list.', 'moreconvert-compare-for-woocommerce' ) ),
				'unavailable'               => $options->get_option( 'unavailable_text', __( 'This product is no longer available.', 'moreconvert-compare-for-woocommerce' ) ),
				'invalid_variation'         => $options->get_option( 'invalid_variation_text', __( 'Select all options to add this product to the cart.', 'moreconvert-compare-for-woocommerce' ) ),
				'cart_added'                => $options->get_option( 'cart_added_text', __( 'Added to cart.', 'moreconvert-compare-for-woocommerce' ) ),
				'cart_error'                => $options->get_option( 'cart_error_text', __( 'This product could not be added to the cart.', 'moreconvert-compare-for-woocommerce' ) ),
				'in_compare'                => $options->get_option( 'in_compare_text', __( 'View comparison', 'moreconvert-compare-for-woocommerce' ) ),
				'pending'                   => $options->get_option( 'variation_pending_text', __( 'Choose options to fill this value', 'moreconvert-compare-for-woocommerce' ) ),
				'variation_row'             => $options->get_option( 'variation_row_text', __( 'Variation', 'moreconvert-compare-for-woocommerce' ) ),
				'variation_choose'          => $options->get_option( 'variation_choose_text', __( 'Choose options', 'moreconvert-compare-for-woocommerce' ) ),
				'variation_done'            => $options->get_option( 'variation_done_text', __( 'Done', 'moreconvert-compare-for-woocommerce' ) ),
				'variation_pick_hint'       => $options->get_option( 'variation_pick_hint_text', __( 'Pick the options you want to compare.', 'moreconvert-compare-for-woocommerce' ) ),
				'variation_add'             => $options->get_option( 'variation_add_text', __( 'Add to comparison', 'moreconvert-compare-for-woocommerce' ) ),
				'variation_cancel'          => $options->get_option( 'variation_cancel_text', __( 'Cancel', 'moreconvert-compare-for-woocommerce' ) ),
				'variation_choose_first'    => $options->get_option( 'variation_choose_first_text', __( 'Choose the options of this product first.', 'moreconvert-compare-for-woocommerce' ) ),
				'variation_incomplete_pick' => $options->get_option( 'variation_incomplete_pick_text', __( 'Select every option to continue.', 'moreconvert-compare-for-woocommerce' ) ),
				'variation_duplicate'       => $options->get_option( 'variation_duplicate_text', __( 'This variation is already in the comparison.', 'moreconvert-compare-for-woocommerce' ) ),
				'variation_same_parent'     => $options->get_option( 'variation_same_parent_text', __( 'Comparing variations of the same product. Identical rows are hidden.', 'moreconvert-compare-for-woocommerce' ) ),
				'share'                     => $options->get_option( 'share_text', __( 'Share comparison', 'moreconvert-compare-for-woocommerce' ) ),
				'share_copied'              => $options->get_option( 'share_copied_text', __( 'Link copied.', 'moreconvert-compare-for-woocommerce' ) ),
				'share_copy'                => $options->get_option( 'share_copy_text', __( 'Copy link', 'moreconvert-compare-for-woocommerce' ) ),
				'share_error'               => $options->get_option( 'share_error_text', __( 'Could not create the share link.', 'moreconvert-compare-for-woocommerce' ) ),
				'share_manual_copy'         => $options->get_option( 'share_manual_copy_text', __( 'Could not copy automatically. Copy this link:', 'moreconvert-compare-for-woocommerce' ) ),
				'share_disabled'            => $options->get_option( 'share_disabled_text', __( 'Sharing is disabled.', 'moreconvert-compare-for-woocommerce' ) ),
				'share_expires'             => $options->get_option( 'share_expires_text', __( 'Expires: {date}', 'moreconvert-compare-for-woocommerce' ) ),
				'share_loaded'              => $options->get_option( 'share_loaded_text', __( 'Shared comparison loaded.', 'moreconvert-compare-for-woocommerce' ) ),
				'variation_partial'         => $options->get_option( 'variation_partial_text', __( 'Showing the closest matching variation. Choose every option to add it to the cart.', 'moreconvert-compare-for-woocommerce' ) ),
				'variation_incomplete'      => $options->get_option( 'variation_incomplete_text', __( 'Choose options to fill the variation-specific values.', 'moreconvert-compare-for-woocommerce' ) ),
				'variation_invalid'         => $options->get_option( 'variation_invalid_text', __( 'That combination is unavailable. All other specifications are still shown.', 'moreconvert-compare-for-woocommerce' ) ),
				'sidebar_title'             => $options->get_option( 'sidebar_title_text', __( 'Your comparison', 'moreconvert-compare-for-woocommerce' ) ),
				'continue_shopping'         => $options->get_option( 'continue_shopping_text', __( 'Continue shopping', 'moreconvert-compare-for-woocommerce' ) ),
				'print'                     => $options->get_option( 'print_text', __( 'Print comparison', 'moreconvert-compare-for-woocommerce' ) ),
				'prefs_title'               => $options->get_option( 'prefs_title_text', __( 'Comparison settings', 'moreconvert-compare-for-woocommerce' ) ),
				'prefs_fields'              => $options->get_option( 'prefs_fields_text', __( 'Fields', 'moreconvert-compare-for-woocommerce' ) ),
				'prefs_tools'               => $options->get_option( 'prefs_tools_text', __( 'Tools', 'moreconvert-compare-for-woocommerce' ) ),
				'prefs_layout'              => $options->get_option( 'prefs_layout_text', __( 'Layout', 'moreconvert-compare-for-woocommerce' ) ),
				'prefs_reset'               => $options->get_option( 'prefs_reset_text', __( 'Reset to defaults', 'moreconvert-compare-for-woocommerce' ) ),
				'prefs_save'                => $options->get_option( 'prefs_save_text', __( 'Apply settings', 'moreconvert-compare-for-woocommerce' ) ),
				'prefs_only_diff'           => $options->get_option( 'prefs_only_diff_text', __( 'Show only differences', 'moreconvert-compare-for-woocommerce' ) ),
				'prefs_highlight'           => $options->get_option( 'prefs_highlight_text', __( 'Highlight differences', 'moreconvert-compare-for-woocommerce' ) ),
				'prefs_show_empty'          => $options->get_option( 'prefs_show_empty_text', __( 'Show fields without a value', 'moreconvert-compare-for-woocommerce' ) ),
				'filter_label'              => $options->get_option( 'filter_label_text', __( 'Filter', 'moreconvert-compare-for-woocommerce' ) ),
				'filter_all'                => $options->get_option( 'filter_all_text', __( 'All', 'moreconvert-compare-for-woocommerce' ) ),
				'quick_table_title'         => $options->get_option( 'quick_table_title_text', __( 'Compare with similar products', 'moreconvert-compare-for-woocommerce' ) ),
				'menu_label'                => $options->get_option( 'menu_label_text', __( 'Compare', 'moreconvert-compare-for-woocommerce' ) ),
				'myaccount_label'           => $options->get_option( 'myaccount_label_text', __( 'Compare', 'moreconvert-compare-for-woocommerce' ) ),
				'search_add'                => $options->get_option( 'search_add_text', __( 'Add a product', 'moreconvert-compare-for-woocommerce' ) ),
				'layout_grid'               => $options->get_option( 'layout_grid_text', __( 'Grid', 'moreconvert-compare-for-woocommerce' ) ),
				'layout_table'              => $options->get_option( 'layout_table_text', __( 'Table', 'moreconvert-compare-for-woocommerce' ) ),
				'layout_default'            => $options->get_option( 'layout_default_text', __( 'Default layout', 'moreconvert-compare-for-woocommerce' ) ),
				'clear_confirm'             => $options->get_option( 'clear_confirm_text', __( 'Clear the comparison list?', 'moreconvert-compare-for-woocommerce' ) ),
				'need_login'                => $options->get_option( 'need_login_text', __( 'Please log in to compare products.', 'moreconvert-compare-for-woocommerce' ) ),
				'list_empty'                => $options->get_option( 'list_empty_text', __( 'Your comparison list is empty.', 'moreconvert-compare-for-woocommerce' ) ),
				'storage_warning'           => $options->get_option( 'storage_warning_text', __( 'Your browser is not saving comparison data (storage blocked or full). The list may reset when you leave this page.', 'moreconvert-compare-for-woocommerce' ) ),
				'share_replace_confirm'     => $options->get_option( 'share_replace_confirm_text', __( 'Opening this shared comparison will replace your current list. Continue?', 'moreconvert-compare-for-woocommerce' ) ),
				'view_product'              => $options->get_option( 'view_product_text', __( 'View product', 'moreconvert-compare-for-woocommerce' ) ),
				'remove'                    => $options->get_option( 'remove_text', __( 'Remove from comparison', 'moreconvert-compare-for-woocommerce' ) ),
				'carousel_prev'             => $options->get_option( 'carousel_prev_text', __( 'Previous products', 'moreconvert-compare-for-woocommerce' ) ),
				'carousel_next'             => $options->get_option( 'carousel_next_text', __( 'Next products', 'moreconvert-compare-for-woocommerce' ) ),
				'carousel_hint'             => $options->get_option( 'carousel_hint_text', __( 'Compared products, scroll horizontally', 'moreconvert-compare-for-woocommerce' ) ),
			),
		);
	}
}
