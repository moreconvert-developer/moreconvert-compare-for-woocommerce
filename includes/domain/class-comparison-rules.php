<?php
/**
 * Pure value helpers + list limits. No WordPress dependency.
 *
 * Reserved for premium: can_add() and values_differ() are the server-side
 * list policy of the premium add-on (server + localStorage). The free
 * client applies these rules in the browser, so they are intentionally
 * uncalled in the free version.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Class Comparison_Rules
 */
class Comparison_Rules {

	const OK            = 'ok';
	const ERR_LIMIT     = 'limit_reached';
	const ERR_DUPLICATE = 'duplicate';

	/**
	 * Duplicate / limit check.
	 *
	 * @param int  $current_count   Item count.
	 * @param int  $max             Maximum.
	 * @param bool $already_present Duplicate flag.
	 * @return string
	 *
	 * @reserved-for-premium Server-side add policy for premium lists.
	 */
	public static function can_add( $current_count, $max, $already_present = false ) {
		if ( $already_present ) {
			return self::ERR_DUPLICATE;
		}
		return $current_count >= $max ? self::ERR_LIMIT : self::OK;
	}

	/**
	 * Do the normalized values differ?
	 *
	 * @param array $normalized Values (null = missing).
	 * @return bool
	 *
	 * @reserved-for-premium Server-side diff detection for premium lists.
	 */
	public static function values_differ( array $normalized ) {
		$unique = array();
		foreach ( $normalized as $value ) {
			$unique[ null === $value ? '__null__' : (string) $value ] = true;
		}
		return count( $unique ) > 1;
	}

	/**
	 * Is a value empty? Zero and false are NOT empty.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function is_empty_value( $value ) {
		return null === $value || '' === $value;
	}
}
