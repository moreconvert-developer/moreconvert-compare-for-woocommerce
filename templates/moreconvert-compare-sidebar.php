<?php
/**
 * Server-side fallback for the comparison sidebar. The live sidebar is
 * rendered client-side from App.columns; this block only covers no-JS
 * visitors and lets integrations inject fallback rows.
 *
 * Reserved for premium: server-rendered fallback rows and the
 * moreconvert_compare_sidebar_items filter are the premium injection point.
 *
 * @package MoreConvert Compare for WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<noscript>
	<div class="mc-compare-sidebar-fallback mc-compare-scope">
		<p><?php esc_html_e( 'Enable JavaScript to use the comparison sidebar.', 'moreconvert-compare-for-woocommerce' ); ?></p>
		<?php
		/**
		 * Filter the fallback sidebar rows HTML (server-rendered, no-JS only).
		 *
		 * @param string $html  Rows HTML.
		 * @param array  $items Empty on the client-first architecture; integrations may pass ids.
		 *
		 * @reserved-for-premium Premium server-side sidebar rows.
		 */
		echo wp_kses_post( apply_filters( 'moreconvert_compare_sidebar_items', '', array() ) );
		?>
	</div>
</noscript>
