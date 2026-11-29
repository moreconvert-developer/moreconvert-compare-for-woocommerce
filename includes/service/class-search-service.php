<?php
/**
 * Category-scoped product search using the native WordPress term index.
 *
 * @package MoreConvert Compare for WooCommerce
 */

namespace MoreConvert\McCompare\Service;

use MoreConvert\McCompare\Load_Compare;
use MoreConvert\McCompare\Support\Compare_Scope;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Search_Service
 */
class Search_Service {
	/**
	 * Container.
	 *
	 * @var Load_Compare
	 */
	private $plugin;

	/**
	 * Lookup table existence memo.
	 *
	 * @var bool|null
	 */
	private $has_lookup = null;

	/**
	 * Constructor.
	 *
	 * @param Load_Compare $plugin Container.
	 */
	public function __construct( Load_Compare $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Search products inside the given categories.
	 *
	 * @param int|int[] $categories Category ids.
	 * @param array     $args       search, page, per_page, exclude, orderby.
	 * @return array
	 */
	public function search( $categories, array $args = array() ) {
		global $wpdb;
		$categories = array_values( array_filter( array_map( 'intval', (array) $categories ) ) );
		$per_page   = max( 1, min( 100, (int) ( $args['per_page'] ?? (int) moreconvert_compare_get_option( 'search_limit', 10 ) ) ) );
		$page       = max( 1, (int) ( $args['page'] ?? 1 ) );
		$search     = isset( $args['search'] ) ? trim( (string) $args['search'] ) : '';
		$exclude    = array_values( array_filter( array_map( 'intval', (array) ( $args['exclude'] ?? array() ) ) ) );
		$order_key  = (string) ( $args['orderby'] ?? 'title' );
		$empty      = array(
			'items'    => array(),
			'page'     => $page,
			'per_page' => $per_page,
			'has_more' => false,
		);
		if ( ! $categories && Compare_Scope::ANY !== $this->plugin->scope()->mode() && empty( $args['unscoped'] ) ) {
			return $empty;
		}
		$cacheable = ( '' === $search && 1 === $page );
		$cache_key = '';
		if ( $cacheable ) {
			$cache_key = 'search_' . md5(
				(string) wp_json_encode(
					array(
						$categories,
						$exclude,
						$order_key,
						$per_page,
						! empty( $args['unscoped'] ),
						is_user_logged_in() ? (array) wp_get_current_user()->roles : array(),
					)
				)
			);
			$hit       = $this->plugin->cache()->get( $cache_key );
			if ( false !== $hit ) {
				return $hit;
			}
		}
		$lookup = $wpdb->prefix . 'wc_product_meta_lookup';
		if ( null === $this->has_lookup ) {
			$this->has_lookup = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $lookup ) ) === $lookup ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Table existence check.
		}
		$has_lookup = $this->has_lookup;
		$join       = '';
		$where      = array( 'p.post_type = %s', 'p.post_status = %s' );
		$params     = array( 'product', 'publish' );
		if ( $categories ) {
			$join   .= " INNER JOIN {$wpdb->term_relationships} r ON r.object_id = p.ID";
			$join   .= " INNER JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id = r.term_taxonomy_id AND t.taxonomy = 'product_cat'";
			$where[] = 't.term_id IN (' . implode( ',', array_fill( 0, count( $categories ), '%d' ) ) . ')';
			$params  = array_merge( $params, $categories );
		}
		if ( $has_lookup ) {
			$join .= " LEFT JOIN {$lookup} lk ON lk.product_id = p.ID";
		}
		if ( '' !== $search ) {
			$clauses = array( 'p.post_title LIKE %s' );
			$values  = array( '%' . $wpdb->esc_like( $search ) . '%' );
			if ( ctype_digit( $search ) ) {
				$clauses[] = 'p.ID = %d';
				$values[]  = (int) $search;
			}
			if ( $has_lookup && moreconvert_compare_is_true( moreconvert_compare_get_option( 'search_by_sku', '1' ) ) ) {
				$clauses[] = 'lk.sku LIKE %s';
				$values[]  = $wpdb->esc_like( $search ) . '%';
			}
			$where[] = '(' . implode( ' OR ', $clauses ) . ')';
			$params  = array_merge( $params, $values );
		}
		if ( $exclude ) {
			$where[] = 'p.ID NOT IN (' . implode( ',', array_fill( 0, count( $exclude ), '%d' ) ) . ')';
			$params  = array_merge( $params, $exclude );
		}

		// Respect WooCommerce catalog visibility: never suggest products excluded from search.
		$exclude_hidden = (bool) apply_filters( 'moreconvert_compare_search_exclude_hidden', true );
		if ( $exclude_hidden ) {
			$visibility_tt_ids = get_terms(
				array(
					'taxonomy'   => 'product_visibility',
					'slug'       => array( 'exclude-from-search' ),
					'fields'     => 'tt_ids',
					'hide_empty' => false,
				)
			);
			if ( ! is_wp_error( $visibility_tt_ids ) && $visibility_tt_ids ) {
				$visibility_tt_ids = array_map( 'intval', $visibility_tt_ids );
				$where[]           = 'NOT EXISTS (SELECT 1 FROM ' . $wpdb->term_relationships . ' vr WHERE vr.object_id = p.ID AND vr.term_taxonomy_id IN (' . implode( ',', array_fill( 0, count( $visibility_tt_ids ), '%d' ) ) . '))';
				$params            = array_merge( $params, $visibility_tt_ids );
			}
		}

		$where_sql = implode( ' AND ', $where );
		switch ( $order_key ) {
			case 'price':
				$order = $has_lookup ? 'MIN(lk.min_price) ASC, p.ID ASC' : 'p.post_title ASC, p.ID ASC';
				break;
			case 'date':
				$order = 'p.post_date DESC, p.ID ASC';
				break;
			default:
				$order = 'p.post_title ASC, p.ID ASC';
		}
		$sql  = "SELECT p.ID FROM {$wpdb->posts} p{$join} WHERE {$where_sql} GROUP BY p.ID ORDER BY {$order} LIMIT %d OFFSET %d";
		$args = array_merge( $params, array( $per_page + 1, ( $page - 1 ) * $per_page ) );

		// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders
		// Dynamic fragments contain whitelisted SQL with %s/%d placeholders only; every value is bound here.
		$rows = array_map(
			'intval',
			(array) $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Indexed product lookup.
				$wpdb->prepare( $sql, $args )
			)
		);
		// phpcs:enable
		$has_more = count( $rows ) > $per_page;
		$ids      = array_slice( $rows, 0, $per_page );
		$items    = array();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product ) {
				continue;
			}
			$items[] = array(
				'id'             => $id,
				'title'          => $product->get_name(),
				'url'            => get_permalink( $id ),
				'price_html'     => $product->get_price_html(),
				'image'          => moreconvert_compare_product_image( $product, null, Catalog_Service::image_size() ),
				'has_variations' => $product->is_type( 'variable' ),
				'cats'           => array_map( 'intval', $this->plugin->scope()->categories( $id ) ),
			);
		}
		$result = array(
			'items'    => $items,
			'page'     => $page,
			'per_page' => $per_page,
			'has_more' => $has_more,
		);
		if ( $cacheable ) {
			$this->plugin->cache()->set( $cache_key, $result, 60 );
		}
		return $result;
	}
}
