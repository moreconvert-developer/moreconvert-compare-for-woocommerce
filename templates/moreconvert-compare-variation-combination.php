<?php
/**
 * Single-list variation selector (every combination in one native control).
 *
 * @package MoreConvert Compare for WooCommerce
 *
 * @var WC_Product $product     Parent product.
 * @var array      $options     variation_id => label.
 * @var string     $placeholder Placeholder option label.
 * @var string     $clear_text  Clear label.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="moreconvert-compare-variation-selector" data-product-id="<?php echo esc_attr( (string) $product->get_id() ); ?>">
	<select class="mc-variation-combination" aria-label="<?php echo esc_attr( $placeholder ); ?>">
		<option value=""><?php echo esc_html( $placeholder ); ?></option>
		<?php foreach ( $options as $moreconvert_compare_variation_id => $moreconvert_compare_label ) : ?>
			<option value="<?php echo esc_attr( (string) $moreconvert_compare_variation_id ); ?>"><?php echo esc_html( $moreconvert_compare_label ); ?></option>
		<?php endforeach; ?>
	</select>
	<a class="moreconvert-compare-reset-variations" href="#"><?php echo esc_html( $clear_text ); ?></a>
</div>
