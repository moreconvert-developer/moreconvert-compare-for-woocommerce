<?php
/**
 * Frontend integration. No database reads and no per-user output.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Frontend
 */
class Frontend {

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
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! moreconvert_compare_is_true( $this->plugin->options()->get_option( 'compare_enable', '1' ) ) ) {
			return;
		}
		add_action( 'init', array( $this, 'add_button' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue' ), 20 );
		add_action( 'wp_footer', array( $this, 'render_templates' ), 5 );
		add_filter( 'body_class', array( $this, 'body_classes' ) );
		add_filter( 'wp_robots', array( $this, 'action_robots' ) );
		add_action( 'wp_head', array( $this, 'action_canonical' ), 1 );
	}

	/**
	 * Keep action/share parameter URLs out of the index. Shared links stay functional;
	 * stores that want them indexed can override via the filter.
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public function action_robots( $robots ) {
		if ( isset( $_GET['add-to-moreconvert_compare'] ) || isset( $_GET['mc_compare'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only intent.
			$robots['noindex'] = true;
		}
		if ( self::is_share_request() ) {
			$robots = (array) apply_filters( 'moreconvert_compare_share_robots', array_merge( $robots, array( 'noindex' => true ) ) );
		}
		return $robots;
	}

	/**
	 * Clean canonical for action URLs on non-singular pages (core already handles singular).
	 *
	 * @return void
	 */
	public function action_canonical() {
		if ( ! isset( $_GET['add-to-moreconvert_compare'] ) && ! isset( $_GET['mc_compare'] ) && ! self::is_share_request() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		if ( is_singular() ) {
			return;
		}
		$clean = esc_url( remove_query_arg( array( 'add-to-moreconvert_compare', 'mc_compare', 'mc_share' ) ) );
		echo '<link rel="canonical" href="' . $clean . '" />' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above.
	}

	/**
	 * Is this a shared comparison request?
	 *
	 * @return bool
	 */
	public static function is_share_request() {
		return isset( $_GET['mc_share'] ) && '' !== $_GET['mc_share']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only capability.
	}
	/**
	 * Visibility root classes
	 * (the matching client guard lives in App.boot).
	 *
	 * @param array $classes Body classes.
	 * @return array
	 */
	public function body_classes( $classes ) {
		$options = $this->plugin->options();
		if ( moreconvert_compare_is_true( $options->get_option( 'hide_checkout', '1' ) ) ) {
			$classes[] = 'mc-hide-checkout';
		}
		if ( moreconvert_compare_is_true( $options->get_option( 'hide_empty', '0' ) ) ) {
			$classes[] = 'mc-hide-empty';
		}
		return $classes;
	}

	/**
	 * Enqueue. The script idles when the local list is empty, so loading it
	 * everywhere is cheap and keeps the sticky bar alive on every page.
	 *
	 * @return void
	 */
	public function maybe_enqueue() {
		$options = $this->plugin->options();
		$scope   = (string) $options->get_option( 'assets_scope', 'everywhere' );
		$load    = (bool) apply_filters( 'moreconvert_compare_enqueue_assets', 'shop' !== $scope );
		if ( ! $load ) {
			$compare_page = Menu::page_id();
			// A menu item or a custom opener can appear on any page: its counter needs the script.
			$menu_targets = array_filter( array_map( 'absint', (array) $options->get_option( 'menu_targets', array() ) ) );
			$has_opener   = ! empty( $menu_targets ) || '' !== trim( (string) $options->get_option( 'menu_custom_selector', '' ) );
			$load         = ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() ) )
							|| is_singular( 'product' )
							|| ( function_exists( 'is_account_page' ) && is_account_page() )
							|| ( $compare_page && is_page( $compare_page ) )
							|| self::content_has_shortcode()
							|| $has_opener
							|| self::is_share_request()
							|| isset( $_GET['mc_compare'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
							|| isset( $_GET['add-to-moreconvert_compare'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		if ( $load ) {
			self::enqueue_scripts();
		}
	}
	/**
	 * Does the current singular content contain a comparison shortcode?
	 *
	 * Shortcodes enqueue while the content renders, which prints the stylesheet
	 * in the footer (FOUC). Detecting them before wp_head keeps the CSS in head.
	 *
	 * @return bool
	 */
	private static function content_has_shortcode() {
		$post = is_singular() ? get_queried_object() : null;
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}
		$content = (string) $post->post_content;
		if ( '' !== $content ) {
			foreach ( array( 'moreconvert_compare_button', 'moreconvert_compare_link', 'moreconvert_compare_list', 'moreconvert_compare_quick_table' ) as $shortcode ) {
				if ( has_shortcode( $content, $shortcode ) ) {
					return true;
				}
			}
		}
		/**
		 * Force early asset loading for builder content that is not in post_content.
		 *
		 * @param bool     $needs_assets Whether the current page needs the assets.
		 * @param \WP_Post $post         Current post.
		 */
		return (bool) apply_filters( 'moreconvert_compare_content_needs_assets', false, $post );
	}

	/**
	 * Place the compare button.
	 *
	 * @return void
	 */
	public function add_button() {
		$options = $this->plugin->options();
		if ( moreconvert_compare_is_true( $options->get_option( 'show_in_single', '1' ) ) ) {
			$positions = apply_filters(
				'moreconvert_compare_button_positions',
				array(
					'before_add_to_cart_button' => array(
						'hook'     => 'woocommerce_before_add_to_cart_button',
						'priority' => 90,
					),
					'after_add_to_cart_button'  => array(
						'hook'     => 'woocommerce_after_add_to_cart_button',
						'priority' => 20,
					),
					'before_add_to_cart_form'   => array(
						'hook'     => 'woocommerce_before_add_to_cart_form',
						'priority' => 5,
					),
					'after_add_to_cart_form'    => array(
						'hook'     => 'woocommerce_after_add_to_cart_form',
						'priority' => 15,
					),
				)
			);
			$this->attach( $positions, $options->get_option( 'single_position', 'before_add_to_cart_button' ), 'print_button_single' );
		}
		if ( moreconvert_compare_is_true( $options->get_option( 'show_in_loop', '1' ) ) ) {
			$positions = apply_filters(
				'moreconvert_compare_loop_positions',
				array(
					'before_add_to_cart' => array(
						'hook'     => 'woocommerce_after_shop_loop_item',
						'priority' => 7,
					),
					'after_add_to_cart'  => array(
						'hook'     => 'woocommerce_after_shop_loop_item',
						'priority' => 15,
					),
					'before_loop_item'   => array(
						'hook'     => 'woocommerce_before_shop_loop_item',
						'priority' => 15,
					),
					'after_loop_item'    => array(
						'hook'     => 'woocommerce_after_shop_loop_item',
						'priority' => 20,
					),
				)
			);
			$this->attach( $positions, $options->get_option( 'loop_position', 'before_add_to_cart' ), 'print_button_loop' );
		}
	}

	/**
	 * Attach a callback to the configured hook. A falsy filtered map
	 * (__return_false) disables the whole placement.
	 *
	 * @param mixed  $positions Positions map (array or false).
	 * @param string $position  Selected position.
	 * @param string $callback  Method name.
	 * @return void
	 */
	private function attach( $positions, $position, $callback ) {
		if ( ! is_array( $positions ) || 'shortcode' === $position || ! isset( $positions[ $position ]['hook'] ) ) {
			return;
		}
		add_action( $positions[ $position ]['hook'], array( $this, $callback ), (int) $positions[ $position ]['priority'] );
	}

	/**
	 * Single product button.
	 *
	 * @return void
	 */
	public function print_button_single() {
		echo do_shortcode( '[moreconvert_compare_button is_single="true"]' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped in the template.
	}

	/**
	 * Loop button.
	 *
	 * @return void
	 */
	public function print_button_loop() {
		echo do_shortcode( '[moreconvert_compare_button is_single="false"]' ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped in the template.
	}

	/**
	 * Print the client templates once, only when the script is used.
	 *
	 * @return void
	 */
	public function render_templates() {
		if ( ! wp_script_is( 'moreconvert-compare', 'enqueued' ) && ! wp_script_is( 'moreconvert-compare', 'done' ) ) {
			return;
		}
		moreconvert_compare_get_template(
			'moreconvert-compare-popup.php',
			array(
				'fields_to_show' => (array) apply_filters(
					'moreconvert_compare_fields_to_show',
					(array) $this->plugin->options()->get_option( 'fields_to_show', moreconvert_compare_default_fields() )
				),
			),
			false
		);
		if ( moreconvert_compare_sidebar_active() ) {
			moreconvert_compare_get_template( 'moreconvert-compare-sidebar.php', array(), false );
		}
	}

	/**
	 * Enqueue registered assets.
	 *
	 * @return void
	 */
	public static function enqueue_scripts() {
		wp_enqueue_style( 'moreconvert-compare' );
		wp_enqueue_script( 'moreconvert-compare' );
	}

	/**
	 * Button CSS from the settings.
	 *
	 * @return string
	 */
	public static function build_custom_css() {
		$options = moreconvert_compare()->options();
		$css     = '';
		foreach ( array( 'single', 'loop' ) as $context ) {
			$selector    = '.mc-compare-scope .moreconvert-compare-button.moreconvert-compare-' . $context . '-position';
			$rules       = array();
			$border_type = $options->get_option( 'button_border_type_' . $context, 'none' );
			if ( $border_type ) {
				$rules[] = 'border-style:' . sanitize_text_field( $border_type );
			}
			$border_color = $options->get_option( 'button_border_color_' . $context, '' );
			if ( $border_color ) {
				$rules[] = 'border-color:' . sanitize_text_field( $border_color );
			}
			$rules[] = 'border-width:' . self::dimensions( $options->get_option( 'button_border_width_' . $context, array() ), '0' );
			$rules[] = 'border-radius:' . self::dimensions( $options->get_option( 'button_border_radius_' . $context, array() ), '4px' );
			$color   = $options->get_option( 'button_color_' . $context, '#515151' );
			if ( $color ) {
				$rules[] = 'color:' . sanitize_text_field( $color );
			}
			$background = $options->get_option( 'button_bg_color_' . $context, '#e9e6ed' );
			if ( $background ) {
				$rules[] = 'background-color:' . sanitize_text_field( $background );
			}
			$rules[] = 'font-size:' . self::slider( $options->get_option( 'button_font_size_' . $context, array() ), '12px' );
			$css    .= $selector . '{' . implode( ';', $rules ) . ';}';
			$icon    = self::slider( $options->get_option( 'button_icon_size_' . $context, array() ), '24px' );
			$css    .= $selector . ' .moreconvert-compare-svg svg{width:' . $icon . ';height:' . $icon . ';}';
		}
		/**
		 * Filter the generated CSS.
		 *
		 * @param string $css CSS.
		 */
		$css = apply_filters( 'moreconvert_compare_custom_css_output', $css );
		return self::esc_stylesheet( $css );
	}

	/**
	 * Dimensions value.
	 *
	 * @param mixed  $value   Stored value.
	 * @param string $fallbac Default.
	 * @return string
	 */
	private static function dimensions( $value, $fallbac ) {
		if ( ! is_array( $value ) || ! $value ) {
			return $fallbac;
		}
		$unit = isset( $value['unit'] ) ? preg_replace( '/[^a-z%]/', '', $value['unit'] ) : 'px';
		$top  = isset( $value['top'] ) && '' !== $value['top'] ? (float) $value['top'] : 0;
		if ( ! empty( $value['is_linked'] ) ) {
			return $top . $unit;
		}
		$right  = isset( $value['right'] ) && '' !== $value['right'] ? (float) $value['right'] : 0;
		$bottom = isset( $value['bottom'] ) && '' !== $value['bottom'] ? (float) $value['bottom'] : 0;
		$left   = isset( $value['left'] ) && '' !== $value['left'] ? (float) $value['left'] : 0;
		return "{$top}{$unit} {$right}{$unit} {$bottom}{$unit} {$left}{$unit}";
	}

	/**
	 * Slider value.
	 *
	 * @param mixed  $value   Stored value.
	 * @param string $fallbac Default.
	 * @return string
	 */
	private static function slider( $value, $fallbac ) {
		if ( ! is_array( $value ) || ! isset( $value['size'] ) || '' === $value['size'] ) {
			return $fallbac;
		}
		$unit = isset( $value['unit'] ) ? preg_replace( '/[^a-z%]/', '', $value['unit'] ) : 'px';
		return ( (float) $value['size'] ) . $unit;
	}

	/**
	 * Escape CSS for a style context.
	 *
	 * @param mixed $css Raw CSS.
	 * @return string
	 */
	public static function esc_stylesheet( $css ) {
		$css = (string) $css;
		if ( '' === $css ) {
			return '';
		}
		if ( function_exists( 'wp_check_invalid_utf8' ) ) {
			$css = wp_check_invalid_utf8( $css );
		}
		$css = str_replace( "\0", '', $css );
		return str_replace( '<', '\\3C ', $css );
	}
}
