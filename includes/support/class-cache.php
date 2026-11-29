<?php
/**
 * Cache: persistent object cache when available, transients otherwise.
 * The namespace version doubles as the public catalog version.
 *
 * Reserved for premium: the version namespace is the invalidation backbone
 * for premium server-side lists and cached catalog payloads.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Cache
 */
class Cache {
	const GROUP       = 'moreconvert_compare';
	const VERSION_KEY = 'moreconvert_compare_cache_version';

	/**
	 * Enabled memo.
	 *
	 * @var bool|null
	 */
	private $enabled = null;

	/**
	 * Persistent flag memo.
	 *
	 * @var bool|null
	 */
	private $persistent = null;

	/**
	 * Version memo.
	 *
	 * @var int|null
	 */
	private $version = null;

	/**
	 * Is a persistent object cache in use?
	 *
	 * @return bool
	 */
	private function persistent() {
		if ( null === $this->persistent ) {
			$this->persistent = wp_using_ext_object_cache();
		}
		return $this->persistent;
	}

	/**
	 * Current namespace version (public: shipped to the browser).
	 *
	 * @return int
	 */
	public function version() {
		if ( null === $this->version ) {
			$version = false;
			if ( $this->persistent() ) {
				$version = wp_cache_get( self::VERSION_KEY, self::GROUP );
			}
			if ( false === $version ) {
				$version = (int) get_option( self::VERSION_KEY, 1 );
				if ( $this->persistent() ) {
					wp_cache_set( self::VERSION_KEY, $version, self::GROUP, 300 );
				}
			}
			$this->version = max( 1, (int) $version );
		}
		return $this->version;
	}

	/**
	 * Is caching enabled?
	 *
	 * @return bool
	 */
	public function enabled() {
		if ( null === $this->enabled ) {
			$this->enabled = moreconvert_compare_is_true( moreconvert_compare_get_option( 'enable_cache', '1' ) );
		}
		return (bool) apply_filters( 'moreconvert_compare_cache_enabled', $this->enabled );
	}

	/**
	 * Namespaced key.
	 *
	 * @param string $key Short key.
	 * @return string
	 */
	public function key( $key ) {
		return 'mc_compare_' . $this->version() . '_' . md5( $key );
	}

	/**
	 * Get a value.
	 *
	 * @param string $key Short key.
	 * @return mixed False when missing.
	 */
	public function get( $key ) {
		if ( ! $this->enabled() ) {
			return false;
		}
		if ( $this->persistent() ) {
			return wp_cache_get( $this->key( $key ), self::GROUP );
		}
		return get_transient( $this->key( $key ) );
	}

	/**
	 * Store a value.
	 *
	 * @param string $key   Short key.
	 * @param mixed  $value Value.
	 * @param int    $ttl   TTL seconds.
	 * @return bool
	 */
	public function set( $key, $value, $ttl = 0 ) {
		if ( ! $this->enabled() ) {
			return false;
		}
		$ttl = max( 1, $ttl ? (int) $ttl : (int) moreconvert_compare_get_option( 'cache_ttl', 300 ) );
		if ( $this->persistent() ) {
			return wp_cache_set( $this->key( $key ), $value, self::GROUP, $ttl );
		}
		return set_transient( $this->key( $key ), $value, $ttl );
	}

	/**
	 * Delete a key.
	 *
	 * @param string $key Short key.
	 * @return bool
	 */
	public function delete( $key ) {
		if ( $this->persistent() ) {
			return wp_cache_delete( $this->key( $key ), self::GROUP );
		}
		return delete_transient( $this->key( $key ) );
	}

	/**
	 * Invalidate the namespace. Old transients expire on their own TTL.
	 *
	 * @return void
	 */
	public function flush() {
		$next = $this->version() + 1;
		// Autoloaded: the version is read on every page (script bootstrap).
		update_option( self::VERSION_KEY, $next, true );
		if ( $this->persistent() ) {
			wp_cache_set( self::VERSION_KEY, $next, self::GROUP, 300 );
		}
		$this->version = $next;
	}
}
