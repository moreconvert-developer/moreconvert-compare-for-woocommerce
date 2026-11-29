<?php
/**
 * Template for Email Builder Field
 *
 * @author MoreConvert
 * @package MoreConvert Options plugin
 */

/**
 * Template variables:
 *
 * @var $name               string
 * @var $class              string
 * @var $field_id           string
 * @var $value              string JSON string
 * @var $field              array
 * @var $shortcodes         array
 * @var $block_types        array
 * @var $row_fields         array
 * @var $assets_url         string
 * @var $dependencies       string Dependencies
 * @var $custom_attributes  string Custom attributes
 * @var $test_action        string test action
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

wp_enqueue_editor();

// Ensure value is handled properly (stored as stringified JSON or array).
$saved_data = is_string( $value ) ? json_decode( $value, true ) : $value;
if ( ! is_array( $saved_data ) ) {
	$saved_data = array();
}

$shortcodes    = $field['shortcodes'] ?? array();
$block_types   = $field['block_types'] ?? array();
$row_fields    = $field['row_fields'] ?? array();
$display_value = is_string( $value ) ? $value : wp_json_encode( $value );
?>

<div class="mct-email-builder-container <?php echo esc_attr( $class ); ?>"
	id="mct-builder-<?php echo esc_attr( $field_id ); ?>"
	<?php echo wp_kses_post( $dependencies ); ?>
	<?php echo wp_kses_post( $custom_attributes ); ?>
	data-default="<?php echo esc_attr( rawurlencode( is_string( $field['default'] ) ? $field['default'] : wp_json_encode( $field['default'] ) ?? '{"blocks":[]}' ) ); ?>">

	<!-- Raw JSON Input to Save data -->
	<input type="hidden"
			class="mct-email-builder-raw-value"
			name="<?php echo esc_attr( $name ); ?>"
			value="<?php echo esc_attr( rawurlencode( $display_value ) ); ?>" />

	<div class="mct-email-builder-layout">

		<!-- SECTION 1: Blocks Sidebar -->
		<div class="mct-eb-sidebar-blocks">
			<h4><?php esc_html_e( 'Blocks', 'moreconvert-compare-for-woocommerce' ); ?></h4>
			<div class="mct-eb-draggable-blocks-list">
				<?php foreach ( $block_types as $type_key => $block_info ) : ?>
					<div class="mct-eb-draggable-block" data-type="<?php echo esc_attr( $type_key ); ?>">
						<span class="<?php echo esc_attr( $block_info['icon'] ?? 'dashicons dashicons-layout' ); ?>"></span>
						<span class="block-label"><?php echo esc_html( $block_info['label'] ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="mct-eb-main-content">
			<!-- SECTION 2: Live Preview Workspace -->
			<div class="mct-eb-workspace-preview">
				<h4><?php esc_html_e( 'Email Preview', 'moreconvert-compare-for-woocommerce' ); ?></h4>
				<div class="mct-eb-droppable-area" data-placeholder="<?php esc_attr_e( 'Drag blocks here...', 'moreconvert-compare-for-woocommerce' ); ?>">
					<!-- Existing Rows/Blocks will be rendered here by JS -->
				</div>
			</div>

			<!-- SECTION 3: Settings Panel -->
			<div class="mct-eb-sidebar-settings">
				<h4><?php esc_html_e( 'Settings', 'moreconvert-compare-for-woocommerce' ); ?></h4>
				<div class="mct-eb-settings-dynamic-content">
					<p class="mct-no-selected-block-notice">
						<?php esc_html_e( 'Click on a block or row to edit its settings.', 'moreconvert-compare-for-woocommerce' ); ?>
					</p>
				</div>
			</div>
		</div>
		<div class="mct-eb-actions d-flex f-center  gap-5">
			<button type="button" class="btn btn-secondary small-btn mct-eb-reset-default">
				<?php esc_html_e( 'Reset to Default', 'moreconvert-compare-for-woocommerce' ); ?>
			</button>
			<?php if ( $test_action && '' !== trim( $test_action ) ) : ?>
				<button type="button" class="btn btn-secondary small-btn mct-eb-test-email" data-action="<?php echo esc_attr( trim( $test_action ) ); ?>">
					<?php esc_html_e( 'Test Email', 'moreconvert-compare-for-woocommerce' ); ?>
				</button>
			<?php endif; ?>
		</div>
	</div>

	<!-- Templates Schemas for JavaScript Rendering (Hidden) -->
	<script type="text/template" class="mct-eb-builder-schema">
		<?php
		echo wp_json_encode(
			array(
				'block_types' => $block_types,
				'row_fields'  => $row_fields,
				'shortcodes'  => $shortcodes,
			)
		);
		?>
	</script>
</div>
