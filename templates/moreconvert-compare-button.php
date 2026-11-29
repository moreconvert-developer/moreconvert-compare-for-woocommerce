<?php
/**
 * Compare button (button or link).
 *
 * @package MoreConvert Compare for WooCommerce
 *
 * @var int    $product_id        Product ID.
 * @var array  $product_cats      Category ids.
 * @var string $button_class      CSS classes.
 * @var string $button_type       button|link.
 * @var string $button_href       Link URL (link type only).
 * @var string $icon              Pre-sanitized SVG markup.
 * @var bool   $is_svg_icon       Whether the icon is rendered.
 * @var string $icon_position     left|right|only|none.
 * @var string $button_text       Button label.
 * @var string $button_text_added Label when already in the list.
 * @var bool   $is_variable       Whether the product has variations.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$moreconvert_compare_tag = 'link' === $button_type ? 'a' : 'button';

/**
 * Icon markup, its allowlist and the final inner HTML are composed once and
 * shared by both tags (a/button) and both icon positions.
 */
$moreconvert_compare_icon = '';
if ( $is_svg_icon && ! empty( $icon ) ) {
	$moreconvert_compare_icon = '<span class="moreconvert-compare-icon"><i class="moreconvert-compare-svg">' . $icon . '</i></span>'; // Sanitized once in Shortcodes.
}
$moreconvert_compare_svg_attrs = array(
	'class'               => array(),
	'id'                  => array(),
	'aria-hidden'         => array(),
	'role'                => array(),
	'width'               => array(),
	'height'              => array(),
	'viewbox'             => array(),
	'preserveaspectratio' => array(),
	'xmlns'               => array(),
	'fill'                => array(),
	'fill-rule'           => array(),
	'clip-rule'           => array(),
	'stroke'              => array(),
	'stroke-width'        => array(),
	'stroke-linecap'      => array(),
	'stroke-linejoin'     => array(),
	'opacity'             => array(),
	'transform'           => array(),
);
$moreconvert_compare_icon_kses = array(
	'span'     => array( 'class' => array() ),
	'i'        => array( 'class' => array() ),
	'svg'      => $moreconvert_compare_svg_attrs,
	'g'        => $moreconvert_compare_svg_attrs,
	'title'    => array(),
	'path'     => array_merge( $moreconvert_compare_svg_attrs, array( 'd' => array() ) ),
	'circle'   => array_merge(
		$moreconvert_compare_svg_attrs,
		array(
			'cx' => array(),
			'cy' => array(),
			'r'  => array(),
		)
	),
	'ellipse'  => array_merge(
		$moreconvert_compare_svg_attrs,
		array(
			'cx' => array(),
			'cy' => array(),
			'rx' => array(),
			'ry' => array(),
		)
	),
	'rect'     => array_merge(
		$moreconvert_compare_svg_attrs,
		array(
			'x'  => array(),
			'y'  => array(),
			'rx' => array(),
			'ry' => array(),
		)
	),
	'line'     => array_merge(
		$moreconvert_compare_svg_attrs,
		array(
			'x1' => array(),
			'y1' => array(),
			'x2' => array(),
			'y2' => array(),
		)
	),
	'polyline' => array_merge( $moreconvert_compare_svg_attrs, array( 'points' => array() ) ),
	'polygon'  => array_merge( $moreconvert_compare_svg_attrs, array( 'points' => array() ) ),
);
$moreconvert_compare_icon_html = $moreconvert_compare_icon ? wp_kses( $moreconvert_compare_icon, $moreconvert_compare_icon_kses ) : '';

$moreconvert_compare_label = '';
if ( ! empty( $button_text ) && 'only' !== $icon_position ) {
	$moreconvert_compare_label = '<span class="moreconvert-compare-text">' . esc_html( $button_text ) . '</span>';
}

$moreconvert_compare_inner  = 'right' !== $icon_position ? $moreconvert_compare_icon_html : '';
$moreconvert_compare_inner .= wp_kses_post( $moreconvert_compare_label );
$moreconvert_compare_inner .= 'right' === $icon_position ? $moreconvert_compare_icon_html : '';
?>
<div class="moreconvert-compare-button-wrapper mc-compare-scope">
	<?php if ( 'a' === $moreconvert_compare_tag ) : ?>
		<a href="<?php echo esc_url( $button_href ); ?>"
			role="button"
			rel="nofollow"
			class="<?php echo esc_attr( $button_class ); ?>"
			data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
			data-text-added="<?php echo esc_attr( $button_text_added ); ?>"
			data-mc-variable="<?php echo esc_attr( ! empty( $is_variable ) ? '1' : '0' ); ?>"
			<?php if ( isset( $product_cats ) ) : ?>
				data-product-cats="<?php echo esc_attr( implode( ',', array_map( 'intval', (array) $product_cats ) ) ); ?>"
			<?php endif; ?>
			aria-pressed="false"
			aria-label="<?php echo esc_attr( $button_text ); ?>">
			<?php echo $moreconvert_compare_inner; // phpcs:ignore WordPress.Security.EscapeOutput -- Composed above from the sanitized icon and label. ?>
		</a>
	<?php else : ?>
		<button type="button"
				class="<?php echo esc_attr( $button_class ); ?>"
				data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
				data-text-added="<?php echo esc_attr( $button_text_added ); ?>"
				data-mc-variable="<?php echo esc_attr( ! empty( $is_variable ) ? '1' : '0' ); ?>"
			<?php if ( isset( $product_cats ) ) : ?>
				data-product-cats="<?php echo esc_attr( implode( ',', array_map( 'intval', (array) $product_cats ) ) ); ?>"
			<?php endif; ?>
				aria-pressed="false"
				aria-label="<?php echo esc_attr( $button_text ); ?>">
			<?php echo $moreconvert_compare_inner; // phpcs:ignore WordPress.Security.EscapeOutput -- Composed above from the sanitized icon and label. ?>
		</button>
	<?php endif; ?>
</div>
