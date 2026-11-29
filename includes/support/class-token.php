<?php
/**
 * Share token helpers. Tokens are capabilities: high entropy, hashed at rest.
 *
 * Reserved for premium: capability tokens are reused by the premium add-on
 * for server-side list/share capabilities.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Token
 */
class Token {
	/**
	 * Generate a raw token.
	 *
	 * @return string
	 */
	public static function generate() {
		return bin2hex( random_bytes( 16 ) );
	}

	/**
	 * Hash a token for storage.
	 *
	 * @param string $raw Raw token.
	 * @return string
	 */
	public static function hash( $raw ) {
		return hash( 'sha256', (string) $raw );
	}

	/**
	 * Validate token shape (32 hex chars).
	 *
	 * @param string $token Token.
	 * @return bool
	 */
	public static function is_valid_shape( $token ) {
		return is_string( $token ) && 1 === preg_match( '/^[a-f0-9]{32}$/', $token );
	}
}
