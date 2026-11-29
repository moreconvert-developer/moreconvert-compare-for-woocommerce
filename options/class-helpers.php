<?php
/**
 * Helper Class
 *
 * @author MoreConvert
 * @package MoreConvert Options plugin
 */

namespace MoreConvert\McCompare\MCTOptions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper Class
 */
class Helpers {


	/**
	 * Get main array options
	 * return an array with all key options
	 *
	 * @param array $options array of options.
	 *
	 * @return array
	 */
	public static function get_main_key_options( array $options ): array {
		$all_fields = array();
		foreach ( $options as $section => $value ) {
			$section_fields = array();
			if ( isset( $value['tabs'] ) ) {
				foreach ( $value['tabs'] as $tab => $fields ) {
					foreach ( $options[ $section ]['fields'][ $tab ] as $k => $v ) {
						if ( isset( $v['type'] ) && ! in_array( $v['type'], array( 'end', 'separator', 'hidden-name', 'start', 'column-start', 'column-end', 'columns-start', 'columns-end' ), true ) && ( ! isset( $v['remove_name'] ) || false === $v['remove_name'] ) ) {
							if ( 'group-fields' === $v['type'] ) {
								foreach ( $v['fields'] as $fk => $fv ) {
									$section_fields[] = $fk;
								}
							} else {
								$section_fields[] = $k;
							}
						}
					}
				}
			} else {
				foreach ( $value['fields'] as $k => $v ) {
					if ( isset( $v['type'] ) && ! in_array( $v['type'], array( 'end', 'separator', 'hidden-name', 'start', 'column-start', 'column-end', 'columns-start', 'columns-end' ), true ) && ( ! isset( $v['remove_name'] ) || false === $v['remove_name'] ) ) {
						if ( 'group-fields' === $v['type'] ) {
							foreach ( $v['fields'] as $fk => $fv ) {
								$section_fields[] = $fk;
							}
						} else {
							$section_fields[] = $k;
						}
					}
				}
			}
			$all_fields[ $section ] = $section_fields;
		}
		return $all_fields;
	}

	/**
	 * Retrieve the full field definition array for a given section and field name.
	 *
	 * @param array  $options The all options.
	 * @param string $section_key The section ID (e.g., 'general', 'styling').
	 * @param string $field_name  The field name (e.g., 'my_text_field').
	 *
	 * @return array|false Field definition array if found, false otherwise.
	 */
	public static function get_field_definition( $options, $section_key, $field_name ) {
		// Guard: ensure options config exists and section is set.
		if ( empty( $options ) || ! isset( $options[ $section_key ] ) ) {
			return false;
		}

		$section = $options[ $section_key ];

		// Case 1: Section has tabs.
		if ( isset( $section['tabs'] ) && is_array( $section['tabs'] ) && ! empty( $section['tabs'] ) ) {
			foreach ( $section['fields'] as $tab_key => $fields ) {
				$return_field = self::get_field( $fields, $field_name );
				if ( $return_field ) {
					return $return_field;
				}
			}
			return false;
		}

		// Case 2: Section without tabs - fields directly under 'fields'.
		if ( isset( $section['fields'] ) && is_array( $section['fields'] ) ) {
			return self::get_field( $section['fields'], $field_name );
		}

		// Field not found.
		return false;
	}

	/**
	 * Render Email Builder content with placeholder replacement.
	 *
	 * @param string|array $builder_json The saved builder data.
	 * @param array        $replacements Shortcode replacements.
	 * @return string
	 */
	public static function render_builder_content( $builder_json, $replacements = array() ) {
		if ( is_string( $builder_json ) ) {
			$blocks_data = json_decode( $builder_json, true );
		} else {
			$blocks_data = $builder_json;
		}

		$html = '';

		foreach ( $blocks_data['blocks'] as $block ) {
			$html .= self::render_single_builder_block( $block, $replacements );
		}

		return $html;
	}

