<?php
/**
 * Public REST API. Namespace: moreconvert-compare/v1
 *
 * Reads are public and side-effect free. The only writes are add to cart
 * (strictly re-validated) and share snapshot creation (rate limited).
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Rest;

use MoreConvert\McCompare\Load_Compare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Compare_Controller
 */
class Compare_Controller {

	const NS = 'moreconvert-compare/v1';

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
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		if ( ! moreconvert_compare_is_true( moreconvert_compare_get_option( 'compare_enable', '1' ) ) ) {
			return;
		}
		register_rest_route(
			self::NS,
			'/catalog',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_catalog' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'ids'   => array(
						'required' => false,
						'type'     => 'string',
					),
					'share' => array(
						'required' => false,
						'type'     => 'string',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/products',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'search_products' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'category_id' => array(
						'required' => false,
						'type'     => 'integer',
					),
					'search'      => array(
						'required' => false,
						'type'     => 'string',
					),
					'page'        => array(
						'required' => false,
						'type'     => 'integer',
					),
					'per_page'    => array(
						'required' => false,
						'type'     => 'integer',
					),
					'orderby'     => array(
						'required' => false,
						'type'     => 'string',
					),
					'exclude'     => array(
						'required' => false,
						'type'     => 'string',
					),
					// Explicit anchor-less browse (empty comparison list): scope is still
					// enforced when a product is actually added.
					'unscoped'    => array(
						'required' => false,
						'type'     => 'boolean',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/variations',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_variations' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'product_id' => array(
						'required' => true,
						'type'     => 'integer',
					),
					'share'      => array(
						'required' => false,
						'type'     => 'string',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/related',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_related' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'product_id' => array(
						'required' => true,
						'type'     => 'integer',
					),
					'limit'      => array(
						'required' => false,
						'type'     => 'integer',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/resolve',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'resolve_variation' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'product_id'   => array(
						'required' => true,
						'type'     => 'integer',
					),
					'variation_id' => array(
						'required' => false,
						'type'     => 'integer',
					),
					'attributes'   => array(
						'required' => false,
						'type'     => 'object',
					),
					'share'        => array(
						'required' => false,
						'type'     => 'string',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/cart',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'add_to_cart' ),
				'permission_callback' => array( $this, 'write_permission' ),
				'args'                => array(
					'product_id'   => array(
						'required' => true,
						'type'     => 'integer',
					),
					'variation_id' => array(
						'required' => false,
						'type'     => 'integer',
					),
					'attributes'   => array(
						'required' => false,
						'type'     => 'object',
					),
					'quantity'     => array(
						'required' => false,
						'type'     => 'integer',
					),
					'surface'      => array(
						'required' => false,
						'type'     => 'string',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/share',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'create_share' ),
				'permission_callback' => array( $this, 'write_permission' ),
				'args'                => array(
					'items' => array(
						'required' => true,
						'type'     => 'array',
						'minItems' => 1,
						// No maxItems: normalize_items() caps to the live limit so a
						// stale stored list (limit lowered by admin) still shares.
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/share/(?P<token>[a-f0-9]{32})',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_share' ),
				'permission_callback' => '__return_true',
			)
		);
	}
	/**
	 * Write permission: a valid REST nonce (works for guests and users alike).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return bool|\WP_Error
	 *
	 * @reserved-for-premium Reused by premium write endpoints (nonce + guest gate).
	 */
	public function write_permission( $request ) {
		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new \WP_Error( 'moreconvert_compare_nonce', __( 'Security check failed. Please reload the page.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 403 ) );
		}
		if ( moreconvert_compare_is_true( moreconvert_compare_get_option( 'disable_guests', '0' ) ) && ! is_user_logged_in() ) {
			return new \WP_Error(
				'moreconvert_compare_login_required',
				moreconvert_compare_get_option( 'need_login_text', __( 'Please log in to compare products.', 'moreconvert-compare-for-woocommerce' ) ),
				array( 'status' => 403 )
			);
		}
		return true;
	}

	/**
	 * GET /catalog — read-only batch payloads. Also refreshes the REST nonce.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_catalog( $request ) {
		$ids      = array_filter( array_map( 'absint', explode( ',', (string) $request['ids'] ) ) );
		$allowed  = moreconvert_compare_share_capability_ids( $request['share'] );
		$response = rest_ensure_response( $this->plugin->catalog()->batch( $ids, $allowed ) );
		// Contains a fresh nonce / per-user state: never let shared caches store it.
		$response->header( 'Cache-Control', 'private, no-store' );
		return $response;
	}

	/**
	 * GET /products — category-scoped search.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function search_products( $request ) {
		$scope      = $this->plugin->scope();
		$categories = (int) $request['category_id'] ? array( (int) $request['category_id'] ) : array();
		$exclude    = array_filter( array_map( 'absint', explode( ',', (string) $request['exclude'] ) ) );
		if ( ! $categories && $exclude ) {
			$categories = $scope->shared( $exclude );
			if ( ! $categories ) {
				$anchor = $scope->anchor( $exclude );
				if ( $anchor ) {
					$categories = array( $anchor );
				}
			}
		}
		if ( $categories ) {
			$categories = array_map( 'intval', $categories );
			$filtered   = array_values( array_diff( $categories, $scope->ignored() ) );
			// Same fallback as Compare_Scope::categories(): an ignored-only
			// category request is kept so those products stay discoverable.
			$categories = $filtered ? $filtered : array_values( $categories );
		}
		$response = rest_ensure_response(
			$this->plugin->search()->search(
				$categories,
				array(
					'search'   => (string) $request['search'],
					'page'     => (int) $request['page'] ? (int) $request['page'] : 1,
					'per_page' => (int) $request['per_page'],
					'orderby'  => (string) $request['orderby'],
					'exclude'  => $exclude,
					'unscoped' => ! empty( $request['unscoped'] ) && ! $categories,
				)
			)
		);
		$response->header( 'Cache-Control', 'private, max-age=60' );
		return $response;
	}

	/**
	 * GET /variations - full dataset, requested once per product on add.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_variations( $request ) {
		$product_id   = (int) $request['product_id'];
		$allow_hidden = in_array( $product_id, moreconvert_compare_share_capability_ids( $request['share'] ), true );
		$result       = $this->plugin->variations()->full_dataset( $product_id, $allow_hidden );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$response = rest_ensure_response( $result );
		// Contains a fresh nonce / per-user state: never let shared caches store it.
		$response->header( 'Cache-Control', 'private, no-store' );
		return $response;
	}

	/**
	 * GET /related — ids for the quick table (current product first).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_related( $request ) {
		$ids = $this->plugin->quick()->related_ids( (int) $request['product_id'], (int) $request['limit'] );
		if ( is_wp_error( $ids ) ) {
			return $ids;
		}
		$response = rest_ensure_response(
			array(
				'ids'     => $ids,
				'version' => moreconvert_compare_catalog_version(),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
			)
		);
		// Contains a fresh nonce / per-user state: never let shared caches store it.
		$response->header( 'Cache-Control', 'private, no-store' );
		return $response;
	}
	/**
	 * Lightweight per-client throttle for the public resolve endpoint.
	 *
	 * @return true|\WP_Error
	 *
	 * @reserved-for-premium Throttle pattern reused by premium public endpoints.
	 */
	private function throttle_resolve() {
		$limit = (int) apply_filters( 'moreconvert_compare_resolve_rate_limit', 120 );
		if ( $limit <= 0 ) {
			return true;
		}
		$key   = 'mc_resolve_rate_' . md5( moreconvert_compare_client_ip() . '|' . get_current_user_id() );
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return new \WP_Error( 'moreconvert_compare_rate', __( 'Too many requests. Please try again shortly.', 'moreconvert-compare-for-woocommerce' ), array( 'status' => 429 ) );
		}
		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * POST /resolve — only used for products above the dataset cap.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function resolve_variation( $request ) {
		$throttled = $this->throttle_resolve();
		if ( is_wp_error( $throttled ) ) {
			return $throttled;
		}
		$product_id   = (int) $request['product_id'];
		$allow_hidden = in_array( $product_id, moreconvert_compare_share_capability_ids( $request['share'] ), true );
		$result       = $this->plugin->variations()->selection_payload(
			$product_id,
			(int) $request['variation_id'],
			$this->plugin->variations()->sanitize_attributes( (array) $request['attributes'] ),
			$allow_hidden
		);
		return is_wp_error( $result ) ? $result : rest_ensure_response( $result );
	}

	/**
	 * POST /cart — the server never trusts client price or variation data.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function add_to_cart( $request ) {
		$result = $this->plugin->cart()->add(
			(int) $request['product_id'],
			(int) $request['variation_id'],
			$this->plugin->variations()->sanitize_attributes( (array) $request['attributes'] ),
			(int) $request['quantity'] ? (int) $request['quantity'] : 1,
			sanitize_key( (string) $request['surface'] )
		);
		return is_wp_error( $result ) ? $result : rest_ensure_response( $result );
	}

	/**
	 * POST /share — the only persisted write.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create_share( $request ) {
		$result = $this->plugin->shares()->create( (array) $request['items'], get_current_user_id() );
		return is_wp_error( $result ) ? $result : rest_ensure_response( $result );
	}

	/**
	 * GET /share/{token}
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_share( $request ) {
		$result = $this->plugin->shares()->read( (string) $request['token'] );
		return is_wp_error( $result ) ? $result : rest_ensure_response( $result );
	}
}
