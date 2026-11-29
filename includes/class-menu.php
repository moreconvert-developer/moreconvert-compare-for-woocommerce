<?php
/**
 * Navigation menu item with a live counter badge, and the My Account
 * "Compare" endpoint. The badge value is filled by the browser only.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Menu
 */
class Menu {

	/**
	 * Container.
	 *
	 * @var Load_Compare
	 */
	private $plugin;

	/**
	 * Per-request rewrite flush guard.
	 *
	 * @var bool
	 */
	private $flushed = false;

	/**
	 * Per-request memo of the resolved comparison page id.
	 *
	 * @var int|null
	 */
	private static $page_id_memo = null;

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
		add_filter( 'wp_nav_menu_items', array( $this, 'nav_items' ), 99, 2 );
		add_action( 'init', array( $this, 'register_endpoint' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'account_menu_items' ) );
		add_action( 'woocommerce_account_compare_endpoint', array( $this, 'endpoint_content' ) );
		add_action( 'update_option_moreconvert_compare_options', array( $this, 'maybe_flush' ), 20, 0 );
		add_filter( 'the_content', array( $this, 'page_content' ), 20 );
	}

	/**
	 * Selected comparison page id (0 = none / not published).
	 *
	 * @return int
	 */
	public static function page_id() {
		if ( null !== self::$page_id_memo ) {
			return self::$page_id_memo;
		}
		$page_id = absint( moreconvert_compare_get_option( 'compare_page_id', 0 ) );
		if ( ! $page_id || 'page' !== get_post_type( $page_id ) || 'publish' !== get_post_status( $page_id ) ) {
			$page_id = 0;
		}
		self::$page_id_memo = $page_id;
		return $page_id;
	}

	/**
	 * Comparison page URL used by menu items and counter links.
	 * Priority: dedicated page > My Account endpoint > popup on the home page.
	 *
	 * @return string
	 */
	public static function page_url() {
		$page_id = self::page_id();
		if ( $page_id ) {
			return (string) get_permalink( $page_id );
		}
		if ( self::page_requires_login() ) {
			return wc_get_account_endpoint_url( 'compare' );
		}
		return home_url( '/?mc_compare=1' );
	}

	/**
	 * Append the comparison item to the targeted menus.
	 *
	 * @param string    $items Menu items HTML.
	 * @param \stdClass $args  wp_nav_menu args.
	 * @return string
	 */
	public function nav_items( $items, $args ) {
		$targets = array_values( array_filter( array_map( 'absint', (array) $this->plugin->options()->get_option( 'menu_targets', array() ) ) ) );
		if ( ! $targets ) {
			return $items;
		}
		$menu_id = $this->resolve_menu_id( $args );
		if ( ! $menu_id || ! in_array( $menu_id, $targets, true ) ) {
			return $items;
		}
		$label  = (string) apply_filters(
			'moreconvert_compare_menu_item_label',
			$this->plugin->options()->get_option( 'menu_label_text', __( 'Compare', 'moreconvert-compare-for-woocommerce' ) )
		);
		$action = (string) $this->plugin->options()->get_option( 'menu_action', 'popup' );
		if ( ! in_array( $action, array( 'page', 'popup', 'sidebar' ), true ) ) {
			$action = 'popup';
		}
		$item  = '<li class="menu-item menu-item-type-moreconvert_compare moreconvert-compare-menu-item mc-compare-scope">';
		$item .= '<a href="' . esc_url( self::page_url() ) . '" data-mc-menu-action="' . esc_attr( $action ) . '">';
		$item .= '<span class="moreconvert-compare-menu-label">' . esc_html( $label ) . '</span>';
		$item .= '<span class="mc-compare-count" data-mc-count="0">0</span>';
		$item .= '</a></li>';
		/**
		 * Filter the rendered menu item HTML.
		 *
		 * @param string    $item HTML.
		 * @param \stdClass $args wp_nav_menu args.
		 */
		$item = (string) apply_filters( 'moreconvert_compare_menu_item', $item, $args );
		return $items . $item;
	}

	/**
	 * Resolve the current menu to a term id (WP_Term, id, slug, name or theme location).
	 *
	 * @param \stdClass $args wp_nav_menu args.
	 * @return int
	 */
	private function resolve_menu_id( $args ) {
		$menu = isset( $args->menu ) ? $args->menu : '';
		if ( $menu instanceof \WP_Term ) {
			return (int) $menu->term_id;
		}
		if ( is_numeric( $menu ) && (int) $menu > 0 ) {
			return (int) $menu;
		}
		if ( is_string( $menu ) && '' !== $menu ) {
			$term = get_term_by( 'slug', $menu, 'nav_menu' );
			if ( ! $term ) {
				$term = get_term_by( 'name', $menu, 'nav_menu' );
			}
			if ( $term && ! is_wp_error( $term ) ) {
				return (int) $term->term_id;
			}
		}
		$location = isset( $args->theme_location ) ? (string) $args->theme_location : '';
		if ( $location ) {
			$locations = get_nav_menu_locations();
			if ( isset( $locations[ $location ] ) ) {
				return (int) $locations[ $location ];
			}
		}
		return 0;
	}

	/**
	 * My Account endpoint.
	 *
	 * @return void
	 */
	public function register_endpoint() {
		if ( moreconvert_compare_is_true( $this->plugin->options()->get_option( 'page_myaccount', '1' ) ) ) {
			add_rewrite_endpoint( 'compare', EP_PAGES );
		}
	}

	/**
	 * Insert the tab right before "customer-logout".
	 *
	 * @param array $items Account menu items.
	 * @return array
	 */
	public function account_menu_items( $items ) {
		if ( ! moreconvert_compare_is_true( $this->plugin->options()->get_option( 'page_myaccount', '1' ) ) ) {
			return $items;
		}
		$label = (string) apply_filters(
			'moreconvert_compare_myaccount_label',
			$this->plugin->options()->get_option( 'myaccount_label_text', __( 'Compare', 'moreconvert-compare-for-woocommerce' ) )
		);
		$out   = array();
		foreach ( $items as $key => $text ) {
			if ( 'customer-logout' === $key ) {
				$out['compare'] = $label;
			}
			$out[ $key ] = $text;
		}
		if ( ! isset( $out['compare'] ) ) {
			$out['compare'] = $label;
		}
		return $out;
	}

	/**
	 * Does the comparison page URL require login (My Account endpoint)?
	 * A dedicated public page never requires login.
	 *
	 * @return bool
	 */
	public static function page_requires_login() {
		if ( self::page_id() ) {
			return false;
		}
		return moreconvert_compare_is_true( moreconvert_compare_get_option( 'page_myaccount', '1' ) ) && function_exists( 'wc_get_account_endpoint_url' );
	}

	/**
	 * Endpoint content.
	 *
	 * @return void
	 */
	public function endpoint_content() {
		$content = do_shortcode( '[moreconvert_compare_list]' );
		/**
		 * Filter the My Account comparison tab content.
		 *
		 * @param string $content HTML.
		 */
		echo wp_kses_post( apply_filters( 'moreconvert_compare_myaccount_content', $content ) );
	}

	/**
	 * Inject the comparison list into the selected page when the content
	 * does not already contain the shortcode.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function page_content( $content ) {
		$page_id = self::page_id();
		if ( ! $page_id || ! is_page( $page_id ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		if ( has_shortcode( (string) $content, 'moreconvert_compare_list' ) ) {
			return $content;
		}
		return $content . do_shortcode( '[moreconvert_compare_list]' );
	}

	/**
	 * Refresh rewrite rules only when the My Account endpoint state changed.
	 *
	 * @return void
	 */
	public function maybe_flush() {
		if ( $this->flushed ) {
			return;
		}
		if ( ! get_option( 'permalink_structure' ) ) {
			return; // Plain permalinks: the endpoint does not use rewrite rules.
		}
		$enabled      = moreconvert_compare_is_true( moreconvert_compare_get_option( 'page_myaccount', '1' ) );
		$has_endpoint = $this->has_compare_rules();
		if ( $enabled === $has_endpoint ) {
			return;
		}
		$this->flushed = true;
		if ( $enabled ) {
			add_rewrite_endpoint( 'compare', EP_PAGES );
		} else {
			// init registered the endpoint with the previous value: drop it from the
			// regenerated rules so disabling takes effect on this very request.
			add_filter( 'rewrite_rules_array', array( $this, 'strip_compare_rules' ) );
		}
		flush_rewrite_rules( false );
	}
	/**
	 * Is the Compare endpoint present in the stored rewrite rules?
	 *
	 * @return bool
	 */
	private function has_compare_rules() {
		$rules = get_option( 'rewrite_rules' );
		if ( ! is_array( $rules ) ) {
			return false;
		}
		foreach ( array_keys( $rules ) as $pattern ) {
			// Match only the endpoint signature, never page rules such as
			// parent/compare/?$ (a child page slug must survive a flush).
			if ( false !== strpos( (string) $pattern, 'compare(/(.*))?/?$' ) ) {
				return true;
			}
		}
		return false;
	}
	/**
	 * Remove the Compare endpoint rules while the My Account tab is disabled.
	 *
	 * @param array $rules Rewrite rules.
	 * @return array
	 */
	public function strip_compare_rules( $rules ) {
		foreach ( array_keys( (array) $rules ) as $pattern ) {
			// Only the Compare endpoint signature; unrelated /compare page
			// rules from other plugins/pages must never be stripped.
			if ( false !== strpos( (string) $pattern, 'compare(/(.*))?/?$' ) ) {
				unset( $rules[ $pattern ] );
			}
		}
		return $rules;
	}
}
