<?php
/**
 * Plugin container.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare;

use MoreConvert\McCompare\MCTOptions\Options;
use MoreConvert\McCompare\Repository\Snapshot_Repository;
use MoreConvert\McCompare\Service\Catalog_Service;
use MoreConvert\McCompare\Service\Field_Service;
use MoreConvert\McCompare\Service\Variation_Service;
use MoreConvert\McCompare\Service\Cart_Service;
use MoreConvert\McCompare\Service\Search_Service;
use MoreConvert\McCompare\Service\Share_Service;
use MoreConvert\McCompare\Support\Cache;
use MoreConvert\McCompare\Support\Compare_Scope;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Load_Compare
 */
class Load_Compare {

	/**
	 * Singleton.
	 *
	 * @var Load_Compare|null
	 */
	protected static $instance = null;

	/**
	 * Services.
	 *
	 * @var array
	 */
	private $services = array();

	/**
	 * Settings accessor.
	 *
	 * @var Options|null
	 */
	private $options = null;

	/**
	 * Boot flag.
	 *
	 * @var bool
	 */
	private $booted = false;

	/**
	 * Singleton accessor.
	 *
	 * @return Load_Compare
	 */
	public static function get_instance(): Load_Compare {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register module hooks.
	 *
	 * @return void
	 */
	public function boot() {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;
		( new Hooks( $this ) )->register();
		( new Assets() )->register();
		( new Shortcodes( $this ) )->register();
		( new Frontend( $this ) )->register();
		( new Menu( $this ) )->register();
		$this->quick()->register();
		add_action( 'rest_api_init', array( $this, 'register_rest' ) );
		if ( is_admin() ) {
			Admin::get_instance( $this );
		}
		do_action( 'moreconvert_compare_loaded', $this );
	}

	/**
	 * REST routes.
	 *
	 * @return void
	 */
	public function register_rest() {
		( new Rest\Compare_Controller( $this ) )->register_routes();
	}

	/**
	 * Settings.
	 *
	 * @return Options
	 */
	public function options(): Options {
		if ( null === $this->options ) {
			$this->options = new Options( 'moreconvert_compare_options' );
		}
		return $this->options;
	}

	/**
	 * Cache.
	 *
	 * @return Cache
	 */
	public function cache(): Cache {
		return $this->service( 'cache', Cache::class, false );
	}

	/**
	 * Comparability policy.
	 *
	 * @return Compare_Scope
	 */
	public function scope(): Compare_Scope {
		return $this->service( 'scope', Compare_Scope::class, false );
	}

	/**
	 * Snapshot storage.
	 *
	 * @return Snapshot_Repository
	 */
	public function snapshots(): Snapshot_Repository {
		return $this->service( 'snapshots', Snapshot_Repository::class, false );
	}

	/**
	 * Read-only product catalog.
	 *
	 * @return Catalog_Service
	 */
	public function catalog() {
		return $this->service( 'catalog', Catalog_Service::class );
	}

	/**
	 * Comparison rows.
	 *
	 * @return Field_Service
	 */
	public function fields() {
		return $this->service( 'fields', Field_Service::class );
	}

	/**
	 * Variation handling.
	 *
	 * @return Variation_Service
	 */
	public function variations() {
		return $this->service( 'variations', Variation_Service::class );
	}

	/**
	 * Cart.
	 *
	 * @return Cart_Service
	 */
	public function cart() {
		return $this->service( 'cart', Cart_Service::class );
	}

	/**
	 * Search.
	 *
	 * @return Search_Service
	 */
	public function search() {
		return $this->service( 'search', Search_Service::class );
	}

	/**
	 * Shared comparisons.
	 *
	 * @return Share_Service
	 */
	public function shares() {
		return $this->service( 'shares', Share_Service::class );
	}

	/**
	 * Quick related-products table.
	 *
	 * @return Quick_Table
	 */
	public function quick() {
		return $this->service( 'quick', Quick_Table::class );
	}

	/**
	 * Service factory.
	 *
	 * @param string $key          Key.
	 * @param string $class_name        Class name.
	 * @param bool   $with_context Pass the container to the constructor.
	 * @return object
	 */
	private function service( $key, $class_name, $with_context = true ) {
		if ( ! isset( $this->services[ $key ] ) ) {
			$this->services[ $key ] = $with_context ? new $class_name( $this ) : new $class_name();
		}
		return $this->services[ $key ];
	}
}
