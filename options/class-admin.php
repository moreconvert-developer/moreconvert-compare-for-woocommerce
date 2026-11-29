<?php
/**
 * Admin Class
 *
 * @author MoreConvert
 * @package MoreConvert Options plugin
 */

namespace MoreConvert\McCompare\MCTOptions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Admin' ) ) {
	/**
	 * This class handles admin for options plugin
	 */
	class Admin {

		/**
		 * Single instance of the class
		 *
		 * @var Admin
		 */
		protected static $instance;

		/**
		 * Plugin configs
		 *
		 * @var array configs.
		 */
		private $config;

		/**
		 * Plugin Version
		 *
		 * @var string
		 */
		public $version = '2.5.7';

		/**
		 * Options
		 *
		 * @var array
		 */
		private $options;

		/**
		 * Admin constructor.
		 *
		 * @param array $args all options.
		 *
		 * @return void
		 */
		public function __construct( array $args = array() ) {

			$this->options   = $args;
			$config_instance = Config::get_instance();
			$this->config    = $config_instance->get_config();

			$option_id = $this->options['id'] ?? null;

			if ( $option_id ) {
				if ( isset( $this->config[ $option_id ] ) && isset( $args['options'] ) ) {
					$merged_options           = array_merge(
						$this->config[ $option_id ]['options'] ?? array(),
						$args['options']
					);
					$args['options']          = $merged_options;
					$this->options['options'] = $merged_options;
					$config_instance->set( $option_id, $args );
				} else {
					$config_instance->set( $option_id, $args );
				}
			}

			add_action( 'admin_init', array( $this, 'save_option' ) );
			add_action( 'admin_init', array( $this, 'reset_option' ) );
		}

		/**
		 * Init
		 *
		 * @return void
		 */
		public function init() {
			add_filter( 'admin_body_class', array( $this, 'add_admin_body_classes' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_js' ) );
		}

		/**
		 * Wizard init
		 *
		 * @return void
		 */
		public function wizard_init() {
			add_filter( 'admin_body_class', array( $this, 'add_wizard_body_classes' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_js' ) );
		}


		/**
		 * Returns single instance of the class
		 *
		 * @return Admin
		 */
		public static function get_instance(): Admin {
			if ( is_null( self::$instance ) ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		/**
		 * Enqueue admin style and js
		 */
		public function enqueue_admin_js() {
			if ( is_admin() ) {
				$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
				// Add the color picker css file.
				wp_enqueue_style( 'wp-color-picker' );

				// Include WordPress Color Picker script.
				wp_enqueue_script( 'wp-color-picker' );

				wp_dequeue_script( 'wp-color-picker-alpha' );
				wp_register_script( 'wp-color-picker-alpha-v3', $this->config['assets_url'] . '/js/wp-color-picker-alpha.js', array( 'wp-color-picker' ), $this->version, true );
				wp_enqueue_script( 'wp-color-picker-alpha-v3' );

				// Include WordPress Media Uploader.
				wp_enqueue_media();

				if ( function_exists( 'WC' ) ) {
					/* Register select2 stylesheet */
					if ( ! wp_style_is( 'select2', 'registered' ) ) {

						wp_register_style( 'select2', WC()->plugin_url() . '/assets/css/select2.css', array(), WC()->version );
					}
					/* Register select2 script */
					if ( ! wp_script_is( 'wc-enhanced-select', 'registered' ) ) {
						if ( ! wp_script_is( 'selectWoo', 'registered' ) ) {
							wp_register_script( 'selectWoo', WC()->plugin_url() . '/assets/js/selectWoo/selectWoo.full' . $suffix . '.js', array( 'jquery' ), WC()->version, true );
						}
						wp_register_script(
							'wc-enhanced-select',
							WC()->plugin_url() . '/assets/js/admin/wc-enhanced-select' . $suffix . '.js',
							array(
								'jquery',
								'selectWoo',
							),
							WC()->version,
							true
						);
					}

					wp_enqueue_script( 'selectWoo' );

					wp_enqueue_script( 'wc-enhanced-select' );

				} else {
					if ( ! wp_style_is( 'select2', 'registered' ) ) {

						wp_register_style( 'select2', $this->config['assets_url'] . '/lib/css/select2.min.css', array(), $this->version );
					}
					if ( ! wp_script_is( 'select2', 'registered' ) ) {

						wp_enqueue_script( 'select2', $this->config['assets_url'] . '/lib/js/select2.min.js', array( 'jquery' ), $this->version, true );

					}

					wp_enqueue_script( 'select2' );
				}

				wp_enqueue_style( 'select2' );

				wp_enqueue_script( 'mct-repeater', $this->config['assets_url'] . '/js/repeater' . $suffix . '.js', array( 'jquery' ), $this->version, true );

				wp_register_script( 'mct-admin', $this->config['assets_url'] . '/js/option-scripts' . $suffix . '.js', array( 'jquery', 'jquery-ui-sortable', 'jquery-ui-draggable' ), $this->version, true );

				wp_register_script(
					'mct-daterangepicker',
					$this->config['assets_url'] . '/lib/js/daterangepicker.min.js',
					array(
						'jquery',
						'moment',
					),
					$this->version,
					true
				);

				wp_register_style( 'mct-daterangepicker', $this->config['assets_url'] . '/lib/css/daterangepicker.min.css', array(), $this->version );

				wp_localize_script(
					'mct-admin',
					'moreconvertmctAdminParams',
					array(
						'plugin_id'                    => $this->config['plugin_id'],
						'ajax_url'                     => admin_url( 'admin-ajax.php' ),
						'search_post_url'              => esc_url_raw( rest_url( 'mct-options/v1/search-posts' ) ),
						'search_user_url'              => esc_url_raw( rest_url( 'mct-options/v1/search-users' ) ),
						'ajax_nonce'                   => wp_create_nonce( 'ajax-nonce' ),
						'nonce'                        => wp_create_nonce( 'wp_rest' ),
						'i18n_delete_image_confirm'    => esc_html__( 'Are you sure?', 'moreconvert-compare-for-woocommerce' ),
						'i18n_delete_file_confirm'     => esc_html__( 'Are you sure?', 'moreconvert-compare-for-woocommerce' ),
						'i18n_limit_repeater_alert'    => esc_html__( 'You can not add more items.', 'moreconvert-compare-for-woocommerce' ),
						'i18n_delete_repeater_confirm' => esc_html__( 'Are you sure you want to delete this element?', 'moreconvert-compare-for-woocommerce' ),
						'i18n_reset_confirm'           => esc_html__( 'Are you sure you want to reset all the settings of this section?', 'moreconvert-compare-for-woocommerce' ),
						'range_datepicker'             => apply_filters(
							'moreconvert_framework_range_datepicker_labels',
							array(
								'applyLabel'       => __( 'Apply', 'moreconvert-compare-for-woocommerce' ),
								'cancelLabel'      => __( 'Clear', 'moreconvert-compare-for-woocommerce' ),
								'customRangeLabel' => __( 'Custom', 'moreconvert-compare-for-woocommerce' ),
								'last_7_days'      => __( 'Last 7 days', 'moreconvert-compare-for-woocommerce' ),
								'last_30_days'     => __( 'Last 30 days', 'moreconvert-compare-for-woocommerce' ),
								'last_90_days'     => __( 'Last 90 days', 'moreconvert-compare-for-woocommerce' ),
								'last_365_days'    => __( 'Last 365 days', 'moreconvert-compare-for-woocommerce' ),
							)
						),
						'email_builder'                => array(
							'confirm_delete_block'   => __( 'Are you sure you want to remove this block?', 'moreconvert-compare-for-woocommerce' ),
							'confirm_reset_template' => __( 'Are you sure you want to reset the email template to default?', 'moreconvert-compare-for-woocommerce' ),
							'click_to_edit'          => __( 'Click on a block or row to edit its settings.', 'moreconvert-compare-for-woocommerce' ),
							'block_removed'          => __( 'Block removed.', 'moreconvert-compare-for-woocommerce' ),
							'no_settings'            => __( 'No settings available.', 'moreconvert-compare-for-woocommerce' ),
							'reset_success'          => __( 'Template reset to default.', 'moreconvert-compare-for-woocommerce' ),
							'ajax_failed'            => __( 'AJAX request failed. Please try again.', 'moreconvert-compare-for-woocommerce' ),
							'drag_to_reorder'        => __( 'Drag to reorder', 'moreconvert-compare-for-woocommerce' ),
							'delete_block_title'     => __( 'Delete block', 'moreconvert-compare-for-woocommerce' ),
							'insert_shortcode'       => __( '-- Insert Shortcode --', 'moreconvert-compare-for-woocommerce' ),
							'upload_button'          => __( 'Upload', 'moreconvert-compare-for-woocommerce' ),
							'dimension_top'          => __( 'Top', 'moreconvert-compare-for-woocommerce' ),
							'dimension_right'        => __( 'Right', 'moreconvert-compare-for-woocommerce' ),
							'dimension_bottom'       => __( 'Bottom', 'moreconvert-compare-for-woocommerce' ),
							'dimension_left'         => __( 'Left', 'moreconvert-compare-for-woocommerce' ),
							'tab_content'            => __( 'Content', 'moreconvert-compare-for-woocommerce' ),
							'tab_row_styles'         => __( 'Row Styles', 'moreconvert-compare-for-woocommerce' ),
						),
						'error_executing'              => __( 'Error executing request.', 'moreconvert-compare-for-woocommerce' ),
						'ajax_network_fail'            => __( 'Ajax network failure.', 'moreconvert-compare-for-woocommerce' ),
					)
				);

				wp_enqueue_script( 'mct-admin' );

				wp_enqueue_style( 'mct-admin', $this->config['assets_url'] . '/css/option-styles' . $suffix . '.css', array(), $this->version );

			}
		}


		/**
		 *
		 * Adds body classes to the main wp-admin wrapper, allowing us to better target elements in specific scenarios.
		 *
		 * @param string $admin_body_class admin body class.
		 *
		 * @return string
		 */
		public static function add_admin_body_classes( string $admin_body_class = '' ): string {

			$classes   = explode( ' ', trim( $admin_body_class ) );
			$classes[] = 'mct-option-page';

			$admin_body_class = implode( ' ', array_unique( $classes ) );

			return " $admin_body_class ";
		}

		/**
		 *
		 * Adds body classes to the main wp-admin wrapper, allowing us to better target elements in specific scenarios.
		 *
		 * @param string $admin_body_class admin body class.
		 *
		 * @return string
		 */
		public static function add_wizard_body_classes( string $admin_body_class = '' ): string {

			$classes   = explode( ' ', trim( $admin_body_class ) );
			$classes[] = 'mct-option-page';
			$classes[] = 'mct-wizard-page';

			$admin_body_class = implode( ' ', array_unique( $classes ) );

			return " $admin_body_class ";
		}

		/**
		 * Save options
		 *
		 * @return void
		 */
		public function save_option() {
			if ( isset( $_POST['mct-action'] ) ) {

				if ( ! current_user_can( 'manage_options' ) ) {
					wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'moreconvert-compare-for-woocommerce' ) );
				}

				if ( isset( $this->options['options'] ) && is_array( $this->options['options'] ) ) {

					$options       = Helpers::get_main_key_options( $this->options['options'] );
					$saved_options = $this->get_options();

					foreach ( $this->options['options'] as $section => $items ) {

						if ( $_POST['mct-action'] === $section && isset( $_POST[ 'mct-' . $section . '-nonce' ] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ 'mct-' . $section . '-nonce' ] ) ), 'mct-' . $section ) ) {

							$new_options = array();

							do_action( 'moreconvert_framework_panel_before_' . $this->options['id'] . '_update' );
							foreach ( $options[ $section ] as $field_name ) {
								$raw_value = isset( $_POST[ $field_name ] ) ? wp_unslash( $_POST[ $field_name ] ) : ''; // phpcs:ignore
								$field_def  = Helpers::get_field_definition( $this->options['options'], sanitize_key( $section ), sanitize_key( $field_name ) );
								$field_type = $field_def['type'] ?? 'text';

								$new_options[ sanitize_key( $field_name ) ] = Sanitizer::sanitize_field( $field_type, $raw_value, $field_def );

							}
							$validate = apply_filters( 'moreconvert_framework_options_validate', true, $this->options['id'], $new_options );

							if ( true === $validate ) {
								$saved_options[ sanitize_key( $section ) ] = $new_options;
								if ( apply_filters( 'moreconvert_framework_options_can_update', true, $this->options['id'], $new_options ) ) {
									update_option( sanitize_key( $this->options['id'] ), $saved_options );
									do_action( 'moreconvert_framework_panel_after_' . $this->options['id'] . '_update' );
								} else {
									$validate = 'not-access';
								}
							}

							$state = true === $validate ? 'saved' : $validate;

							$url = remove_query_arg( 'reset' );

							$url = apply_filters(
								'moreconvert_framework_panel_redirect_' . $this->options['id'],
								add_query_arg(
									array(
										'page' => isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '',
										$state => 1,
									),
									$url
								)
							);

							header( 'Location: ' . $url );
							exit;
						}
					}
				}
			}
			if ( isset( $_POST['mct-action-wizard'] ) ) {

				if ( ! current_user_can( 'manage_options' ) ) {
					wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'moreconvert-compare-for-woocommerce' ) );
				}

				if ( $_POST['mct-action-wizard'] === $this->options['id'] && isset( $_POST[ 'mct-' . $this->options['id'] . '-wizard-nonce' ] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ 'mct-' . $this->options['id'] . '-wizard-nonce' ] ) ), 'mct-' . $this->options['id'] . '-wizard' ) ) {

					$saved_options  = $this->get_options();
					$wizard_options = isset( $_POST['mct-form-options'] ) ? json_decode( wp_unslash( $_POST['mct-form-options'] ), true ) : array(); // phpcs:ignore WordPress.Security
					if ( ! is_array( $wizard_options ) || empty( $wizard_options ) ) {
						wp_send_json_error( array( 'message' => __( 'Invalid JSON structure', 'moreconvert-compare-for-woocommerce' ) ) );
					}
					if ( ! empty( $wizard_options ) ) {
						foreach ( $wizard_options as $section => $all_fields ) {
							if ( ! empty( $all_fields ) ) {
								foreach ( $all_fields as $field_name ) {

									$raw_value = isset( $_POST[ $field_name ] ) ? wp_unslash( $_POST[ $field_name ] ) : ''; // phpcs:ignore
									$field_def  = Helpers::get_field_definition( $this->options['options'], sanitize_key( $section ), sanitize_key( $field_name ) );
									$field_type = $field_def['type'] ?? 'text';

									$saved_options[ sanitize_key( $section ) ][ sanitize_key( $field_name ) ] = Sanitizer::sanitize_field( $field_type, $raw_value, $field_def );

								}
							}
						}
					}
					$validate = apply_filters( 'moreconvert_framework_wizard_validate', true, $this->options['id'], $saved_options );

					if ( true === $validate ) {

						if ( apply_filters( 'moreconvert_framework_options_can_update', true, $this->options['id'], $saved_options ) ) {
							$saved_options = apply_filters( 'moreconvert_framework_wizard_' . $this->options['id'] . '_value', $saved_options );
							update_option( sanitize_key( $this->options['id'] ), $saved_options );
							do_action( 'moreconvert_framework_panel_after_' . $this->options['id'] . '_wizard_update', $saved_options );
						}
					}

					$url = apply_filters(
						'moreconvert_framework_wizard_redirect_' . $this->options['id'],
						add_query_arg(
							array(
								'step' => isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : '',
							)
						)
					);

					header( 'Location: ' . $url );
					exit;
				}
			}
		}

		/**
		 * Reset options
		 *
		 * @return void
		 */
		public function reset_option() {

			if ( isset( $_POST['mct-reset'] ) ) {

				if ( ! current_user_can( 'manage_options' ) ) {
					wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'moreconvert-compare-for-woocommerce' ) );
				}

				if ( isset( $this->options['options'] ) && is_array( $this->options['options'] ) ) {

					$can_reset     = false;
					$default_value = $this->get_default_values();
					$saved_options = $this->get_options();
					foreach ( $this->options['options'] as $section => $items ) {
						if ( $_POST['mct-reset'] === $section && isset( $_POST[ 'mct-' . $section . '-nonce' ] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ 'mct-' . $section . '-nonce' ] ) ), 'mct-' . $section ) ) {
							$can_reset = true;
							if ( isset( $saved_options[ $section ] ) ) {
								$saved_options[ $section ] = $default_value[ $section ] ?? $default_value;
							} else {
								$saved_options = $default_value;
							}
						}
					}

					if ( $can_reset ) {

						$can_reset = apply_filters( 'moreconvert_framework_options_can_reset', true, $this->options['id'] );
						$url       = remove_query_arg( array( 'saved', 'tab' ) );

						if ( $can_reset ) {
							update_option( sanitize_key( $this->options['id'] ), $saved_options );
							$url = apply_filters(
								'moreconvert_framework_panel_redirect_' . $this->options['id'],
								add_query_arg(
									array(
										'page'  => isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '',
										'reset' => 1,
									),
									$url
								)
							);
						} else {
							$url = apply_filters(
								'moreconvert_framework_panel_redirect_' . $this->options['id'],
								add_query_arg(
									array(
										'page'       => isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '',
										'not-access' => 1,
									),
									$url
								)
							);
						}

						header( 'Location: ' . $url );
						exit;
					}
				}
			}
		}

		/**
		 * Set default value to options
		 *
		 * @param string $key option key.
		 */
		public function set_default_options( $key = false ) {
			$default_value = $this->get_default_values();
			if ( apply_filters( 'moreconvert_framework_options_can_set_default_values', true, $this->options['id'] ) ) {
				if ( $key ) {
					$options = get_option( sanitize_key( $this->options['id'] ), array() );
					if ( empty( $options ) ) {
						$options = $default_value;
					} else {
						$options[ $key ] = $default_value[ $key ] ?? $default_value;
					}
					update_option( sanitize_key( $this->options['id'] ), $options );
				} else {
					update_option( sanitize_key( $this->options['id'] ), $default_value );
				}
			}
		}

		/**
		 * Move array of options between parent option keys
		 *
		 * @param string $from from key.
		 * @param string $to to key.
		 * @param array  $options array of options.
		 *
		 * @return void
		 */
		public function move_options( $from, $to, $options ) {
			$current_options = get_option( sanitize_key( $this->options['id'] ), array() );
			$changed         = false;
			foreach ( $options as $option ) {
				if ( isset( $current_options[ $from ][ $option ] ) ) {
					if ( ! isset( $current_options[ $to ][ $option ] ) ) {
						$current_options[ $to ][ $option ] = $current_options[ $from ][ $option ];
					}
					unset( $current_options[ $from ][ $option ] );
					$changed = true;
				}
			}
			if ( $changed ) {
				update_option( sanitize_key( $this->options['id'] ), $current_options );
			}
		}

		/**
		 * Get option from DB
		 *
		 * @return mixed
		 */
		public function get_options() {
			return apply_filters( 'moreconvert_framework_get_option', get_option( sanitize_key( $this->options['id'] ), array() ), $this->options['id'] );
		}


		/**
		 * Get default option value
		 *
		 * @return array
		 */
		public function get_default_values(): array {
			$all_fields = array();
			if ( isset( $this->options['options'] ) && is_array( $this->options['options'] ) ) {
				foreach ( $this->options['options'] as $section => $value ) {
					$section_fields = array();
					if ( isset( $value['tabs'] ) ) {
						foreach ( $value['tabs'] as $tab => $fields ) {
							foreach ( $this->options['options'][ $section ]['fields'][ $tab ] as $k => $v ) {

								if ( isset( $v['type'] ) && ! in_array( $v['type'], array( 'end', 'hidden-name', 'separator', 'start', 'column-start', 'column-end', 'columns-start', 'columns-end' ), true ) && ( ! isset( $v['remove_name'] ) || false === $v['remove_name'] ) ) {
									if ( 'group-fields' === $v['type'] ) {
										foreach ( $v['fields'] as $fk => $fv ) {
											$section_fields[ $fk ] = $fv['default'] ?? '';
										}
									} else {
										$section_fields[ $k ] = $v['default'] ?? '';
									}
								}
							}
						}
					} else {
						foreach ( $value['fields'] as $k => $v ) {
							if ( isset( $v['type'] ) && ! in_array( $v['type'], array( 'end', 'hidden-name', 'separator', 'start', 'column-start', 'column-end', 'columns-start', 'columns-end' ), true ) && ( ! isset( $v['remove_name'] ) || false === $v['remove_name'] ) ) {
								if ( 'group-fields' === $v['type'] ) {
									foreach ( $v['fields'] as $fk => $fv ) {
										$section_fields[ $fk ] = $fv['default'] ?? '';
									}
								} else {
									$section_fields[ $k ] = $v['default'] ?? '';
								}
							}
						}
					}
					$all_fields[ $section ] = $section_fields;
				}
			}

			return $all_fields;
		}
	}
}
