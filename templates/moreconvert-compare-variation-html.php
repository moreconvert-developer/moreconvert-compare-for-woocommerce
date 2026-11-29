<?php
/**
 * Variation selector inside a comparison column.
 *
 * @package MoreConvert Compare for WooCommerce
 *
 * @var WC_Product $product                  Parent product.
 * @var array      $attributes               Variation attributes.
 * @var bool       $has_available_variations Cheap children check.
 * @var string     $clear_text               Clear label.
 * @var string     $outofstock_message       Out of stock message.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$moreconvert_compare_attribute_keys = array_keys( $attributes );
$moreconvert_compare_product_id     = (int) $product->get_id();
?>
<div class="moreconvert-compare-variation-selector" data-product-id="<?php echo esc_attr( (string) $moreconvert_compare_product_id ); ?>">
	<?php if ( ! $has_available_variations ) : ?>
		<p class="stock out-of-stock"><?php echo esc_html( $outofstock_message ); ?></p>
	<?php else : ?>
		<table class="moreconvert-compare-variation-table variations">
			<tbody>
				<?php foreach ( $attributes as $moreconvert_compare_attribute_name => $moreconvert_compare_options ) : ?>
					<tr>
						<th class="label"><span class="mc-variation-attr-label"><?php echo esc_html( wc_attribute_label( $moreconvert_compare_attribute_name ) ); ?></span></th>
						<td class="value">
							<select class="mc-variation-select"
								aria-label="<?php echo esc_attr( wc_attribute_label( $moreconvert_compare_attribute_name ) ); ?>"
								data-attribute_name="<?php echo esc_attr( 'attribute_' . sanitize_title( $moreconvert_compare_attribute_name ) ); ?>">
								<option value=""><?php echo esc_html__( 'Choose an option', 'moreconvert-compare-for-woocommerce' ); ?></option>
								<?php
								if ( taxonomy_exists( $moreconvert_compare_attribute_name ) ) {
									foreach ( $moreconvert_compare_options as $moreconvert_compare_slug ) {
										$moreconvert_compare_term  = get_term_by( 'slug', $moreconvert_compare_slug, $moreconvert_compare_attribute_name );
										$moreconvert_compare_label = $moreconvert_compare_term && ! is_wp_error( $moreconvert_compare_term ) ? $moreconvert_compare_term->name : $moreconvert_compare_slug;
										echo '<option value="' . esc_attr( $moreconvert_compare_slug ) . '">' . esc_html( $moreconvert_compare_label ) . '</option>';
									}
								} else {
									foreach ( (array) $moreconvert_compare_options as $moreconvert_compare_option ) {
										echo '<option value="' . esc_attr( $moreconvert_compare_option ) . '">' . esc_html( $moreconvert_compare_option ) . '</option>';
									}
								}
								?>
							</select>
						</td>
					</tr>
					<?php if ( end( $moreconvert_compare_attribute_keys ) === $moreconvert_compare_attribute_name ) : ?>
						<tr>
							<td colspan="2" class="variation-wrapper reset">
								<a class="moreconvert-compare-reset-variations" href="#"><?php echo esc_html( $clear_text ); ?></a>
							</td>
						</tr>
					<?php endif; ?>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
