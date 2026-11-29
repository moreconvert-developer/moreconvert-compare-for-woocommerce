<?php
/**
 * Settings screens (MCTOptions). Built only on plugin pages and plugin AJAX.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Admin
 */
class Admin {

	/**
	 * Singleton.
	 *
	 * @var Admin|null
	 */
	protected static $instance = null;

	/**
	 * Container.
	 *
	 * @var Load_Compare
	 */
	public $plugin;

	/**
	 * Main panel.
	 *
	 * @var MCTOptions\Admin|null
	 */
	public $main_panel = null;

	/**
	 * Text panel.
	 *
	 * @var MCTOptions\Admin|null
	 */
	public $text_panel = null;

	/**
	 * Main definition.
	 *
	 * @var array
	 */
	public $compare_options = array();

	/**
	 * Text definition.
	 *
	 * @var array
	 */
	public $text_options = array();

	/**
	 * Header menu.
	 *
	 * @var array
	 */
	public $header_menu = array();

	/**
	 * Per-request sync guard (framework save + update_option hook fire together).
	 *
	 * @var bool
	 */
	private $options_synced = false;

	/**
	 * Get singleton.
	 *
	 * @param Load_Compare|null $plugin Container.
	 * @return Admin
	 */
	public static function get_instance( $plugin = null ) {
		if ( null === self::$instance ) {
			self::$instance = new self( $plugin ? $plugin : moreconvert_compare() );
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * @param Load_Compare $plugin Container.
	 */
	public function __construct( Load_Compare $plugin ) {
		$this->plugin = $plugin;
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ), 14 );
		add_action( 'init', array( $this, 'init_options' ) );
		add_action( 'moreconvert_framework_panel_after_moreconvert_compare_options_ajax_update', array( $this, 'after_update_options' ), 10, 1 );
		add_action( 'moreconvert_framework_panel_after_moreconvert_compare_options_update', array( $this, 'after_update_options' ), 10, 1 );
		add_action( 'update_option_moreconvert_compare_options', array( $this, 'on_option_updated' ), 10, 0 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Only build panels on plugin screens and plugin AJAX saves.
	 *
	 * @return bool
	 */
	private function is_plugin_context() {
		if ( ! is_admin() ) {
			return false;
		}
		if ( wp_doing_ajax() ) {
			$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Context check only.
			return 0 === strpos( $action, 'moreconvert_compare_for_woocommerce_' );
		}
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Context check only.
		return 0 === strpos( $page, 'moreconvert-compare' );
	}

	/**
	 * Define settings.
	 *
	 * @return void
	 */
	public function init_options() {
		if ( ! $this->is_plugin_context() ) {
			return;
		}
		$this->header_menu     = apply_filters(
			'moreconvert_compare_admin_header_menu',
			array(
				array(
					'id'   => 'settings',
					'text' => __( 'Settings', 'moreconvert-compare-for-woocommerce' ),
					'url'  => add_query_arg( array( 'page' => 'moreconvert-compare' ), admin_url( 'admin.php' ) ),
				),
				array(
					'id'   => 'text',
					'text' => __( 'Text', 'moreconvert-compare-for-woocommerce' ),
					'url'  => add_query_arg( array( 'page' => 'moreconvert-compare-text-compare' ), admin_url( 'admin.php' ) ),
				),
			)
		);
		$logo                  = '<img src="' . MORECONVERT_COMPARE_URL . 'assets/img/logo.svg" width="45" height="40" alt="logo"/>';
		$this->compare_options = array(
			'options'        => apply_filters(
				'moreconvert_compare_admin_options',
				array(
					'compare' => array(
						'tabs'   => array(
							'general'    => __( 'General', 'moreconvert-compare-for-woocommerce' ),
							'button'     => __( 'Button', 'moreconvert-compare-for-woocommerce' ),
							'table'      => __( 'Comparison Table', 'moreconvert-compare-for-woocommerce' ),
							'comparison' => __( 'Comparison Rules', 'moreconvert-compare-for-woocommerce' ),
							'bar'        => __( 'Sticky Bar & Search', 'moreconvert-compare-for-woocommerce' ),
							'sidebar'    => __( 'Sidebar', 'moreconvert-compare-for-woocommerce' ),
							'quick'      => __( 'Quick Table', 'moreconvert-compare-for-woocommerce' ),
							'menu'       => __( 'Menu & Pages', 'moreconvert-compare-for-woocommerce' ),
							'share'      => __( 'Sharing', 'moreconvert-compare-for-woocommerce' ),
						),
						'fields' => array(
							'general'    => apply_filters( 'moreconvert_compare_general_settings', $this->general_fields() ),
							'button'     => apply_filters( 'moreconvert_compare_button_settings', $this->button_fields() ),
							'table'      => apply_filters( 'moreconvert_compare_table_settings', $this->table_fields() ),
							'comparison' => apply_filters( 'moreconvert_compare_comparison_settings', $this->comparison_rules_fields() ),
							'bar'        => apply_filters( 'moreconvert_compare_bar_settings', $this->bar_fields() ),
							'sidebar'    => apply_filters( 'moreconvert_compare_sidebar_settings', $this->sidebar_fields() ),
							'quick'      => apply_filters( 'moreconvert_compare_quick_settings', $this->quick_fields() ),
							'menu'       => apply_filters( 'moreconvert_compare_menu_settings', $this->menu_fields() ),
							'share'      => apply_filters( 'moreconvert_compare_share_settings', $this->share_fields() ),
						),
					),
				)
			),
			'title'          => __( 'Compare Settings', 'moreconvert-compare-for-woocommerce' ),
			'logo'           => $logo,
			'header_buttons' => array(),
			'sidebar'        => array(),
			'header_menu'    => $this->header_menu,
			'type'           => 'setting-type',
			'ajax_saving'    => true,
			'sticky_buttons' => true,
			'id'             => 'moreconvert_compare_options',
		);
		$this->text_options    = array(
			'options'        => apply_filters(
				'moreconvert_compare_text_options',
				array(
					'text' => array(
						'tabs'   => array(
							'labels'   => __( 'Labels', 'moreconvert-compare-for-woocommerce' ),
							'messages' => __( 'Messages', 'moreconvert-compare-for-woocommerce' ),
						),
						'fields' => array(
							'labels'   => apply_filters( 'moreconvert_compare_text_settings', $this->label_fields() ),
							'messages' => apply_filters( 'moreconvert_compare_message_settings', $this->message_fields() ),
						),
					),
				)
			),
			'title'          => __( 'Compare Text Settings', 'moreconvert-compare-for-woocommerce' ),
			'logo'           => $logo,
			'header_buttons' => array(),
			'sidebar'        => array(),
			'header_menu'    => $this->header_menu,
			'type'           => 'setting-type',
			'ajax_saving'    => true,
			'sticky_buttons' => true,
			'id'             => 'moreconvert_compare_options',
		);
		$this->main_panel      = new MCTOptions\Admin( $this->compare_options );
		$this->text_panel      = new MCTOptions\Admin( $this->text_options );
		$compare_options       = $this->main_panel->get_options();
		if ( empty( $compare_options ) || ! isset( $compare_options['compare'] ) ) {
			$this->main_panel->set_default_options( 'compare' );
		}
		$text_options = $this->text_panel->get_options();
		if ( empty( $text_options ) || ! isset( $text_options['text'] ) ) {
			$this->text_panel->set_default_options( 'text' );
		}
	}

	/**
	 * General tab.
	 *
	 * @return array
	 */
	private function general_fields() {
		return array_merge(
			array(
				'start-display'     => array(
					'type'  => 'start',
					'title' => __( 'Display Settings', 'moreconvert-compare-for-woocommerce' ),
					'desc'  => __( 'The comparison list lives in the visitor browser, so adding and removing products is instant and never touches the database.', 'moreconvert-compare-for-woocommerce' ),
				),
				'compare_enable'    => array(
					'label'   => __( 'Enable Compare', 'moreconvert-compare-for-woocommerce' ),
					'type'    => 'switch',
					'default' => '1',
				),
				'end-display'       => array( 'type' => 'end' ),
				'start-visibility'  => array(
					'type'  => 'start',
					'title' => __( 'Visibility', 'moreconvert-compare-for-woocommerce' ),
				),
				'hide_checkout'     => array(
					'label'   => __( 'Hide on cart and checkout pages', 'moreconvert-compare-for-woocommerce' ),
					'type'    => 'switch',
					'default' => '1',
				),
				'hide_empty'        => array(
					'label'   => __( 'Hide badges and links when the list is empty', 'moreconvert-compare-for-woocommerce' ),
					'type'    => 'switch',
					'default' => '0',
				),
				'disable_guests'    => array(
					'label'   => __( 'Disable for guests (logged-in users only)', 'moreconvert-compare-for-woocommerce' ),
					'type'    => 'switch',
					'default' => '0',
				),
				'button_categories' => array(
					'label' => __( 'Show the button only in these categories', 'moreconvert-compare-for-woocommerce' ),
					'type'  => 'search-product-cat',
					'desc'  => __( 'Leave empty to show the button everywhere. This only controls where the button is rendered — it does not restrict which products can be compared (see Comparison Rules).', 'moreconvert-compare-for-woocommerce' ),
				),
				'end-visibility'    => array( 'type' => 'end' ),

			),
			array(
				'start-advanced' => array(
					'type'  => 'start',
					'class' => 'mct-accordion',
					'title' => __( 'Performance', 'moreconvert-compare-for-woocommerce' ),
					'desc'  => __( 'Product data is fetched once per product and cached in the browser. Adding, removing and changing a variation never send a request.', 'moreconvert-compare-for-woocommerce' ),
				),
				'enable_cache'   => array(
					'label'   => __( 'Enable server cache', 'moreconvert-compare-for-woocommerce' ),
					'type'    => 'switch',
					'default' => '1',
				),
				'cache_ttl'      => array(
					'label'             => __( 'Cache lifetime (seconds)', 'moreconvert-compare-for-woocommerce' ),
					'type'              => 'number',
					'default'           => '300',
					'custom_attributes' => array(
						'min'  => '30',
						'max'  => '86400',
						'step' => '10',
					),
					'dependencies'      => array(
						'id'    => 'enable_cache',
						'value' => '1',
					),
				),
				'dataset_max'    => array(
					'label'             => __( 'Instant variation dataset limit', 'moreconvert-compare-for-woocommerce' ),
					'type'              => 'number',
					'default'           => '300',
					'custom_attributes' => array(
						'min'  => '10',
						'max'  => '2000',
						'step' => '10',
					),
					'desc'              => __( 'Products with more variations than this resolve on the server instead of in the browser.', 'moreconvert-compare-for-woocommerce' ),
				),
				'assets_scope'   => array(
					'label'   => __( 'Load comparison assets', 'moreconvert-compare-for-woocommerce' ),
					'type'    => 'select',
					'default' => 'everywhere',
					'options' => array(
						'everywhere' => __( 'Every page (sticky bar available everywhere)', 'moreconvert-compare-for-woocommerce' ),
						'shop'       => __( 'Shop, product, cart, checkout and account pages only', 'moreconvert-compare-for-woocommerce' ),
					),
					'desc'    => __( 'Shop-only mode disables the sticky bar on non-shop pages. Pages with a comparison shortcode always load the assets. Configuring a menu item or a custom opener selector also loads them everywhere, because the counter must stay live on every page.', 'moreconvert-compare-for-woocommerce' ),
				),
				'end-advanced'   => array( 'type' => 'end' ),
			),
			array(
				'start-data' => array(
					'type'  => 'start',
					'title' => __( 'Data', 'moreconvert-compare-for-woocommerce' ),
				),
			),
			array(
				'export_settings' => array(
					'label'             => __( 'Export Settings', 'moreconvert-compare-for-woocommerce' ),
					'type'              => 'button',
					'remove_name'       => true,
					'class'             => 'mct_export_file_button btn-secondary',
					'default'           => __( 'Export', 'moreconvert-compare-for-woocommerce' ),
					'help'              => __( 'This feature allows you to download a backup file of your current plugin settings. This can be useful if you want to transfer your settings to another website or keep a copy for safekeeping.', 'moreconvert-compare-for-woocommerce' ),
					'custom_attributes' => array(
						'data-option_id' => 'moreconvert_compare_options',
					),
				),
				'import_settings' => array(
					'label'             => __( 'Import Settings', 'moreconvert-compare-for-woocommerce' ),
					'type'              => 'import',
					'class'             => '',
					'remove_name'       => true,
					'default'           => __( 'Import', 'moreconvert-compare-for-woocommerce' ),
					'help'              => __( 'Upload a previously exported backup file. Importing replaces every setting in every tab, not only the ones shown here.', 'moreconvert-compare-for-woocommerce' ),
					'custom_attributes' => array(
						'data-title'       => __( 'Select Json File', 'moreconvert-compare-for-woocommerce' ),
						'data-button-text' => __( 'Select This File', 'moreconvert-compare-for-woocommerce' ),
						'data-option_id'   => 'moreconvert_compare_options',
						'data-mimetypes'   => 'application/json',
					),
				),
			),
			array(
				'remove_all_data' => array(
					'label' => __( 'Remove all data', 'moreconvert-compare-for-woocommerce' ),
					'desc'  => __( 'Check this if you want every plugin table and option removed when the plugin is deleted.', 'moreconvert-compare-for-woocommerce' ),
					'type'  => 'checkbox',
				),
				'end-data'        => array( 'type' => 'end' ),

			)
		);
	}

	/**
	 * Button tab.
	 *
	 * @return array
	 */
	private function button_fields() {
		$border_options    = array(
			'none'   => __( 'None', 'moreconvert-compare-for-woocommerce' ),
			'solid'  => __( 'Solid', 'moreconvert-compare-for-woocommerce' ),
			'double' => __( 'Double', 'moreconvert-compare-for-woocommerce' ),
			'dotted' => __( 'Dotted', 'moreconvert-compare-for-woocommerce' ),
			'dashed' => __( 'Dashed', 'moreconvert-compare-for-woocommerce' ),
		);
		$dimension_default = array(
			'top'       => '1',
			'right'     => '1',
			'bottom'    => '1',
			'left'      => '1',
			'unit'      => 'px',
			'is_linked' => '1',
		);
		$radius_default    = array(
			'top'       => '4',
			'right'     => '4',
			'bottom'    => '4',
			'left'      => '4',
			'unit'      => 'px',
			'is_linked' => '1',
		);
		$button_only       = array(
			'id'    => 'button_type',
			'value' => 'button',
		);
		$style_group       = function ( $suffix ) use ( $border_options, $dimension_default, $radius_default, $button_only ) {
			$border_dep = array(
				'id'    => 'button_border_type_' . $suffix,
				'value' => 'solid,double,dotted,dashed',
			);
			return array(
				'button_border_type_' . $suffix   => array(
					'type'         => 'select',
					'label'        => __( 'Border type', 'moreconvert-compare-for-woocommerce' ),
					'default'      => 'none',
					'options'      => $border_options,
					'dependencies' => $button_only,
				),
				'button_border_width_' . $suffix  => array(
					'type'         => 'dimensions',
					'label'        => __( 'Border size', 'moreconvert-compare-for-woocommerce' ),
					'units'        => array( 'px', 'em', 'rem' ),
					'default'      => $dimension_default,
					'dependencies' => array( $border_dep, $button_only ),
				),
				'button_border_color_' . $suffix  => array(
					'type'         => 'color',
					'label'        => __( 'Border color', 'moreconvert-compare-for-woocommerce' ),
					'default'      => '',
					'dependencies' => array( $border_dep, $button_only ),
				),
				'button_border_radius_' . $suffix => array(
					'type'         => 'dimensions',
					'label'        => __( 'Border radius', 'moreconvert-compare-for-woocommerce' ),
					'units'        => array( 'px', '%', 'em' ),
					'default'      => $radius_default,
					'dependencies' => $button_only,
				),
				'button_icon_size_' . $suffix     => array(
					'type'    => 'slider-unit',
					'label'   => __( 'Icon size', 'moreconvert-compare-for-woocommerce' ),
					'min'     => '0',
					'max'     => '100',
					'step'    => '1',
					'units'   => array( 'px', 'em', 'rem' ),
					'default' => array(
						'size' => '24',
						'unit' => 'px',
					),
				),
				'button_font_size_' . $suffix     => array(
					'type'    => 'slider-unit',
					'label'   => __( 'Font size', 'moreconvert-compare-for-woocommerce' ),
					'min'     => '0',
					'max'     => '100',
					'step'    => '1',
					'units'   => array( 'px', 'em', 'rem' ),
					'default' => array(
						'size' => '12',
						'unit' => 'px',
					),
				),
				'button_color_' . $suffix         => array(
					'type'         => 'color',
					'label'        => __( 'Text color', 'moreconvert-compare-for-woocommerce' ),
					'default'      => '#515151',
					'dependencies' => $button_only,
				),
				'button_bg_color_' . $suffix      => array(
					'type'         => 'color',
					'label'        => __( 'Background color', 'moreconvert-compare-for-woocommerce' ),
					'default'      => '#e9e6ed',
					'dependencies' => $button_only,
				),
			);
		};
		return array(
			'start-button-behavior' => array(
				'type'  => 'start',
				'title' => __( 'Button Behavior', 'moreconvert-compare-for-woocommerce' ),
			),
			'click_again'           => array(
				'label'   => __( 'Clicking a product already in the list', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'select',
				'class'   => 'select2-trigger',
				'default' => 'open',
				'options' => array(
					'open'   => __( 'Open the comparison', 'moreconvert-compare-for-woocommerce' ),
					'remove' => __( 'Remove it from the list', 'moreconvert-compare-for-woocommerce' ),
					'none'   => __( 'Do nothing', 'moreconvert-compare-for-woocommerce' ),
				),
			),
			'compare_open_behavior' => array(
				'label'   => __( 'After adding a product', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'select',
				'class'   => 'select2-trigger',
				'default' => 'sticky',
				'options' => array(
					'sticky'  => __( 'Show the sticky comparison bar', 'moreconvert-compare-for-woocommerce' ),
					'popup'   => __( 'Open the comparison popup immediately', 'moreconvert-compare-for-woocommerce' ),
					'sidebar' => __( 'Open the comparison sidebar', 'moreconvert-compare-for-woocommerce' ),
					'message' => __( 'Show a confirmation message only', 'moreconvert-compare-for-woocommerce' ),
					'none'    => __( 'Do nothing (only update the counter)', 'moreconvert-compare-for-woocommerce' ),
				),
				'desc'    => __( 'Runs only after a product is added with the compare button; menu and counter-link clicks use Menu & Pages → "Menu item click opens" instead. Choosing the sidebar makes it available automatically. The message text is editable under Text → Messages → Product added message.', 'moreconvert-compare-for-woocommerce' ),
			),
			'end-button-behavior'   => array( 'type' => 'end' ),
			'start-single'          => array(
				'type'  => 'start',
				/* translators: %s: screen location label. */
				'title' => sprintf( __( '"Add to Compare" Button %s', 'moreconvert-compare-for-woocommerce' ), '<span style="color:#fd5d00">' . __( 'on Single Product Page', 'moreconvert-compare-for-woocommerce' ) . '</span>' ),
				'class' => 'mct-accordion',
			),
			'show_in_single'        => array(
				'label'   => __( 'Show in Single Product', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
			),
			'single_position'       => array(
				'label'        => __( 'Button position', 'moreconvert-compare-for-woocommerce' ),
				'type'         => 'select',
				'class'        => 'select2-trigger',
				'options'      => apply_filters(
					'moreconvert_compare_single_position_options',
					array(
						'before_add_to_cart_button' => __( 'Before "add to cart" button', 'moreconvert-compare-for-woocommerce' ),
						'after_add_to_cart_button'  => __( 'After "add to cart" button', 'moreconvert-compare-for-woocommerce' ),
						'before_add_to_cart_form'   => __( 'Before the "add to cart" form', 'moreconvert-compare-for-woocommerce' ),
						'after_add_to_cart_form'    => __( 'After the "add to cart" form', 'moreconvert-compare-for-woocommerce' ),
						'shortcode'                 => __( 'Use shortcode', 'moreconvert-compare-for-woocommerce' ),
					)
				),
				'default'      => 'before_add_to_cart_button',
				'dependencies' => array(
					'id'    => 'show_in_single',
					'value' => '1',
				),
			),
			'shortcode_button'      => array(
				'label'        => __( 'Shortcode button', 'moreconvert-compare-for-woocommerce' ),
				'type'         => 'copy-text',
				'remove_name'  => true,
				'default'      => '[moreconvert_compare_button is_single="true"]',
				'dependencies' => array(
					array(
						'id'    => 'show_in_single',
						'value' => '1',
					),
					array(
						'id'    => 'single_position',
						'value' => 'shortcode',
					),
				),
			),
			'end-single'            => array( 'type' => 'end' ),
			'start-loop'            => array(
				'type'  => 'start',
				/* translators: %s: screen location label. */
				'title' => sprintf( __( '"Add to Compare" Button %s', 'moreconvert-compare-for-woocommerce' ), '<span style="color:#fd5d00">' . __( 'on Product Listings/Loops', 'moreconvert-compare-for-woocommerce' ) . '</span>' ),
				'class' => 'mct-accordion',
			),
			'show_in_loop'          => array(
				'label'   => __( 'Show "add to Compare" in listings', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
			),
			'loop_position'         => array(
				'label'        => __( 'Button position in listings', 'moreconvert-compare-for-woocommerce' ),
				'default'      => 'before_add_to_cart',
				'type'         => 'select',
				'class'        => 'select2-trigger',
				'options'      => apply_filters(
					'moreconvert_compare_loop_position_options',
					array(
						'before_add_to_cart' => __( 'Before "add to cart" button', 'moreconvert-compare-for-woocommerce' ),
						'after_add_to_cart'  => __( 'After "add to cart" button', 'moreconvert-compare-for-woocommerce' ),
						'before_loop_item'   => __( 'Top of the product card', 'moreconvert-compare-for-woocommerce' ),
						'after_loop_item'    => __( 'Bottom of the product card', 'moreconvert-compare-for-woocommerce' ),
						'shortcode'          => __( 'Use shortcode', 'moreconvert-compare-for-woocommerce' ),
					)
				),
				'dependencies' => array(
					'id'    => 'show_in_loop',
					'value' => '1',
				),
			),
			'loop_shortcode_button' => array(
				'label'        => __( 'Shortcode button', 'moreconvert-compare-for-woocommerce' ),
				'type'         => 'copy-text',
				'remove_name'  => true,
				'default'      => '[moreconvert_compare_button]',
				'dependencies' => array(
					array(
						'id'    => 'show_in_loop',
						'value' => '1',
					),
					array(
						'id'    => 'loop_position',
						'value' => 'shortcode',
					),
				),
			),
			'end-loop'              => array( 'type' => 'end' ),
			'start-button-style'    => array(
				'type'  => 'start',
				'title' => __( '"Add to Compare" Buttons Style', 'moreconvert-compare-for-woocommerce' ),
				'desc'  => __( 'Colors, borders and radius apply to the Button type. The Link type keeps its minimal underlined appearance; icon and font size apply to both.', 'moreconvert-compare-for-woocommerce' ),
			),
			'button_type'           => array(
				'label'   => __( 'Button type', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'select',
				'class'   => 'select2-trigger',
				'default' => 'button',
				'options' => array(
					'button' => __( 'Button', 'moreconvert-compare-for-woocommerce' ),
					'link'   => __( 'Link (adds via URL parameter)', 'moreconvert-compare-for-woocommerce' ),
				),
			),
			'button_icon_mode'      => array(
				'label'   => __( 'Icon position', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'select',
				'class'   => 'select2-trigger',
				'default' => 'left',
				'options' => array(
					'left'  => __( 'Left of the text', 'moreconvert-compare-for-woocommerce' ),
					'right' => __( 'Right of the text', 'moreconvert-compare-for-woocommerce' ),
					'only'  => __( 'Icon only', 'moreconvert-compare-for-woocommerce' ),
					'none'  => __( 'No icon', 'moreconvert-compare-for-woocommerce' ),
				),
			),
			'button_single_style'   => array(
				'section'           => 'compare',
				'label'             => __( 'Button Single style', 'moreconvert-compare-for-woocommerce' ),
				'type'              => 'group-fields',
				'custom_attributes' => array( 'style' => 'max-width:600px;' ),
				'class'             => 'mct-force-responsive-table',
				'fields'            => $style_group( 'single' ),
			),
			'button_loop_style'     => array(
				'section'           => 'compare',
				'label'             => __( 'Button Loop style', 'moreconvert-compare-for-woocommerce' ),
				'type'              => 'group-fields',
				'custom_attributes' => array( 'style' => 'max-width:600px;' ),
				'class'             => 'mct-force-responsive-table',
				'fields'            => $style_group( 'loop' ),
			),
			'end-button-style'      => array( 'type' => 'end' ),
		);
	}

	/**
	 * Table tab.
	 *
	 * @return array
	 */
	private function table_fields() {
		return array(
			'start-table'               => array(
				'type'  => 'start',
				'title' => __( 'Comparison Table', 'moreconvert-compare-for-woocommerce' ),
				'desc'  => __( 'Rows are built automatically from the real attributes and specifications of the compared products.', 'moreconvert-compare-for-woocommerce' ),
			),
			'fields_to_show'            => array(
				'label'   => __( 'Fields to Show', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'checkbox-group',
				'options' => array(
					'image'             => __( 'Image', 'moreconvert-compare-for-woocommerce' ),
					'title'             => __( 'Title', 'moreconvert-compare-for-woocommerce' ),
					'price'             => __( 'Price', 'moreconvert-compare-for-woocommerce' ),
					'sku'               => __( 'SKU', 'moreconvert-compare-for-woocommerce' ),
					'reviews'           => __( 'Review count', 'moreconvert-compare-for-woocommerce' ),
					'stock'             => __( 'Stock', 'moreconvert-compare-for-woocommerce' ),
					'add_to_cart'       => __( 'Add to cart', 'moreconvert-compare-for-woocommerce' ),
					'attributes_p'      => __( 'Attributes', 'moreconvert-compare-for-woocommerce' ),
					'variations_p'      => __( 'Variations', 'moreconvert-compare-for-woocommerce' ),
					'short_description' => __( 'Short description', 'moreconvert-compare-for-woocommerce' ),
					'weight'            => __( 'Weight', 'moreconvert-compare-for-woocommerce' ),
					'dimensions'        => __( 'Dimensions', 'moreconvert-compare-for-woocommerce' ),
				),
				'default' => moreconvert_compare_default_fields(),
			),
			'excluded_attributes'       => array(
				'label'   => __( 'Excluded attributes', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'multi-select',
				'class'   => 'mc-excluded-attributes select2-trigger',
				'options' => Support\Attribute_Catalog::options(),
				'desc'    => __( 'These attributes never appear in the comparison table. Variation selectors are not affected.', 'moreconvert-compare-for-woocommerce' ),
			),
			'show_only_differences'     => array(
				'label'   => __( 'Show only different specifications', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '0',
			),
			'highlight_differences'     => array(
				'label'   => __( 'Highlight differences', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
			),
			'show_empty_fields'         => array(
				'label'   => __( 'Show fields without a value', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '0',
			),
			'variation_fallback_parent' => array(
				'label'   => __( 'Variation values: fall back to the parent product when empty', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
			),
			'filter_hide_empty_rows'    => array(
				'label'   => __( 'Hide rows that are empty for every visible product after filtering', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
			),
			'filter_taxonomy'           => array(
				'label'   => __( 'Smart filter taxonomy', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'select',
				'class'   => 'select2-trigger',
				'default' => 'none',
				'options' => $this->taxonomy_options(),
				'desc'    => __( 'Adds a filter to the comparison bar and the comparison toolbar so visitors can focus on products sharing a term.', 'moreconvert-compare-for-woocommerce' ),
			),
			'end-table'                 => array( 'type' => 'end' ),
			'start-table-layout'        => array(
				'type'  => 'start',
				'title' => __( 'Layout', 'moreconvert-compare-for-woocommerce' ),
			),
			'table_layout'              => array(
				'label'   => __( 'Comparison layout', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'select',
				'class'   => 'select2-trigger',
				'default' => 'user',
				'options' => array(
					'grid'  => __( 'Grid (product cards)', 'moreconvert-compare-for-woocommerce' ),
					'table' => __( 'Table (frozen header and label column)', 'moreconvert-compare-for-woocommerce' ),
					'user'  => __( 'Let the visitor choose', 'moreconvert-compare-for-woocommerce' ),
				),
			),
			'table_layout_fallback'     => array(
				'label'        => __( 'Default layout for visitors', 'moreconvert-compare-for-woocommerce' ),
				'type'         => 'select',
				'class'        => 'select2-trigger',
				'default'      => 'grid',
				'options'      => array(
					'grid'  => __( 'Grid (product cards)', 'moreconvert-compare-for-woocommerce' ),
					'table' => __( 'Table (frozen header and label column)', 'moreconvert-compare-for-woocommerce' ),
				),
				'dependencies' => array(
					'id'    => 'table_layout',
					'value' => 'user',
				),
				'desc'         => __( 'Used when the visitor has not picked a layout, and always used when the visitor settings popup is disabled.', 'moreconvert-compare-for-woocommerce' ),
			),
			'table_freeze_row'          => array(
				'label'        => __( 'Freeze the table header', 'moreconvert-compare-for-woocommerce' ),
				'type'         => 'switch',
				'default'      => '1',
				'dependencies' => array(
					'id'    => 'table_layout',
					'value' => 'table,user',
				),
			),
			'table_freeze_column'       => array(
				'label'        => __( 'Freeze the label column', 'moreconvert-compare-for-woocommerce' ),
				'type'         => 'switch',
				'default'      => '1',
				'dependencies' => array(
					'id'    => 'table_layout',
					'value' => 'table,user',
				),
			),
			'table_scrollbar'           => array(
				'label'        => __( 'Custom scrollbar in the table layout', 'moreconvert-compare-for-woocommerce' ),
				'type'         => 'switch',
				'default'      => '1',
				'dependencies' => array(
					'id'    => 'table_layout',
					'value' => 'table,user',
				),
			),
			'table_min_columns'         => array(
				'label'             => __( 'Minimum table columns (filled with placeholders)', 'moreconvert-compare-for-woocommerce' ),
				'type'              => 'number',
				'default'           => '3',
				'custom_attributes' => array(
					'min'  => '2',
					'max'  => '12',
					'step' => '1',
				),
			),
			'image_size'                => array(
				'label'   => __( 'Comparison image size', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'select',
				'class'   => 'select2-trigger',
				'default' => 'woocommerce_thumbnail',
				'options' => $this->image_size_options(),
			),
			'product_link'              => array(
				'label'   => __( 'Product link behavior', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'select',
				'class'   => 'select2-trigger',
				'default' => 'same',
				'options' => array(
					'same'    => __( 'Open in the same tab', 'moreconvert-compare-for-woocommerce' ),
					'new_tab' => __( 'Open in a new tab', 'moreconvert-compare-for-woocommerce' ),
					'none'    => __( 'No link', 'moreconvert-compare-for-woocommerce' ),
				),
			),
			'end-table-layout'          => array( 'type' => 'end' ),
			'start-user-prefs'          => array(
				'type'  => 'start',
				'title' => __( 'Visitor Preferences', 'moreconvert-compare-for-woocommerce' ),
				'desc'  => __( 'Preferences are stored in the visitor browser only. No cookie, no server write. The three switches above are the starting defaults; each visitor can override them here.', 'moreconvert-compare-for-woocommerce' ),
			),
			'user_prefs_enable'         => array(
				'label'   => __( 'Enable the visitor settings popup', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
			),

			'end-user-prefs'            => array( 'type' => 'end' ),
			'start-print'               => array(
				'type'  => 'start',
				'title' => __( 'Printing', 'moreconvert-compare-for-woocommerce' ),
			),
			'print_enable'              => array(
				'label'   => __( 'Enable printing', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
				'desc'    => __( 'Shows the print button in the bar and the comparison toolbar, and allows the print shortcut below.', 'moreconvert-compare-for-woocommerce' ),
			),
			'print_shortcut'            => array(
				'label'        => __( 'Intercept Ctrl/Cmd+P while the comparison is open', 'moreconvert-compare-for-woocommerce' ),
				'type'         => 'switch',
				'default'      => '1',
				'dependencies' => array(
					'id'    => 'print_enable',
					'value' => '1',
				),
			),
			'end-print'                 => array( 'type' => 'end' ),
		);
	}

	/**
	 * Comparison rules tab.
	 *
	 * @return array
	 */
	private function comparison_rules_fields() {
		return array_merge(
			array(
				'start-comparison'   => array(
					'type'  => 'start',
					'title' => __( 'Comparison Rules', 'moreconvert-compare-for-woocommerce' ),
					'desc'  => __( 'Rules are applied instantly in the browser and re-checked on the server when a comparison is shared or added to the cart.', 'moreconvert-compare-for-woocommerce' ),
				),
				'compare_scope'      => array(
					'label'   => __( 'Which products can be compared?', 'moreconvert-compare-for-woocommerce' ),
					'type'    => 'select',
					'default' => 'soft',
					'options' => array(
						'soft'   => __( 'Same category (ask before switching category)', 'moreconvert-compare-for-woocommerce' ),
						'strict' => __( 'Same category only (block other categories)', 'moreconvert-compare-for-woocommerce' ),
						'any'    => __( 'Any product (no restriction)', 'moreconvert-compare-for-woocommerce' ),
					),
				),
				'ignored_categories' => array(
					'label' => __( 'Categories ignored for matching (promotional / SEO)', 'moreconvert-compare-for-woocommerce' ),
					'type'  => 'search-product-cat',
					'desc'  => __( 'These categories do not count when deciding whether products belong together — use them for marketing or landing categories such as "Black Friday" or "Best Sellers", not for real product types. Every product must keep at least one category outside this list; if a product has only ignored categories, they are used as a fallback so it stays comparable. This does not hide the compare button, and it never blocks a comparison in "Any product" mode.', 'moreconvert-compare-for-woocommerce' ),
				),
				'max_products'       => array(
					'label'             => __( 'Maximum entries per comparison', 'moreconvert-compare-for-woocommerce' ),
					'type'              => 'number',
					'default'           => '50',
					'custom_attributes' => array(
						'min'  => '1',
						'max'  => '100',
						'step' => '1',
					),
					'desc'              => __( 'Values above 24 load the catalog in a single larger request. Keep it low unless you really need long comparisons.', 'moreconvert-compare-for-woocommerce' ),
				),
				'end-comparison'     => array( 'type' => 'end' ),
				'start-list'         => array(
					'type'  => 'start',
					'title' => __( 'Comparison List', 'moreconvert-compare-for-woocommerce' ),
				),
				'adding_order'       => array(
					'label'   => __( 'New products are added', 'moreconvert-compare-for-woocommerce' ),
					'type'    => 'select',
					'class'   => 'select2-trigger',
					'default' => 'append',
					'options' => array(
						'append'  => __( 'At the end of the list', 'moreconvert-compare-for-woocommerce' ),
						'prepend' => __( 'At the beginning of the list', 'moreconvert-compare-for-woocommerce' ),
					),
				),
				'end-list'           => array( 'type' => 'end' ),
			),
			array(
				'start-variation-unit'            => array(
					'type'  => 'start',
					'title' => __( 'Comparison Unit', 'moreconvert-compare-for-woocommerce' ),
					'desc'  => __( 'Decide whether one comparison column represents a whole product or one exact variation.', 'moreconvert-compare-for-woocommerce' ),
				),
				'variation_compare_unit'          => array(
					'label'   => __( 'Each comparison entry is', 'moreconvert-compare-for-woocommerce' ),
					'type'    => 'select',
					'class'   => 'select2-trigger',
					'default' => 'parent',
					'options' => array(
						'parent'    => __( 'A product (the variation can be changed inside the comparison)', 'moreconvert-compare-for-woocommerce' ),
						'variation' => __( 'One exact variation (compare variations of the same product)', 'moreconvert-compare-for-woocommerce' ),
					),
					'desc'    => __( 'In "One exact variation" mode every entry is locked to the variation that was picked, so the same product can appear more than once.', 'moreconvert-compare-for-woocommerce' ),
				),
				'end-variation-unit'              => array( 'type' => 'end' ),
				'start-variation-place'           => array(
					'type'  => 'start',
					'title' => __( 'Where the variation is picked', 'moreconvert-compare-for-woocommerce' ),
				),
				'variation_selection_place'       => array(
					'label'   => __( 'Selection location', 'moreconvert-compare-for-woocommerce' ),
					'type'    => 'select',
					'class'   => 'select2-trigger',
					'default' => 'table',
					'options' => array(
						'table'   => __( 'Inside the comparison only', 'moreconvert-compare-for-woocommerce' ),
						'product' => __( 'On the product page / before adding only', 'moreconvert-compare-for-woocommerce' ),
						'both'    => __( 'Both', 'moreconvert-compare-for-woocommerce' ),
					),
					'desc'    => __( 'With "On the product page only" the comparison shows the chosen variation as a read-only chip.', 'moreconvert-compare-for-woocommerce' ),
				),
				'variation_selector_style'        => array(
					'label'        => __( 'Selector style inside the comparison', 'moreconvert-compare-for-woocommerce' ),
					'type'         => 'select',
					'class'        => 'select2-trigger',
					'default'      => 'compact',
					'options'      => array(
						'compact'     => __( 'Compact chip + popover (one line per product)', 'moreconvert-compare-for-woocommerce' ),
						'combination' => __( 'Single list of all combinations', 'moreconvert-compare-for-woocommerce' ),
						'inline'      => __( 'Full attribute list (legacy)', 'moreconvert-compare-for-woocommerce' ),
					),
					'dependencies' => array(
						'id'    => 'variation_selection_place',
						'value' => 'table,both',
					),
					'desc'         => __( 'The compact chip keeps the table header short no matter how many attributes a product has. The single list falls back to the compact chip on products with too many combinations.', 'moreconvert-compare-for-woocommerce' ),
				),
				'variation_add_without_selection' => array(
					'label'        => __( 'Adding a variable product with no variation chosen', 'moreconvert-compare-for-woocommerce' ),
					'type'         => 'select',
					'class'        => 'select2-trigger',
					'default'      => 'ask',
					'options'      => array(
						'ask'    => __( 'Open the variation picker first', 'moreconvert-compare-for-woocommerce' ),
						'parent' => __( 'Add it anyway (values stay pending)', 'moreconvert-compare-for-woocommerce' ),
						'block'  => __( 'Show a message and do not add it', 'moreconvert-compare-for-woocommerce' ),
					),
					'dependencies' => array(
						array(
							'id'    => 'variation_compare_unit',
							'value' => 'variation',
						),
						array(
							'id'    => 'variation_selection_place',
							'value' => 'product,both',
						),
					),
				),
				'end-variation-place'             => array( 'type' => 'end' ),
			),
		);
	}

	/**
	 * Sticky bar tab.
	 *
	 * @return array
	 */
	private function bar_fields() {
		return array(
			'start-bar'          => array(
				'type'  => 'start',
				'title' => __( 'Sticky Comparison Bar', 'moreconvert-compare-for-woocommerce' ),
			),
			'bar_bubble'         => array(
				'label'   => __( 'Bubble mode (floating button instead of the full bar)', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '0',
			),
			'bar_position'       => array(
				'label'   => __( 'Bar position', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'select',
				'class'   => 'select2-trigger',
				'default' => 'bottom',
				'options' => array(
					'bottom' => __( 'Bottom of the screen', 'moreconvert-compare-for-woocommerce' ),
					'top'    => __( 'Top of the screen', 'moreconvert-compare-for-woocommerce' ),
				),
			),
			'bar_align'          => array(
				'label'   => __( 'Bar alignment', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'select',
				'class'   => 'select2-trigger',
				'default' => 'right',
				'options' => array(
					'right' => __( 'Right', 'moreconvert-compare-for-woocommerce' ),
					'left'  => __( 'Left', 'moreconvert-compare-for-woocommerce' ),
				),
			),
			'bar_bg_color'       => array(
				'label'   => __( 'Bar background color', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'color',
				'default' => '#2b2e33',
			),
			'bar_btn_color'      => array(
				'label'   => __( 'Bar button color', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'color',
				'default' => '#0369a1',
			),
			'bar_open_now'       => array(
				'label'        => __( 'Expand the bar on page load', 'moreconvert-compare-for-woocommerce' ),
				'type'         => 'switch',
				'default'      => '0',
				'dependencies' => array(
					'id'    => 'bar_bubble',
					'value' => '1',
				),
			),
			'bar_click_outside'  => array(
				'label'        => __( 'Collapse the bar when clicking outside', 'moreconvert-compare-for-woocommerce' ),
				'type'         => 'select',
				'class'        => 'select2-trigger',
				'default'      => 'yes',
				'options'      => array(
					'yes'       => __( 'Yes', 'moreconvert-compare-for-woocommerce' ),
					'yes_empty' => __( 'Only when the list is empty', 'moreconvert-compare-for-woocommerce' ),
					'no'        => __( 'No', 'moreconvert-compare-for-woocommerce' ),
				),
				'dependencies' => array(
					'id'    => 'bar_bubble',
					'value' => '1',
				),
			),
			'bar_hide_closed'    => array(
				'label'        => __( 'Collapse the bar when the comparison is closed', 'moreconvert-compare-for-woocommerce' ),
				'type'         => 'switch',
				'default'      => '0',
				'dependencies' => array(
					'id'    => 'bar_bubble',
					'value' => '1',
				),
			),
			'bar_reorder'        => array(
				'label'   => __( 'Allow drag & drop reordering in the bar', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
			),
			'bar_remove_confirm' => array(
				'label'   => __( 'Ask for confirmation before clearing the list', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
			),
			'bar_search_button'  => array(
				'label'   => __( 'Show the "+" search button in the bar', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
			),
			'bar_thumbnails'     => array(
				'label'   => __( 'Show thumbnails in the bar', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
				'desc'    => __( 'When disabled, each item shows the product name instead of its image.', 'moreconvert-compare-for-woocommerce' ),
			),
			'bar_clear_button'   => array(
				'label'   => __( 'Show the clear-list button in the bar', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
			),
			'end-bar'            => array( 'type' => 'end' ),
			'start-bar-search'   => array(
				'type'  => 'start',
				'title' => __( 'Product Search', 'moreconvert-compare-for-woocommerce' ),
				'desc'  => __( 'Used by the "Add a product" modal opened from the bar and the comparison surfaces.', 'moreconvert-compare-for-woocommerce' ),
			),
			'search_limit'       => array(
				'label'             => __( 'Search results per page', 'moreconvert-compare-for-woocommerce' ),
				'type'              => 'number',
				'default'           => '10',
				'custom_attributes' => array(
					'min'  => '1',
					'max'  => '100',
					'step' => '1',
				),
			),
			'search_by_sku'      => array(
				'label'   => __( 'Enable SKU search', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
			),
			'end-bar-search'     => array( 'type' => 'end' ),
		);
	}

	/**
	 * Sidebar tab.
	 *
	 * @return array
	 */
	private function sidebar_fields() {
		return array(
			'start-sidebar'       => array(
				'type'  => 'start',
				'title' => __( 'Comparison Sidebar', 'moreconvert-compare-for-woocommerce' ),
				'desc'  => __( 'A slide-in panel that mirrors the comparison list. There is no enable switch: the sidebar becomes available automatically whenever an action opens it (Button → "After adding a product" or Menu & Pages → "Menu item click opens").', 'moreconvert-compare-for-woocommerce' ),
			),
			'sidebar_position'    => array(
				'label'   => __( 'Slide-in direction', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'select',
				'class'   => 'select2-trigger',
				'default' => 'right',
				'options' => array(
					'right' => __( 'From the right', 'moreconvert-compare-for-woocommerce' ),
					'left'  => __( 'From the left', 'moreconvert-compare-for-woocommerce' ),
				),
			),
			'sidebar_width'       => array(
				'label'   => __( 'Sidebar width', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'slider-unit',
				'min'     => '280',
				'max'     => '900',
				'step'    => '10',
				'units'   => array( 'px', '%', 'vw' ),
				'default' => array(
					'size' => '460',
					'unit' => 'px',
				),
			),
			'sidebar_price'       => array(
				'label'   => __( 'Show the price on each row', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
			),
			'sidebar_stock'       => array(
				'label'   => __( 'Show stock status on each row', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
			),
			'sidebar_variations'  => array(
				'label'   => __( 'Show the variation selector on each row', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
				'desc'    => __( 'Forced on while the add-to-cart button is enabled: a complete variation choice is required to buy from the sidebar.', 'moreconvert-compare-for-woocommerce' ),
			),
			'sidebar_add_to_cart' => array(
				'label'   => __( 'Show an "add to cart" button on each row', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
				'desc'    => __( 'Enabling this also forces the variation selector on.', 'moreconvert-compare-for-woocommerce' ),
			),
			'end-sidebar'         => array( 'type' => 'end' ),
		);
	}

	/**
	 * Quick table tab.
	 *
	 * @return array
	 */
	private function quick_fields() {
		return array(
			'start-quick'           => array(
				'type'  => 'start',
				'title' => __( 'Quick Comparison Table', 'moreconvert-compare-for-woocommerce' ),
				'desc'  => __( 'Compares the current product with related products on the single product page. It never changes the visitor list.', 'moreconvert-compare-for-woocommerce' ),
			),
			'quick_table_enable'    => array(
				'label'   => __( 'Enable on single product pages', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '0',
			),
			'quick_table_position'  => array(
				'label'        => __( 'Position', 'moreconvert-compare-for-woocommerce' ),
				'type'         => 'select',
				'class'        => 'select2-trigger',
				'default'      => 'above_related',
				'options'      => array(
					'above_related'   => __( 'Above related products', 'moreconvert-compare-for-woocommerce' ),
					'under_related'   => __( 'Under related products', 'moreconvert-compare-for-woocommerce' ),
					'replace_related' => __( 'Replace related products', 'moreconvert-compare-for-woocommerce' ),
				),
				'dependencies' => array(
					'id'    => 'quick_table_enable',
					'value' => '1',
				),
			),
			'quick_table_limit'     => array(
				'label'             => __( 'Related products to include', 'moreconvert-compare-for-woocommerce' ),
				'type'              => 'number',
				'default'           => '5',
				'custom_attributes' => array(
					'min'  => '1',
					'max'  => '12',
					'step' => '1',
				),
				'dependencies'      => array(
					'id'    => 'quick_table_enable',
					'value' => '1',
				),
			),
			'quick_table_fields'    => array(
				'label'        => __( 'Fields to Show', 'moreconvert-compare-for-woocommerce' ),
				'type'         => 'checkbox-group',
				'options'      => array(
					'image'             => __( 'Image', 'moreconvert-compare-for-woocommerce' ),
					'title'             => __( 'Title', 'moreconvert-compare-for-woocommerce' ),
					'price'             => __( 'Price', 'moreconvert-compare-for-woocommerce' ),
					'sku'               => __( 'SKU', 'moreconvert-compare-for-woocommerce' ),
					'reviews'           => __( 'Review count', 'moreconvert-compare-for-woocommerce' ),
					'stock'             => __( 'Stock', 'moreconvert-compare-for-woocommerce' ),
					'add_to_cart'       => __( 'Add to cart', 'moreconvert-compare-for-woocommerce' ),
					'attributes_p'      => __( 'Attributes', 'moreconvert-compare-for-woocommerce' ),
					'variations_p'      => __( 'Variations', 'moreconvert-compare-for-woocommerce' ),
					'short_description' => __( 'Short description', 'moreconvert-compare-for-woocommerce' ),
					'weight'            => __( 'Weight', 'moreconvert-compare-for-woocommerce' ),
					'dimensions'        => __( 'Dimensions', 'moreconvert-compare-for-woocommerce' ),
				),
				'default'      => moreconvert_compare_default_fields(),
				'dependencies' => array(
					'id'    => 'quick_table_enable',
					'value' => '1',
				),
				'desc'         => __( 'Independent from the comparison table fields: the quick table renders exactly these sections.', 'moreconvert-compare-for-woocommerce' ),
			),
			'quick_table_label'     => array(
				'label'        => __( 'Show the label column', 'moreconvert-compare-for-woocommerce' ),
				'type'         => 'switch',
				'default'      => '0',
				'dependencies' => array(
					'id'    => 'quick_table_enable',
					'value' => '1',
				),
			),
			'quick_table_shortcode' => array(
				'label'       => __( 'Shortcode', 'moreconvert-compare-for-woocommerce' ),
				'type'        => 'copy-text',
				'remove_name' => true,
				'default'     => '[moreconvert_compare_quick_table]',
			),
			'end-quick'             => array( 'type' => 'end' ),
		);
	}

	/**
	 * Menu & pages tab.
	 *
	 * @return array
	 */
	private function menu_fields() {
		return array(
			'start-menu'           => array(
				'type'  => 'start',
				'title' => __( 'Menu Item', 'moreconvert-compare-for-woocommerce' ),
			),
			'menu_targets'         => array(
				'label'   => __( 'Add a comparison item to these menus', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'multi-select',
				'class'   => 'select2-trigger',
				'options' => $this->menu_options(),
				'default' => array(),
			),
			'menu_action'          => array(
				'label'   => __( 'Menu item click opens', 'moreconvert-compare-for-woocommerce' ),
				'desc'    => __( 'Applies to the menu item, the counter-link shortcode and the custom opener selector below — not to the compare button (see Button → After adding a product). "The comparison page" opens the page selected below; without a page it falls back to the My Account tab, or to the popup when neither exists. Choosing the sidebar makes it available automatically.', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'select',
				'class'   => 'select2-trigger',
				'default' => 'popup',
				'options' => array(
					'page'    => __( 'The comparison page', 'moreconvert-compare-for-woocommerce' ),
					'popup'   => __( 'The comparison popup', 'moreconvert-compare-for-woocommerce' ),
					'sidebar' => __( 'The comparison sidebar', 'moreconvert-compare-for-woocommerce' ),
				),
			),
			'menu_custom_selector' => array(
				'label'   => __( 'Custom opener CSS selector', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'text',
				'default' => '',
				'desc'    => __( 'Any element matching this selector opens the comparison with the action above (for example .my-compare-trigger).', 'moreconvert-compare-for-woocommerce' ),
			),
			'end-menu'             => array( 'type' => 'end' ),
			'start-pages'          => array(
				'type'  => 'start',
				'title' => __( 'Pages', 'moreconvert-compare-for-woocommerce' ),
			),
			'compare_page_id'      => array(
				'label'      => __( 'Comparison page', 'moreconvert-compare-for-woocommerce' ),
				'type'       => 'page-select',
				'default'    => '0',
				'show_links' => true,
				'desc'       => __( 'The WordPress page that displays the comparison list. The list is injected automatically; add the shortcode manually only if your page builder does not use the_content.', 'moreconvert-compare-for-woocommerce' ),
			),
			'page_myaccount'       => array(
				'label'   => __( 'Add a "Compare" tab to My Account', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
			),
			'list_shortcode'       => array(
				'label'       => __( 'Comparison list shortcode', 'moreconvert-compare-for-woocommerce' ),
				'type'        => 'copy-text',
				'remove_name' => true,
				'default'     => '[moreconvert_compare_list]',
			),
			'link_shortcode'       => array(
				'label'       => __( 'Counter link shortcode', 'moreconvert-compare-for-woocommerce' ),
				'type'        => 'copy-text',
				'remove_name' => true,
				'default'     => '[moreconvert_compare_link]',
			),
			'end-pages'            => array( 'type' => 'end' ),
		);
	}

	/**
	 * Sharing tab.
	 *
	 * @return array
	 */
	private function share_fields() {
		return array(
			'start-share'      => array(
				'type'  => 'start',
				'title' => __( 'Shared comparisons', 'moreconvert-compare-for-woocommerce' ),
				'desc'  => __( 'A comparison is only stored on the server when a visitor clicks "Share comparison". The snapshot expires automatically.', 'moreconvert-compare-for-woocommerce' ),
			),
			'share_enable'     => array(
				'label'   => __( 'Enable share links', 'moreconvert-compare-for-woocommerce' ),
				'type'    => 'switch',
				'default' => '1',
			),
			'share_ttl_days'   => array(
				'label'             => __( 'Shared link lifetime (days)', 'moreconvert-compare-for-woocommerce' ),
				'type'              => 'number',
				'default'           => '30',
				'custom_attributes' => array(
					'min'  => '1',
					'max'  => '365',
					'step' => '1',
				),
				'dependencies'      => array(
					'id'    => 'share_enable',
					'value' => '1',
				),
			),
			'share_rate_limit' => array(
				'label'             => __( 'Maximum share links per visitor per hour', 'moreconvert-compare-for-woocommerce' ),
				'type'              => 'number',
				'default'           => '20',
				'custom_attributes' => array(
					'min'  => '0',
					'max'  => '500',
					'step' => '1',
				),
				'desc'              => __( '0 disables the limit.', 'moreconvert-compare-for-woocommerce' ),
				'dependencies'      => array(
					'id'    => 'share_enable',
					'value' => '1',
				),
			),
			'end-share'        => array( 'type' => 'end' ),
		);
	}

	/**
	 * Labels tab.
	 *
	 * @return array
	 */
	private function label_fields() {
		$labels = array(
			'add_to_compare_text'         => array( __( 'Add to Compare Text', 'moreconvert-compare-for-woocommerce' ), __( 'Add to Compare', 'moreconvert-compare-for-woocommerce' ) ),
			'select_product_text'         => array( __( 'Select a Product Text', 'moreconvert-compare-for-woocommerce' ), __( 'Select a Product', 'moreconvert-compare-for-woocommerce' ) ),
			'add_to_cart_text'            => array( __( 'Add to Cart Text', 'moreconvert-compare-for-woocommerce' ), __( 'Add to Cart', 'moreconvert-compare-for-woocommerce' ) ),
			'image_text'                  => array( __( 'Image Text', 'moreconvert-compare-for-woocommerce' ), __( 'Image', 'moreconvert-compare-for-woocommerce' ) ),
			'price_text'                  => array( __( 'Price Text', 'moreconvert-compare-for-woocommerce' ), __( 'Price', 'moreconvert-compare-for-woocommerce' ) ),
			'stock_text'                  => array( __( 'Stock Text', 'moreconvert-compare-for-woocommerce' ), __( 'Stock', 'moreconvert-compare-for-woocommerce' ) ),
			'sku_text'                    => array( __( 'SKU Text', 'moreconvert-compare-for-woocommerce' ), __( 'SKU', 'moreconvert-compare-for-woocommerce' ) ),
			'specifications_text'         => array( __( 'Specifications Text', 'moreconvert-compare-for-woocommerce' ), __( 'Specifications', 'moreconvert-compare-for-woocommerce' ) ),
			'reviews_text'                => array( __( 'Reviews Text', 'moreconvert-compare-for-woocommerce' ), __( 'Reviews', 'moreconvert-compare-for-woocommerce' ) ),
			'weight_text'                 => array( __( 'Weight Text', 'moreconvert-compare-for-woocommerce' ), __( 'Weight', 'moreconvert-compare-for-woocommerce' ) ),
			'dimensions_text'             => array( __( 'Dimensions Text', 'moreconvert-compare-for-woocommerce' ), __( 'Dimensions', 'moreconvert-compare-for-woocommerce' ) ),
			'short_description_text'      => array( __( 'Description Text', 'moreconvert-compare-for-woocommerce' ), __( 'Description', 'moreconvert-compare-for-woocommerce' ) ),
			'top_products_text'           => array( __( 'Top Products Text', 'moreconvert-compare-for-woocommerce' ), __( 'Top Products for Comparison', 'moreconvert-compare-for-woocommerce' ) ),
			'search_product_text'         => array( __( 'Search a Product Text', 'moreconvert-compare-for-woocommerce' ), __( 'Search a Product', 'moreconvert-compare-for-woocommerce' ) ),
			'no_products_text'            => array( __( 'No Products Text', 'moreconvert-compare-for-woocommerce' ), __( 'No products found.', 'moreconvert-compare-for-woocommerce' ) ),
			/* translators: {loaded} is replaced with the number of loaded products. */
			'product_count_template_text' => array(
				__( 'Popup product count template', 'moreconvert-compare-for-woocommerce' ),
				__( 'Showing {loaded} products', 'moreconvert-compare-for-woocommerce' ),
				sprintf(
					/* translators: %s: placeholder token (do not translate). */
					__( 'Shown in the product search popup. %s is replaced with the number of loaded products and can be used more than once.', 'moreconvert-compare-for-woocommerce' ),
					'<code>{loaded}</code>'
				),
			),
			'error_text'                  => array( __( 'Error Text', 'moreconvert-compare-for-woocommerce' ), __( 'An error occurred.', 'moreconvert-compare-for-woocommerce' ) ),
			'compare_now_text'            => array( __( 'Compare Now Text', 'moreconvert-compare-for-woocommerce' ), __( 'Compare now', 'moreconvert-compare-for-woocommerce' ) ),
			'sticky_bar_title_text'       => array( __( 'Sticky Bar Title', 'moreconvert-compare-for-woocommerce' ), __( 'Comparison list', 'moreconvert-compare-for-woocommerce' ) ),
			/* translators: {count} and {max} are replaced with the current and maximum product counts. */
			'sticky_bar_count_text'       => array(
				__( 'Sticky Bar Count Template', 'moreconvert-compare-for-woocommerce' ),
				__( '{count} of {max} products', 'moreconvert-compare-for-woocommerce' ),
				sprintf(
					/* translators: 1: current count token, 2: maximum count token (do not translate). */
					__( 'Shown in the comparison toolbar. %1$s is replaced with the current number of products and %2$s with the maximum allowed.', 'moreconvert-compare-for-woocommerce' ),
					'<code>{count}</code>',
					'<code>{max}</code>'
				),
			),
			'clear_list_text'             => array( __( 'Clear List Text', 'moreconvert-compare-for-woocommerce' ), __( 'Clear list', 'moreconvert-compare-for-woocommerce' ) ),
			'in_compare_text'             => array( __( 'Already Compared Button Text', 'moreconvert-compare-for-woocommerce' ), __( 'View comparison', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_pending_text'      => array( __( 'Pending Variation Value Hint', 'moreconvert-compare-for-woocommerce' ), __( 'Choose options to fill this value', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_row_text'          => array( __( 'Variation Row Label', 'moreconvert-compare-for-woocommerce' ), __( 'Variation', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_choose_text'       => array( __( 'Variation Chip Placeholder', 'moreconvert-compare-for-woocommerce' ), __( 'Choose options', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_done_text'         => array( __( 'Variation Picker Done Text', 'moreconvert-compare-for-woocommerce' ), __( 'Done', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_clear_text'        => array( __( 'Variation Clear Text', 'moreconvert-compare-for-woocommerce' ), __( 'Clear', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_combination_text'  => array( __( 'Variation List Placeholder', 'moreconvert-compare-for-woocommerce' ), __( 'Choose a variation', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_pick_hint_text'    => array( __( 'Variation Picker Hint', 'moreconvert-compare-for-woocommerce' ), __( 'Pick the options you want to compare.', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_add_text'          => array( __( 'Variation Picker Confirm Text', 'moreconvert-compare-for-woocommerce' ), __( 'Add to comparison', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_cancel_text'       => array( __( 'Variation Picker Cancel Text', 'moreconvert-compare-for-woocommerce' ), __( 'Cancel', 'moreconvert-compare-for-woocommerce' ) ),
			'share_text'                  => array( __( 'Share Button Text', 'moreconvert-compare-for-woocommerce' ), __( 'Share comparison', 'moreconvert-compare-for-woocommerce' ) ),
			'share_copy_text'             => array( __( 'Copy Link Button Text', 'moreconvert-compare-for-woocommerce' ), __( 'Copy link', 'moreconvert-compare-for-woocommerce' ) ),
			/* translators: {date} is replaced with the expiry date. */
			'share_expires_text'          => array(
				__( 'Share Expiry Template', 'moreconvert-compare-for-woocommerce' ),
				__( 'Expires: {date}', 'moreconvert-compare-for-woocommerce' ),
				sprintf(
					/* translators: %s: placeholder token (do not translate). */
					__( '%s is replaced with the expiry date of the share link (server time, UTC).', 'moreconvert-compare-for-woocommerce' ),
					'<code>{date}</code>'
				),
			),
			'sidebar_title_text'          => array( __( 'Sidebar Title', 'moreconvert-compare-for-woocommerce' ), __( 'Your comparison', 'moreconvert-compare-for-woocommerce' ) ),
			'continue_shopping_text'      => array( __( 'Continue Shopping Text', 'moreconvert-compare-for-woocommerce' ), __( 'Continue shopping', 'moreconvert-compare-for-woocommerce' ) ),
			'print_text'                  => array( __( 'Print Button Text', 'moreconvert-compare-for-woocommerce' ), __( 'Print comparison', 'moreconvert-compare-for-woocommerce' ) ),
			'prefs_title_text'            => array( __( 'Visitor Settings Title', 'moreconvert-compare-for-woocommerce' ), __( 'Comparison settings', 'moreconvert-compare-for-woocommerce' ) ),
			'prefs_fields_text'           => array( __( 'Visitor Settings Fields Label', 'moreconvert-compare-for-woocommerce' ), __( 'Fields', 'moreconvert-compare-for-woocommerce' ) ),
			'prefs_tools_text'            => array( __( 'Visitor Settings Tools Label', 'moreconvert-compare-for-woocommerce' ), __( 'Tools', 'moreconvert-compare-for-woocommerce' ) ),
			'prefs_layout_text'           => array( __( 'Visitor Settings Layout Label', 'moreconvert-compare-for-woocommerce' ), __( 'Layout', 'moreconvert-compare-for-woocommerce' ) ),
			'prefs_reset_text'            => array( __( 'Visitor Settings Reset Text', 'moreconvert-compare-for-woocommerce' ), __( 'Reset to defaults', 'moreconvert-compare-for-woocommerce' ) ),
			'prefs_save_text'             => array( __( 'Visitor Settings Apply Text', 'moreconvert-compare-for-woocommerce' ), __( 'Apply settings', 'moreconvert-compare-for-woocommerce' ) ),
			'prefs_only_diff_text'        => array( __( 'Visitor Tool: Only Differences', 'moreconvert-compare-for-woocommerce' ), __( 'Show only differences', 'moreconvert-compare-for-woocommerce' ) ),
			'prefs_highlight_text'        => array( __( 'Visitor Tool: Highlight', 'moreconvert-compare-for-woocommerce' ), __( 'Highlight differences', 'moreconvert-compare-for-woocommerce' ) ),
			'prefs_show_empty_text'       => array( __( 'Visitor Tool: Show Empty', 'moreconvert-compare-for-woocommerce' ), __( 'Show fields without a value', 'moreconvert-compare-for-woocommerce' ) ),
			'filter_label_text'           => array( __( 'Filter Label', 'moreconvert-compare-for-woocommerce' ), __( 'Filter', 'moreconvert-compare-for-woocommerce' ) ),
			'filter_all_text'             => array( __( 'Filter All Option', 'moreconvert-compare-for-woocommerce' ), __( 'All', 'moreconvert-compare-for-woocommerce' ) ),
			'quick_table_title_text'      => array( __( 'Quick Table Title', 'moreconvert-compare-for-woocommerce' ), __( 'Compare with similar products', 'moreconvert-compare-for-woocommerce' ) ),
			'menu_label_text'             => array( __( 'Menu Item Label', 'moreconvert-compare-for-woocommerce' ), __( 'Compare', 'moreconvert-compare-for-woocommerce' ) ),
			'myaccount_label_text'        => array( __( 'My Account Tab Label', 'moreconvert-compare-for-woocommerce' ), __( 'Compare', 'moreconvert-compare-for-woocommerce' ) ),
			'search_add_text'             => array( __( 'Bar Add Button Label', 'moreconvert-compare-for-woocommerce' ), __( 'Add a product', 'moreconvert-compare-for-woocommerce' ) ),
			'layout_grid_text'            => array( __( 'Grid Layout Label', 'moreconvert-compare-for-woocommerce' ), __( 'Grid', 'moreconvert-compare-for-woocommerce' ) ),
			'layout_table_text'           => array( __( 'Table Layout Label', 'moreconvert-compare-for-woocommerce' ), __( 'Table', 'moreconvert-compare-for-woocommerce' ) ),
			'layout_default_text'         => array( __( 'Default Layout Label', 'moreconvert-compare-for-woocommerce' ), __( 'Default layout', 'moreconvert-compare-for-woocommerce' ) ),
		);
		$fields = array(
			'start-labels' => array(
				'type'  => 'start',
				'title' => __( 'Text Settings', 'moreconvert-compare-for-woocommerce' ),
			),
		);
		foreach ( $labels as $key => $definition ) {
			$fields[ $key ] = array(
				'label'        => $definition[0],
				'type'         => 'text',
				'translatable' => true,
				'default'      => $definition[1],
			);
			if ( isset( $definition[2] ) ) {
				$fields[ $key ]['desc'] = $definition[2];
			}
		}
		$fields['end-labels'] = array( 'type' => 'end' );
		return $fields;
	}

	/**
	 * Messages tab.
	 *
	 * @return array
	 */
	private function message_fields() {
		$messages = array(
			'type_mismatch_text'             => array( __( 'Different category message', 'moreconvert-compare-for-woocommerce' ), __( 'These products are in different categories. Replace the current list?', 'moreconvert-compare-for-woocommerce' ) ),
			'scope_blocked_text'             => array( __( 'Blocked category message', 'moreconvert-compare-for-woocommerce' ), __( 'Only products from the same category can be compared.', 'moreconvert-compare-for-woocommerce' ) ),
			'added_text'                     => array( __( 'Product added message', 'moreconvert-compare-for-woocommerce' ), __( 'Added to the comparison list.', 'moreconvert-compare-for-woocommerce' ) ),
			'removed_text'                   => array( __( 'Product removed message', 'moreconvert-compare-for-woocommerce' ), __( 'Removed from the comparison list.', 'moreconvert-compare-for-woocommerce' ) ),
			'limit_reached_text'             => array( __( 'Maximum products message', 'moreconvert-compare-for-woocommerce' ), __( 'You reached the maximum number of products.', 'moreconvert-compare-for-woocommerce' ) ),
			'invalid_variation_text'         => array( __( 'Incomplete variation message', 'moreconvert-compare-for-woocommerce' ), __( 'Select all options to add this product to the cart.', 'moreconvert-compare-for-woocommerce' ) ),
			'cart_added_text'                => array( __( 'Added to cart message', 'moreconvert-compare-for-woocommerce' ), __( 'Added to cart.', 'moreconvert-compare-for-woocommerce' ) ),
			'cart_error_text'                => array( __( 'Add to cart error message', 'moreconvert-compare-for-woocommerce' ), __( 'This product could not be added to the cart.', 'moreconvert-compare-for-woocommerce' ) ),
			'unavailable_text'               => array( __( 'Unavailable product message', 'moreconvert-compare-for-woocommerce' ), __( 'This product is no longer available.', 'moreconvert-compare-for-woocommerce' ) ),
			'share_copied_text'              => array( __( 'Link copied message', 'moreconvert-compare-for-woocommerce' ), __( 'Link copied.', 'moreconvert-compare-for-woocommerce' ) ),
			'share_error_text'               => array( __( 'Share error message', 'moreconvert-compare-for-woocommerce' ), __( 'Could not create the share link.', 'moreconvert-compare-for-woocommerce' ) ),
			'share_manual_copy_text'         => array( __( 'Manual copy message', 'moreconvert-compare-for-woocommerce' ), __( 'Could not copy automatically. Copy this link:', 'moreconvert-compare-for-woocommerce' ) ),
			'share_disabled_text'            => array( __( 'Sharing disabled message', 'moreconvert-compare-for-woocommerce' ), __( 'Sharing is disabled.', 'moreconvert-compare-for-woocommerce' ) ),
			'share_loaded_text'              => array( __( 'Shared list loaded message', 'moreconvert-compare-for-woocommerce' ), __( 'Shared comparison loaded.', 'moreconvert-compare-for-woocommerce' ) ),
			'clear_confirm_text'             => array( __( 'Clear list confirmation', 'moreconvert-compare-for-woocommerce' ), __( 'Clear the comparison list?', 'moreconvert-compare-for-woocommerce' ) ),
			'need_login_text'                => array( __( 'Login required message', 'moreconvert-compare-for-woocommerce' ), __( 'Please log in to compare products.', 'moreconvert-compare-for-woocommerce' ) ),
			'list_empty_text'                => array( __( 'Empty comparison page message', 'moreconvert-compare-for-woocommerce' ), __( 'Your comparison list is empty.', 'moreconvert-compare-for-woocommerce' ) ),
			'storage_warning_text'           => array( __( 'Storage warning', 'moreconvert-compare-for-woocommerce' ), __( 'Your browser is not saving comparison data (storage blocked or full). The list may reset when you leave this page.', 'moreconvert-compare-for-woocommerce' ) ),
			'share_replace_confirm_text'     => array( __( 'Share replace confirm message', 'moreconvert-compare-for-woocommerce' ), __( 'Opening this shared comparison will replace your current list. Continue?', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_partial_text'         => array( __( 'Closest variation message', 'moreconvert-compare-for-woocommerce' ), __( 'Showing the closest matching variation. Choose every option to add it to the cart.', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_incomplete_text'      => array( __( 'Variation values pending message', 'moreconvert-compare-for-woocommerce' ), __( 'Choose options to fill the variation-specific values.', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_invalid_text'         => array( __( 'Unavailable combination message', 'moreconvert-compare-for-woocommerce' ), __( 'That combination is unavailable. All other specifications are still shown.', 'moreconvert-compare-for-woocommerce' ) ),
			'view_product_text'              => array( __( 'View product text', 'moreconvert-compare-for-woocommerce' ), __( 'View product', 'moreconvert-compare-for-woocommerce' ) ),
			'remove_text'                    => array( __( 'Remove from comparison text', 'moreconvert-compare-for-woocommerce' ), __( 'Remove from comparison', 'moreconvert-compare-for-woocommerce' ) ),
			'carousel_prev_text'             => array( __( 'Previous products text', 'moreconvert-compare-for-woocommerce' ), __( 'Previous products', 'moreconvert-compare-for-woocommerce' ) ),
			'carousel_next_text'             => array( __( 'Next products text', 'moreconvert-compare-for-woocommerce' ), __( 'Next products', 'moreconvert-compare-for-woocommerce' ) ),
			'carousel_hint_text'             => array( __( 'Carousel hint text', 'moreconvert-compare-for-woocommerce' ), __( 'Compared products, scroll horizontally', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_choose_first_text'    => array( __( 'Variation required message', 'moreconvert-compare-for-woocommerce' ), __( 'Choose the options of this product first.', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_incomplete_pick_text' => array( __( 'Variation picker incomplete message', 'moreconvert-compare-for-woocommerce' ), __( 'Select every option to continue.', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_duplicate_text'       => array( __( 'Duplicate variation message', 'moreconvert-compare-for-woocommerce' ), __( 'This variation is already in the comparison.', 'moreconvert-compare-for-woocommerce' ) ),
			'variation_same_parent_text'     => array( __( 'Same-product variations hint', 'moreconvert-compare-for-woocommerce' ), __( 'Comparing variations of the same product. Identical rows are hidden.', 'moreconvert-compare-for-woocommerce' ) ),

		);
		$fields = array(
			'start-messages' => array(
				'type'  => 'start',
				'title' => __( 'Interface messages', 'moreconvert-compare-for-woocommerce' ),
			),
		);
		foreach ( $messages as $key => $definition ) {
			$fields[ $key ] = array(
				'label'        => $definition[0],
				'type'         => 'text',
				'translatable' => true,
				'default'      => $definition[1],
			);
		}
		$fields['end-messages'] = array( 'type' => 'end' );
		return $fields;
	}

	/**
	 * After save: persist the uninstall flag and invalidate caches.
	 *
	 * @param array $new_options New options (empty on the non-AJAX path).
	 * @return void
	 */
	public function after_update_options( $new_options = array() ) {
		if ( $this->options_synced ) {
			return;
		}
		$this->options_synced = true;
		if ( isset( $new_options['compare'] ) ) {
			$state = isset( $new_options['compare']['remove_all_data'] ) ? sanitize_text_field( wp_unslash( $new_options['compare']['remove_all_data'] ) ) : '';
		} else {
			$fresh = get_option( 'moreconvert_compare_options', array() );
			$state = isset( $fresh['compare']['remove_all_data'] ) ? sanitize_text_field( $fresh['compare']['remove_all_data'] ) : '';
		}
		update_option( 'moreconvert_compare_remove_all_data', $state, false );
		moreconvert_compare_normalize_sidebar_options();
		$this->plugin->cache()->flush();
	}

	/**
	 * Raw option update (covers the MCTOptions import path, which writes the option directly).
	 *
	 * @return void
	 */
	public function on_option_updated() {
		$this->after_update_options();
	}

	/**
	 * Menus.
	 *
	 * @return void
	 */
	public function add_admin_menu() {
		add_menu_page(
			__( 'MC Compare', 'moreconvert-compare-for-woocommerce' ),
			__( 'MC Compare', 'moreconvert-compare-for-woocommerce' ),
			'manage_options',
			'moreconvert-compare',
			array( $this, 'show_compare_settings_page' ),
			MORECONVERT_COMPARE_URL . 'assets/img/compare.svg',
			56
		);
		$settings = add_submenu_page( 'moreconvert-compare', __( 'Settings', 'moreconvert-compare-for-woocommerce' ), __( 'Settings', 'moreconvert-compare-for-woocommerce' ), 'manage_options', 'moreconvert-compare', array( $this, 'show_compare_settings_page' ) );
		$texts    = add_submenu_page( 'moreconvert-compare', __( 'Text', 'moreconvert-compare-for-woocommerce' ), __( 'Text', 'moreconvert-compare-for-woocommerce' ), 'manage_options', 'moreconvert-compare-text-compare', array( $this, 'show_text_settings_page' ) );
		if ( $this->main_panel ) {
			add_action( 'load-' . $settings, array( $this->main_panel, 'init' ) );
		}
		if ( $this->text_panel ) {
			add_action( 'load-' . $texts, array( $this->text_panel, 'init' ) );
		}
	}

	/**
	 * Framework assets on plugin pages only.
	 *
	 * @param string $hook Current page hook.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'moreconvert-compare' ) ) {
			return;
		}
		if ( $this->main_panel ) {
			$this->main_panel->enqueue_admin_js();
		}
		add_filter( 'admin_body_class', array( $this, 'manage_body_class' ) );
	}

	/**
	 * Framework body class.
	 *
	 * @param string $classes Existing classes.
	 * @return string
	 */
	public function manage_body_class( $classes ) {
		return $classes . ' mct-option-page ';
	}

	/**
	 * Main settings page.
	 *
	 * @return void
	 */
	public function show_compare_settings_page() {
		echo '<div id="moreconvert_compare_options">';
		$fields = new MCTOptions\Fields( $this->compare_options );
		$fields->output();
		echo '</div><div id="snackbar"></div>';
	}

	/**
	 * Text settings page.
	 *
	 * @return void
	 */
	public function show_text_settings_page() {
		echo '<div id="moreconvert_compare_options">';
		$fields = new MCTOptions\Fields( $this->text_options );
		$fields->output();
		echo '</div><div id="snackbar"></div>';
	}

	/**
	 * Registered image sizes for the comparison images.
	 *
	 * @return array
	 */
	private function image_size_options() {
		$options = array();
		foreach ( (array) get_intermediate_image_sizes() as $size ) {
			$options[ $size ] = ucwords( str_replace( array( '_', '-' ), ' ', $size ) );
		}
		return array_merge(
			array( 'woocommerce_thumbnail' => __( 'WooCommerce thumbnail', 'moreconvert-compare-for-woocommerce' ) ),
			$options,
			array( 'full' => __( 'Full size', 'moreconvert-compare-for-woocommerce' ) )
		);
	}

	/**
	 * Public product taxonomies for the smart filter.
	 *
	 * @return array
	 */
	private function taxonomy_options() {
		$options = array( 'none' => __( 'None (no filter)', 'moreconvert-compare-for-woocommerce' ) );
		foreach ( (array) get_object_taxonomies( 'product', 'objects' ) as $taxonomy ) {
			if ( empty( $taxonomy->public ) ) {
				continue;
			}
			$options[ $taxonomy->name ] = $taxonomy->labels->singular_name . ' (' . $taxonomy->name . ')';
		}
		return $options;
	}

	/**
	 * Navigation menus for the menu-item targets.
	 *
	 * @return array
	 */
	private function menu_options() {
		$options = array();
		foreach ( (array) wp_get_nav_menus() as $menu ) {
			$options[ (int) $menu->term_id ] = $menu->name;
		}
		return $options;
	}
}
