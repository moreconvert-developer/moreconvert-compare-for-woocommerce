<?php
/**
 * Template for displaying the API Key Generator Field
 *
 * @package MoreConvert Options plugin
 */

/**
 * Template variables:
 *
 * @var $name                      string Field name
 * @var $class                     string Field class
 * @var $field_id                  string Field Id
 * @var $value                     string Field value
 * @var $data                      string Data attributes
 * @var $custom_attributes         string Custom attributes
 * @var $dependencies              string Dependencies
 * @var $desc                      string Description
 * @var $field                     array Array of all field attributes
 * @var $default                   string
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$has_key      = ! empty( $value );
$masked_value = $has_key ? substr( $value, 0, 4 ) . str_repeat( '*', 24 ) . substr( $value, -4 ) : '';
?>

<div class="mct-api-key-container"
	id="<?php echo esc_attr( $field_id ); ?>"
	data-field-name="<?php echo esc_attr( $name ); ?>"
	data-msg-generate="<?php esc_attr_e( 'Generating...', 'moreconvert-compare-for-woocommerce' ); ?>"
	data-msg-btn-gen="<?php esc_attr_e( 'Generate Key', 'moreconvert-compare-for-woocommerce' ); ?>"
	data-msg-success-gen="<?php esc_attr_e( 'API Key successfully generated! Copy it now, you won\'t be able to see it again.', 'moreconvert-compare-for-woocommerce' ); ?>"
	data-msg-active="<?php esc_attr_e( 'API Key is active. For security reasons, it cannot be viewed again.', 'moreconvert-compare-for-woocommerce' ); ?>"
	data-msg-empty="<?php esc_attr_e( 'Generate a new API key to get started.', 'moreconvert-compare-for-woocommerce' ); ?>"
	data-msg-revoking="<?php esc_attr_e( 'Revoking...', 'moreconvert-compare-for-woocommerce' ); ?>"
	data-msg-btn-revoke="<?php esc_attr_e( 'Revoke Key', 'moreconvert-compare-for-woocommerce' ); ?>"
	data-msg-revoked="<?php esc_attr_e( 'API Key has been revoked.', 'moreconvert-compare-for-woocommerce' ); ?>"
	data-msg-confirm-revoke="<?php esc_attr_e( 'Are you sure you want to revoke this API Key? Applications using it will stop working.', 'moreconvert-compare-for-woocommerce' ); ?>"
	<?php echo wp_kses_post( $dependencies ); ?>
	<?php echo wp_kses_post( $custom_attributes ); ?>
	<?php echo isset( $data ) ? wp_kses_post( $data ) : ''; ?>>
	<input type="hidden" class="mct-api-key-hidden" name="<?php echo esc_attr( $name ); ?>" />

	<div class="d-inline-flex f-center gap-5" style="display: flex; align-items: center; gap: 10px;">
		<input type="text"
				readonly
				class="regular-text mct-api-key-input"
				value="<?php echo esc_attr( $masked_value ); ?>"
				placeholder="<?php esc_attr_e( 'No API Key Generated Yet', 'moreconvert-compare-for-woocommerce' ); ?>"
				style="font-family: monospace;"
		/>

		<button type="button" class="btn-primary mct-api-key-generate" <?php echo $has_key ? 'style="display:none;"' : ''; ?>>
			<?php esc_html_e( 'Generate Key', 'moreconvert-compare-for-woocommerce' ); ?>
		</button>

		<button type="button" class="btn-secondary mct-api-key-revoke" <?php echo ! $has_key ? 'style="display:none;"' : ''; ?> style="background-color: #dc3232; color: #fff; border-color: #dc3232;">
			<?php esc_html_e( 'Revoke Key', 'moreconvert-compare-for-woocommerce' ); ?>
		</button>

		<button type="button" class="btn-secondary mct-api-key-copy" style="display: none; background-color: #46b450; color: #fff;">
			<?php esc_html_e( 'Copy & Hide', 'moreconvert-compare-for-woocommerce' ); ?>
		</button>
	</div>
	<?php if ( $has_key ) : ?>
		<div class="mct-api-key-notice" style="margin-top: 5px; font-size: 12px; color: #666;">
		<span class="mct-notice-text">
			<?php echo $has_key ? esc_html__( 'API Key is active. For security reasons, it cannot be viewed again.', 'moreconvert-compare-for-woocommerce' ) : esc_html__( 'Generate a new API key to get started.', 'moreconvert-compare-for-woocommerce' ); ?>
		</span>
		</div>
	<?php endif; ?>
</div>
<?php if ( isset( $desc ) ) : ?>
	<p class="description"><?php echo wp_kses_post( $desc ); ?></p>
<?php endif; ?>
