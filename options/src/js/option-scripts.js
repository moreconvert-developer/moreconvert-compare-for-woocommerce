/**
 * Mc Option scripts
 *
 * @author MoreConvert
 * @package
 * @version 2.5.6
 */

// phpcs:disable
/* global tinymce */
(function ($) {
	$.noConflict();
	const isMobile = /iPhone|iPad|iPod|Android/i.test(navigator.userAgent);
	const mcValidateField = function (object) {
		if (object.is(':visible') && object.hasClass('validate')) {
			if (object[0].checkValidity()) {
				object.removeClass('invalid');
				object.addClass('valid');
				object.siblings('.error').remove();
			} else {
				object.removeClass('valid');
				object.addClass('invalid');
				if (!object.siblings('.error').length) {
					const message = object.data('error')
						? object.data('error')
						: object[0].validationMessage;
					$(
						'<label class="error">' + message + '</label>'
					).insertAfter(object);
				}
			}
		} else {
			object.removeClass('valid');
			object.removeClass('invalid');
			object.siblings('.error').remove();
		}
		/*if (
			object[0].validity.badInput === false &&
			! object.is( ":required" ) || ! object.is( ':visible' )
		) {
			if (object.hasClass( "validate" )) {
				object.removeClass( "valid" );
				object.removeClass( "invalid" );
			}
		} else {
			if (object.hasClass( "validate" )) {
				// Check for character counter attributes.
				if (object.is( ":valid" )) {
					object.removeClass( "invalid" );
					object.addClass( "valid" );
				} else {
					object.removeClass( "valid" );
					object.addClass( "invalid" );
					if ( ! object.siblings( '.error' ).length) {
						$( '<label class="error">' + object.data( 'error' ) + '</label>' ).insertAfter( object );
					}
				}
			}
		}*/
	};

	$(function () {
		function initValidate() {
			/**
			 * Validate input and textarea
			 *
			 * @type {string}
			 */
			// Text based inputs.
			const inputSelector =
				'input[type=text], input[type=password], input[type=email], input[type=url], input[type=tel], input[type=number], input[type=search], input[type=date], input[type=time], textarea';

			$(document).on(
				'change input cut copy paste',
				inputSelector,
				function () {
					mcValidateField($(this));
				}
			);
			// HTML DOM FORM RESET handling.
			$(document).on('reset', function (e) {
				const formReset = $(e.target);
				if (formReset.is('form')) {
					formReset
						.find(inputSelector)
						.removeClass('valid')
						.removeClass('invalid');
				}
			});

			document.addEventListener(
				'blur',
				function (e) {
					const $inputElement = $(e.target);
					if ($inputElement.is(inputSelector)) {
						mcValidateField($inputElement);
					}
				},
				true
			);
		}

		$(document.body)
			.on('mc-sidebar-init', function () {
				if ($('.mct-sidebar').length > 0) {
					const msie6 = $.browser === 'msie' && $.browser.version < 7;

					if (!msie6 && $('.mct-sidebar').offset() !== null) {
						if ($(window).width() > 1200) {
							const sectionHeight =
								$('.mct-section-wrapper').offset() !== null &&
								!$('.mct-section-wrapper').is(':hidden')
									? $('.mct-section-wrapper').height()
									: 0;

							$('.mct-options').each(function (index, elem) {
								const sidebar = $(elem).find('.mct-sidebar');

								if (sidebar.offset() !== null) {
									const topSidebar =
											sidebar.offset().top -
											parseFloat(
												$(elem)
													.css('margin-top')
													.replace(/auto/, 0)
											),
										height = $(elem)
											.find('.mct-sidebar-inner')
											.height(),
										winHeight = $(window).height(),
										offsetbottom = 100,
										top = topSidebar - sectionHeight;

									$(window).on('scroll', function () {
										const y = $(this).scrollTop();
										const footerTop =
											$('.mct-footer').offset().top -
											parseFloat(
												$('.mct-footer')
													.css('margin-top')
													.replace(/auto/, 0)
											);

										if (
											$(window).width() > 1200 &&
											y > top
										) {
											const insideHeight = $(
													'.mct-inside:visible .mct-inside-inner'
												).height(),
												p =
													y + height + offsetbottom >
													footerTop
														? -1 *
															(height +
																offsetbottom -
																(footerTop -
																	(y +
																		winHeight)) -
																winHeight)
														: '60px';

											if (height < insideHeight) {
												sidebar
													.addClass('sidebarfixed')
													.css({
														top: p,
														width: '300px',
													});
											} else {
												sidebar
													.removeClass('sidebarfixed')
													.removeAttr('style');
											}
										} else {
											sidebar
												.removeClass('sidebarfixed')
												.removeAttr('style');
										}
									});
								}
							});
						} else {
							$('.mct-sidebar')
								.removeClass('sidebarfixed')
								.removeAttr('style');
						}
					}
				}
			})
			.trigger('mc-sidebar-init');

		$(document.body).on('mc-wizard-next-step', function () {
			const elem = $('.next-step:visible');
			const inputSelector =
				'input[type=text], input[type=password], input[type=email], input[type=url], input[type=tel], input[type=number], input[type=search], input[type=date], input[type=time], textarea';

			const inputFields = elem
				.closest('.wizard-content')
				.find(inputSelector);
			$(inputFields)
				.each(function (index, item) {
					mcValidateField($(item));
				})
				.promise()
				.done(function () {
					const invalidFields = elem
						.closest('.wizard-content')
						.find('.invalid');
					if (!invalidFields.length) {
						const step = $('.step-success'),
							currentStep = step.data('step'),
							nextStep = step.next().attr('data-step');
						$('.step-' + currentStep).removeClass('step-success');
						$('.step-' + nextStep).addClass('step-success');
						$('.wizard-content').hide();
						$('.wizard-content.' + nextStep).show();
						window.history.replaceState(
							'',
							'',
							updateURLParameter(
								window.location.href,
								'step',
								nextStep
							)
						);
					}
				});
		});
		$(document.body).on('mc-wizard-back-step', function () {
			const step = $('.step-success'),
				currentStep = step.data('step'),
				prevStep = step.prev().attr('data-step');
			$('.step-' + currentStep).removeClass('step-success');
			$('.step-' + prevStep).addClass('step-success');
			$('.wizard-content').hide();
			$('.wizard-content.' + prevStep).show();
			window.history.replaceState(
				'',
				'',
				updateURLParameter(window.location.href, 'step', prevStep)
			);
		});

		$(document.body).on(
			'click',
			'form.mc-ajax-saving .mct-save-btn',
			function (event) {
				event.preventDefault();

				const currentForm = $(this).closest('form').eq(0),
					elem = $(this);

				if (currentForm[0].checkValidity()) {
					if (typeof tinyMCE !== 'undefined') {
						tinyMCE.triggerSave(true, true);
					}
					$.ajax({
						url: moreconvertmctAdminParams.ajax_url,
						type: 'POST',
						dataType: 'json',
						data: {
							action:
								moreconvertmctAdminParams.plugin_id +
								'_ajax_saving',
							_wpnonce: moreconvertmctAdminParams.ajax_nonce,
							data: encodeURIComponent(currentForm.serialize()),
						},
						beforeSend() {
							elem.addClass('loading');
						},
						complete() {
							elem.removeClass('loading');
						},
						success(response) {
							if (
								response &&
								response.data &&
								response.data.message
							) {
								const alertType =
									response.success &&
									true === response.success
										? 'success'
										: 'error';
								showSnack(response.data.message, alertType);
							}
						},
					});
				} else {
					// If the form is invalid, find the first invalid field and scroll to it.
					const invalidField = currentForm.find(':invalid')[0];
					const tabPane = $(invalidField).closest('.mct-tab-content');
					const tabLink = $(
						'a.nav-tab:not(.nav-tab-active)[href="#' +
							tabPane.attr('id') +
							'"]'
					);
					if (tabLink.length) {
						tabLink.click();
					}
					$('html, body').animate(
						{
							scrollTop: $(invalidField).offset().top - 100,
						},
						'slow'
					);
				}

				return false;
			}
		);

		$(document).on('click', '.mct-dimension-link-btn', function (e) {
			e.preventDefault();
			const $btn = $(this);
			const $hiddenInput = $btn.siblings('.mct-dimension-linked-status');
			const $container = $btn.closest('.mct-dimensions-fields-wrapper');

			if ($btn.hasClass('is-linked')) {
				$btn.removeClass('is-linked');
				$btn.find('.dashicons')
					.removeClass('dashicons-admin-links')
					.addClass('dashicons-editor-unlink');
				$hiddenInput.val('0');
			} else {
				$btn.addClass('is-linked');
				$btn.find('.dashicons')
					.removeClass('dashicons-editor-unlink')
					.addClass('dashicons-admin-links');
				$hiddenInput.val('1');

				const topValue = $container.find('.mct-dimension-top').val();
				$container.find('.mct-dimension-field').val(topValue);
			}
		});

		$(document).on('input', '.mct-dimension-field', function () {
			const $currentInput = $(this);
			const $container = $currentInput.closest(
				'.mct-dimensions-fields-wrapper'
			);
			const isLinked =
				$container.find('.mct-dimension-linked-status').val() === '1';

			if (isLinked) {
				const val = $currentInput.val();
				$container.find('.mct-dimension-field').val(val);
			}
		});

		$(document).on('input', '.mct-slider-range-control', function () {
			const $range = $(this);
			$range
				.closest('.mct-slider-unit-fields')
				.find('.mct-slider-numeric-input')
				.val($range.val());
		});

		$(document).on('input', '.mct-slider-numeric-input', function () {
			const $num = $(this);
			$num.closest('.mct-slider-unit-fields')
				.find('.mct-slider-range-control')
				.val($num.val());
		});

		function initWizard() {
			$('body').on(
				'click',
				'.mct-wizard .last.next-step:not(.modal-toggle)',
				function (event) {
					event.stopPropagation();
					event.preventDefault();
					$('.wizard-form').submit();
					return false;
				}
			);
			$('body').on(
				'click',
				'.mct-wizard .back-step:not(.modal-toggle)',
				function (event) {
					event.preventDefault();
					$(document.body).trigger('mc-wizard-back-step');
					return false;
				}
			);
			$('body').on(
				'click',
				'.mct-wizard .next-step:not(.last):not(.modal-toggle)',
				function (event) {
					event.preventDefault();
					$(document.body).trigger('mc-wizard-next-step');
					return false;
				}
			);

			$('body').on(
				'click',
				'.mct-wizard li.step:not(.modal-toggle)',
				function (event) {
					event.preventDefault();
					$(this)
						.closest('.steps')
						.find('.step')
						.removeClass('step-success');

					const currentStep = $(this).data('step');
					$('.step-' + currentStep).addClass('step-success');
					$('.wizard-content').hide();
					$('.wizard-content.' + currentStep).show();
					window.history.replaceState(
						'',
						'',
						updateURLParameter(
							window.location.href,
							'step',
							currentStep
						)
					);

					return false;
				}
			);
		}

		function initColorpicker() {
			const setColorOpacity = function (colorStr, opacity) {
				let rgbaCol;
				if (colorStr.indexOf('rgb(') === 0) {
					rgbaCol = colorStr.replace('rgb(', 'rgba(');
					rgbaCol = rgbaCol.replace(')', ', ' + opacity + ')');
					return rgbaCol;
				}

				if (colorStr.indexOf('rgba(') === 0) {
					rgbaCol =
						colorStr.substr(0, colorStr.lastIndexOf(',') + 1) +
						opacity +
						')';
					return rgbaCol;
				}

				if (colorStr.length === 6) {
					colorStr = '#' + colorStr;
				}

				if (colorStr.indexOf('#') === 0) {
					rgbaCol =
						'rgba(' +
						parseInt(colorStr.slice(-6, -4), 16) +
						',' +
						parseInt(colorStr.slice(-4, -2), 16) +
						',' +
						parseInt(colorStr.slice(-2), 16) +
						',' +
						opacity +
						')';
					return rgbaCol;
				}
				return colorStr;
			};

			// Add Color Picker to all inputs that have 'mct-color-picker' class.
			$('.mct-color-picker').wpColorPicker({
				change(event, ui) {
					const color = setColorOpacity(
						ui.color.toString(),
						ui.color._alpha
					);
					const background =
						'linear-gradient(' +
						color +
						' 0%, ' +
						color +
						' 100%) repeat scroll 0% 0% ,url("data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABAAAAAQCAIAAAHnlligAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAHJJREFUeNpi+P///4EDBxiAGMgCCCAGFB5AADGCRBgYDh48CCRZIJS9vT2QBAggFBkmBiSAogxFBiCAoHogAKIKAlBUYTELAiAmEtABEECk20G6BOmuIl0CIMBQ/IEMkO0myiSSraaaBhZcbkUOs0HuBwDplz5uFJ3Z4gAAAABJRU5ErkJggg==") repeat scroll 0% 0%';
					$(this)
						.closest('.wp-picker-container')
						.find('.wp-color-result')
						.css('background-color', '#fff');
					$(this)
						.closest('.wp-picker-container')
						.find('.color-alpha')
						.css('background', background);
					$(this)
						.closest('.wp-picker-container')
						.find('.color-alpha')
						.css('border-color', color);
				},
				clear() {
					$(this)
						.closest('.wp-picker-container')
						.find('.wp-color-result')
						.css('background-color', '#fff');
					$(this)
						.closest('.wp-picker-container')
						.find('.color-alpha')
						.css('border-color', '#e4dbd0');
					$(this)
						.closest('.wp-picker-container')
						.find('.color-alpha')
						.css('background', 'none');
				},
			});
			$('.mct-wrapper .wp-picker-container').each(function (index, elem) {
				const border = $(elem).find('.wp-color-picker').val();

				if ('rgb(255, 255, 255)' !== border) {
					const background =
						'linear-gradient(' +
						border +
						' 0%, ' +
						border +
						' 100%) repeat scroll 0% 0% ,url("data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABAAAAAQCAIAAAHnlligAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAHJJREFUeNpi+P///4EDBxiAGMgCCCAGFB5AADGCRBgYDh48CCRZIJS9vT2QBAggFBkmBiSAogxFBiCAoHogAKIKAlBUYTELAiAmEtABEECk20G6BOmuIl0CIMBQ/IEMkO0myiSSraaaBhZcbkUOs0HuBwDplz5uFJ3Z4gAAAABJRU5ErkJggg==") repeat scroll 0% 0%';
					$(elem)
						.closest('.wp-picker-container')
						.find('.color-alpha')
						.css('border-color', border);
					$(elem)
						.closest('.wp-picker-container')
						.find('.color-alpha')
						.css('background', background);
					$(elem)
						.find('.wp-color-result')
						.css('background-color', '#fff');
				}
			});
			$('.mct-wrapper .wp-picker-container').on(
				'click.wpcolorpicker',
				function (event) {
					const elem = $(event.currentTarget),
						offset = elem.offset(),
						pagewidth = $(document).width(),
						pickerwidth = 260;

					if ($('body').hasClass('rtl')) {
						if (offset.left < pickerwidth) {
							elem.find('.wp-picker-holder').css('left', '0px');
							elem.find('.wp-picker-input-wrap').css(
								'left',
								'0px'
							);
						} else {
							elem.find('.wp-picker-holder').css('right', '0px');
							elem.find('.wp-picker-input-wrap').css(
								'right',
								'0px'
							);
						}
					} else if (offset.left + pickerwidth > pagewidth) {
						elem.find('.wp-picker-holder').css('right', '0px');
						elem.find('.wp-picker-input-wrap').css('right', '0px');
					} else {
						elem.find('.wp-picker-holder').css('left', '0px');
						elem.find('.wp-picker-input-wrap').css('left', '0px');
					}
				}
			);
		}

		function initSelect2() {
			$('.select2-trigger').select2({
				width: '100%',
				minimumResultsForSearch: 8,
			});
			$(document.body).trigger('wc-enhanced-select-init');
			const showLinks = $('.page-show-links-trigger');
			showLinks.each(function () {
				const currentElement = $(this),
					parent = currentElement.closest('div'),
					target = parent.find('.page-show-links-target');
				if (target.length) {
					if (currentElement.hasClass('select2-hidden-accessible')) {
						currentElement.on('select2:select', function () {
							const selectedOption = $(this)
								.find('option:selected')
								.val();
							target.addClass('hidden-option');
							parent
								.find('[data-page-id="' + selectedOption + '"]')
								.removeClass('hidden-option');
						});
					} else {
						currentElement.on('change', function () {
							const selectedOption = $(this).val();
							target.addClass('hidden-option');
							parent
								.find('[data-page-id="' + selectedOption + '"]')
								.removeClass('hidden-option');
						});
					}
				}
			});
			const iconSelect = $('.select-icon');
			iconSelect.each(function () {
				const t = $(this),
					renderOption = function (state) {
						if (!state.id || !$(state.element).data('image')) {
							return state.text;
						}
						return $(
							'<span class="d-flex f-center space-between">' +
								state.text +
								$(state.element).data('image') +
								'</span>'
						);
					};

				t.select2({
					templateResult: renderOption,
				});
			});
		}

		function initDatePicker() {
			const daterangepicker = $('.mct-daterangepicker'),
				datepicker = $('.mct-datepicker'),
				parentEl = $('#wpbody'),
				opens = $('body').hasClass('rtl') ? 'left' : 'right';

			function setupPicker(element, isSingle) {
				const nullable =
					element.data('nullable') === true ||
					element.data('nullable') === 'true';
				const options = {
					parentEl: parentEl.length > 0 ? parentEl : $('body'),
					opens,
					autoUpdateInput: !nullable,
				};
				if (isSingle) {
					options.singleDatePicker = true;
				} else {
					options.locale = {
						applyLabel:
							moreconvertmctAdminParams.range_datepicker
								.applyLabel,
						cancelLabel:
							moreconvertmctAdminParams.range_datepicker
								.cancelLabel,
						customRangeLabel:
							moreconvertmctAdminParams.range_datepicker
								.customRangeLabel,
					};
					options.ranges = {
						[moreconvertmctAdminParams.range_datepicker
							.last_7_days]: [
							moment().subtract(6, 'days'),
							moment(),
						],
						[moreconvertmctAdminParams.range_datepicker
							.last_30_days]: [
							moment().subtract(29, 'days'),
							moment(),
						],
						[moreconvertmctAdminParams.range_datepicker
							.last_90_days]: [
							moment().subtract(89, 'days'),
							moment(),
						],
						[moreconvertmctAdminParams.range_datepicker
							.last_365_days]: [
							moment().subtract(364, 'days'),
							moment(),
						],
					};
					options.alwaysShowCalendars = true;
				}

				element.daterangepicker(options);

				if (nullable) {
					element.on('apply.daterangepicker', function (ev, picker) {
						if (isSingle) {
							$(this).val(picker.startDate.format('MM/DD/YYYY'));
						} else {
							$(this).val(
								picker.startDate.format('MM/DD/YYYY') +
									' - ' +
									picker.endDate.format('MM/DD/YYYY')
							);
						}
					});

					element.on('cancel.daterangepicker', function () {
						$(this).val('');
					});

					element.on('keyup', function () {
						if ($(this).val() === '') {
						}
					});
				} else {
					element.on('apply.daterangepicker', function (ev, picker) {
						if (isSingle) {
							$(this).val(picker.startDate.format('MM/DD/YYYY'));
						} else {
							$(this).val(
								picker.startDate.format('MM/DD/YYYY') +
									' - ' +
									picker.endDate.format('MM/DD/YYYY')
							);
						}
					});
				}
			}

			if (datepicker.length) {
				datepicker.each(function () {
					setupPicker($(this), true);
				});
			}

			if (daterangepicker.length) {
				daterangepicker.each(function () {
					setupPicker($(this), false);
				});
			}
		}

		function initSearchPost() {
			$('.mc-post-search')
				.filter(':not(.enhanced)')
				.each(function () {
					const placeholder = $(this).data('placeholder'),
						minimumInputLength = $(this).data(
							'minimum_input_length'
						);
					$(this).select2({
						ajax: {
							url: moreconvertmctAdminParams.search_post_url,
							dataType: 'json',
							delay: 250,
							beforeSend(xhr) {
								xhr.setRequestHeader(
									'X-WP-Nonce',
									moreconvertmctAdminParams.nonce
								);
							},
							data(params) {
								return {
									search_term: params.term,
								};
							},
							processResults(data) {
								return {
									results: data,
								};
							},
							cache: true,
						},
						minimumInputLength,
						placeholder,
					});
				});
		}

		function initSearchUser() {
			$('.mc-user-search')
				.filter(':not(.enhanced)')
				.each(function () {
					const placeholder = $(this).data('placeholder'),
						minimumInputLength = $(this).data(
							'minimum_input_length'
						);
					$(this).select2({
						ajax: {
							url: moreconvertmctAdminParams.search_user_url,
							dataType: 'json',
							delay: 250,
							beforeSend(xhr) {
								xhr.setRequestHeader(
									'X-WP-Nonce',
									moreconvertmctAdminParams.nonce
								);
							},
							data(params) {
								return {
									search_term: params.term,
								};
							},
							processResults(data) {
								return {
									results: data,
								};
							},
							cache: true,
						},
						minimumInputLength,
						placeholder,
					});
				});
		}

		$('.mct-repeater.simple-repeater').repeater({
			limitMessage: moreconvertmctAdminParams.i18n_limit_repeater_alert,
			show() {
				$(this)
					.find('.btn-translation')
					.css({ opacity: 0, 'pointer-events': 'none' });
				$(this).slideDown();

				$.each(
					$(this).find('.wp-picker-container'),
					function (index, elem) {
						const field = $(elem).find('.mct-color-picker').clone();
						$(elem).before(field);
					}
				);
				$(this).find('.wp-picker-container').remove();

				$(this)
					.find('.select2-hidden-accessible')
					.removeClass('enhanced')
					.removeClass('select2-hidden-accessible');
				$(this).find('.select2-container').remove();

				initColorpicker();
				initRepeaterDependencies();
				initOptgroupDependencies();
				initSelect2();
				initSearchPost();
				initSearchUser();
				initDatePicker();
			},
			hide(deleteElement) {
				if (
					confirm(
						moreconvertmctAdminParams.i18n_delete_repeater_confirm
					)
				) {
					$(this).slideUp(deleteElement);
				}
			},
			ready() {},
		});

		$('.mct-repeater.nested-repeater').repeater({
			limitMessage: moreconvertmctAdminParams.i18n_limit_repeater_alert,
			repeaters: [
				{
					// (Required)
					// Specify the jQuery selector for this nested repeater
					selector: '.inner-repeater',
					show() {
						$(this).slideDown();

						$.each(
							$(this).find('.wp-picker-container'),
							function (index, elem) {
								const field = $(elem)
									.find('.mct-color-picker')
									.clone();
								$(elem).before(field);
							}
						);
						$(this).find('.wp-picker-container').remove();

						$(this)
							.find('.select2-hidden-accessible')
							.removeClass('enhanced')
							.removeClass('select2-hidden-accessible');
						$(this).find('.select2-container').remove();

						initColorpicker();
						initRepeaterDependencies();
						initOptgroupDependencies();
						initSelect2();
						initSearchPost();
						initSearchUser();
						initDatePicker();
					},
				},
			],
			show() {
				$(this)
					.find('.btn-translation')
					.css({ opacity: 0, 'pointer-events': 'none' });
				$(this).slideDown();

				/**
				 * Remove extra rows after add new repeater Group
				 */
				if ($(this).find('tr').length > 1) {
					$.each($(this).find('tr'), function (index, elem) {
						if (index > 0) {
							elem.remove();
						}
					});
				}

				$.each(
					$(this).find('.wp-picker-container'),
					function (index, elem) {
						const field = $(elem).find('.mct-color-picker').clone();
						$(elem).before(field);
					}
				);
				$(this).find('.wp-picker-container').remove();

				$(this)
					.find('.select2-hidden-accessible')
					.removeClass('enhanced')
					.removeClass('select2-hidden-accessible');
				$(this).find('.select2-container').remove();

				initColorpicker();
				initRepeaterDependencies();
				initOptgroupDependencies();
				initSelect2();
				initSearchPost();
				initSearchUser();
				initDatePicker();
			},
		});

		/**
		 * Add a click event to the "+" button in the inner-repeater  row
		 */
		$('body').on('click', '.inner-repeater .add-new-row', function (e) {
			e.preventDefault();
			$(this)
				.closest('.inner-repeater')
				.find('[data-repeater-create]')
				.trigger('click');
			return false;
		});
		// The "Upload" button.
		$('.mct_upload_image_button').on('click', function () {
			const sendAttachmentBkp = wp.media.editor.send.attachment;
			const button = $(this);

			wp.media.editor.send.attachment = function (props, attachment) {
				$(button).parent().prev().attr('src', attachment.url);
				$(button).prev().val(attachment.id);
				wp.media.editor.send.attachment = sendAttachmentBkp;
			};
			wp.media.editor.open(button);
			return false;
		});

		// The "Remove" button (remove the value from input type='hidden').
		$('.mct_remove_image_button').on('click', function () {
			const answer = confirm(
				moreconvertmctAdminParams.i18n_delete_image_confirm
			);
			if (answer === true) {
				const src = $(this).parent().prev().attr('data-src');
				$(this).parent().prev().attr('src', src);
				$(this).prev().prev().val('');
			}
			return false;
		});

		// The "Upload" button.
		$('.mct_upload_file_button').on('click', function (e) {
			e.preventDefault();
			const button = $(this);
			const mimetypes =
				button.closest('.upload-file').data('mimetypes') || '';
			const title = button.closest('.upload-file').data('title');
			const buttonText = button
				.closest('.upload-file')
				.data('button-text');
			const mimeTypeArray = mimetypes.split(',').map(function (type) {
				return type.trim();
			});

			const mediaFrame = wp.media({
				title,
				button: {
					text: buttonText,
				},
				library: {
					post_mime_type: mimeTypeArray,
				},
				multiple: false,
			});

			mediaFrame.on('select', function () {
				const attachment = mediaFrame
					.state()
					.get('selection')
					.first()
					.toJSON();
				if (!mimeTypeArray.includes(attachment.mime)) {
					console.error(
						'Invalid file type selected:',
						attachment.mime
					);
					return;
				}
				$(button).text(attachment.filename);
				$(button).parent().find('input').val(attachment.id);
				$(button)
					.parent()
					.find(
						'.mct_remove_file_button, .mct_import_file_button,.mct_action_file_button'
					)
					.show();
			});

			// Open the media frame.
			mediaFrame.open();
			return false;
		});
		// The "Remove" button (remove the value from input type='hidden').
		$('.mct_remove_file_button').on('click', function () {
			const answer = confirm(
				moreconvertmctAdminParams.i18n_delete_file_confirm
			);
			if (answer === true) {
				$(this).parent().find('input').val('');
				$(this)
					.parent()
					.find('.mct_upload_file_button')
					.text(
						$(this)
							.parent()
							.find('.mct_upload_file_button')
							.data('label')
					);
				$(this)
					.parent()
					.find(
						'.mct_remove_file_button,.mct_import_file_button,.mct_action_file_button'
					)
					.hide();
			}
			return false;
		});

		$('body').on('click', '.mct_import_file_button', function (event) {
			event.preventDefault();
			const elem = $(this);
			$.ajax({
				url: moreconvertmctAdminParams.ajax_url,
				data: {
					action:
						moreconvertmctAdminParams.plugin_id +
						'_import_settings',
					key: moreconvertmctAdminParams.ajax_nonce,
					attachment_id: elem.parent().find('input').val(),
					option_id: elem.closest('.upload-file').data('option_id'),
				},
				method: 'post',
				beforeSend() {
					elem.addClass('loading');
				},
				complete() {
					elem.removeClass('loading');
				},
				success(response) {
					if (response.data.message) {
						const alertType =
							response.success && true === response.success
								? 'success'
								: 'error';
						showSnack(response.data.message, alertType);
					}
					if (response && response.success) {
						location.reload(true);
					}
				},
			});

			return false;
		});

		$('body').on('click', '.mct_export_file_button', function (event) {
			event.preventDefault();
			const elem = $(this);
			$.ajax({
				url: moreconvertmctAdminParams.ajax_url,
				data: {
					action:
						moreconvertmctAdminParams.plugin_id +
						'_export_settings',
					key: moreconvertmctAdminParams.ajax_nonce,
					option_id: elem.data('option_id'),
				},
				method: 'post',
				beforeSend() {
					elem.addClass('loading');
				},
				complete() {
					elem.removeClass('loading');
				},
				success(response) {
					const data = response.data;
					const blob = new Blob([data.filecontent], {
						type: 'text/json;charset=utf-8;',
					});
					if (window.navigator.msSaveOrOpenBlob) {
						window.navigator.msSaveOrOpenBlob(blob, data.filename);
					} else {
						const url = URL.createObjectURL(blob);
						const a = document.createElement('a');
						a.href = url;
						a.download = data.filename;
						$(document.body).append(a);
						a.click();
						setTimeout(function () {
							$(a).remove();
							if (data.message) {
								const alertType =
									response.success &&
									true === response.success
										? 'success'
										: 'error';
								showSnack(data.message, alertType);
							}
						}, 5000);
					}

					if (data.message) {
						const alertType =
							response.success && true === response.success
								? 'success'
								: 'error';
						showSnack(data.message, alertType);
					}
				},
				error(xhr) {
					console.error(xhr.responseText);
				},
			});

			return false;
		});

		$('body').on('click', '.mct-sections a', function (event) {
			event.preventDefault();
			$('.mct-section-wrapper').hide();
			$('.mct-section-content').hide();
			$($(this).attr('href')).show();
			const newUrl = removeURLParams('tab');
			window.history.replaceState('', '', newUrl);
			window.history.replaceState(
				'',
				'',
				updateURLParameter(
					window.location.href,
					'section',
					$(this).attr('href')
				)
			);
			$('.mct-sidebar').removeClass('sidebarfixed').removeAttr('style');
			$(document.body).trigger('mc-sidebar-init');
		});

		$('body').on('click', '.mct-back-btn', function (event) {
			event.preventDefault();
			$('.mct-section-content').hide();
			$('.mct-section-wrapper').show();
		});

		$('body').on(
			'click',
			'.mct-tabs a:not(.external-link)',
			function (event) {
				event.preventDefault();
				$(this)
					.closest('.mct-section-content')
					.find('.mct-tab-content')
					.hide();
				$(this)
					.closest('.mct-section-content')
					.find('.mct-tabs a')
					.removeClass('nav-tab-active');
				$(this).addClass('nav-tab-active');
				$($(this).attr('href')).show();
				filterFaqItems();
				window.history.replaceState(
					'',
					'',
					updateURLParameter(
						window.location.href,
						'tab',
						$(this).attr('href')
					)
				);
				initSticky();
				return false;
			}
		);

		$('body').on('click', '.mct-copy-btn', function (event) {
			event.preventDefault();
			const textBox = $(this).parent().find('.mct-copy-text');
			textBox.select();
			document.execCommand('copy');
		});

		$('body').on(
			'click',
			'.mct-wrapper code:not(.disable-copy)',
			function (event) {
				event.preventDefault();
				const codeContent = $(this).text();

				const tempInput = $('<input>');
				$('body').append(tempInput);

				tempInput.val(codeContent).select();

				document.execCommand('copy');
				tempInput.remove();
			}
		);

		$('body').on('click', '.show-manage-item', function (event) {
			event.preventDefault();
			const itemId = $(this).attr('href');
			$('.mct-manage-item').hide();
			$('.manage-row').removeClass('is-current');
			$(this).closest('.manage-row').addClass('is-current');
			$(itemId).show();
			// $("html, body").animate({scrollTop: 0}, "slow");
			$('html, body').animate(
				{
					scrollTop: $(itemId).offset().top - 100,
				},
				'slow'
			);
			$(document).trigger('changed-manage-item');
			return false;
		});

		$('body').on('click', '.back-manage-item', function (event) {
			event.preventDefault();
			$('.manage-row').removeClass('is-current');
			$('.mct-manage-item').hide();
			initDependencies();
			initSectionDependencies();
			initRepeaterDependencies();
			initOptgroupDependencies();
			initManageDependencies();
			return false;
		});

		// collapsible article.
		$('body').on('click', '.article-title h2', function (event) {
			event.preventDefault();
			const elem = $(this).closest('.mct-article');
			if (elem.hasClass('mct-accordion')) {
				$('.mct-article.mct-accordion:visible')
					.not(elem)
					.addClass('collapsed');
			}
			elem.toggleClass('collapsed');
			return false;
		});
		$('body').on('click', '.mct-article.collapsed', function (event) {
			event.preventDefault();
			if ($(this).hasClass('mct-accordion')) {
				$('.mct-article.mct-accordion:visible').addClass('collapsed');
			}

			$(this).removeClass('collapsed');
			return false;
		});
		// fix article link.
		$('body').on('touchend click', '.article-title h2 a', function (event) {
			event.preventDefault();
			const url = $(this).prop('href');
			const target = $(this).prop('target');

			if (url) {
				// # open in new window if "_blank" used
				if (target === '_blank') {
					window.open(url, target);
				} else {
					window.location = url;
				}
			}
			return false;
		});

		// Reset form.
		$('body').on('click', '.mct-reset-btn', function () {
			if (!confirm(moreconvertmctAdminParams.i18n_reset_confirm)) {
				return false;
			}
		});

		// modal.
		// Quick & dirty toggle to demonstrate modal toggle behavior.
		$('body').on('click', '.modal-toggle', function (e) {
			e.preventDefault();
			const modal = $(this).data('modal');
			$('#' + modal)
				.removeAttr('style')
				.toggleClass('is-visible');
			$('body').toggleClass('mct-modal-enabled');
		});

		$('body').on('click', '.mct-header-menu .toggle-submenu', function (e) {
			if (
				!isMobile &&
				$(this).attr('href') &&
				$(this).attr('href') !== '#' &&
				$(this).attr('href') !== '#!'
			) {
				return;
			}

			if (isMobile) {
				e.preventDefault();
				$(this)
					.closest('li.mct-has-submenu')
					.toggleClass('show-submenu');
			}
		});

		// Action handler for generating a new API key
		$(document).on('click', '.mct-api-key-generate', function (e) {
			e.preventDefault();
			const $button = $(this);
			const $container = $button.closest('.mct-api-key-container');

			const optionId = $container.data('option-id');
			const fieldName = $container.data('field-name');
			const sectionName = $container.data('section-name');
			const msgGenerating = $container.data('msg-generate');
			const msgBtnGen = $container.data('msg-btn-gen');
			const msgSuccessGen = $container.data('msg-success-gen');

			$button.text(msgGenerating).prop('disabled', true);

			$.ajax({
				url: moreconvertmctAdminParams.ajax_url,
				type: 'POST',
				data: {
					action:
						moreconvertmctAdminParams.plugin_id +
						'_generate_api_key',
					option_id: optionId,
					field_name: fieldName,
					section_name: sectionName,
					_wpnonce: moreconvertmctAdminParams.ajax_nonce,
				},
				success(response) {
					if (response.success) {
						const apiKey = response.data.api_key;

						$container
							.find('.mct-api-key-input')
							.val(apiKey)
							.css('border-color', '#46b450');
						$container.find('.mct-api-key-hidden').val(apiKey);

						$button.hide();
						$container.find('.mct-api-key-copy').show();
						$container
							.find('.mct-api-key-notice .mct-notice-text')
							.text(msgSuccessGen)
							.css('color', '#46b450');
					} else {
						alert(
							response.data.message ||
								moreconvertmctAdminParams.error_executing
						);
						$button.text(msgBtnGen).prop('disabled', false);
					}
				},
				error() {
					alert(moreconvertmctAdminParams.ajax_network_fail);
					$button.text(msgBtnGen).prop('disabled', false);
				},
			});
		});

		// Action handler for secure text selection, clipboard copying and input masking
		$(document).on('click', '.mct-api-key-copy', function (e) {
			e.preventDefault();
			const $button = $(this);
			const $container = $button.closest('.mct-api-key-container');
			const $input = $container.find('.mct-api-key-input');
			const plainKey = $container.find('.mct-api-key-hidden').val();
			const msgActive = $container.data('msg-active');

			navigator.clipboard.writeText(plainKey).then(function () {
				$button.text('Copied!').prop('disabled', true);

				setTimeout(function () {
					const masked =
						plainKey.substring(0, 4) +
						'*'.repeat(24) +
						plainKey.substring(plainKey.length - 4);
					$input.val(masked).css('border-color', '');

					$button.hide().text('Copy & Hide').prop('disabled', false);
					$container.find('.mct-api-key-revoke').show();
					$container
						.find('.mct-api-key-notice .mct-notice-text')
						.text(msgActive)
						.css('color', '#666');
				}, 1200);
			});
		});

		// Action handler for revoking an existing API key instance
		$(document).on('click', '.mct-api-key-revoke', function (e) {
			e.preventDefault();
			const $button = $(this);
			const $container = $button.closest('.mct-api-key-container');

			const confirmMsg = $container.data('msg-confirm-revoke');
			if (!confirm(confirmMsg)) {
				return;
			}

			const optionId = $container.data('option-id');
			const fieldName = $container.data('field-name');
			const sectionName = $container.data('section-name');
			const msgRevoking = $container.data('msg-revoking');
			const msgBtnRevoke = $container.data('msg-btn-revoke');
			const msgEmpty = $container.data('msg-empty');

			$button.text(msgRevoking).prop('disabled', true);

			$.ajax({
				url: moreconvertmctAdminParams.ajax_url,
				type: 'POST',
				data: {
					action:
						moreconvertmctAdminParams.plugin_id + '_revoke_api_key',
					option_id: optionId,
					field_name: fieldName,
					section_name: sectionName,
					_wpnonce: moreconvertmctAdminParams.ajax_nonce,
				},
				success(response) {
					if (response.success) {
						$container.find('.mct-api-key-input').val('');
						$container.find('.mct-api-key-hidden').val('');
						$button
							.hide()
							.text(msgBtnRevoke)
							.prop('disabled', false);
						$container
							.find('.mct-api-key-generate')
							.show()
							.prop('disabled', false);
						$container
							.find('.mct-api-key-notice .mct-notice-text')
							.text(msgEmpty);
					} else {
						alert(
							response.data.message ||
								'Error executing revocation.'
						);
						$button.text(msgBtnRevoke).prop('disabled', false);
					}
				},
				error() {
					alert(moreconvertmctAdminParams.ajax_network_fail);
					$button.text(msgBtnRevoke).prop('disabled', false);
				},
			});
		});

		$('.mct-email-builder-container').each(function () {
			const $container = $(this);
			const defaultRawValue =
				$container.data('default') || '{"blocks":[]}';
			let defaultBlocks = [];
			const $rawValueInput = $container.find(
				'.mct-email-builder-raw-value'
			);
			const $droppableArea = $container.find('.mct-eb-droppable-area');
			const $settingsContent = $container.find(
				'.mct-eb-settings-dynamic-content'
			);

			const schemaData = JSON.parse(
				$container.find('.mct-eb-builder-schema').html()
			);
			const blockTypes = schemaData.block_types;
			const rowFields = schemaData.row_fields;
			const shortcodes = schemaData.shortcodes;

			let savedData = { blocks: [] };
			const rawVal = $rawValueInput.val();
			if (rawVal) {
				try {
					const decoded = decodeURIComponent(rawVal);
					savedData = JSON.parse(decoded);
					if (!savedData.blocks) {
						savedData.blocks = [];
					}
				} catch (e) {
					console.warn('Failed to parse raw value:', e);
					savedData = { blocks: [] };
				}
			}

			try {
				const decodedDefault = decodeURIComponent(defaultRawValue);
				const parsedDefault = JSON.parse(decodedDefault);
				if (parsedDefault && parsedDefault.blocks) {
					defaultBlocks = parsedDefault.blocks;
				}
			} catch (e) {
				console.warn('Failed to parse default value:', e);
				defaultBlocks = [];
			}

			function resetToDefault() {
				$droppableArea.empty();

				if (Array.isArray(defaultBlocks) && defaultBlocks.length > 0) {
					defaultBlocks.forEach(function (blockData) {
						$droppableArea.append(createRowDOMElement(blockData));
					});
				}

				updateMasterJsonInputValue();

				$settingsContent.html(
					'<p class="mct-no-selected-block-notice">' +
						moreconvertmctAdminParams.email_builder.click_to_edit +
						'</p>'
				);

				$droppableArea
					.find('.mct-eb-preview-row')
					.removeClass('mct-eb-row-active');
			}

			$(document).on('click', '.mct-eb-test-email', function (e) {
				e.preventDefault();

				const $btn = $(this);

				if ($btn.prop('disabled')) {
					return;
				}

				$btn.prop('disabled', true);
				$btn.addClass('loading');

				const action = $btn.data('action');

				$.ajax({
					url: moreconvertmctAdminParams.ajax_url,
					type: 'POST',
					dataType: 'json',
					data: {
						action,
						_wpnonce: moreconvertmctAdminParams.ajax_nonce,
					},
					success(response) {
						if (response.success) {
							showSnack(response.data.message, 'success');
						} else {
							showSnack(response.data.message, 'error');
						}
					},
					error() {
						showSnack(
							moreconvertmctAdminParams.email_builder.ajax_failed,
							'error'
						);
					},
					complete() {
						$btn.prop('disabled', false);
						$btn.removeClass('loading');
					},
				});
			});

			$container.find('.mct-eb-reset-default').on('click', function (e) {
				e.preventDefault();
				if (
					confirm(
						moreconvertmctAdminParams.email_builder
							.confirm_reset_template
					)
				) {
					resetToDefault();
					showSnack(
						moreconvertmctAdminParams.email_builder.reset_success,
						'success'
					);
				}
			});

			renderInitialBlocks(savedData.blocks);

			$droppableArea.sortable({
				handle: '.mct-eb-row-move-handle',
				placeholder: 'mct-eb-row-placeholder',
				axis: 'y',
				update: updateMasterJsonInputValue,
			});

			$container
				.find('.mct-eb-draggable-block')
				.on('click', function (e) {
					e.preventDefault();
					const blockType = $(this).data('type');
					if (!blockType || !blockTypes[blockType]) {
						return;
					}
					const newBlock = generateDefaultBlockObject(blockType);
					const $rowElement = createRowDOMElement(newBlock);
					$droppableArea.append($rowElement);
					updateMasterJsonInputValue();
					$rowElement.trigger('click');
				});

			function generateDefaultBlockObject(type) {
				const attrs = {};
				if (blockTypes[type].fields) {
					Object.keys(blockTypes[type].fields).forEach(function (k) {
						attrs[k] =
							blockTypes[type].fields[k].default !== undefined
								? blockTypes[type].fields[k].default
								: '';
					});
				}
				const rowAttrs = {};
				Object.keys(rowFields).forEach(function (k) {
					rowAttrs[k] =
						rowFields[k].default !== undefined
							? rowFields[k].default
							: '';
				});
				return {
					id: 'mct_b_' + Math.random().toString(36).substr(2, 9),
					type,
					attrs,
					row_attrs: rowAttrs,
				};
			}

			function renderInitialBlocks(blocks) {
				$droppableArea.empty();
				if (Array.isArray(blocks)) {
					blocks.forEach(function (blockData) {
						$droppableArea.append(createRowDOMElement(blockData));
					});
				}
			}

			function createRowDOMElement(blockData) {
				const $row = $('<div class="mct-eb-preview-row" />')
					.attr('data-id', blockData.id)
					.attr('data-type', blockData.type)
					.data('block-data', blockData);

				const $actions = $('<div class="mct-eb-row-actions-bar" />');
				const $moveHandle = $(
					'<span class="mct-eb-row-move-handle dashicons dashicons-move" title="' +
						moreconvertmctAdminParams.email_builder
							.drag_to_reorder +
						'" />'
				);
				const $deleteBtn = $(
					'<span class="mct-eb-row-delete-btn dashicons dashicons-trash" title="' +
						moreconvertmctAdminParams.email_builder
							.delete_block_title +
						'" />'
				);
				$actions.append($moveHandle).append($deleteBtn);
				$row.append($actions);

				const $contentContainer = $(
					'<div class="mct-eb-row-content-view" />'
				);
				$contentContainer.html(
					'<div class="mct-eb-live-html-render"></div>'
				);
				$row.append($contentContainer);

				applyLiveVisualStyles($row, blockData);

				$deleteBtn.on('click', function (e) {
					e.stopPropagation();
					if (
						confirm(
							moreconvertmctAdminParams.email_builder
								.confirm_delete_block
						)
					) {
						$row.find('.mct-eb-ui-textarea').each(function () {
							const id = $(this).attr('id');
							if (id && tinymce && tinymce.get(id)) {
								tinymce.get(id).remove();
							}
						});
						$row.remove();
						$settingsContent.html(
							'<p class="mct-no-selected-block-notice">' +
								moreconvertmctAdminParams.email_builder
									.block_removed +
								'</p>'
						);
						updateMasterJsonInputValue();
					}
				});

				$row.on('click', function (e) {
					e.stopPropagation();
					$droppableArea
						.find('.mct-eb-preview-row')
						.removeClass('mct-eb-row-active');
					$row.addClass('mct-eb-row-active');
					generateSettingsFormPanel($row);
				});

				return $row;
			}

			function applyLiveVisualStyles($row, data) {
				const $renderBox = $row.find('.mct-eb-live-html-render');

				if (data.row_attrs) {
					const padding = data.row_attrs.blockPadding || {
						top: '10',
						right: '20',
						bottom: '10',
						left: '20',
						unit: 'px',
					};
					$row.css({
						backgroundColor:
							data.row_attrs.blockBgColor || 'transparent',
						padding:
							(padding.top || '10') +
							padding.unit +
							' ' +
							(padding.right || '20') +
							padding.unit +
							' ' +
							(padding.bottom || '10') +
							padding.unit +
							' ' +
							(padding.left || '20') +
							padding.unit +
							' ',
					});
				}

				if (data.type === 'text') {
					$renderBox.html(
						'<div style="color:' +
							(data.attrs.textColor || '#333333') +
							'; min-height:20px;">' +
							(data.attrs.content || 'Your text here') +
							'</div>'
					);
					if (data.attrs.blockBgColor) {
						$row.css('background-color', data.attrs.blockBgColor);
					}
				} else if (data.type === 'button') {
					const align = data.attrs.align || 'center';
					const p = data.attrs.padding || {
						top: '10',
						right: '20',
						bottom: '10',
						left: '20',
						unit: 'px',
					};
					$renderBox.html(
						'<div style="text-align:' +
							align +
							'; width:100%;">' +
							'<button style="border:none; cursor:pointer; border-radius:4px;' +
							'color:' +
							(data.attrs.textColor || '#ffffff') +
							';' +
							'background-color:' +
							(data.attrs.bgColor || '#212121') +
							';' +
							'width:' +
							(data.attrs.width
								? data.attrs.width.size + data.attrs.width.unit
								: '50%') +
							';' +
							'padding:' +
							(p.top || '10') +
							p.unit +
							' ' +
							(p.right || '20') +
							p.unit +
							' ' +
							(p.bottom || '10') +
							p.unit +
							' ' +
							(p.left || '20') +
							p.unit +
							';">' +
							(data.attrs.text || 'Click Here') +
							'</button></div>'
					);
				} else if (data.type === 'image') {
					const src = data.attrs.src;
					$renderBox.html(
						'<div style="text-align:' +
							(data.attrs.align || 'center') +
							';">' +
							'<img src="' +
							src +
							'" style="width:' +
							(data.attrs.width
								? data.attrs.width.size + data.attrs.width.unit
								: '100%') +
							'; height:auto;" />' +
							'</div>'
					);
				} else if (data.type === 'divider') {
					$renderBox.html(
						'<hr style="border:none; border-top:2px solid #ccd0d4; margin:10px 0; width:100%;" />'
					);
				}
			}

			function generateSettingsFormPanel($row) {
				const currentData = $row.data('block-data');

				$settingsContent.find('.mct-eb-ui-textarea').each(function () {
					const id = $(this).attr('id');
					if (id && tinymce && tinymce.get(id)) {
						tinymce.get(id).remove();
					}
				});
				$settingsContent.empty();

				const $tabsHeader = $(
					'<div class="mct-eb-tabs-header"><span class="mct-eb-tab-nav-item active" data-pane="mct-pane-content">' +
						moreconvertmctAdminParams.email_builder.tab_content +
						'</span><span class="mct-eb-tab-nav-item" data-pane="mct-pane-row">' +
						moreconvertmctAdminParams.email_builder.tab_row_styles +
						'</span></div>'
				);
				const $tabsContent = $(
					'<div class="mct-eb-tabs-content-holder" />'
				);
				const $contentPane = $(
					'<div class="mct-eb-pane-item active" id="mct-pane-content" />'
				);
				const $rowPane = $(
					'<div class="mct-eb-pane-item" id="mct-pane-row" />'
				);

				if (
					blockTypes[currentData.type] &&
					blockTypes[currentData.type].fields
				) {
					const fields = blockTypes[currentData.type].fields;
					Object.keys(fields).forEach(function (fieldKey) {
						$contentPane.append(
							buildControlDOM(
								fieldKey,
								fields[fieldKey],
								currentData.attrs[fieldKey],
								'block',
								$row
							)
						);
					});
				} else {
					$contentPane.append(
						'<p class="mct-eb-empty-fields">' +
							moreconvertmctAdminParams.email_builder
								.no_settings +
							'</p>'
					);
				}

				Object.keys(rowFields).forEach(function (fieldKey) {
					$rowPane.append(
						buildControlDOM(
							fieldKey,
							rowFields[fieldKey],
							currentData.row_attrs[fieldKey],
							'row',
							$row
						)
					);
				});

				$tabsContent.append($contentPane).append($rowPane);
				$settingsContent.append($tabsHeader).append($tabsContent);

				$tabsHeader
					.find('.mct-eb-tab-nav-item')
					.on('click', function () {
						$tabsHeader
							.find('.mct-eb-tab-nav-item')
							.removeClass('active');
						$(this).addClass('active');
						$tabsContent
							.find('.mct-eb-pane-item')
							.removeClass('active');
						$('#' + $(this).data('pane')).addClass('active');
					});

				if ($.fn.wpColorPicker) {
					$settingsContent
						.find('.mct-eb-color-picker-element')
						.wpColorPicker({
							change(event, ui) {
								const $el = $(this);
								setTimeout(function () {
									$el.val(ui.color.toString()).trigger(
										'change'
									);
								}, 20);
							},
						});
				}
			}

			function buildControlDOM(key, config, val, mode, $row) {
				const $fieldWrapper = $(
					'<div class="mct-eb-control-row-group" />'
				);
				$fieldWrapper.append(
					'<label class="mct-eb-field-label">' +
						config.label +
						'</label>'
				);
				let $input = null;

				if (config.type === 'color') {
					$input = $(
						'<input type="text" class="mct-eb-color-picker-element" />'
					).val(val || '');
					$fieldWrapper.append($input);
				} else if (config.type === 'select') {
					$input = $('<select class="mct-eb-ui-select" />');
					if (config.options) {
						Object.keys(config.options).forEach(function (oKey) {
							const $o = $('<option />')
								.val(oKey)
								.text(config.options[oKey]);
							if (oKey === val) {
								$o.prop('selected', true);
							}
							$input.append($o);
						});
					}
					$fieldWrapper.append($input);
				} else if (config.type === 'textarea') {
					const $editorContainer = $(
						'<div class="mct-eb-editor-mimic-box" />'
					);
					if (shortcodes && shortcodes.length > 0) {
						const $injector = $(
							'<select class="mct-eb-shortcode-injector-select"><option value="">' +
								moreconvertmctAdminParams.email_builder
									.insert_shortcode +
								'</option></select>'
						);
						shortcodes.forEach(function (sc) {
							$injector.append(
								$('<option />').val(sc.value).text(sc.text)
							);
						});
						$editorContainer.append($injector);
						$injector.on('change', function () {
							const textToInsert = $(this).val();
							if (textToInsert) {
								const oldVal = $txtArea.val();
								$txtArea
									.val(oldVal + textToInsert)
									.trigger('change');
								$(this).val('');
							}
						});
					}
					const $txtArea = $(
						'<textarea rows="5" class="mct-eb-ui-textarea" />'
					).val(val || '');
					$editorContainer.append($txtArea);
					$fieldWrapper.append($editorContainer);
					$input = $txtArea;
					$txtArea.on('input change', function () {
						const content = $(this).val();
						updateBlockData($row, key, content, mode);
					});
				} else if (config.type === 'wp-editor') {
					const $editorContainer = $(
						'<div class="mct-eb-editor-mimic-box" />'
					);
					if (shortcodes && shortcodes.length > 0) {
						const $injector = $(
							'<select class="mct-eb-shortcode-injector-select"><option value="">' +
								moreconvertmctAdminParams.email_builder
									.insert_shortcode +
								'</option></select>'
						);
						shortcodes.forEach(function (sc) {
							$injector.append(
								$('<option />').val(sc.value).text(sc.text)
							);
						});
						$editorContainer.append($injector);
						$injector.on('change', function () {
							const textToInsert = $(this).val();
							if (textToInsert) {
								const editor = tinymce.get(editorId);
								if (editor) {
									editor.execCommand(
										'mceInsertContent',
										false,
										textToInsert
									);
								} else {
									const oldVal = $txtArea.val();
									$txtArea
										.val(oldVal + textToInsert)
										.trigger('change');
								}
								$(this).val('');
							}
						});
					}
					const editorId =
						'mct_eb_editor_' +
						Math.random().toString(36).substr(2, 9);
					const $txtArea = $(
						'<textarea id="' +
							editorId +
							'" rows="5" class="mct-eb-ui-textarea" />'
					).val(val || '');
					$editorContainer.append($txtArea);
					$fieldWrapper.append($editorContainer);
					$input = $txtArea;

					setTimeout(function () {
						if (
							typeof wp !== 'undefined' &&
							wp.editor &&
							wp.editor.initialize
						) {
							if (tinymce && tinymce.get(editorId)) {
								tinymce.get(editorId).remove();
							}
							wp.editor.initialize(editorId, {
								tinymce: {
									wpautop: true,
									plugins:
										'lists,paste,wordpress,wplink,textcolor',
									toolbar1:
										'bold italic underline | alignleft aligncenter alignright alignjustify | forecolor backcolor | bullist numlist | link  | removeformat',
									height: 200,
								},
								quicktags: true,
								mediaButtons: false,
							});
							const editor = tinymce.get(editorId);
							if (editor) {
								editor.on('change keyup', function () {
									const content = editor.getContent();
									$txtArea.val(content).trigger('change');
								});
							}
						}
					}, 100);
					$txtArea.on('change', function () {
						const content = $(this).val();
						updateBlockData($row, key, content, mode);
					});
				} else if (config.type === 'upload-image') {
					const $uploadLayout = $(
						'<div class="mct-eb-uploader-flex" />'
					);
					const $urlTxt = $(
						'<input type="text" class="mct-eb-image-url-input" />'
					).val(val || '');
					const $btn = $(
						'<button type="button" class="button button-secondary">' +
							moreconvertmctAdminParams.email_builder
								.upload_button +
							'</button>'
					);
					$uploadLayout.append($urlTxt).append($btn);
					$fieldWrapper.append($uploadLayout);
					$input = $urlTxt;
					$btn.on('click', function (e) {
						e.preventDefault();
						if (wp.media) {
							const frame = wp.media({
								title: 'Select Image',
								multiple: false,
							});
							frame.on('select', function () {
								const imgUrl = frame
									.state()
									.get('selection')
									.first()
									.toJSON().url;
								$urlTxt.val(imgUrl).trigger('change');
							});
							frame.open();
						}
					});
				} else if (config.type === 'slider-unit') {
					const currentSize =
						(val && val.size) ||
						(config.default && config.default.size) ||
						'50';
					const currentUnit =
						(val && val.unit) ||
						(config.default && config.default.unit) ||
						'%';
					const units = config.units || ['%'];

					const defaultMin =
						config.min !== undefined ? config.min : 0;
					const defaultMax =
						config.max !== undefined ? config.max : 100;
					const defaultStep =
						config.step !== undefined ? config.step : 1;

					const $sliderWrapper = $(
						'<div class="mct-eb-slider-unit-flex" style="display:flex;align-items:center;gap:10px;" />'
					);
					const $inputRange = $(
						'<input type="range" class="mct-eb-ui-range" />'
					)
						.attr({
							min: currentUnit === '%' ? 0 : defaultMin,
							max: currentUnit === '%' ? 100 : defaultMax,
							step: currentUnit === '%' ? 1 : defaultStep,
						})
						.val(currentSize);

					const $indicator = $(
						'<span class="mct-eb-range-num-indicator" style="min-width:40px;">' +
							currentSize +
							'</span>'
					);

					const $unitSelect = $(
						'<select class="mct-eb-unit-select" style="width:60px;" />'
					);
					units.forEach(function (unit) {
						$unitSelect.append(
							$('<option />').val(unit).text(unit)
						);
					});
					$unitSelect.val(currentUnit);

					$sliderWrapper
						.append($inputRange)
						.append($indicator)
						.append($unitSelect);
					$fieldWrapper.append($sliderWrapper);
					$input = $inputRange;

					function updateRangeLimits(unit) {
						let min, max, step;
						if (unit === '%') {
							min = 0;
							max = 100;
							step = 1;
						} else {
							min = config.min !== undefined ? config.min : 0;
							max = config.max !== undefined ? config.max : 100;
							step = config.step !== undefined ? config.step : 1;
						}
						$inputRange.attr({ min, max, step });
						const currentVal = parseFloat($inputRange.val());
						if (currentVal < min) {
							$inputRange.val(min);
						}
						if (currentVal > max) {
							$inputRange.val(max);
						}
						$indicator.text($inputRange.val());
					}

					function updateSliderData() {
						const size = $inputRange.val();
						const unit = $unitSelect.val();
						$indicator.text(size);

						const updatedStore = $row.data('block-data');
						const newVal = { size, unit };
						if (mode === 'block') {
							updatedStore.attrs[key] = newVal;
						} else {
							updatedStore.row_attrs[key] = newVal;
						}
						$row.data('block-data', updatedStore);
						applyLiveVisualStyles($row, updatedStore);
						updateMasterJsonInputValue();
					}

					$inputRange.on('input change', updateSliderData);
					$unitSelect.on('change', function () {
						const newUnit = $(this).val();
						updateRangeLimits(newUnit);
						updateSliderData();
					});
					updateRangeLimits(currentUnit);
				} else if (config.type === 'dimensions') {
					let dims = {
						top: '',
						right: '',
						bottom: '',
						left: '',
						unit: 'px',
						is_linked: '1',
					};
					if (typeof val === 'object' && val !== null) {
						dims = $.extend({}, dims, val);
					} else if (typeof val === 'string' && val !== '') {
						dims.top = val;
						dims.right = val;
						dims.bottom = val;
						dims.left = val;
					}
					const units = config.units || ['px', 'em', 'rem', '%'];
					const isLinked = dims.is_linked === '1';

					const $wrapper = $(
						'<div class="mct-dimensions-fields-wrapper d-inline-flex" />'
					);
					const directions = ['top', 'right', 'bottom', 'left'];
					const labels = {
						top: moreconvertmctAdminParams.email_builder
							.dimension_top,
						right: moreconvertmctAdminParams.email_builder
							.dimension_right,
						bottom: moreconvertmctAdminParams.email_builder
							.dimension_bottom,
						left: moreconvertmctAdminParams.email_builder
							.dimension_left,
					};
					directions.forEach(function (dir) {
						const $cell = $(
							'<div class="mct-dimension-input-item text-center" />'
						);
						const $inputDimension = $(
							'<input type="number" class="mct-dimension-field mct-dimension-' +
								dir +
								' regular-text" style="width:100%;" />'
						).attr({
							value: dims[dir] || '',
							placeholder: '-',
							autocomplete: 'off',
						});
						$cell.append($inputDimension);
						$cell.append(
							'<span class="mct-dimension-label" style="display:block;font-size:11px;color:#777;margin-top:3px;">' +
								labels[dir] +
								'</span>'
						);
						$wrapper.append($cell);
					});

					const $linkWrapper = $(
						'<div class="mct-dimension-link-action" />'
					);
					const $linkBtn = $(
						'<button type="button" class="mct-dimension-link-btn button f-center d-inline-flex ' +
							(isLinked ? 'is-linked' : '') +
							'" style="padding:0 8px;" />'
					).html(
						'<span class="dashicons dashicons-' +
							(isLinked ? 'admin-links' : 'editor-unlink') +
							'"></span>'
					);
					const $linkHidden = $(
						'<input type="hidden" class="mct-dimension-linked-status" />'
					).val(isLinked ? '1' : '0');
					$linkWrapper.append($linkBtn).append($linkHidden);
					$wrapper.append($linkWrapper);

					const $unitWrapper = $(
						'<div class="mct-dimension-unit-selector" />'
					);
					const $unitSelect = $(
						'<select class="mct-dimension-unit-select" style="width:60px;" />'
					);
					units.forEach(function (unit) {
						$unitSelect.append(
							'<option value="' +
								unit +
								'" ' +
								(dims.unit === unit ? 'selected' : '') +
								'>' +
								unit +
								'</option>'
						);
					});
					$unitWrapper.append($unitSelect);
					$wrapper.append($unitWrapper);
					$fieldWrapper.append($wrapper);

					if (isLinked) {
						const topVal = $wrapper
							.find('.mct-dimension-top')
							.val();
						$wrapper.find('.mct-dimension-field').val(topVal);
					}

					function updateBlockDimensions() {
						const updatedStore = $row.data('block-data');
						const dimsObj = {
							top:
								$wrapper.find('.mct-dimension-top').val() || '',
							right:
								$wrapper.find('.mct-dimension-right').val() ||
								'',
							bottom:
								$wrapper.find('.mct-dimension-bottom').val() ||
								'',
							left:
								$wrapper.find('.mct-dimension-left').val() ||
								'',
							unit:
								$wrapper
									.find('.mct-dimension-unit-select')
									.val() || 'px',
							is_linked:
								$wrapper
									.find('.mct-dimension-linked-status')
									.val() || '0',
						};
						if (mode === 'block') {
							updatedStore.attrs[key] = dimsObj;
						} else {
							updatedStore.row_attrs[key] = dimsObj;
						}
						$row.data('block-data', updatedStore);
						applyLiveVisualStyles($row, updatedStore);
						updateMasterJsonInputValue();
					}

					$wrapper.on('input', '.mct-dimension-field', function () {
						const $currentInput = $(this);
						const isLinkedNow =
							$wrapper
								.find('.mct-dimension-linked-status')
								.val() === '1';
						if (isLinkedNow) {
							$wrapper
								.find('.mct-dimension-field')
								.val($currentInput.val());
						}
						updateBlockDimensions();
					});
					$wrapper.on(
						'change',
						'.mct-dimension-unit-select',
						updateBlockDimensions
					);
					$wrapper.on(
						'click',
						'.mct-dimension-link-btn',
						function (e) {
							e.stopPropagation();
							e.preventDefault();
							const $btn = $(this);
							const $hidden = $wrapper.find(
								'.mct-dimension-linked-status'
							);
							if ($btn.hasClass('is-linked')) {
								$btn.removeClass('is-linked');
								$btn.find('.dashicons')
									.removeClass('dashicons-admin-links')
									.addClass('dashicons-editor-unlink');
								$hidden.val('0');
							} else {
								$btn.addClass('is-linked');
								$btn.find('.dashicons')
									.removeClass('dashicons-editor-unlink')
									.addClass('dashicons-admin-links');
								$hidden.val('1');
								const topVal = $wrapper
									.find('.mct-dimension-top')
									.val();
								$wrapper
									.find('.mct-dimension-field')
									.val(topVal);
							}
							setTimeout(updateBlockDimensions, 50);
						}
					);
				} else {
					// fallback
					$input = $(
						'<input type="text" class="regular-text" />'
					).val(val || '');
					$fieldWrapper.append($input);
				}

				if (
					$input &&
					config.type !== 'dimensions' &&
					config.type !== 'slider-unit'
				) {
					$input.on('change keyup input', function () {
						const currentVal = $(this).val();
						updateBlockData($row, key, currentVal, mode);
					});
				}

				return $fieldWrapper;
			}

			function updateMasterJsonInputValue() {
				const schemaExportArray = [];
				$droppableArea.find('.mct-eb-preview-row').each(function () {
					const data = $(this).data('block-data');
					if (data) {
						schemaExportArray.push(data);
					}
				});
				const resultObject = { blocks: schemaExportArray };
				$rawValueInput.val(
					encodeURIComponent(JSON.stringify(resultObject))
				);
			}

			function updateBlockData($row, key, value, mode) {
				const updatedStore = $row.data('block-data');
				if (mode === 'block') {
					updatedStore.attrs[key] = value;
				} else {
					updatedStore.row_attrs[key] = value;
				}
				$row.data('block-data', updatedStore);
				applyLiveVisualStyles($row, updatedStore);
				updateMasterJsonInputValue();
			}
		});

		function filterFaqItems() {
			const $activeTab = $('.mct-tabs a.nav-tab-active');
			let activeTabId = '';

			if ($activeTab.length) {
				activeTabId = $activeTab.attr('href').replace('#', '');
			}

			$('.mct-accordion-item').each(function () {
				const $item = $(this);
				const itemTab = $item.data('tab');

				if (!itemTab || !activeTabId || itemTab === activeTabId) {
					$item.show();
				} else {
					$item.hide();
				}
			});
		}

		function updateURLParameter(url, param, paramVal) {
			let newAdditionalURL = '';
			let tempArray = url.split('?');
			const baseURL = tempArray[0];
			const additionalURL = tempArray[1];
			let temp = '';
			if (additionalURL) {
				tempArray = additionalURL.split('&');
				for (let i = 0; i < tempArray.length; i++) {
					if (tempArray[i].split('=')[0] !== param) {
						newAdditionalURL += temp + tempArray[i];
						temp = '&';
					}
				}
			}

			const rowsTxt = temp + '' + param + '=' + paramVal.replace('#', '');
			return baseURL + '?' + newAdditionalURL + rowsTxt;
		}

		function removeURLParams(sParam) {
			let url = window.location.href.split('?')[0] + '?';
			const sPageURL = decodeURIComponent(
					window.location.search.substring(1)
				),
				sURLVariables = sPageURL.split('&');
			let sParameterName, i;

			for (i = 0; i < sURLVariables.length; i++) {
				sParameterName = sURLVariables[i].split('=');
				if (sParameterName[0] !== sParam) {
					url =
						url + sParameterName[0] + '=' + sParameterName[1] + '&';
				}
			}
			return url.substring(0, url.length - 1);
		}

		function initSticky() {
			const container = $('.mct-sticky-container');
			const stickyElement = $('.mct-sticky');
			const stickyHolder = $('.mct-sticky-holder');

			if (
				!container.length ||
				!stickyElement.length ||
				!stickyHolder.length
			) {
				return;
			}

			const containerWidth = container.width();
			stickyElement.width(containerWidth);

			const stickyHolderRect = stickyHolder[0].getBoundingClientRect();
			const scrollTop = $(window).scrollTop();
			const windowHeight = $(window).height();

			if (
				windowHeight + scrollTop - 200 > container.offset().top &&
				stickyHolderRect.top >= windowHeight
			) {
				stickyElement.addClass('scrolling');
			} else {
				stickyElement.removeClass('scrolling');
			}
		}

		// Handle dependencies.
		function dependenciesHandler(deps, values) {
			let result = true;
			// Single dependency.
			if (typeof deps === 'string') {
				deps = $(deps);
			}

			const inputType = deps.data('type');
			let val = deps.val();

			if ('checkbox' === inputType) {
				val = deps.is(':checked') ? '1' : '0';
			} else if ('radio' === inputType) {
				val = deps.find('input[type="radio"]').filter(':checked').val();
			} else if ('checkbox-group' === inputType) {
				val = [];
				deps.find('input[type="checkbox"]:checked').each(function () {
					val.push($(this).val());
				});
			}

			values = values.split(',');

			for (let i = 0; i < values.length; i++) {
				if (Array.isArray(val)) {
					if (val.includes(values[i])) {
						result = true;
						break;
					} else {
						result = false;
					}
				} else if (val !== values[i]) {
					result = false;
				} else {
					result = true;
					break;
				}
			}

			return result;
		}

		function initRepeaterDependencies() {
			$('[data-repdeps]:not( .deps-initialized )').each(function () {
				const t = $(this),
					field = t.closest('.row-options'),
					items = Array.isArray(t.data('repdeps'))
						? t.data('repdeps')
						: [t.data('repdeps')];

				// init field deps.
				t.addClass('deps-initialized');
				$.each(items, function (index, data) {
					const className = data.id,
						wrapper = t.closest('tr'),
						elem = wrapper.find('.' + className);

					$(elem)
						.on('change', function () {
							let showing = true;
							$.each(items, function (i, d) {
								const el = wrapper.find('.' + d.id);
								showing =
									true === dependenciesHandler(el, d.value) &&
									showing;
							});
							if (showing) {
								field.show();
							} else {
								field.hide();
							}
						})
						.trigger('change');
				});
			});
		}

		function initManageDependencies() {
			$('[data-mngdeps]:not( .deps-initialized )').each(function () {
				const t = $(this);
				const field = t.closest('.row-options');
				// init field deps.
				t.addClass('deps-initialized');

				const deps = '#' + t.data('mngdeps'),
					value = t.data('deps-value');

				$(deps)
					.on('change', function () {
						const showing = dependenciesHandler(
							deps,
							value.toString()
						);
						if (showing) {
							field.show(300);
						} else {
							field.hide(300);
						}
					})
					.trigger('change');
			});
		}

		function initDependencies() {
			$('[data-deps]:not( .deps-initialized, .mct-article )').each(
				function () {
					const t = $(this),
						field = t.closest('.row-options'),
						items = Array.isArray(t.data('deps'))
							? t.data('deps')
							: [t.data('deps')];

					// init field deps.
					t.addClass('deps-initialized');
					$.each(items, function (index, data) {
						$('#' + data.id)
							.on('change', function () {
								let showing = true;
								$.each(items, function (i, d) {
									showing =
										true ===
											dependenciesHandler(
												'#' + d.id,
												d.value
											) && showing;
								});
								if (showing) {
									field.show();
								} else {
									field.hide();
								}
							})
							.trigger('change');
					});
				}
			);
		}

		function initSectionDependencies() {
			$('.mct-article[data-deps]:not( .deps-initialized )').each(
				function () {
					const t = $(this),
						items = Array.isArray(t.data('deps'))
							? t.data('deps')
							: [t.data('deps')];
					// init field deps.
					t.addClass('deps-initialized');
					$.each(items, function (index, data) {
						$('#' + data.id)
							.on('change', function () {
								let showing = true;
								$.each(items, function (i, d) {
									showing =
										true ===
											dependenciesHandler(
												'#' + d.id,
												d.value
											) && showing;
								});
								if (showing) {
									t.fadeIn(300);
								} else {
									t.fadeOut(300);
								}
							})
							.trigger('change');
					});
				}
			);
		}

		function initOptgroupDependencies() {
			$('[data-optgroup-deps]:not( .deps-initialized )').each(
				function () {
					const t = $(this),
						field = t.closest('optgroup'),
						items = Array.isArray(t.data('optgroup-deps'))
							? t.data('optgroup-deps')
							: [t.data('optgroup-deps')];

					// init field deps.
					t.addClass('deps-initialized');
					$.each(items, function (index, data) {
						$('#' + data.id)
							.on('change', function () {
								let showing = true;
								$.each(items, function (i, d) {
									showing =
										true ===
											dependenciesHandler(
												'#' + d.id,
												d.value
											) && showing;
								});
								if (showing) {
									field.show();
								} else {
									field.hide();
								}
							})
							.trigger('change');
					});
				}
			);
		}

		function showSnack(error, alertType) {
			const x = document.getElementById('snackbar');
			x.innerHTML = error;
			x.className = 'show ' + alertType;
			setTimeout(function () {
				x.className = x.className.replace('show', '');
			}, 3000);
		}

		initDependencies();
		initSectionDependencies();
		initRepeaterDependencies();
		initOptgroupDependencies();
		initManageDependencies();
		initColorpicker();
		initSelect2();
		initSearchPost();
		initSearchUser();
		initDatePicker();
		initWizard();
		initValidate();
		initSticky();
		filterFaqItems();

		$(window).on('resize', function () {
			if ($('.mct-sidebar').length > 0) {
				$(document.body).trigger('mc-sidebar-init');
			}
		});

		// Listen for window resize and scroll events.
		$(window).on('resize scroll', function () {
			initSticky();
		});

		$('.mct-hamburger-icon').click(function () {
			$('.mct-header-menu').toggleClass('current');
			$(this).toggleClass('current');
		});
		$('.mct-has-submenu .toggle-submenu').click(function (e) {
			e.preventDefault();
			$(this).closest('.mct-has-submenu').toggleClass('current');
		});

		$('.mct-wrapper table.form-table').each(function () {
			if ($(this).find('tbody').children().length === 0) {
				$(this).addClass('empty-body');
			}
		});
	});
})(jQuery);
// eslint-disable-next-line no-unused-vars
function mcDepsLink(elem) {
	const element = elem.nextElementSibling;
	if (elem.options[elem.selectedIndex].value === 'custom-link') {
		element.style.display = 'inline-block';
	} else {
		element.setAttribute(
			'style',
			'margin-top: 10px ;display: none !important;'
		);
	}
}
