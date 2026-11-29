<?php
/**
 * Client templates (wp.template).
 *
 * Reserved for premium: the moreconvert_compare_print_html filter at the
 * bottom of this file is the server-side print injection point reused by
 * the premium add-on.
 *
 * @package MoreConvert Compare for WooCommerce
 *
 * @var array $fields_to_show Enabled sections.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$moreconvert_compare_show = function ( $key ) use ( $fields_to_show ) {
	return in_array( $key, (array) $fields_to_show, true );
};
?>
<script type="text/template" id="tmpl-moreconvert-compare-popup-template">
	<div class="moreconvert-compare-popup" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Product comparison', 'moreconvert-compare-for-woocommerce' ); ?>">
		<div class="moreconvert-compare-container">
			<div class="moreconvert-compare-sticky-header">
				<div class="moreconvert-compare-toolbar">
					<div class="moreconvert-compare-toolbar-meta">
						<span class="moreconvert-compare-type-name"></span>
						<span class="moreconvert-compare-toolbar-count"></span>
					</div>
					<div class="moreconvert-compare-toolbar-actions">
						<span class="moreconvert-compare-filter"></span>
						<# if (data.prefs_enabled) { #>
						<button type="button" class="moreconvert-compare-prefs-button" data-mc-tip="{{ data.prefs_text }}" aria-label="{{ data.prefs_text }}">
							<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
						</button>
						<# } #>
						<# if (data.print_enabled) { #>
						<button type="button" class="moreconvert-compare-print-button" data-mc-tip="{{ data.print_text }}" aria-label="{{ data.print_text }}">
							<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
						</button>
						<# } #>
						<button type="button" class="moreconvert-compare-share-button" data-mc-tip="{{ data.share_text }}" aria-label="{{ data.share_text }}">
							<svg class="mc-share-glyph" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
							<svg class="mc-share-check" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
							<span class="mc-share-spinner" aria-hidden="true"></span>
						</button>
						<button type="button" class="moreconvert-compare-clear-button" data-mc-tip="{{ data.clear_text }}" aria-label="{{ data.clear_text }}">
							<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
						</button>
						<span class="moreconvert-compare-toolbar-divider" aria-hidden="true"></span>
						<button type="button" class="moreconvert-compare-close-compare" data-mc-tip="<?php esc_attr_e( 'Close comparison', 'moreconvert-compare-for-woocommerce' ); ?>" aria-label="<?php esc_attr_e( 'Close comparison', 'moreconvert-compare-for-woocommerce' ); ?>">
							<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
						</button>
					</div>
				</div>
				<div class="moreconvert-compare-grid-layout mc-grid-head" tabindex="0" aria-label="{{ data.carousel_hint }}"></div>
				<div class="moreconvert-compare-table-holder"></div>
			</div>
			<div class="moreconvert-compare-notices" role="status" aria-live="polite"></div>
			<div class="mc-compare-carousel mc-compare-body-carousel">
				<div class="mc-carousel-rail">
					<button type="button" class="mc-carousel-nav mc-carousel-prev" hidden aria-label="{{ data.carousel_prev }}">
						<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
					</button>
					<button type="button" class="mc-carousel-nav mc-carousel-next" hidden aria-label="{{ data.carousel_next }}">
						<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
					</button>
				</div>
				<div class="moreconvert-compare-products-rows"></div>
				<div class="moreconvert-compare-specs-container">
					<div class="moreconvert-compare-specs-title" style="display:none">{{ data.specifications }}</div>
					<div class="moreconvert-compare-specs-content"></div>
				</div>
			</div>
		</div>
	</div>
</script>
<script type="text/template" id="tmpl-moreconvert-compare-add-product-popup-template">
	<div class="moreconvert-compare-add-product-popup-wrapper">
		<div class="moreconvert-compare-add-product-popup">
			<div class="moreconvert-compare-modal-content" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Add a product to the comparison', 'moreconvert-compare-for-woocommerce' ); ?>">
				<div class="moreconvert-compare-header">
					<div class="moreconvert-compare-header-content">
						<div class="moreconvert-compare-search-container">
							<div class="moreconvert-compare-search-wrapper">
								<div class="moreconvert-compare-search-input">
									<form class="moreconvert-compare-search-form" role="search" action="#">
										<input type="search" enterkeyhint="search" autocomplete="off" class="moreconvert-compare-input" placeholder="{{ data.search_products }}" aria-label="{{ data.search_products }}" />
									</form>
								</div>
								<button type="button" class="moreconvert-compare-close-button" aria-label="<?php esc_attr_e( 'Close product search', 'moreconvert-compare-for-woocommerce' ); ?>">
									<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
								</button>
							</div>
						</div>
					</div>
				</div>
				<div class="moreconvert-compare-body">
					<div class="moreconvert-compare-products-header">
						<div class="moreconvert-compare-products-title">{{ data.top_products }}</div>
						<div class="moreconvert-compare-products-count"></div>
					</div>
					<div class="moreconvert-compare-products-section">
						<div class="moreconvert-compare-products-grid"></div>
						<div class="moreconvert-compare-loading" style="display:none;">
							<div class="moreconvert-compare-loading-circles">
								<div class="moreconvert-compare-loading-circle"></div>
								<div class="moreconvert-compare-loading-circle"></div>
								<div class="moreconvert-compare-loading-circle"></div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</script>
<script type="text/template" id="tmpl-moreconvert-compare-item-template">
	<div class="moreconvert-compare-product-card">
		<div class="moreconvert-compare-product-content">
			<div class="moreconvert-compare-product-image-container">
				<img class="moreconvert-compare-image" src="{{ data.product.image }}" alt="{{ data.product.title }}" loading="lazy" decoding="async" />
			</div>
			<div class="moreconvert-compare-product-details">
				<div class="moreconvert-compare-product-title">{{ data.product.title }}</div>
				<div class="moreconvert-compare-product-price">{{{ data.product.price_html }}}</div>
			</div>
		</div>
		<button type="button" class="moreconvert-compare-add-to-compare-button button" data-product-id="{{ data.product.id }}" data-mc-variable="{{ data.product.has_variations ? '1' : '0' }}" data-product-cats="{{ (data.product.cats || []).join(',') }}">
			{{ data.add_to_compare_text }}
		</button>
	</div>
</script>
<script type="text/template" id="tmpl-moreconvert-compare-product-card-template">
	<div class="moreconvert-compare-product-card {{ data.column.col_class }}" data-product-id="{{ data.column.id }}" data-mc-key="{{ data.column.key }}">
		<div class="moreconvert-compare-card-content">
			<# if (data.removable !== false) { #>
			<button type="button" class="moreconvert-compare-remove-from-compare" data-mc-key="{{ data.column.key }}" aria-label="<?php esc_attr_e( 'Remove from comparison', 'moreconvert-compare-for-woocommerce' ); ?>">
				<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
			</button>
			<# } #>
			<?php if ( $moreconvert_compare_show( 'image' ) ) : ?>
				<div class="moreconvert-compare-image-container">
					<div class="moreconvert-compare-image-wrapper">
						<# if (data.column.link_href) { #>
						<a href="{{ data.column.link_href }}" target="{{ data.column.link_target }}" rel="{{ data.column.link_rel }}" class="moreconvert-compare-product-link" data-id="{{ data.column.id }}"><img class="moreconvert-compare-product-image" src="{{ data.column.image }}" <# if (data.column.image_srcset) { #>srcset="{{ data.column.image_srcset }}" sizes="(max-width: 600px) 45vw, 220px"<# } #> loading="lazy" decoding="async" alt="{{ data.column.title }}" /></a>
						<# } else { #>
						<img class="moreconvert-compare-product-image" src="{{ data.column.image }}" <# if (data.column.image_srcset) { #>srcset="{{ data.column.image_srcset }}" sizes="(max-width: 600px) 45vw, 220px"<# } #> loading="lazy" decoding="async" alt="{{ data.column.title }}" />
						<# } #>
					</div>
				</div>
			<?php endif; ?>
			<?php if ( $moreconvert_compare_show( 'title' ) ) : ?>
				<div class="moreconvert-compare-product-title">
					<# if (data.column.link_href) { #>
					<a href="{{ data.column.link_href }}" target="{{ data.column.link_target }}" rel="{{ data.column.link_rel }}" class="moreconvert-compare-product-link" data-id="{{ data.column.id }}">{{ data.column.title }}</a>
					<# } else { #>
					{{ data.column.title }}
					<# } #>
				</div>
				<# if (data.column.variation_label) { #>
				<div class="mc-variation-subtitle">{{ data.column.variation_label }}</div>
				<# } #>
			<?php endif; ?>
			<?php if ( $moreconvert_compare_show( 'price' ) ) : ?>
				<div class="moreconvert-compare-price-container"><div class="moreconvert-compare-price-text">{{{ data.column.price_html }}}</div></div>
			<?php endif; ?>
			<?php if ( $moreconvert_compare_show( 'stock' ) ) : ?>
				<div class="moreconvert-compare-stock">{{{ data.column.stock_html }}}</div>
			<?php endif; ?>
			<?php if ( $moreconvert_compare_show( 'sku' ) ) : ?>
				<div class="moreconvert-compare-sku"><# if (data.column.sku) { #>{{ data.column.sku }}<# } #></div>
			<?php endif; ?>
			<?php if ( $moreconvert_compare_show( 'variations_p' ) ) : ?>
				<# if (data.variation_inline && data.column.html_variations) { #>
				<div class="moreconvert-compare-variation-holder">{{{ data.column.html_variations }}}</div>
				<# } else if (data.variation_chip) { #>
				<div class="moreconvert-compare-variation-holder mc-variation-chip-holder">
					{{{ data.variation_chip_html }}}
				</div>
				<# } #>
				<# if ((data.variation_inline || data.variation_chip) && data.column.selection_message) { #>
				<div class="moreconvert-compare-selection-state moreconvert-compare-selection-{{ data.column.selection_state }}">{{ data.column.selection_message }}</div>
				<# } #>
			<?php endif; ?>
			<?php if ( $moreconvert_compare_show( 'add_to_cart' ) ) : ?>
				<div class="moreconvert-compare-button-container">
					<# if (data.column.selection_state !== 'complete' && data.column.has_variations && data.column.url && (data.variation_offsite || !data.column.html_variations)) { #>
					<a class="moreconvert-compare-add-to-cart-button button" href="{{ data.column.url }}">{{ data.view_product_text }}</a>
					<# } else { #>
					<button type="button"
							class="moreconvert-compare-add-to-cart-button button"
							data-mc-key="{{ data.column.key }}"
					<# if (!data.column.is_purchasable || (data.column.has_variations && data.column.selection_state !== 'complete')) { #>disabled<# } #>
					<# if (data.column.has_variations && data.column.selection_state !== 'complete') { #>title="{{ data.pending_label }}"<# } #>>
					{{ data.add_to_cart_text }}
					</button>
					<# } #>
				</div>
			<?php endif; ?>
		</div>
	</div>
</script>
<script type="text/template" id="tmpl-moreconvert-compare-add-button-template">
	<div class="moreconvert-compare-section">
		<button type="button" class="moreconvert-compare-display-popup-button button">{{ data.select_product_text }}</button>
	</div>
</script>
<script type="text/template" id="tmpl-moreconvert-compare-grid-head-template">
	<div class="mc-grid-head-cell {{ data.column.col_class }}" data-product-id="{{ data.column.id }}" data-mc-key="{{ data.column.key }}">
		<span class="mc-grid-head-main">
			<# if (data.column.link_href) { #>
			<a href="{{ data.column.link_href }}" target="{{ data.column.link_target }}" rel="{{ data.column.link_rel }}" class="mc-grid-head-title">{{ data.column.title }}</a>
			<# } else { #>
			<span class="mc-grid-head-title">{{ data.column.title }}</span>
			<# } #>
			<# if (data.subtitle && data.column.variation_label) { #>
			<span class="mc-variation-subtitle mc-grid-head-sub">{{ data.column.variation_label }}</span>
			<# } #>
		</span>
		<# if (data.removable !== false) { #>
		<button type="button" class="moreconvert-compare-remove-from-compare" data-mc-key="{{ data.column.key }}" aria-label="<?php esc_attr_e( 'Remove from comparison', 'moreconvert-compare-for-woocommerce' ); ?>">
			<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
		</button>
		<# } #>
	</div>
</script>
	<script type="text/template" id="tmpl-moreconvert-compare-add-attribute-template">
	<div class="moreconvert-compare-specs-text-center moreconvert-compare-attr-{{ data.row.key }} <# if (data.row.highlight) { #>moreconvert-compare-is-different<# } #>" data-key="{{ data.row.key }}">
		<# if ( data.row.key !== 'mc_product_image' ) { #> <div class="moreconvert-compare-specs-label">{{ data.row.label }}</div><# } #>
		<div class="moreconvert-compare-specs-grid">
			<# _.each(data.row.values, function(value, index) { #>
			<div class="moreconvert-compare-specs-item {{ data.col_classes[index] || '' }}" data-mc-key="{{ data.col_keys[index] || '' }}" data-key="{{ data.row.key }}">
				<div class="moreconvert-compare-specs-value">
					<# if (value) { #>
					{{{ value }}}
					<# } else if (data.row.pending && data.row.pending[index]) { #>
					<span class="mc-pending" title="{{ data.pending_label }}">—</span>
					<# } #>
				</div>
			</div>
			<# }); #>
			<# _.each(data.empty_cells, function() { #>
			<div class="moreconvert-compare-specs-item"><div class="moreconvert-compare-specs-value"></div></div>
			<# }); #>
		</div>
	</div>
</script>
<script type="text/template" id="tmpl-moreconvert-compare-table-template">
	<div class="mc-compare-table-scroll {{ data.scroll_class }}">
		<table class="mc-compare-table {{ data.table_class }}">
			<thead>
			<# if (data.groups && data.groups.length) { #>
			<tr class="mc-group-row">
				<# if (data.show_label) { #><th class="mc-lbl" scope="col"></th><# } #>
				<# _.each(data.groups, function(group) { #>
				<th class="mc-group-head" colspan="{{ group.span }}" scope="colgroup" data-mc-group="{{ group.id }}">{{ group.label }}</th>
				<# }); #>
			</tr>
			<# } #>
			<tr>
				<# if (data.show_label) { #><th class="mc-lbl" scope="col">{{ data.label_head }}</th><# } #>
				<# _.each(data.columns, function(col) { #>
				<th scope="col" class="mc-col {{ col.col_class }}" data-product-id="{{ col.id }}" data-mc-key="{{ col.key }}">{{{ col.head_html }}}</th>
				<# }); #>
				<# if (data.add_slot_html) { #>
				<th scope="col" class="mc-col mc-col--add">{{{ data.add_slot_html }}}</th>
				<# } #>
				<# _.each(data.placeholders, function() { #>
				<th scope="col" class="mc-col mc-col--placeholder"></th>
				<# }); #>
			</tr>
			</thead>
			<tbody>{{{ data.rows_html }}}</tbody>
		</table>
	</div>
</script>
<script type="text/template" id="tmpl-moreconvert-compare-table-row-template">
	<tr data-key="{{ data.row.key }}" class="{{ data.row.row_class || '' }}<# if (data.row.highlight) { #> is-different<# } #>">
		<# if (data.show_label) { #><th class="mc-lbl" scope="row">{{ data.row.label }}</th><# } #>
		<# _.each(data.cells, function(cell) { #>
		<td class="mc-col {{ cell.col_class }}" data-mc-key="{{ cell.key }}" data-key="{{ data.row.key }}"<# if (data.row.is_variation) { #> data-mc-variation-cell="{{ cell.key }}"<# } #>>
			<# if (cell.pending) { #>
			<span class="mc-pending" title="{{ data.pending_label }}">—</span>
			<# } else { #>
			{{{ cell.value }}}
			<# } #>
		</td>
		<# }); #>
		<# if (data.add_slot) { #><td class="mc-col mc-col--add"></td><# } #>
		<# for (var i = 0; i < data.placeholders; i++) { #>
		<td class="mc-col mc-col--placeholder"></td>
		<# } #>
	</tr>
</script>
<script type="text/template" id="tmpl-moreconvert-compare-sidebar-template">
<div class="mc-compare-sidebar {{ data.root_class }}" style="<# if (data.width) { #>--mc-sidebar-width:{{ data.width }}<# } #>">
		<div class="mc-compare-sidebar__scrim"></div>
		<aside class="mc-compare-sidebar__panel" role="dialog" aria-modal="true" aria-label="{{ data.title }}">
			<div class="mc-compare-sidebar__head">
				<strong class="mc-compare-sidebar__title">{{ data.title }}</strong>
				<span class="mc-compare-count" data-mc-count="{{ data.count }}">{{ data.count }}</span>
				<button type="button" class="mc-compare-sidebar__close" aria-label="<?php esc_attr_e( 'Close comparison sidebar', 'moreconvert-compare-for-woocommerce' ); ?>"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
			</div>
			<div class="mc-compare-sidebar__notices moreconvert-compare-notices" role="status" aria-live="polite"></div>
			<div class="mc-compare-sidebar__body"></div>
			<div class="mc-compare-sidebar__foot">
				<button type="button" class="mc-compare-sidebar__compare button">{{ data.compare_text }}</button>
				<button type="button" class="mc-compare-sidebar__continue button">{{ data.continue_text }}</button>
			</div>
		</aside>
	</div>
</script>
<script type="text/template" id="tmpl-moreconvert-compare-sidebar-item-template">
	<div class="moreconvert-compare-product-card mc-compare-sidebar__item {{ data.column.col_class }}" data-product-id="{{ data.column.id }}" data-mc-key="{{ data.column.key }}">
		<button type="button" class="moreconvert-compare-remove-from-compare" data-mc-key="{{ data.column.key }}" aria-label="<?php esc_attr_e( 'Remove from comparison', 'moreconvert-compare-for-woocommerce' ); ?>"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
		<div class="mc-compare-sidebar__thumb">
			<# if (data.column.link_href) { #>
			<a href="{{ data.column.link_href }}" target="{{ data.column.link_target }}" rel="{{ data.column.link_rel }}" class="moreconvert-compare-product-link" data-id="{{ data.column.id }}"><img src="{{ data.column.image }}" alt="{{ data.column.title }}" /></a>
			<# } else { #>
			<img src="{{ data.column.image }}" alt="{{ data.column.title }}" />
			<# } #>
		</div>
		<div class="mc-compare-sidebar__info">
			<div class="mc-compare-sidebar__name">
				<# if (data.column.link_href) { #>
				<a href="{{ data.column.link_href }}" target="{{ data.column.link_target }}" rel="{{ data.column.link_rel }}" class="moreconvert-compare-product-link" data-id="{{ data.column.id }}">{{ data.column.title }}</a>
				<# } else { #>
				{{ data.column.title }}
				<# } #>
				<# if (data.column.has_variations && data.column.selection_state !== 'complete') { #>
				<span class="mc-compare-bar__dot" title="{{ data.pending_label }}"></span>
				<# } #>
			</div>
			<# if (data.column.variation_label) { #>
			<div class="mc-variation-subtitle">{{ data.column.variation_label }}</div>
			<# } #>
			<# if (data.show_price) { #>
			<div class="moreconvert-compare-price-text">{{{ data.column.price_html }}}</div>
			<# } #>
			<# if (data.show_stock) { #>
			<div class="moreconvert-compare-stock">{{{ data.column.stock_html }}}</div>
			<# } #>
			<# if (data.column.sku) { #><div class="moreconvert-compare-sku">{{ data.column.sku }}</div><# } #>
			<# if (data.show_variations) { #>
			<# if (data.variation_inline && data.column.html_variations) { #>
			<div class="moreconvert-compare-variation-holder">{{{ data.column.html_variations }}}</div>
			<# } else if (data.variation_chip) { #>
			<div class="moreconvert-compare-variation-holder mc-variation-chip-holder">
				{{{ data.variation_chip_html }}}
			</div>
			<# } #>
			<# if ((data.variation_inline || data.variation_chip) && data.column.selection_message) { #>
			<div class="moreconvert-compare-selection-state moreconvert-compare-selection-{{ data.column.selection_state }}">{{ data.column.selection_message }}</div>
			<# } #>
			<# } #>
			<# if (data.show_add_to_cart) { #>
			<# if (data.column.selection_state !== 'complete' && data.column.has_variations && data.column.url && (data.variation_offsite || !data.column.html_variations)) { #>
			<a class="moreconvert-compare-add-to-cart-button button" href="{{ data.column.url }}">{{ data.view_product_text }}</a>
			<# } else { #>
			<button type="button"
					class="moreconvert-compare-add-to-cart-button button"
					data-mc-key="{{ data.column.key }}"
			<# if (!data.column.is_purchasable || (data.column.has_variations && data.column.selection_state !== 'complete')) { #>disabled<# } #>
			<# if (data.column.has_variations && data.column.selection_state !== 'complete') { #>title="{{ data.pending_label }}"<# } #>>
			{{ data.add_to_cart_text }}
			</button>
			<# } #>
			<# } #>
		</div>
	</div>
</script>
<script type="text/template" id="tmpl-moreconvert-compare-prefs-template">
	<div class="moreconvert-compare-prefs-wrapper">
		<div class="moreconvert-compare-prefs-modal" role="dialog" aria-modal="true" aria-label="{{ data.title }}">
			<div class="mc-prefs-head">
				<strong>{{ data.title }}</strong>
				<button type="button" class="moreconvert-compare-prefs-close" aria-label="<?php esc_attr_e( 'Close settings', 'moreconvert-compare-for-woocommerce' ); ?>"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
			</div>
			<# if (data.show_layout) { #>
			<div class="mc-prefs-section">
				<label class="mc-prefs-label" for="mc-prefs-layout">{{ data.layout_label }}</label>
				<select id="mc-prefs-layout" class="mc-prefs-layout">
					<option value="user" <# if (data.layout === 'user') { #>selected<# } #>>{{ data.layout_default }}</option>
					<option value="grid" <# if (data.layout === 'grid') { #>selected<# } #>>{{ data.layout_grid }}</option>
					<option value="table" <# if (data.layout === 'table') { #>selected<# } #>>{{ data.layout_table }}</option>
				</select>
			</div>
			<# } #>
			<div class="mc-prefs-section">
				<strong class="mc-prefs-label">{{ data.tools_label }}</strong>
				<label><input type="checkbox" class="mc-prefs-tool" data-tool="only_diff" <# if (data.tools.only_diff) { #>checked<# } #>> {{ data.only_diff_label }}</label>
				<label><input type="checkbox" class="mc-prefs-tool" data-tool="highlight" <# if (data.tools.highlight) { #>checked<# } #>> {{ data.highlight_label }}</label>
				<label><input type="checkbox" class="mc-prefs-tool" data-tool="show_empty" <# if (data.tools.show_empty) { #>checked<# } #>> {{ data.show_empty_label }}</label>
			</div>
			<div class="mc-prefs-section">
				<strong class="mc-prefs-label">{{ data.fields_label }}</strong>
				<ul class="mc-prefs-fields">
					<# _.each(data.fields, function(field) { #>
					<li draggable="true" data-key="{{ field.key }}">
						<span class="mc-prefs-grip" aria-hidden="true">&#8942;&#8942;</span>
						<label><input type="checkbox" class="mc-prefs-field" <# if (field.checked) { #>checked<# } #>> {{ field.label }}</label>
						<span class="mc-prefs-move">
							<button type="button" class="mc-prefs-move-up" aria-label="<?php esc_attr_e( 'Move field up', 'moreconvert-compare-for-woocommerce' ); ?>">&uarr;</button>
							<button type="button" class="mc-prefs-move-down" aria-label="<?php esc_attr_e( 'Move field down', 'moreconvert-compare-for-woocommerce' ); ?>">&darr;</button>
						</span>
					</li>
					<# }); #>
				</ul>
			</div>
			<div class="mc-prefs-foot">
				<button type="button" class="moreconvert-compare-prefs-reset button">{{ data.reset_text }}</button>
				<button type="button" class="moreconvert-compare-prefs-save button">{{ data.save_text }}</button>
			</div>
		</div>
	</div>
</script>
<script type="text/template" id="tmpl-moreconvert-compare-sticky-bar-template">
	<div class="{{ data.root_class }}<# if (data.hidden) { #> mc-compare-bar--hidden<# } #>" role="region" aria-label="{{ data.title }}" style="<# if (data.bg) { #>--mc-bar-bg:{{ data.bg }};<# } #><# if (data.btn) { #>--mc-bar-btn:{{ data.btn }}<# } #>">
		<# if (data.hidden) { #>
		<button type="button" class="mc-compare-bar__restore" data-mc-tip="<?php esc_attr_e( 'Show the comparison bar', 'moreconvert-compare-for-woocommerce' ); ?>" aria-label="<?php esc_attr_e( 'Show the comparison bar', 'moreconvert-compare-for-woocommerce' ); ?>">
			<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>
			<span class="mc-compare-bar__badge" data-mc-count="{{ data.count }}">{{ data.count }}</span>
		</button>
		<# } else if (data.bubble && !data.expanded) { #>
		<button type="button" class="mc-compare-bar__fab" data-mc-tip="{{ data.title }}" aria-label="{{ data.title }}">
			<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h7M17 4h1a2 2 0 0 1 2 2v1M20 17v1a2 2 0 0 1-2 2h-1M20 11v2M12 2v20"/></svg>
			<span class="mc-compare-bar__badge" data-mc-count="{{ data.count }}">{{ data.count }}</span>
		</button>
		<# } else { #>
		<div class="mc-compare-bar__inner">
			<div class="mc-compare-bar__tools">
				<# if (data.show_print) { #>
				<button type="button" class="mc-compare-bar__print" data-mc-tip="{{ data.print_text }}" aria-label="{{ data.print_text }}">
					<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
				</button>
				<# } #>
				<# if (data.show_share) { #>
				<button type="button" class="mc-compare-bar__share" data-mc-tip="{{ data.share_text }}" aria-label="{{ data.share_text }}">
					<svg class="mc-share-glyph" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
					<svg class="mc-share-check" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
					<span class="mc-share-spinner" aria-hidden="true"></span>
				</button>
				<# } #>
				<# if (data.show_clear) { #>
				<button type="button" class="mc-compare-bar__clear" data-mc-tip="{{ data.clear_text }}" aria-label="{{ data.clear_text }}">
					<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
				</button>
				<# } #>
				<# if (data.show_search) { #>
				<button type="button" class="mc-compare-bar__add" data-mc-tip="{{ data.search_text }}" aria-label="{{ data.search_text }}">
					<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
				</button>
				<# } #>
				<span class="mc-compare-bar__filter moreconvert-compare-filter"></span>
			</div>
			<div class="mc-compare-bar__items" role="list"></div>
			<div class="mc-compare-bar__actions">
				<button type="button" class="mc-compare-bar__compare" data-mc-tip="{{ data.compare_text }}" aria-label="{{ data.compare_text }}" aria-expanded="{{ data.popup_open ? 'true' : 'false' }}">
					<span class="mc-compare-bar__compare-icon" aria-hidden="true">
						<# if (data.popup_open) { #>
						<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
						<# } else { #>
						<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
						<# } #>
					</span>
					<span class="mc-compare-bar__compare-label">{{ data.compare_text }}</span>
				</button>
				<# if (data.collapsible) { #>
				<button type="button" class="mc-compare-bar__collapse" data-mc-tip="<?php esc_attr_e( 'Collapse the comparison bar', 'moreconvert-compare-for-woocommerce' ); ?>" aria-label="<?php esc_attr_e( 'Collapse the comparison bar', 'moreconvert-compare-for-woocommerce' ); ?>">
					<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
				</button>
				<# } #>
			</div>
		</div>
		<# } #>
	</div>
</script>
<script type="text/template" id="tmpl-moreconvert-compare-sticky-item-template">
	<div class="mc-compare-bar__item <# if (!data.thumbnails || !data.item.image) { #>mc-compare-bar__item--text<# } #>" role="listitem" tabindex="0" aria-keyshortcuts="Alt+ArrowLeft Alt+ArrowRight" draggable="{{ data.draggable }}" data-product-id="{{ data.item.id }}" data-mc-key="{{ data.item.key }}" data-mc-tip="{{ data.tip_text }}" aria-label="{{ data.tip_text }}">
		<# if (data.thumbnails && data.item.image) { #>
		<img class="mc-compare-bar__thumb" src="{{ data.item.image }}" alt="{{ data.tip_text }}" />
		<# } else { #>
		<span class="mc-compare-bar__name">{{ data.item.title }}</span>
		<# } #>
		<# if (data.item.has_variations && data.item.selection_state !== 'complete') { #>
		<span class="mc-compare-bar__dot" role="img" aria-label="{{ data.pending_title }}"></span>
		<# } #>
		<button type="button" class="mc-compare-bar__remove" data-mc-key="{{ data.item.key }}" aria-label="{{ data.remove_label }}: {{ data.tip_text }}"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
	</div>
</script>

<script type="text/template" id="tmpl-moreconvert-compare-variation-picker-template">
	<div class="mc-variation-picker-wrapper">
		<div class="mc-variation-picker" role="dialog" aria-modal="true" aria-label="{{ data.title }}">
			<div class="mc-variation-picker__head">
				<div class="mc-variation-picker__meta">
					<strong class="mc-variation-picker__title">{{ data.title }}</strong>
					<span class="mc-variation-picker__hint">{{ data.hint }}</span>
				</div>
				<button type="button" class="mc-variation-picker__close" aria-label="{{ data.cancel_text }}"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
			</div>
			<div class="mc-variation-picker__body">
				<# if (data.image) { #>
				<div class="mc-variation-picker__thumb"><img src="{{ data.image }}" alt="{{ data.title }}" /></div>
				<# } #>
				<div class="mc-variation-picker__fields">{{{ data.html }}}</div>
			</div>
			<div class="mc-variation-picker__state" role="status" aria-live="polite"></div>
			<div class="mc-variation-picker__foot">
				<button type="button" class="mc-variation-picker__cancel button">{{ data.cancel_text }}</button>
				<button type="button" class="mc-variation-picker__add button">{{ data.add_text }}</button>
			</div>
		</div>
	</div>
</script>

<div id="mc-compare-print" class="mc-compare-scope" aria-hidden="true"><?php echo wp_kses_post( apply_filters( 'moreconvert_compare_print_html', '' ) ); ?></div>