	/**
	 * Render a single block from the email builder.
	 *
	 * @param array $block Single block.
	 * @param array $replacements Placeholders.
	 * @return string
	 */
	protected static function render_single_builder_block( $block, $replacements ) {
		$type  = $block['type'] ?? '';
		$attrs = $block['attrs'] ?? array();
		$row   = $block['row_attrs'] ?? array();

		// Row styles.
		$style = '';
		if ( ! empty( $row['blockBgColor'] ) ) {
			$style .= 'background-color:' . esc_attr( $row['blockBgColor'] ) . ';';
		}
		if ( ! empty( $row['blockPadding'] ) ) {
			$p      = $row['blockPadding'];
			$unit   = isset( $p['unit'] ) ? $p['unit'] : 'px';
			$top    = isset( $p['top'] ) ? (float) $p['top'] : 10;
			$right  = isset( $p['right'] ) ? (float) $p['right'] : 20;
			$bottom = isset( $p['bottom'] ) ? (float) $p['bottom'] : 10;
			$left   = isset( $p['left'] ) ? (float) $p['left'] : 20;
			$style .= 'padding:' . $top . $unit . ' ' . $right . $unit . ' ' . $bottom . $unit . ' ' . $left . $unit . ';';
		}

		$html = '<table width="100%" cellpadding="0" cellspacing="0" role="presentation" ><tr><td style="' . $style . '">';

		switch ( $type ) {
			case 'text':
				$content = self::replace_placeholders( $attrs['content'] ?? '', $replacements );
				$color   = $attrs['textColor'] ?? '#333333';
				$html   .= '<div style="color:' . esc_attr( $color ) . '; line-height:1.6; font-size:16px;">';
				$html   .= wp_kses_post( $content );
				$html   .= '</div>';
				break;

			case 'button':
				$text  = self::replace_placeholders( $attrs['text'] ?? __( 'View Messages', 'moreconvert-compare-for-woocommerce' ), $replacements );
				$url   = $attrs['url'] ?? home_url( '/messages' );
				$bg    = $attrs['bgColor'] ?? '#2271b1';
				$color = $attrs['textColor'] ?? '#ffffff';
				$align = $attrs['align'] ?? 'center';

				// Width.
				$width_style = '';
				if ( isset( $attrs['width'] ) && is_array( $attrs['width'] ) ) {
					$w_size      = $attrs['width']['size'] ?? '50';
					$w_unit      = $attrs['width']['unit'] ?? '%';
					$width_style = 'width:' . $w_size . $w_unit . ';';
				}

				// Padding (dimensions).
				$padding_style = '';
				if ( isset( $attrs['padding'] ) && is_array( $attrs['padding'] ) ) {
					$p             = $attrs['padding'];
					$unit          = isset( $p['unit'] ) ? $p['unit'] : 'px';
					$top           = isset( $p['top'] ) ? (float) $p['top'] : 10;
					$right         = isset( $p['right'] ) ? (float) $p['right'] : 20;
					$bottom        = isset( $p['bottom'] ) ? (float) $p['bottom'] : 10;
					$left          = isset( $p['left'] ) ? (float) $p['left'] : 20;
					$padding_style = 'padding:' . $top . $unit . ' ' . $right . $unit . ' ' . $bottom . $unit . ' ' . $left . $unit . ';';
				}

				$html .= '<table align="' . esc_attr( $align ) . '" cellpadding="0" cellspacing="0"><tr><td>';
				$html .= '<a href="' . esc_url( $url ) . '" style="background-color:' . esc_attr( $bg ) . '; color:' . esc_attr( $color ) . '; text-decoration:none; border-radius:4px; font-weight:600; display:inline-block; ' . $width_style . $padding_style . '">';
				$html .= esc_html( $text );
				$html .= '</a>';
				$html .= '</td></tr></table>';
				break;

			case 'image':
				$src = $attrs['src'] ?? '';
				if ( ! $src ) {
					break;
				}
				$align = $attrs['align'] ?? 'center';

				$width_style = '';
				if ( isset( $attrs['width'] ) && is_array( $attrs['width'] ) ) {
					$w_size      = $attrs['width']['size'] ?? '100';
					$w_unit      = $attrs['width']['unit'] ?? '%';
					$width_style = 'width:' . $w_size . $w_unit . '; max-width:100%; height:auto;';
				} else {
					$width_style = 'max-width:100%; height:auto;';
				}

				$img_tag = '<img src="' . esc_url( $src ) . '" style="' . $width_style . '" alt="">';

				if ( ! empty( $attrs['url'] ) ) {
					$img_tag = '<a href="' . esc_url( $attrs['url'] ) . '" style="display:inline-block;">' . $img_tag . '</a>';
				}

				$html .= '<div style="text-align:' . esc_attr( $align ) . '; padding:10px 0;">';
				$html .= $img_tag;
				$html .= '</div>';
				break;

			case 'divider':
				$html .= '<hr style="border:none; border-top:2px solid #eeeeee; margin:25px 0;">';
				break;

			default:
				$html .= apply_filters( 'moreconvert_framework_email_builder_block_render', '', $block, $replacements );
				break;
		}

		$html .= '</td></tr></table>';

		return $html;
	}

	/**
	 * Replace placeholders like {user_name}, etc.
	 *
	 * @param string $text Text for replacements.
	 * @param array  $replacements Placeholders.
	 * @return string
	 */
	protected static function replace_placeholders( $text, $replacements ) {
		if ( empty( $replacements ) ) {
			return $text;
		}

		foreach ( $replacements as $key => $value ) {
			$text = str_replace( $key, $value, $text );
		}

		return $text;
	}

	/**
	 * Get Field
	 *
	 * @param array  $fields fields.
	 * @param string $field_name field key.
	 *
	 * @return false|mixed
	 */
	private static function get_field( $fields, $field_name ) {
		if ( ! empty( $fields ) ) {
			if ( isset( $fields[ $field_name ] ) ) {
				return $fields[ $field_name ];
			}
			$return_field = false;
			foreach ( $fields as $key => $field ) {

				/**
				* If ( $key === $field_name && isset( $field['type']) && in_array( $field['type'], array( 'checkbox', 'checkbox-group', 'color' , 'datepicker', 'daterange', 'email', 'hidden', 'hidden-name', 'multi-select', 'number', 'page-select', 'radio', 'search-post', 'search-product', 'search-product-cat', 'search-users', 'select', 'select-file', 'select-icon', 'switch', 'text', 'textarea', 'upload-image', 'url', 'value', 'wp-editor' ), true ) ) {
				*   return $field;
				*}
				*/

				if ( ! empty( $field['fields'] ) ) {
					$return_field = self::get_field( $field['fields'], $field_name );

				}
				if ( ! empty( $field['table-fields'] ) ) {
					$return_field = self::get_field( $field['table-fields'], $field_name );
				}

				if ( ! empty( $field['repeater_fields'] ) ) {
					$return_field = self::get_field( $field['repeater_fields'], $field_name );
				}
				if ( $return_field ) {
					return $return_field;
				}
			}
		}

		return false;
	}
}
