/**
 * MoreConvert Compare — client-first storefront (v2).
 *
 * The list lives in localStorage (v2 keys). Adding,
 * removing, reordering, changing a variation under the dataset cap,
 * switching layout and saving user prefs never touch the network.
 * Product data is fetched once per product in a coalesced batch.
 * Only "Share comparison" and "Add to cart" write to the server.
 *
 * Surfaces: sticky bar (full/bubble), popup (grid/table), sidebar,
 * My Account list, quick related-products tables, prefs modal, print.
 *
 * @package
 */
// global moreconvertCompare, wp, jQuery
(function ($, document, window) {
	'use strict';
	if (
		typeof moreconvertCompare === 'undefined' ||
		typeof wp === 'undefined' ||
		!wp.template
	) {
		return;
	}
	const cfg = moreconvertCompare;
	const texts = cfg.texts || {};
	const stickyCfg = cfg.sticky || {};
	const shareCfg = cfg.share || {};
	const display = cfg.display || {};
	const barCfg = cfg.bar || {};
	const sidebarCfg = cfg.sidebar || {};
	const tableCfg = cfg.table || {};
	const menuCfg = cfg.menu || {};
	const visibility = cfg.visibility || {};
	const prefsDefaults = (cfg.prefs && cfg.prefs.defaults) || {};
	const variationsCfg = cfg.variations || {};
	const VARIATION_UNIT =
		variationsCfg.unit === 'variation' ? 'variation' : 'parent';
	const VARIATION_PLACE = variationsCfg.place || 'table';
	const VARIATION_STYLE = variationsCfg.style || 'compact';
	const MAX = parseInt(cfg.max_products, 10) || 50;
	const TTL = (parseInt(cfg.catalog_ttl, 10) || 300) * 1000;
	const LIST_KEY = 'mcCompareList_v2';
	const CAT_KEY = 'mcCompareCatalog_v2';
	const PREFS_KEY = 'mcComparePrefs_v2';
	const SHARE_KEY = 'mcCompareShare_v2';
	const BEHAVIORS = ['sticky', 'popup', 'sidebar', 'message', 'none'];
	const behavior =
		BEHAVIORS.indexOf(cfg.behavior) !== -1 ? cfg.behavior : 'sticky';
	const FILTER_TAX = tableCfg.filter_taxonomy || 'none';
	const FIELDS = (display && display.fields_to_show) || [];
	const QUICK_FIELDS = cfg.quick_fields || FIELDS;
	let LOGGED_IN = hasLoginCookie();
	function txt(key, fallback) {
		return texts[key] || fallback;
	}
	/* Single live limit source: the bootstrap value can be stale on cached
	 * pages; App.max is refreshed from every /catalog response. */
	function limit() {
		return App.max || MAX;
	}

	function fill(template, tokens) {
		let out = String(template || '');
		Object.keys(tokens || {}).forEach(function (key) {
			out = out.split('{' + key + '}').join(String(tokens[key]));
		});
		return out;
	}
	function toId(value) {
		const n = parseInt(value, 10);
		return n > 0 ? n : 0;
	}
	function read(key) {
		try {
			const raw = window.localStorage.getItem(key);
			return raw ? JSON.parse(raw) : null;
		} catch {
			return null;
		}
	}
	function write(key, value) {
		try {
			window.localStorage.setItem(key, JSON.stringify(value));
		} catch {
			// Storage blocked or full: keep the in-memory session working, warn once.
			if (!App.storageWarned) {
				App.storageWarned = true;
				App.notice(
					txt(
						'storage_warning',
						'Your browser is not saving comparison data (storage blocked or full). The list may reset when you leave this page.'
					),
					'info'
				);
			}
		}
	}
	function drop(key) {
		try {
			window.localStorage.removeItem(key);
		} catch {
			return null;
		}
	}
	function esc(value) {
		return String(
			value === null || value === undefined ? '' : value
		).replace(/[&<>"']/g, function (ch) {
			return {
				'&': '&amp;',
				'<': '&lt;',
				'>': '&gt;',
				'"': '&quot;',
				"'": '&#39;',
			}[ch];
		});
	}
	function cleanAttrs(raw) {
		const out = {};
		if (!raw || typeof raw !== 'object') {
			return out;
		}
		Object.keys(raw).forEach(function (key) {
			if (key.indexOf('attribute_') !== 0) {
				return;
			}
			const value = raw[key];
			if (typeof value !== 'string' && typeof value !== 'number') {
				return;
			}
			out[key] = String(value).slice(0, 200);
		});
		return out;
	}
	function clone(value) {
		return value ? JSON.parse(JSON.stringify(value)) : null;
	}
	function signature(attrs, vid) {
		return (
			toId(vid) +
			'|' +
			Object.keys(attrs || {})
				.sort()
				.map(function (key) {
					return key + '=' + attrs[key];
				})
				.join('&')
		);
	}
	function normAttr(value) {
		let s = String(value === null || value === undefined ? '' : value);
		try {
			s = decodeURIComponent(s);
		} catch {
			return null;
		}
		return s.trim().toLowerCase().replace(/\s+/g, ' ');
	}
	/* Parity with Variation_Service::same_value(): letters/numbers only,
	 * so symbols such as × ÷ € are stripped exactly like the PHP side. */
	let LOOSE_RE;
	try {
		LOOSE_RE = new RegExp('[^\\p{L}\\p{N}]+', 'gu');
	} catch {
		LOOSE_RE = /[^0-9a-z\u00c0-\uffff]+/g;
	}
	/* Letter test for the loose tier (parity with the PHP \p{L} guard). */
	let LETTER_RE;
	try {
		LETTER_RE = new RegExp('\\p{L}', 'u');
	} catch {
		LETTER_RE = /[a-z\u00c0-\u00d6\u00d8-\u00f6\u00f8-\uffff]/i;
	}
	function hasLetter(value) {
		return LETTER_RE.test(
			String(value === null || value === undefined ? '' : value)
		);
	}
	function looseAttr(value) {
		return normAttr(value).replace(LOOSE_RE, '');
	}
	/* Maximal digit runs, in order (parity with Variation_Service::same_value()). */
	function digitRuns(value) {
		return (normAttr(value).match(/\d+/g) || []).join('|');
	}
	function sameAttr(a, b) {
		if (String(a) === String(b)) {
			return true;
		}
		if (normAttr(a) === normAttr(b)) {
			return true;
		}
		// Parity with Variation_Service::same_value(). The loose tier
		// requires letters on both sides so "3.5" never matches "35".
		if (!hasLetter(a) || !hasLetter(b)) {
			return false;
		}
		const la = looseAttr(a);
		if (la === '' || la !== looseAttr(b)) {
			return false;
		}
		// "3.5cm" and "35cm" both contain letters, so the digit runs must be
		// compared as well or two different numeric values would merge.
		return digitRuns(a) === digitRuns(b);
	}
	function parseCats(raw) {
		if (typeof raw === 'undefined' || raw === null) {
			return null;
		}
		if (Object.prototype.toString.call(raw) === '[object Array]') {
			return raw.map(toId).filter(function (n) {
				return n > 0;
			});
		}
		return String(raw)
			.split(',')
			.map(toId)
			.filter(function (n) {
				return n > 0;
			});
	}
	function intersectCats(a, b) {
		return a.filter(function (id) {
			return b.indexOf(id) !== -1;
		});
	}
	function guestBlocked() {
		return !!visibility.disable_guests && !visibility.logged_in;
	}
	function hasLoginCookie() {
		return /wordpress_logged_in_/.test(document.cookie);
	}

	/**
	 * Currently focused element.
	 *
	 * The @wordpress/no-global-active-element rule forbids the
	 * `document.activeElement` global; reaching it through the
	 * ownerDocument of a node reference is the approved pattern.
	 *
	 * @return {?Element} The active element, or null.
	 */
	function activeElement() {
		return document.body.ownerDocument.activeElement;
	}
	function normalizeItem(raw) {
		const id = toId(raw && raw.id);
		if (!id) {
			return null;
		}
		return {
			id,
			vid: toId(raw.vid),
			attrs: cleanAttrs(raw.attrs),
			cats: parseCats(raw.cats),
		};
	}
	/* Shared list sanitation: dedupe by entry key. max = 0 keeps every
	 * item (load must never truncate on a possibly stale bootstrap limit). */
	function normalizeItems(rawItems, max) {
		const out = [];
		const seen = {};
		if (
			!rawItems ||
			Object.prototype.toString.call(rawItems) !== '[object Array]'
		) {
			return out;
		}
		rawItems.forEach(function (raw) {
			if (max && out.length >= max) {
				return;
			}
			const item = normalizeItem(raw);
			if (!item) {
				return;
			}
			const key = itemKey(item);
			if (seen[key]) {
				return;
			}
			seen[key] = 1;
			out.push(item);
		});
		return out;
	}
	function columnIndex(columns, key) {
		key = String(key || '');
		for (let i = 0; i < columns.length; i++) {
			if (columns[i].key === key) {
				return i;
			}
		}
		return -1;
	}
	function findColumn(columns, key) {
		const index = columnIndex(columns, key);
		return index === -1 ? null : columns[index];
	}
	function columnTip(column) {
		return column.variation_label
			? column.title + ' — ' + column.variation_label
			: column.title;
	}
	function pendingSpan() {
		return $('<span class="mc-pending"></span>')
			.attr('title', txt('pending', 'Choose options to fill this value'))
			.text('—');
	}
	function prettySlug(slug) {
		const s = String(slug || '')
			.replace(/[-_]+/g, ' ')
			.trim();
		return s ? s.charAt(0).toUpperCase() + s.slice(1) : '';
	}
	function readAttrs($card) {
		const attrs = {};
		$card.find('select').each(function () {
			const $sel = $(this);
			let key = $sel.attr('data-attribute_name') || '';
			if (!key) {
				const name = $sel.attr('name') || '';
				if (name.indexOf('attribute_') === 0) {
					key = name.replace(/_\d+$/, '');
				}
			}
			if (key && key.indexOf('attribute_') === 0) {
				attrs[key] = $sel.val() || '';
			}
		});
		return attrs;
	}
	function readSelection($scope) {
		const $combo = $scope.find('.mc-variation-combination');
		if ($combo.length) {
			return { vid: toId($combo.val()), attrs: null, combination: true };
		}
		return { vid: 0, attrs: readAttrs($scope), combination: false };
	}
	function variationFromProduct() {
		return VARIATION_PLACE === 'product' || VARIATION_PLACE === 'both';
	}
	function variationInComparison() {
		return VARIATION_PLACE === 'table' || VARIATION_PLACE === 'both';
	}
	/**
	 * The variation UI must never render without a real selector markup,
	 * otherwise the chip opens a popover that closes itself immediately.
	 */
	function variationUIEnabled() {
		return FIELDS.indexOf('variations_p') !== -1;
	}
	function itemKey(item) {
		const id = toId(item && item.id);
		if (!id) {
			return '';
		}
		if (VARIATION_UNIT !== 'variation') {
			return String(id);
		}
		return id + ':' + toId(item && item.vid);
	}
	function entryLocked(entry) {
		return VARIATION_UNIT === 'variation' && !!toId(entry && entry.vid);
	}
	function variationLocked(column) {
		if (column && typeof column.locked === 'boolean') {
			return column.locked;
		}
		return entryLocked(column);
	}
	function variationEditable(column, uiEnabled) {
		if (typeof uiEnabled === 'undefined') {
			uiEnabled = variationUIEnabled();
		}
		return (
			!!column.has_variations &&
			!!column.html_variations &&
			uiEnabled &&
			variationInComparison() &&
			!variationLocked(column)
		);
	}
	function variationChipText(column) {
		if (!column.has_variations) {
			return '';
		}
		if (column.variation_label) {
			return column.variation_label;
		}
		const attrs = column.selected_attributes || {};
		const parts = [];
		Object.keys(attrs).forEach(function (key) {
			if (attrs[key]) {
				parts.push(prettySlug(attrs[key]));
			}
		});
		return parts.length
			? parts.join(' / ')
			: txt('variation_choose', 'Choose options');
	}
	function variationChipHTML(key, text, locked) {
		if (locked) {
			return (
				'<span class="mc-variation-chip is-locked">' +
				esc(text) +
				'</span>'
			);
		}
		return (
			'<button type="button" class="mc-variation-chip" data-mc-variation="' +
			esc(key) +
			'" aria-haspopup="dialog">' +
			'<span class="mc-variation-chip__text">' +
			esc(text) +
			'</span>' +
			'<span class="mc-variation-chip__caret" aria-hidden="true">&#9662;</span></button>'
		);
	}
	function readFormAttrs($form) {
		const attrs = readAttrs($form);
		// Swatch plugins may replace the native selects with hidden inputs or radios.
		$form.find('input[name^="attribute_"]').each(function () {
			const $input = $(this);
			const name = String($input.attr('name') || '');
			if (!name) {
				return;
			}
			if ($input.is(':radio') && !$input.is(':checked')) {
				return;
			}
			if (attrs[name]) {
				return;
			}
			attrs[name] = String($input.val() || '');
		});
		return cleanAttrs(attrs);
	}
	function singleVariationForm($button) {
		if (!$button || !$button.length) {
			return $();
		}
		// Buttons inside a comparison surface must never read a product page form.
		if (
			$button.closest(
				'.moreconvert-compare-popup, .mc-compare-sidebar, .moreconvert-compare-add-product-popup-wrapper, .mc-variation-picker-wrapper, .mc-variation-popover, [data-mc-list], [data-mc-quick]'
			).length
		) {
			return $();
		}
		let $form = $button.closest('form.variations_form');
		if ($form.length) {
			return $form;
		}
		$form = $button
			.closest('.summary, .entry-summary, .product, article')
			.find('form.variations_form')
			.first();
		if ($form.length) {
			return $form;
		}
		if ($(document.body).hasClass('single-product')) {
			const $main = $('form.variations_form').first();
			// Only the main product button may fall back to the page form.
			if (
				$main.length &&
				toId($main.attr('data-product_id')) ===
					toId($button.attr('data-product-id'))
			) {
				return $main;
			}
		}
		return $();
	}
	function readSingleSelection($button) {
		const $form = singleVariationForm($button);
		if (!$form.length) {
			return null;
		}
		// variation_id is the source of truth: WooCommerce sets it only for a resolved combination.
		const vid = toId($form.find('input.variation_id').val());
		const attrs = readFormAttrs($form);
		let chosen = 0;
		Object.keys(attrs).forEach(function (key) {
			if (attrs[key]) {
				chosen++;
			}
		});
		if (!vid && !chosen) {
			return null;
		}
		return { vid, attrs, combination: false };
	}
	function termSlugs(column) {
		if (
			FILTER_TAX === 'none' ||
			!column.terms ||
			!column.terms[FILTER_TAX]
		) {
			return [];
		}
		return column.terms[FILTER_TAX];
	}
	function colClass(column) {
		let out = 'mc-col';
		termSlugs(column).forEach(function (slug) {
			out += ' mc-col-' + String(slug).replace(/[^a-z0-9_-]/gi, '');
		});
		return out;
	}
	function isValidSelector(selector) {
		if (!selector || typeof selector !== 'string') {
			return false;
		}
		try {
			document.querySelector(selector);
			return true;
		} catch {
			return false;
		}
	}
	/* ---------------- List store (source of truth) ---------------- */
	const Store = {
		items: [],
		load() {
			const data = read(LIST_KEY);
			// Never truncate on load: the bootstrap limit may be stale.
			// Switching the unit back to parent collapses same-product entries.
			this.items = normalizeItems(data && data.items, 0);
			return this;
		},
		save() {
			write(LIST_KEY, { v: 5, items: this.items, updatedAt: Date.now() });
		},
		keys() {
			return this.items.map(itemKey);
		},
		ids() {
			const out = [];
			this.items.forEach(function (item) {
				if (out.indexOf(item.id) === -1) {
					out.push(item.id);
				}
			});
			return out;
		},
		index(key) {
			key = String(key || '');
			for (let i = 0; i < this.items.length; i++) {
				if (itemKey(this.items[i]) === key) {
					return i;
				}
			}
			return -1;
		},
		hasKey(key) {
			return this.index(key) !== -1;
		},
		hasProduct(id) {
			id = toId(id);
			return this.items.some(function (item) {
				return item.id === id;
			});
		},
		get(key) {
			const index = this.index(key);
			return index === -1 ? null : this.items[index];
		},
		firstOfProduct(id) {
			id = toId(id);
			return (
				this.items.filter(function (item) {
					return item.id === id;
				})[0] || null
			);
		},
		add(item) {
			const next = normalizeItem(item);
			if (!next || this.items.length >= limit()) {
				return '';
			}
			const key = itemKey(next);
			if (this.hasKey(key)) {
				return '';
			}
			if (cfg.adding_order === 'prepend') {
				this.items.unshift(next);
			} else {
				this.items.push(next);
			}
			this.save();
			return key;
		},
		remove(key) {
			const index = this.index(key);
			if (index === -1) {
				return false;
			}
			this.items.splice(index, 1);
			this.save();
			return true;
		},
		removeProduct(id) {
			id = toId(id);
			const before = this.items.length;
			this.items = this.items.filter(function (item) {
				return item.id !== id;
			});
			if (this.items.length !== before) {
				this.save();
				return true;
			}
			return false;
		},
		reorder(fromKey, toKey) {
			const from = this.index(fromKey);
			const to = this.index(toKey);
			if (from < 0 || to < 0 || from === to) {
				return false;
			}
			const moved = this.items.splice(from, 1)[0];
			this.items.splice(to, 0, moved);
			this.save();
			return true;
		},
		/* keepAll: a shared list must arrive complete even if the local limit is lower. */
		replace(items, keepAll) {
			this.items = normalizeItems(items, keepAll ? 0 : limit());
			this.save();
		},
		clear() {
			this.items = [];
			this.save();
		},
		/* The only key-mutation primitive. Returns the new key, or '' on a duplicate. */
		rekeyAt(index, next) {
			if (index < 0 || index >= this.items.length || !next) {
				return '';
			}
			const current = this.items[index];
			const candidate = {
				id: toId(next.id) || current.id,
				vid: toId(next.vid),
				attrs: cleanAttrs(next.attrs),
				cats:
					typeof next.cats === 'undefined'
						? current.cats
						: parseCats(next.cats),
			};
			const key = itemKey(candidate);
			if (key !== itemKey(current) && this.hasKey(key)) {
				return '';
			}
			this.items[index] = candidate;
			this.save();
			return key;
		},
		setSelection(key, attrs, vid) {
			const index = this.index(key);
			if (index === -1) {
				return '';
			}
			const item = this.items[index];
			return this.rekeyAt(index, {
				id: item.id,
				vid,
				attrs,
				cats: item.cats,
			});
		},
	};
	/* ---------------- Visitor preferences (localStorage only) ---------------- */
	const Prefs = {
		data: null,
		defaults() {
			return {
				fields: (prefsDefaults.fields || []).slice(),
				hidden: (prefsDefaults.hidden || []).slice(),
				tools: $.extend(
					{
						only_diff: !!display.only_diff,
						highlight: !!display.highlight,
						show_empty: !!display.show_empty,
					},
					prefsDefaults.tools || {}
				),
				layout: prefsDefaults.layout || 'user',
			};
		},
		load() {
			// Disabled visitor settings must not keep an old local preference alive.
			if (!tableCfg.prefs_enabled) {
				this.data = null;
				return this;
			}
			const raw = read(PREFS_KEY);
			if (raw && typeof raw === 'object') {
				this.data = {
					fields:
						Object.prototype.toString.call(raw.fields) ===
						'[object Array]'
							? raw.fields
							: [],
					hidden:
						Object.prototype.toString.call(raw.hidden) ===
						'[object Array]'
							? raw.hidden
							: [],
					tools: $.extend({}, this.defaults().tools, raw.tools || {}),
					layout:
						raw.layout === 'grid' || raw.layout === 'table'
							? raw.layout
							: 'user',
				};
			} else {
				this.data = null;
			}
			return this;
		},
		save() {
			write(PREFS_KEY, this.data);
		},
		reset() {
			this.data = null;
			drop(PREFS_KEY);
		},
		get() {
			return this.data || this.defaults();
		},
		tool(key) {
			const tools = this.get().tools;
			return typeof tools[key] === 'boolean'
				? tools[key]
				: !!display[key];
		},
		layout() {
			return this.get().layout;
		},
		visible(key) {
			if (!this.data) {
				return true;
			}
			return this.data.hidden.indexOf(key) === -1;
		},
		orderIndex(key) {
			const index = this.get().fields.indexOf(key);
			return index === -1 ? 9999 : index;
		},
	};
	/* ---------------- Share capability (keeps a shared list identical) ---------------- */
	const ShareCap = {
		token: '',
		load() {
			const raw = read(SHARE_KEY);
			this.token =
				raw && /^[a-f0-9]{32}$/.test(String(raw.token || ''))
					? String(raw.token)
					: '';
			return this;
		},
		set(token) {
			token = String(token || '');
			this.token = /^[a-f0-9]{32}$/.test(token) ? token : '';
			if (this.token) {
				write(SHARE_KEY, { token: this.token });
			} else {
				drop(SHARE_KEY);
			}
		},
		clear() {
			this.set('');
		},
		value() {
			return this.token;
		},
		param() {
			return this.token ? '&share=' + this.token : '';
		},
	};
	/* ---------------- Product catalog cache ---------------- */
	const Catalog = {
		version: parseInt(cfg.catalog_version, 10) || 0,
		entries: {},
		queue: {},
		timer: null,
		deferred: null,
		load() {
			const data = read(CAT_KEY);
			this.entries =
				data && data.ver === this.version && data.entries
					? data.entries
					: {};
			return this;
		},
		save() {
			const entries = this.entries;
			const ids = Object.keys(entries);
			if (ids.length > 60) {
				// Array.prototype.sort ignores a thisArg; capture entries in a closure.
				ids.sort(function (a, b) {
					return (entries[a].ts || 0) - (entries[b].ts || 0);
				});
				ids.slice(0, ids.length - 60).forEach(function (id) {
					delete entries[id];
				});
			}
			write(CAT_KEY, { ver: this.version, entries: this.entries });
		},
		get(id) {
			const entry = this.entries[toId(id)];
			return entry && entry.data ? entry.data : null;
		},
		fresh(id) {
			const entry = this.entries[toId(id)];
			return !!entry && Date.now() - entry.ts < TTL;
		},
		ensure(ids) {
			const self = this;
			const missing = (ids || []).filter(function (id) {
				return id && !self.fresh(id);
			});
			if (!missing.length) {
				return $.Deferred().resolve().promise();
			}

			missing.forEach(function (id) {
				self.queue[id] = 1;
			});
			if (!this.deferred) {
				this.deferred = $.Deferred();
			}
			window.clearTimeout(this.timer);
			this.timer = window.setTimeout(function () {
				self.flush();
			}, 40);
			return this.deferred.promise();
		},
		flush() {
			const self = this;
			const ids = Object.keys(this.queue);
			const deferred = this.deferred;
			this.queue = {};
			this.deferred = null;
			if (!ids.length) {
				if (deferred) {
					deferred.resolve();
				}
				return;
			}
			App.request(
				'GET',
				'/catalog?ids=' + ids.join(',') + ShareCap.param()
			)
				.then(function (data) {
					if (data.version && data.version !== self.version) {
						self.version = data.version;
						self.entries = {};
						App.fullQueue = {};
						App.remote = {};
					}
					Object.keys(data.products || {}).forEach(function (id) {
						self.entries[id] = {
							data: data.products[id],
							ts: Date.now(),
						};
					});
					(data.unavailable || []).forEach(function (id) {
						self.entries[id] = { data: null, ts: Date.now() };
					});
					self.save();
					App.max = data.max || MAX;
					if (data.scope) {
						cfg.scope = data.scope;
					}
					if (data.nonce && !LOGGED_IN) {
						cfg.nonce = data.nonce;
					}
					if (
						typeof data.logged_in !== 'undefined' &&
						visibility.disable_guests
					) {
						const wasBlocked = guestBlocked();
						visibility.logged_in = !!data.logged_in || LOGGED_IN;
						$(document.body).toggleClass(
							'mc-guests-disabled',
							guestBlocked()
						);
						if (
							wasBlocked &&
							!guestBlocked() &&
							Store.items.length
						) {
							self.ensure(Store.ids());
						}
					}
					App.pruneUnavailable(data.unavailable || []);
					App.render();
					App.renderQuick();
					App.reconcileScope();
					App.prefetchAll();
					if (deferred) {
						deferred.resolve();
					}
				})
				.catch(function (xhr) {
					// Honest feedback on catalog refresh failure; entries stay
					// stale and the next ensure() retries automatically.
					if (!xhr || xhr.statusText !== 'abort') {
						App.notice(App.errorMessage(xhr), 'error');
					}
					if (deferred) {
						deferred.resolve();
					}
				});
		},
	};
	/* ---------------- Instant placeholders harvested from the page ---------------- */
	const Placeholders = {
		data: {},
		harvest(id, $button) {
			if (this.data[id]) {
				return;
			}
			const $context =
				$button && $button.length
					? $button.closest(
							'li.product, .product, .wc-block-grid__product, article'
						)
					: $();
			if (!$context.length) {
				return;
			}
			const title = $context
				.find(
					'.woocommerce-loop-product__title, .product_title, h1, h2, h3'
				)
				.first()
				.text()
				.trim();
			if (!title) {
				return;
			}
			this.data[id] = {
				id,
				title,
				url: $context.find('a').first().attr('href') || '',
				image: $context.find('img').first().attr('src') || '',
				price_html: $context.find('.price').first().html() || '',
				sku: '',
				stock_html: '',
				is_purchasable: false,
				has_variations: false,
				cats: [],
				terms: {},
				attributes: {},
				html_variations: '',
				values: [],
				variation_data: [],
				parent: null,
				placeholder: true,
			};
		},
		get(id) {
			return this.data[id] || null;
		},
	};
	/* ---------------- Shared tooltip (fixed element, never clipped by scrollers) ---------------- */
	const Tip = {
		el: null,
		timer: 0,
		current: null,
		ensure() {
			if (!this.el) {
				this.el = $(
					'<div id="mc-compare-tip" role="tooltip" aria-hidden="true"></div>'
				).appendTo(App.scope());
			}
			return this.el;
		},
		show(target) {
			const text = target.getAttribute('data-mc-tip');
			if (!text) {
				return;
			}
			const self = this;
			this.current = target;
			window.clearTimeout(this.timer);
			this.timer = window.setTimeout(function () {
				if (self.current !== target || !document.contains(target)) {
					return;
				}
				const $tip = self.ensure();
				$tip.text(text)
					.addClass('is-visible')
					.attr('aria-hidden', 'false');
				const rect = target.getBoundingClientRect();
				const tipRect = $tip[0].getBoundingClientRect();
				// Bottom dock tooltips open upward; everything else opens downward.
				const above = !!$(target).closest(
					'.mc-compare-bar:not(.mc-compare-bar--top)'
				).length;
				let top = above
					? rect.top - tipRect.height - 8
					: rect.bottom + 8;
				if (above && top < 8) {
					top = rect.bottom + 8;
				}
				if (!above && top + tipRect.height > window.innerHeight - 8) {
					top = rect.top - tipRect.height - 8;
				}
				let left = rect.left + rect.width / 2 - tipRect.width / 2;
				left = Math.max(
					8,
					Math.min(left, window.innerWidth - tipRect.width - 8)
				);
				$tip.css({ top: Math.max(8, top) + 'px', left: left + 'px' });
			}, 120);
		},
		hide() {
			window.clearTimeout(this.timer);
			this.current = null;
			if (this.el) {
				this.el.removeClass('is-visible').attr('aria-hidden', 'true');
			}
		},
	};
	/* ---------------- Variation picker (fixed popover, never clipped by scrollers) ---------------- */
	const Picker = {
		$el: null,
		key: '',
		surface: '',
		anchor: null,
		currentColumn() {
			return this.surface === 'store'
				? App.column(this.key)
				: App.quickColumn(this.surface, this.key);
		},
		open(key, surface, anchor) {
			key = String(key || '');
			this.close();
			this.key = key;
			this.surface = surface || 'store';
			this.anchor = anchor || null;
			const column = this.currentColumn();
			if (!column || !column.html_variations) {
				this.close();
				return;
			}
			const $el = $(
				'<div class="mc-variation-popover" role="dialog"></div>'
			)
				.attr('data-mc-picker', key)
				.attr('data-mc-surface', this.surface)
				.attr('aria-label', column.title);
			$el.append(
				$('<div class="mc-variation-popover__head"></div>')
					.append(
						$(
							'<strong class="mc-variation-popover__title"></strong>'
						).text(column.title)
					)
					.append(
						$(
							'<button type="button" class="mc-variation-popover__close"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>'
						).attr('aria-label', txt('variation_done', 'Done'))
					)
			);
			$el.append(
				$('<div class="mc-variation-popover__body"></div>').html(
					column.html_variations
				)
			);
			$el.append(
				$('<div class="mc-variation-popover__foot"></div>').append(
					$(
						'<button type="button" class="mc-variation-popover__done"></button>'
					).text(txt('variation_done', 'Done'))
				)
			);
			App.scope().append($el);
			this.$el = $el;
			App.restoreIn($el, column);
			this.position();
			const $first = $el.find('select').first();
			if ($first.length) {
				$first.trigger('focus');
			}
		},
		position() {
			if (!this.$el || !this.anchor || !document.contains(this.anchor)) {
				return;
			}
			const rect = this.anchor.getBoundingClientRect();
			const box = this.$el[0].getBoundingClientRect();
			let top = rect.bottom + 8;
			if (top + box.height > window.innerHeight - 8) {
				top = Math.max(8, rect.top - box.height - 8);
			}
			let left = rect.left + rect.width / 2 - box.width / 2;
			left = Math.max(
				8,
				Math.min(left, window.innerWidth - box.width - 8)
			);
			this.$el.css({ top: top + 'px', left: left + 'px' });
		},
		apply() {
			if (!this.$el) {
				return;
			}
			const picked = readSelection(this.$el);
			if (this.surface === 'store') {
				App.setVariation(this.key, picked);
			} else {
				App.setQuickVariation(this.surface, this.key, picked);
			}
			// A full surface re-render may have detached the anchor: re-anchor to the rebuilt chip.
			if (this.anchor && !document.contains(this.anchor)) {
				const surface = this.surface;
				const $scope =
					surface === 'store'
						? $(
								'.moreconvert-compare-popup, .mc-compare-sidebar, [data-mc-list]'
							)
						: (App.quickByKey(surface) || {}).$el || $();
				const $next = $scope
					.find(
						'.mc-variation-chip[data-mc-variation="' +
							this.key +
							'"]'
					)
					.first();
				if ($next.length) {
					this.anchor = $next[0];
					this.position();
				} else {
					this.close();
				}
			}
		},
		close() {
			if (!this.$el) {
				return;
			}
			const anchor = this.anchor;
			this.$el.remove();
			this.$el = null;
			this.key = '';
			this.surface = '';
			this.anchor = null;
			if (anchor && document.contains(anchor)) {
				$(anchor).trigger('focus');
			}
		},
	};
	/* ---------------- Add-time variation picker (modal, works in loops too) ---------------- */
	const VariationPicker = {
		$el: null,
		id: 0,
		cats: null,
		product: null,
		origin: null,
		open(id, cats, $button, product) {
			this.close();
			this.id = toId(id);
			this.cats = cats;
			this.product = product;
			this.origin = $button && $button.length ? $button[0] : null;
			App.scope().append(
				App.t('moreconvert-compare-variation-picker-template')({
					title: product.title,
					hint: txt(
						'variation_pick_hint',
						'Pick the options you want to compare.'
					),
					image: product.image || '',
					html: product.html_variations,
					add_text: txt('variation_add', 'Add to comparison'),
					cancel_text: txt('variation_cancel', 'Cancel'),
				})
			);
			this.$el = $('.mc-variation-picker-wrapper');
			this.prefill();
			this.$el.fadeIn(120);
			App.lockScroll();
			this.refresh();
			const $first = this.$el.find('select').first();
			window.setTimeout(function () {
				if ($first.length) {
					$first.trigger('focus');
				}
			}, 130);
		},
		prefill() {
			const self = this;
			const defaults = cleanAttrs(this.product.default_attributes || {});
			if (!Object.keys(defaults).length) {
				return;
			}
			Object.keys(defaults).forEach(function (key) {
				if (!defaults[key]) {
					return;
				}
				let $sel = self.$el.find(
					'select[data-attribute_name="' + key + '"]'
				);
				if (!$sel.length) {
					$sel = self.$el.find('select[name="' + key + '"]');
				}
				if ($sel.length) {
					$sel.val(defaults[key]);
				}
			});
			const $combo = this.$el.find('.mc-variation-combination');
			if ($combo.length) {
				const match = App.matchVariation(this.product, defaults);
				if (match.variation) {
					$combo.val(String(match.variation.variation_id));
				}
			}
		},
		isComplete(picked) {
			const attrs = (picked && picked.attrs) || {};
			if (picked && picked.vid) {
				const entry = App.variationEntry(this.product, picked.vid);
				if (entry) {
					return App.selectionComplete(this.product, attrs, entry);
				}
				// Above the dataset cap the server re-validates the exact id.
				return true;
			}
			const keys = Object.keys(this.product.attributes || {});
			let chosen = 0;
			keys.forEach(function (key) {
				if (attrs[key]) {
					chosen++;
				}
			});
			return keys.length > 0 && chosen >= keys.length;
		},
		refresh() {
			if (!this.$el) {
				return;
			}
			const picked = App.resolvePicked(this.id, readSelection(this.$el));
			const complete = this.isComplete(picked);
			const key =
				VARIATION_UNIT === 'variation'
					? this.id + ':' + toId(picked.vid)
					: String(this.id);
			const duplicate = complete && Store.hasKey(key);
			this.$el
				.find('.mc-variation-picker__add')
				.prop('disabled', !complete || duplicate);
			const $state = this.$el.find('.mc-variation-picker__state');
			if (duplicate) {
				$state
					.attr('class', 'mc-variation-picker__state')
					.text(
						txt(
							'variation_duplicate',
							'This variation is already in the comparison.'
						)
					);
			} else if (complete) {
				const entry = App.variationEntry(this.product, picked.vid);
				$state
					.attr('class', 'mc-variation-picker__state is-ready')
					.text(
						entry && entry.label
							? entry.label
							: txt('variation_add', 'Add to comparison')
					);
			} else {
				$state
					.attr('class', 'mc-variation-picker__state')
					.text(
						txt(
							'variation_incomplete_pick',
							'Select every option to continue.'
						)
					);
			}
		},
		commit() {
			if (!this.$el) {
				return;
			}
			const picked = App.resolvePicked(this.id, readSelection(this.$el));
			if (!this.isComplete(picked)) {
				const $box = this.$el.find('.mc-variation-picker');
				$box.addClass('is-shake');
				window.setTimeout(function () {
					$box.removeClass('is-shake');
				}, 460);
				this.refresh();
				return;
			}
			const id = this.id;
			const cats = this.cats;
			const $origin = this.origin ? $(this.origin) : null;
			this.close();
			App.commitAdd(id, cats, picked, $origin);
		},
		close() {
			if (!this.$el) {
				return;
			}
			const $el = this.$el;
			const origin = this.origin;
			this.$el = null;
			this.id = 0;
			this.cats = null;
			this.product = null;
			this.origin = null;
			$el.fadeOut(120, function () {
				$el.remove();
			});
			if (!App.anyModalOpen()) {
				App.unlockScroll();
			}
			if (origin && document.contains(origin)) {
				$(origin).trigger('focus');
			}
		},
	};
	/* ---------------- Application ---------------- */
	const App = {
		max: MAX,
		columns: [],
		rows: [],
		templates: {},
		booted: false,
		popupOpen: false,
		sidebarOpen: false,
		prefsOpen: false,
		searchOpen: false,
		barExpanded: false,
		barHidden: false,
		filterSlug: 'all',
		quick: [],
		searching: false,
		searchPage: 1,
		searchTerm: '',
		searchHasMore: false,
		_searchTimer: null,
		storageWarned: false,
		observer: null,
		remote: {},
		fullQueue: {},
		remoteTimers: {},
		$bar: null,
		_barKey: '',
		_returnFocus: null,
		_sidebarReturnFocus: null,
		_prefsReturnFocus: null,
		_dragBarKey: '',
		_dragKey: '',
		t(id) {
			if (!this.templates[id]) {
				this.templates[id] = wp.template(id);
			}
			return this.templates[id];
		},
		/* Single isolated mount point for every body-level surface. */
		scope() {
			let $scope = $('#mc-compare-root');
			if (!$scope.length) {
				$scope = $(
					'<div id="mc-compare-root" class="mc-compare-scope"></div>'
				).appendTo(document.body);
			}
			return $scope;
		},
		request(method, path, body, retried) {
			const self = this;
			const headers = { 'Content-Type': 'application/json' };
			if (cfg.nonce) {
				headers['X-WP-Nonce'] = cfg.nonce;
			}
			return $.ajax({
				url: cfg.rest_url + path,
				method,
				headers,
				data: body ? JSON.stringify(body) : undefined,
				dataType: 'json',
			}).then(
				function (data) {
					// A read without a valid nonce is downgraded to user 0 by core:
					// its nonce is only usable for guests.
					if (data && data.nonce) {
						cfg.nonce = data.nonce;
					}
					return data;
				},
				function (xhr) {
					const code =
						xhr && xhr.responseJSON ? xhr.responseJSON.code : '';
					if (
						!retried &&
						xhr.status === 403 &&
						(code === 'moreconvert_compare_nonce' ||
							code === 'rest_cookie_invalid_nonce')
					) {
						return self.refreshNonce().then(function () {
							return self.request(method, path, body, true);
						});
					}
					return $.Deferred().reject(xhr).promise();
				}
			);
		},
		cleanUrlParam(name) {
			try {
				const url = new URL(window.location.href);
				url.searchParams.delete(name);
				window.history.replaceState('', '', url.toString());
			} catch {
				return null;
			}
		},
		refreshNonce() {
			const self = this;
			if (!cfg.ajax_url) {
				return $.Deferred().resolve().promise();
			}
			if (this._nonceReq) {
				return this._nonceReq;
			}
			this._nonceReq = $.post(cfg.ajax_url, {
				action: 'moreconvert_compare_nonce',
			})
				.then(function (res) {
					if (res && res.success && res.data && res.data.nonce) {
						cfg.nonce = res.data.nonce;
						LOGGED_IN = !!res.data.logged_in;
					}
				})
				.always(function () {
					self._nonceReq = null;
				});
			return this._nonceReq;
		},
		errorMessage(xhr) {
			if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
				return xhr.responseJSON.message;
			}
			return txt('error', 'An error occurred.');
		},
		ensureToast() {
			let $toast = $('#mc-compare-toast');
			if (!$toast.length) {
				$toast = $(
					'<div id="mc-compare-toast" role="status" aria-live="polite"></div>'
				).appendTo(this.scope());
			}
			return $toast;
		},
		toast(message, kind, duration, selectable) {
			if (!message) {
				return;
			}
			const $toast = this.ensureToast();
			$toast
				.attr(
					'class',
					'is-visible mc-toast-' +
						(kind || 'info') +
						(selectable ? ' mc-toast-selectable' : '')
				)
				.text(message);
			window.clearTimeout(this._toastTimer);
			this._toastTimer = window.setTimeout(function () {
				$toast.removeClass('is-visible mc-toast-selectable');
			}, duration || 4000);
		},
		/* The popup holder stays display:none while the sidebar is open, and a
		 * stacked modal covers it: only a holder that is really on screen may be
		 * used, otherwise the global toast (higher z-index) delivers the message. */
		noticeHolder() {
			if (
				this.prefsOpen ||
				this.searchOpen ||
				(typeof VariationPicker !== 'undefined' && VariationPicker.$el)
			) {
				return $();
			}
			let $holder = $();
			if (this.sidebarOpen) {
				$holder = $('.mc-compare-sidebar .moreconvert-compare-notices');
			} else if (this.popupOpen) {
				$holder = $(
					'.moreconvert-compare-popup .moreconvert-compare-notices'
				);
			}
			return $holder.length && $holder.is(':visible') ? $holder : $();
		},
		notice(message, kind) {
			if (!message) {
				return;
			}
			const $holder = this.noticeHolder();
			if ($holder.length) {
				$holder.html(
					$(
						'<div class="moreconvert-compare-notice moreconvert-compare-notice-' +
							(kind || 'info') +
							'"></div>'
					).text(message)
				);
				window.clearTimeout(this._noticeTimer);
				this._noticeTimer = window.setTimeout(function () {
					$holder.empty();
				}, 4500);
				return;
			}
			this.toast(message, kind);
		},
		layout() {
			if (tableCfg.layout === 'grid' || tableCfg.layout === 'table') {
				return tableCfg.layout;
			}
			const user = Prefs.layout();
			if (user === 'grid' || user === 'table') {
				return user;
			}
			return tableCfg.layout_fallback === 'table' ? 'table' : 'grid';
		},
		ensureSurfaces() {
			if (guestBlocked() || this._surfacesReady) {
				return;
			}
			this._surfacesReady = true;
			this.scope().append(
				this.t('moreconvert-compare-popup-template')({
					specifications: txt('specifications', 'Specifications'),
					share_text: txt('share', 'Share comparison'),
					clear_text: stickyCfg.clear_text || 'Clear list',
					prefs_enabled: !!tableCfg.prefs_enabled,
					print_enabled: !!barCfg.print,
					prefs_text: txt('prefs_title', 'Comparison settings'),
					carousel_prev: txt('carousel_prev', 'Previous products'),
					carousel_next: txt('carousel_next', 'Next products'),
					carousel_hint: txt(
						'carousel_hint',
						'Compared products, scroll horizontally'
					),
					print_text: txt('print', 'Print comparison'),
				})
			);
			this.scope().append(
				this.t('moreconvert-compare-add-product-popup-template')({
					search_products: txt('search_products', 'Search a Product'),
					top_products: txt(
						'top_products',
						'Top Products for Comparison'
					),
				})
			);
		},
		/* ---------- columns ---------- */
		baseProduct(id) {
			return (
				Catalog.get(id) ||
				Placeholders.get(id) || {
					id,
					title: '#' + id,
					url: '',
					image: '',
					price_html: '',
					sku: '',
					stock_html: '',
					is_purchasable: false,
					has_variations: false,
					cats: [],
					terms: {},
					attributes: {},
					html_variations: '',
					values: [],
					variation_data: [],
					parent: null,
					placeholder: true,
				}
			);
		},
		decorate(column) {
			const linkModes = ['new_tab', 'none'];
			const mode =
				linkModes.indexOf(tableCfg.product_link) !== -1
					? tableCfg.product_link
					: 'same';
			column.link_href = '';
			column.link_target = '_self';
			column.link_rel = '';
			if (mode !== 'none' && column.url) {
				column.link_href = column.url;
				if (mode === 'new_tab') {
					column.link_target = '_blank';
					column.link_rel = 'noopener noreferrer';
				}
			}
			column.col_class = colClass(column);
			return column;
		},
		matchVariation(product, attrs) {
			const data = product.variation_data || [];
			const keys = Object.keys(attrs || {});
			let chosen = 0;
			keys.forEach(function (key) {
				if (attrs[key]) {
					chosen++;
				}
			});
			if (!chosen || !data.length) {
				return { variation: null, chosen, total: data.length };
			}
			let best = null;
			let bestScore = -1;
			for (let i = 0; i < data.length; i++) {
				const candidate = data[i];
				let ok = true;
				let score = 0;
				for (let j = 0; j < keys.length; j++) {
					const key = keys[j];
					const value = attrs[key];
					if (!value) {
						continue;
					}
					const expected = (candidate.attributes || {})[key];
					if (
						expected === undefined ||
						expected === null ||
						expected === ''
					) {
						continue;
					}
					if (!sameAttr(expected, value)) {
						ok = false;
						break;
					}
					score++;
				}
				if (ok && score > bestScore) {
					best = candidate;
					bestScore = score;
				}
			}
			return { variation: best, chosen, total: data.length };
		},
		applySelection(column, item, surface) {
			surface = surface || 'store';
			column.locked = surface === 'store' && entryLocked(item);
			if (!column.has_variations) {
				column.selection_state = 'not_applicable';
				column.selection_message = '';
				column.selected_attributes = {};
				column.cart_attributes = {};
				column.variation_id = null;
				column.variation_label = '';
				return column;
			}
			const attrs = item.attrs || {};
			column.selected_attributes = attrs;
			if (column.needs_resolve) {
				const rkey = surface + ':' + (column.key || itemKey(item));
				const remote = this.remote[rkey];
				if (remote && remote.sig === signature(attrs, item.vid)) {
					$.extend(column, remote.payload);
					column.cart_attributes =
						remote.payload.selected_attributes ||
						column.cart_attributes ||
						{};
					if (surface !== 'store' && remote.payload.quick_values) {
						column.values = remote.payload.quick_values;
					}
				} else {
					column.variation_id = item.vid || null;
					column.selection_state = 'incomplete';
					column.selection_message = txt(
						'variation_incomplete',
						'Choose options to fill the variation-specific values.'
					);
					column.is_purchasable = false;
					this.queueRemote(surface, column, item);
				}
				column.variation_label = column.variation_label || '';
				return column;
			}
			const found = this.matchVariation(column, attrs);
			let exact = this.variationEntry(column, item.vid);
			if (exact && !this.entryMatches(exact, attrs)) {
				exact = null;
			}
			const variation = exact || found.variation;
			const required = Object.keys(column.attributes || attrs).length;
			const complete =
				!!variation &&
				(found.chosen >= required ||
					this.selectionComplete(column, attrs, exact));
			let state = 'incomplete';
			let message = txt(
				'variation_incomplete',
				'Choose options to fill the variation-specific values.'
			);
			if (complete) {
				state = 'complete';
				message = '';
			} else if (variation) {
				state = 'partial';
				message = txt(
					'variation_partial',
					'Showing the closest matching variation.'
				);
			} else if (
				found.total > 0 &&
				required > 0 &&
				found.chosen >= required
			) {
				state = 'invalid';
				message = txt(
					'variation_invalid',
					'That combination is unavailable. All other specifications are still shown.'
				);
			}
			column.variation_id = variation ? variation.variation_id : null;
			column.variation_label = variation ? variation.label || '' : '';
			column.selection_state = state;
			column.selection_message = message;
			column.is_purchasable = !!(
				variation &&
				state === 'complete' &&
				variation.is_purchasable
			);
			// Canonical cart values: the variation wins, "Any" attributes keep the visitor choice.
			const canonical = {};
			const canonKeys = Object.keys(column.attributes || {});
			Object.keys(attrs).forEach(function (key) {
				if (canonKeys.indexOf(key) === -1) {
					canonKeys.push(key);
				}
			});
			canonKeys.forEach(function (key) {
				const expected =
					variation && variation.attributes
						? variation.attributes[key]
						: '';
				const chosenValue = attrs[key] || '';
				canonical[key] =
					expected === undefined ||
					expected === null ||
					expected === ''
						? chosenValue
						: expected;
			});
			column.cart_attributes = canonical;
			const source = variation || column.parent || column;
			column.image = source.image;
			column.image_srcset = variation ? '' : source.image_srcset || '';
			column.price_html = source.price_html;
			column.sku = source.sku;
			column.stock_html = source.stock_html;
			(column.values || []).forEach(function (row) {
				if (!row.variation_driven) {
					return;
				}
				const valueSource = variation
					? (surface !== 'store' && variation.quick_values) ||
						variation.values
					: null;
				const next = valueSource ? valueSource[row.key] : null;
				row.display_value = next ? next.display_value : '';
				row.normalized_value = next ? next.normalized_value : null;
				row.pending = !next;
			});
			return column;
		},
		variationEntry(product, vid) {
			vid = toId(vid);
			if (!product || !vid) {
				return null;
			}
			const data = product.variation_data || [];
			for (let i = 0; i < data.length; i++) {
				if (toId(data[i].variation_id) === vid) {
					return data[i];
				}
			}
			return null;
		},
		entryMatches(entry, attrs) {
			const keys = Object.keys(attrs || {});
			for (let i = 0; i < keys.length; i++) {
				const value = attrs[keys[i]];
				if (!value) {
					continue;
				}
				const expected = (entry.attributes || {})[keys[i]];
				if (
					expected === undefined ||
					expected === null ||
					expected === ''
				) {
					continue;
				}
				if (!sameAttr(expected, value)) {
					return false;
				}
			}
			return true;
		},
		selectionComplete(column, attrs, exact) {
			if (!exact) {
				return false;
			}
			const keys = Object.keys(
				(column && column.attributes) || attrs || {}
			);
			for (let i = 0; i < keys.length; i++) {
				const expected = (exact.attributes || {})[keys[i]];
				// An "Any" attribute accepts every value, so it is not a required choice.
				if (
					expected === undefined ||
					expected === null ||
					expected === ''
				) {
					continue;
				}
				if (!attrs[keys[i]]) {
					return false;
				}
			}
			return true;
		},
		mergeAttrs(base, canonical) {
			const out = cleanAttrs(base);
			Object.keys(canonical || {}).forEach(function (key) {
				const value = canonical[key];
				if (value !== undefined && value !== null && value !== '') {
					out[key] = String(value);
				} else if (typeof out[key] === 'undefined') {
					out[key] = '';
				}
			});
			return out;
		},
		resolvePicked(id, picked) {
			const product = Catalog.get(id);
			let vid = toId(picked && picked.vid);
			let attrs = cleanAttrs((picked && picked.attrs) || {});
			let entry = this.variationEntry(product, vid);
			if (picked && picked.combination) {
				// One explicit combination: the dataset holds its canonical values.
				return {
					vid,
					attrs: entry
						? this.mergeAttrs({}, entry.attributes)
						: attrs,
				};
			}
			if (entry) {
				return {
					vid,
					attrs: this.mergeAttrs(attrs, entry.attributes),
				};
			}
			if (!vid && product && !product.needs_resolve) {
				vid =
					(this.matchVariation(product, attrs).variation || {})
						.variation_id || 0;
				entry = this.variationEntry(product, vid);
				if (entry) {
					attrs = this.mergeAttrs(attrs, entry.attributes);
				}
			}
			return { vid, attrs };
		},
		buttonIsVariable($button) {
			if (
				$button &&
				$button.length &&
				$button.attr('data-mc-variable') === '1'
			) {
				return true;
			}
			return !!(
				$button &&
				$button.length &&
				singleVariationForm($button).length
			);
		},
		anyModalOpen() {
			return (
				this.popupOpen ||
				this.sidebarOpen ||
				this.prefsOpen ||
				this.searchOpen ||
				!!VariationPicker.$el
			);
		},
		/* Shared guest guard: one notice + blocked flag for every entry point. */
		guestGate() {
			if (!guestBlocked()) {
				return false;
			}
			this.notice(
				txt('need_login', 'Please log in to compare products.'),
				'info'
			);
			return true;
		},
		prefetchVariations(id, surface) {
			const self = this;
			id = toId(id);
			surface = surface || 'store';
			const data = Catalog.get(id);
			if (!data || !data.has_variations || !data.needs_resolve) {
				return;
			}
			// Parent-keyed on purpose: one dataset request serves every variation column.
			const qkey = surface + ':' + id;
			if (this.fullQueue[qkey]) {
				return;
			}
			this.fullQueue[qkey] = true;
			this.request(
				'GET',
				'/variations?product_id=' + id + ShareCap.param()
			)
				.then(function (payload) {
					const entry = Catalog.entries[id];
					if (
						!entry ||
						!entry.data ||
						!payload ||
						!payload.variation_data ||
						!payload.variation_data.length
					) {
						return;
					}
					entry.data.variation_data = payload.variation_data;
					entry.data.attributes =
						payload.attributes || entry.data.attributes;
					entry.data.needs_resolve = !!payload.needs_resolve;
					entry.ts = Date.now();
					Catalog.save();
					const prefix = surface + ':' + id;
					Object.keys(self.remote).forEach(function (key) {
						if (key === prefix || key.indexOf(prefix + ':') === 0) {
							delete self.remote[key];
						}
					});
					if (surface === 'store') {
						self.refreshProduct(id);
					} else {
						self.refreshQuickColumn(surface);
					}
				})
				.catch(function () {
					self.fullQueue[qkey] = false;
				});
		},
		prefetchAll() {
			const self = this;
			// Dedupe per parent: several variations of one product share one dataset request.
			Store.ids().forEach(function (id) {
				self.prefetchVariations(id, 'store');
			});
			this.quick.forEach(function (surface) {
				const seen = {};
				surface.items.forEach(function (item) {
					if (seen[item.id]) {
						return;
					}
					seen[item.id] = 1;
					self.prefetchVariations(item.id, surface.key);
				});
			});
		},
		queueRemote(surface, column, item) {
			const self = this;
			// Composite key: two variations of one parent must never overwrite each other.
			const tkey = surface + ':' + (column.key || itemKey(item));
			window.clearTimeout(this.remoteTimers[tkey]);
			this.remoteTimers[tkey] = window.setTimeout(function () {
				self.request('POST', '/resolve', {
					product_id: column.id,
					variation_id: item.vid || 0,
					attributes: item.attrs || {},
					share: ShareCap.value(),
				})
					.then(function (payload) {
						self.remote[tkey] = {
							sig: signature(item.attrs || {}, item.vid),
							payload,
						};
						if (surface === 'store') {
							self.refreshColumn(column.key || itemKey(item));
						} else {
							self.refreshQuickColumn(surface);
						}
					})
					.catch(function (xhr) {
						// Surface resolve failures; clear the timer so the next
						// selection change can retry instead of hanging silently.
						self.notice(self.errorMessage(xhr), 'error');
						delete self.remote[tkey];
						delete self.remoteTimers[tkey];
					});
			}, 250);
		},
		buildColumns() {
			const self = this;
			this.columns = Store.items.map(function (item) {
				const column = clone(self.baseProduct(item.id));
				column.key = itemKey(item);
				return self.decorate(
					self.applySelection(column, item, 'store')
				);
			});
			this.rows = this.buildRows(this.columns, {
				usePrefs: true,
				tools: this.storeTools(),
			});
			return this.columns;
		},
		sameParentOnly() {
			if (VARIATION_UNIT !== 'variation' || this.columns.length < 2) {
				return false;
			}
			const first = this.columns[0].id;
			return this.columns.every(function (column) {
				return column.id === first;
			});
		},
		storeTools() {
			const tools = {
				only_diff: Prefs.tool('only_diff'),
				highlight: Prefs.tool('highlight'),
				show_empty: Prefs.tool('show_empty'),
			};
			// Variations of one product share almost every row: differences only.
			if (this.sameParentOnly()) {
				tools.only_diff = true;
			}
			return tools;
		},
		columnGroups(columns, addSlot, placeholders) {
			if (VARIATION_UNIT !== 'variation') {
				return null;
			}
			const counts = {};
			columns.forEach(function (column) {
				counts[column.id] = (counts[column.id] || 0) + 1;
			});
			const grouped = Object.keys(counts).some(function (id) {
				return counts[id] > 1;
			});
			if (!grouped) {
				return null;
			}
			const groups = [];
			columns.forEach(function (column) {
				const last = groups[groups.length - 1];
				if (last && last.id === column.id) {
					last.span++;
					return;
				}
				groups.push({
					id: column.id,
					label: counts[column.id] > 1 ? column.title : '',
					span: 1,
				});
			});
			if (addSlot) {
				groups.push({ id: 0, label: '', span: 1 });
			}
			placeholders.forEach(function () {
				groups.push({ id: 0, label: '', span: 1 });
			});
			return groups;
		},
		buildRows(columns, opts) {
			opts = opts || {};
			const usePrefs = !!opts.usePrefs;
			const tools = opts.tools || {
				only_diff: Prefs.tool('only_diff'),
				highlight: Prefs.tool('highlight'),
				show_empty: Prefs.tool('show_empty'),
			};
			const map = {};
			const order = [];
			columns.forEach(function (column, index) {
				(column.values || []).forEach(function (value) {
					if (!map[value.key]) {
						map[value.key] = {
							key: value.key,
							label: value.label,
							order: value.order || 0,
							show_empty: !!value.show_if_empty,
							values: new Array(columns.length).fill(''),
							normalized: new Array(columns.length).fill(null),
							pending: new Array(columns.length).fill(false),
						};
						order.push(value.key);
					}
					const row = map[value.key];
					row.values[index] = value.display_value;
					row.normalized[index] = value.normalized_value;
					row.pending[index] = !!value.pending;
				});
			});
			const out = [];
			order.forEach(function (key) {
				const row = map[key];
				if (
					usePrefs &&
					Prefs.data &&
					Prefs.data.hidden.indexOf(key) !== -1
				) {
					return;
				}
				const allEmpty = row.normalized.every(function (n) {
					return n === null || n === '';
				});
				const hasPending = row.pending.indexOf(true) !== -1;
				if (
					allEmpty &&
					!row.show_empty &&
					!tools.show_empty &&
					!hasPending
				) {
					return;
				}
				// Pending cells never count as a difference.
				const unique = {};
				row.normalized.forEach(function (n, index) {
					if (row.pending[index]) {
						return;
					}
					unique[n === null ? '__null__' : String(n)] = true;
				});
				row.is_different = Object.keys(unique).length > 1;
				if (tools.only_diff && !row.is_different && !hasPending) {
					return;
				}
				row.highlight = !!tools.highlight && row.is_different;
				delete row.normalized;
				out.push(row);
			});
			const useOrder = usePrefs && Prefs.data && Prefs.data.fields.length;
			out.sort(function (a, b) {
				if (useOrder) {
					const ia = Prefs.orderIndex(a.key);
					const ib = Prefs.orderIndex(b.key);
					if (ia !== ib) {
						return ia - ib;
					}
				}
				if (a.order !== b.order) {
					return a.order - b.order;
				}
				const la = String(a.label).toLowerCase();
				const lb = String(b.label).toLowerCase();
				if (la !== lb) {
					return la < lb ? -1 : 1;
				}

				if (a.key < b.key) {
					return -1;
				}
				if (a.key > b.key) {
					return 1;
				}
				return 0;
			});
			return out;
		},
		allRows() {
			return this.buildRows(this.columns, {
				usePrefs: false,
				tools: { only_diff: false, highlight: false, show_empty: true },
			});
		},
		column(key) {
			return findColumn(this.columns, key);
		},
		quickByKey(key) {
			return (
				this.quick.filter(function (surface) {
					return surface.key === key;
				})[0] || null
			);
		},
		quickColumn(surfaceKey, key) {
			const surface = this.quickByKey(surfaceKey);
			return surface ? findColumn(surface.columns, key) : null;
		},
		/* ---------- scope ---------- */
		buttonCats($button, id) {
			if ($button && $button.length) {
				const raw = $button.attr('data-product-cats');
				if (typeof raw !== 'undefined') {
					return parseCats(raw);
				}
			}
			const item = Store.firstOfProduct(id);
			if (item && item.cats) {
				return item.cats;
			}
			const data = Catalog.get(id);
			if (data && data.cats && !data.placeholder) {
				return data.cats.map(function (cat) {
					return toId(cat.id);
				});
			}
			return null;
		},
		knownCats() {
			if (!Store.items.length) {
				return [];
			}
			const sets = [];
			for (let i = 0; i < Store.items.length; i++) {
				const item = Store.items[i];
				let cats = item.cats;
				if (!cats) {
					const data = Catalog.get(item.id);
					if (!data || !data.cats || data.placeholder) {
						return null;
					}
					cats = data.cats.map(function (cat) {
						return toId(cat.id);
					});
				}
				sets.push(cats);
			}
			return sets.reduce(function (a, b) {
				return intersectCats(a, b);
			});
		},
		checkScope(id, cats, picked) {
			if (cfg.scope === 'any' || !Store.items.length) {
				return true;
			}
			const current = this.knownCats();
			if (current === null || cats === null) {
				return true;
			}
			if (intersectCats(current, cats).length) {
				return true;
			}
			if (!current.length && !cats.length) {
				return true;
			}
			if (cfg.scope === 'strict') {
				this.notice(
					txt(
						'scope_blocked',
						'Only products from the same category can be compared.'
					),
					'error'
				);
				return false;
			}
			if (
				window.confirm(
					txt(
						'type_mismatch',
						'These products are in different categories. Replace the current list?'
					)
				)
			) {
				const next = picked
					? this.resolvePicked(id, picked)
					: { vid: 0, attrs: {} };
				Store.replace([{ id, vid: next.vid, attrs: next.attrs, cats }]);
				this.render();
				const key = Store.keys()[0] || '';
				this.flash(key);
				this.afterAdd();
			}
			return false;
		},
		sharedCats(columns) {
			const sets = [];
			for (let i = 0; i < columns.length; i++) {
				const cats = columns[i].cats;
				if (!cats || !cats.length || columns[i].placeholder) {
					return null;
				}
				sets.push(
					cats.map(function (cat) {
						return cat.id;
					})
				);
			}
			if (!sets.length) {
				return [];
			}
			return sets.reduce(function (a, b) {
				return a.filter(function (id) {
					return b.indexOf(id) !== -1;
				});
			});
		},
		categoryLabel() {
			const shared = this.sharedCats(this.columns);
			if (shared && shared.length) {
				const first = this.columns[0].cats.filter(function (cat) {
					return cat.id === shared[0];
				})[0];
				return first ? first.name : '';
			}
			if (this.columns.length > 1 && shared && !shared.length) {
				return '';
			}
			const cats = this.columns.length ? this.columns[0].cats : [];
			return cats && cats.length ? cats[0].name : '';
		},
		reconcileScope() {
			if (cfg.scope === 'any' || this.columns.length < 2) {
				return;
			}
			const unknown = Store.items.some(function (item) {
				return !item.cats;
			});
			if (!unknown) {
				Store.items.forEach(function (item) {
					const data = Catalog.get(item.id);
					if (data && data.cats && !data.placeholder) {
						item.cats = data.cats.map(function (cat) {
							return toId(cat.id);
						});
					}
				});
				Store.save();
				return;
			}
			const shared = this.sharedCats(this.columns);
			if (shared === null || shared.length) {
				return;
			}
			const newestIndex =
				cfg.adding_order === 'prepend' ? 0 : Store.items.length - 1;
			const newest = Store.items[newestIndex];
			if (cfg.scope === 'strict') {
				Store.remove(itemKey(newest));
				this.render();
				this.notice(
					txt(
						'scope_blocked',
						'Only products from the same category can be compared.'
					),
					'error'
				);
				return;
			}
			if (
				window.confirm(
					txt(
						'type_mismatch',
						'These products are in different categories. Replace the current list?'
					)
				)
			) {
				Store.replace([newest]);
				this.render();
				Catalog.ensure(Store.ids());
			} else {
				Store.remove(itemKey(newest));
				this.render();
			}
		},
		pruneUnavailable(ids) {
			let removed = false;
			(ids || []).forEach(function (id) {
				if (Store.removeProduct(id)) {
					removed = true;
				}
			});
			if (removed) {
				this.notice(
					txt('unavailable', 'This product is no longer available.'),
					'info'
				);
			}
		},
		/* ---------- rendering ---------- */
		countText() {
			return fill(stickyCfg.count_text || '{count} of {max} products', {
				count: this.columns.length,
				max: this.max,
			});
		},
		changeCount() {
			const count = Store.items.length;
			const $all = $('[data-mc-count]');
			$all.attr('data-mc-count', count).toggleClass(
				'is-zero',
				count === 0
			);
			$all.text(count);
			$(document.body).trigger('moreconvert_compare_count', [count]);
		},
		render() {
			this.ensureSurfaces();
			this.buildColumns();
			if (!guestBlocked()) {
				this.renderBar();
				if (this.popupOpen) {
					this.renderPopup();
				}
				if (this.sidebarOpen) {
					this.renderSidebar();
				}
			}
			this.renderList();
			this.syncButtons();
			this.changeCount();
			this.restoreSelections();
			this.applyFilter(this.filterSlug);
			$(document.body).trigger('moreconvert_compare_changed', [
				Store.items.length,
			]);
		},
		barClasses() {
			const classes = ['mc-compare-bar'];
			if (barCfg.bubble) {
				classes.push('mc-compare-bar--bubble');
			}
			if (barCfg.position === 'top') {
				classes.push('mc-compare-bar--top');
			}
			if (barCfg.align === 'left') {
				classes.push('mc-compare-bar--left');
			}
			$(document.body).trigger('moreconvert_compare_bar_class', [
				classes,
			]);
			return classes.join(' ');
		},
		barIsHidden() {
			return !!this.barHidden && (this.popupOpen || this.sidebarOpen);
		},
		renderBar() {
			const self = this;
			if (guestBlocked() || !this.columns.length) {
				if (this.$bar) {
					this.$bar.remove();
					this.$bar = null;
					this._barKey = '';
				}
				this.syncBarHeight();
				return;
			}
			const surfaceOpen = this.popupOpen || this.sidebarOpen;
			const hidden = this.barIsHidden();
			const expanded = this.barExpanded || surfaceOpen;
			const key = [
				barCfg.bubble ? 1 : 0,
				expanded ? 1 : 0,
				this.popupOpen ? 1 : 0,
				hidden ? 1 : 0,
				barCfg.position || 'bottom',
				barCfg.align || 'right',
			].join('|');
			const colors = barCfg.colors || {};
			const data = {
				root_class: this.barClasses(),
				bg: colors.bg || '',
				btn: colors.btn || '',
				title: stickyCfg.title || 'Comparison list',
				bubble: !!barCfg.bubble,
				expanded,
				hidden,
				collapsible: (!!barCfg.bubble && expanded) || surfaceOpen,
				popup_open: this.popupOpen,
				count: this.columns.length,
				compare_text: stickyCfg.compare_text || 'Compare now',
				clear_text: stickyCfg.clear_text || 'Clear list',
				share_text: txt('share', 'Share comparison'),
				search_text: txt('search_add', 'Add a product'),
				print_text: txt('print', 'Print comparison'),
				show_clear: stickyCfg.clear !== false,
				show_share: !!shareCfg.enabled,
				show_search: barCfg.search_button !== false,
				show_print: !!barCfg.print,
			};
			if (
				!this.$bar ||
				!$.contains(document.body, this.$bar[0]) ||
				this._barKey !== key
			) {
				if (this.$bar) {
					this.$bar.remove();
				}
				this.scope().append(
					this.t('moreconvert-compare-sticky-bar-template')(data)
				);
				this.$bar = $('.mc-compare-bar');
				this._barKey = key;
			}
			if (!hidden) {
				const $items = this.$bar.find('.mc-compare-bar__items').empty();
				this.columns.forEach(function (column) {
					$items.append(
						self.t('moreconvert-compare-sticky-item-template')({
							item: column,
							thumbnails: stickyCfg.thumbnails !== false,
							draggable:
								barCfg.reorder !== false ? 'true' : 'false',
							remove_label: txt(
								'remove',
								'Remove from comparison'
							),
							tip_text: columnTip(column),
							pending_title: txt(
								'pending',
								'Choose options to fill this value'
							),
						})
					);
				});
				this.$bar
					.find('.mc-compare-bar__compare')
					.attr('aria-expanded', this.popupOpen ? 'true' : 'false');
			}
			this.buildFilter();
			this.changeCount();
			this.syncBarHeight();
		},
		syncBarHeight() {
			const root = document.documentElement;
			const hasBar = this.$bar && this.$bar.length && !this.barIsHidden();
			if (barCfg.position === 'top') {
				/* getBoundingClientRect already includes the admin-bar offset. */
				const bottom = hasBar
					? this.$bar[0].getBoundingClientRect().bottom
					: 0;
				root.style.setProperty(
					'--mc-bar-top',
					Math.max(0, bottom) + 'px'
				);
				root.style.setProperty('--mc-bar-bottom', '0px');
			} else {
				root.style.setProperty('--mc-bar-top', '0px');
				root.style.setProperty(
					'--mc-bar-bottom',
					(hasBar ? this.$bar.outerHeight() : 0) + 'px'
				);
			}
			this.syncTableHeight();
		},
		/* The table scrollport must breathe with the bar: hiding the dock gives the
		 * table the reclaimed viewport, exactly like the grid layout. */
		syncTableHeight() {
			const $popup = $('.moreconvert-compare-popup');
			if (
				!$popup.length ||
				!this.popupOpen ||
				this.layout() !== 'table'
			) {
				return;
			}
			const $container = $popup.find('.moreconvert-compare-container');
			const $scroll = $popup.find('.mc-compare-table-scroll');
			if (
				!$container.length ||
				!$scroll.length ||
				!$container[0].clientHeight
			) {
				return;
			}
			const container = $container[0];
			const offsetTop =
				$scroll[0].getBoundingClientRect().top -
				container.getBoundingClientRect().top +
				container.scrollTop;
			const pad =
				parseFloat(window.getComputedStyle(container).paddingBottom) ||
				0;
			const reserve = this.barIsHidden()
				? 44
				: 0; /* keep the restore pill clear of the last row */
			const max = Math.floor(
				container.clientHeight - offsetTop - pad - reserve
			);
			$scroll[0].style.maxHeight = Math.max(160, max) + 'px';
			const $table = $scroll.find('table.mc-compare-table');
			if ($table.length) {
				const $group = $table.find('tr.mc-group-row');
				$table[0].style.setProperty(
					'--mc-group-h',
					($group.length
						? Math.ceil($group[0].getBoundingClientRect().height)
						: 0) + 'px'
				);
			}
		},
		pulseBar() {
			if (!this.$bar || !this.$bar.length) {
				return;
			}
			const $bar = this.$bar;
			$bar.removeClass('is-pulse');
			window.setTimeout(function () {
				$bar.addClass('is-pulse');
			}, 20);
			window.setTimeout(function () {
				$bar.removeClass('is-pulse');
			}, 950);
		},
		cardData(column, removable, opts) {
			opts = opts || {};
			const uiEnabled =
				typeof opts.variation_ui === 'boolean'
					? opts.variation_ui
					: variationUIEnabled();
			const editable = variationEditable(column, uiEnabled);
			const locked = uiEnabled && variationLocked(column);
			const inline =
				editable &&
				VARIATION_STYLE === 'inline' &&
				!opts.variation_in_row;
			const chip =
				!inline &&
				!opts.variation_in_row &&
				!!column.has_variations &&
				(editable || locked);
			return {
				column,
				removable: removable !== false,
				add_to_cart_text: txt('add_to_cart', 'Add to Cart'),
				pending_label: txt(
					'pending',
					'Choose options to fill this value'
				),
				view_product_text: txt('view_product', 'View product'),
				variation_inline: inline,
				variation_chip: chip,
				variation_locked: locked,
				variation_chip_text: variationChipText(column),
				variation_chip_html: chip
					? variationChipHTML(
							column.key,
							variationChipText(column),
							locked
						)
					: '',
				variation_offsite:
					!!column.has_variations &&
					!inline &&
					!chip &&
					column.selection_state !== 'complete',
			};
		},
		addSlotHTML() {
			return this.t('moreconvert-compare-add-button-template')({
				select_product_text: txt('select_product', 'Select a Product'),
			});
		},
		/* Shared column context for the specs-row template: grid strips,
		 * the list surface and incremental patches all render through it. */
		gridContext(columns) {
			return {
				col_classes: columns.map(function (column) {
					return column.col_class || colClass(column);
				}),
				col_keys: columns.map(function (column) {
					return column.key;
				}),
				empty_cells: columns.length < this.max ? [''] : [],
				pending_label: txt(
					'pending',
					'Choose options to fill this value'
				),
			};
		},
		specsRowHTML(row, context) {
			return this.t('moreconvert-compare-add-attribute-template')(
				$.extend({ row }, context)
			);
		},
		renderTable($holder, columns, rows, opts) {
			const self = this;
			opts = opts || {};
			const showLabel = opts.show_label !== false;
			const addSlot = !!opts.add_slot && columns.length < this.max;
			const minColumns = parseInt(opts.min_columns, 10) || 0;
			const placeholders = [];
			const filled = columns.length + (addSlot ? 1 : 0);
			for (let i = filled; i < minColumns; i++) {
				placeholders.push('');
			}
			let tableClass = '';
			if (opts.freeze_row !== false && tableCfg.freeze_row !== false) {
				tableClass += ' mc-table--freeze-row';
			}
			if (
				opts.freeze_column !== false &&
				tableCfg.freeze_column !== false
			) {
				tableClass += ' mc-table--freeze-col';
			}
			/* Grid parity: frozen head carries only title + remove; every product
			 * fact lives in the scrollable body, exactly like the grid strips. */
			const fields = opts.fields || FIELDS;
			const variationRow = this.tableVariationRow(columns, fields);
			const bodyRows = [];
			let variationInserted = false;
			this.tableFactRows(columns, fields).forEach(function (row) {
				if (
					variationRow &&
					!variationInserted &&
					row.key === 'mc_product_add_to_cart'
				) {
					bodyRows.push(variationRow);
					variationInserted = true;
				}
				bodyRows.push(row);
			});
			if (variationRow && !variationInserted) {
				bodyRows.push(variationRow);
			}
			rows.forEach(function (row) {
				bodyRows.push({
					key: row.key,
					label: row.label,
					highlight: row.highlight,
					row_class: '',
					cells: columns.map(function (column, index) {
						return {
							key: column.key,
							col_class: column.col_class || colClass(column),
							value: row.values[index] || '',
							pending: !!row.pending[index],
						};
					}),
				});
			});
			const payload = {
				scroll_class:
					opts.scrollbar !== false && tableCfg.scrollbar !== false
						? 'mc-scroll-custom'
						: '',
				table_class: tableClass,
				show_label: showLabel,
				label_head: txt('specifications', 'Specifications'),
				pending_label: txt(
					'pending',
					'Choose options to fill this value'
				),
				add_slot_html: addSlot ? this.addSlotHTML() : '',
				placeholders,
				groups: this.columnGroups(columns, addSlot, placeholders),
				columns: columns.map(function (column) {
					return {
						key: column.key,
						id: column.id,
						col_class: column.col_class || colClass(column),
						head_html: self.t(
							'moreconvert-compare-grid-head-template'
						)({
							column,
							removable: opts.removable,
							subtitle: true,
						}),
					};
				}),
				rows_html: bodyRows
					.map(function (row) {
						return self.tableRowHTML(
							row,
							columns,
							showLabel,
							addSlot,
							placeholders.length
						);
					})
					.join(''),
			};
			$holder.html(this.t('moreconvert-compare-table-template')(payload));
			$holder.find('table.mc-compare-table').each(function () {
				const $group = $(this).find('tr.mc-group-row');
				this.style.setProperty(
					'--mc-group-h',
					($group.length
						? Math.ceil($group[0].getBoundingClientRect().height)
						: 0) + 'px'
				);
			});
			this.restoreSelectionsIn($holder, columns);
		},
		tableVariationRow(columns, fields) {
			fields = fields || FIELDS;
			const uiEnabled = fields.indexOf('variations_p') !== -1;
			if (!uiEnabled || !variationInComparison()) {
				return null;
			}
			if (
				!columns.some(function (entry) {
					return !!entry.has_variations && !!entry.html_variations;
				})
			) {
				return null;
			}
			return {
				key: 'mc_variation',
				label: txt('variation_row', 'Variation'),
				highlight: false,
				is_variation: true,
				row_class: 'mc-variation-row',
				cells: columns.map(function (column) {
					const editable = variationEditable(column, uiEnabled);
					const locked = variationLocked(column);
					const selectable =
						!!column.html_variations && (editable || locked);
					return {
						key: column.key,
						col_class: column.col_class || colClass(column),
						value: selectable
							? variationChipHTML(
									column.key,
									variationChipText(column),
									locked
								)
							: '',
						pending: false,
					};
				}),
			};
		},
		/* Single source of truth for the card-level product facts. Field_Service
		 * never ships them in values[], so the grid strips, the table fact rows and
		 * the printout all derive their sections from this one definition. */
		productSections(surface, fields) {
			fields = fields || FIELDS;
			const all = [
				{
					key: 'image',
					section: 'image',
					label: txt('image', 'Image'),
					grid: true,
					table: true,
					print: true,
				},
				{
					key: 'price',
					section: 'price',
					label: txt('price', 'Price'),
					grid: true,
					table: true,
					print: true,
				},
				{
					key: 'stock',
					section: 'stock',
					label: txt('stock', 'Stock'),
					grid: true,
					table: true,
					print: true,
				},
				{
					key: 'sku',
					section: 'sku',
					label: txt('sku', 'SKU'),
					grid: true,
					table: true,
					print: true,
				},
				// The table and the printout render the variation row separately.
				{
					key: 'variations',
					section: 'variations_p',
					label: txt('variation_row', 'Variation'),
					grid: true,
					table: false,
					print: false,
				},
				{
					key: 'add_to_cart',
					section: 'add_to_cart',
					label: txt('add_to_cart', 'Add to Cart'),
					grid: true,
					table: true,
					print: false,
				},
			];
			return all.filter(function (meta) {
				return !!meta[surface] && fields.indexOf(meta.section) !== -1;
			});
		},
		/* Shared "does this section render at all?" rule. values may be omitted:
		 * they are then computed from the live columns. */
		sectionVisible(meta, columns, values) {
			const self = this;
			if (meta.key === 'variations') {
				return columns.some(function (column) {
					return column.has_variations;
				});
			}
			if (meta.key === 'image' || meta.key === 'add_to_cart') {
				return true;
			}
			if (!values) {
				values = columns.map(function (column) {
					return self.productCellHTML(column, meta.key);
				});
			}
			return !values.every(function (value) {
				return value === '';
			});
		},
		tableFactRows(columns, fields) {
			fields = fields || FIELDS;
			const self = this;
			const out = [];
			this.productSections('table', fields).forEach(function (meta) {
				const values = columns.map(function (column) {
					return self.productCellHTML(column, meta.key);
				});
				if (!self.sectionVisible(meta, columns, values)) {
					return;
				}
				out.push({
					key: 'mc_product_' + meta.key,
					label: meta.label,
					highlight: false,
					row_class: 'mc-product-row mc-product-row--' + meta.key,
					cells: columns.map(function (column, index) {
						return {
							key: column.key,
							col_class: column.col_class || colClass(column),
							value: values[index],
							pending: false,
						};
					}),
				});
			});
			return out;
		},
		renderPopup() {
			const self = this;
			const $popup = $('.moreconvert-compare-popup');
			const layout = this.layout();
			$popup
				.toggleClass('is-table', layout === 'table')
				.toggleClass('is-grid', layout !== 'table');
			$popup
				.find('.moreconvert-compare-type-name')
				.text(this.categoryLabel());
			$popup
				.find('.moreconvert-compare-toolbar-count')
				.text(
					this.countText() +
						(this.sameParentOnly()
							? ' · ' +
								txt(
									'variation_same_parent',
									'Comparing variations of the same product. Identical rows are hidden.'
								)
							: '')
				);
			$popup
				.find('.moreconvert-compare-share-button')
				.toggle(!!shareCfg.enabled);
			$popup
				.find('.moreconvert-compare-prefs-button')
				.toggle(!!tableCfg.prefs_enabled);
			$popup
				.find('.moreconvert-compare-print-button')
				.toggle(!!barCfg.print);
			this.buildFilter();
			const $grid = $popup.find('.moreconvert-compare-grid-layout');
			const $tableHolder = $popup.find(
				'.moreconvert-compare-table-holder'
			);
			if (layout === 'table') {
				$popup.find('.mc-compare-body-carousel').hide();
				$grid.empty();
				$popup.find('.moreconvert-compare-specs-container').hide();
				$tableHolder.show();
				this.renderTable($tableHolder, this.columns, this.rows, {
					show_label: true,
					min_columns: tableCfg.min_columns || 3,
					add_slot: true,
					removable: true,
				});
			} else {
				$tableHolder.hide().empty();
				$popup.find('.moreconvert-compare-specs-container').show();
				$popup.find('.mc-compare-body-carousel').show();
				$grid.show().empty();
				this.columns.forEach(function (column) {
					$grid.append(
						self.t('moreconvert-compare-grid-head-template')({
							column,
						})
					);
				});
				if (this.columns.length < this.max) {
					$grid.append(this.addSlotHTML());
				}
				this.renderProductRows();
				this.renderSpecs();
				this.bindCarousel($popup, $grid);
			}
			this.restoreSelections();
			this.applyFilter(this.filterSlug);
			window.requestAnimationFrame(function () {
				self.syncTableHeight();
			});
		},
		renderProductRows() {
			const self = this;
			const $holder = $('.moreconvert-compare-products-rows');
			if (!$holder.length) {
				return;
			}
			$holder.empty();
			if (!this.columns.length) {
				return;
			}
			const context = this.gridContext(this.columns);
			this.productSections('grid').forEach(function (meta) {
				const values = self.columns.map(function (column) {
					return self.productCellHTML(column, meta.key);
				});
				if (!self.sectionVisible(meta, self.columns, values)) {
					return;
				}
				$holder.append(
					self.specsRowHTML(
						{
							key: 'mc_product_' + meta.key,
							label: meta.label,
							highlight: false,
							values,
							pending: [],
						},
						context
					)
				);
			});
		},
		productCellHTML(column, kind) {
			if (kind === 'image') {
				if (!column.image) {
					return '';
				}
				const img =
					'<img class="moreconvert-compare-product-image" src="' +
					esc(column.image) +
					'"' +
					(column.image_srcset
						? ' srcset="' +
							esc(column.image_srcset) +
							'" sizes="(max-width: 600px) 45vw, 220px"'
						: '') +
					' loading="lazy" decoding="async" alt="' +
					esc(column.title) +
					'" />';
				return column.link_href
					? '<a href="' +
							esc(column.link_href) +
							'" target="' +
							esc(column.link_target) +
							'" rel="' +
							esc(column.link_rel) +
							'" class="moreconvert-compare-product-link">' +
							img +
							'</a>'
					: img;
			}
			if (kind === 'price') {
				return column.price_html
					? '<div class="moreconvert-compare-price-text">' +
							column.price_html +
							'</div>'
					: '';
			}
			if (kind === 'stock') {
				return column.stock_html || '';
			}
			if (kind === 'sku') {
				return column.sku ? esc(column.sku) : '';
			}
			if (kind === 'variations') {
				if (!column.has_variations) {
					return '';
				}
				const data = this.cardData(column, false);
				let inner;
				if (data.variation_inline && column.html_variations) {
					inner = column.html_variations;
				} else if (data.variation_chip) {
					inner = variationChipHTML(
						column.key,
						data.variation_chip_text,
						data.variation_locked
					);
				} else {
					inner =
						'<span class="mc-variation-chip is-locked">' +
						esc(variationChipText(column)) +
						'</span>';
				}
				let html =
					'<div class="moreconvert-compare-product-card mc-grid-variation-card" data-mc-key="' +
					esc(column.key) +
					'">' +
					'<div class="moreconvert-compare-variation-holder">' +
					inner +
					'</div>';
				if (column.selection_message) {
					html +=
						'<div class="moreconvert-compare-selection-state moreconvert-compare-selection-' +
						esc(column.selection_state) +
						'">' +
						esc(column.selection_message) +
						'</div>';
				}
				return html + '</div>';
			}
			if (kind === 'add_to_cart') {
				const data = this.cardData(column, false);
				const pendingLabel = txt(
					'pending',
					'Choose options to fill this value'
				);
				const incomplete =
					column.has_variations &&
					column.selection_state !== 'complete';
				if (
					incomplete &&
					column.url &&
					(data.variation_offsite || !column.html_variations)
				) {
					return (
						'<a class="moreconvert-compare-add-to-cart-button button" href="' +
						esc(column.url) +
						'">' +
						esc(txt('view_product', 'View product')) +
						'</a>'
					);
				}
				return (
					'<button type="button" class="moreconvert-compare-add-to-cart-button button" data-mc-key="' +
					esc(column.key) +
					'"' +
					(!column.is_purchasable || incomplete ? ' disabled' : '') +
					(incomplete ? ' title="' + esc(pendingLabel) + '"' : '') +
					'>' +
					esc(txt('add_to_cart', 'Add to Cart')) +
					'</button>'
				);
			}
			return '';
		},
		renderSpecs() {
			if (!this.rows.length) {
				$(
					'.moreconvert-compare-popup .moreconvert-compare-specs-title'
				).hide();
				return;
			}
			const self = this;
			const $specs = $(
				'.moreconvert-compare-popup .moreconvert-compare-specs-content'
			).empty();
			$(
				'.moreconvert-compare-popup .moreconvert-compare-specs-title'
			).show();
			const context = this.gridContext(this.columns);
			this.rows.forEach(function (row) {
				$specs.append(self.specsRowHTML(row, context));
			});
		},
		/* ---------- Horizontal carousel (cards + specs stay in sync) ---------- */
		carouselStep($grid) {
			const $first = $grid.children().first();
			return $first.length
				? $first[0].getBoundingClientRect().width
				: $grid[0].clientWidth / 2;
		},
		carouselScroll($grid, dir) {
			if (!$grid || !$grid.length) {
				return;
			}
			const rtl = document.documentElement.dir === 'rtl';
			const reduce =
				window.matchMedia &&
				window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			$grid[0].scrollBy({
				left: this.carouselStep($grid) * dir * (rtl ? -1 : 1),
				behavior: reduce ? 'auto' : 'smooth',
			});
		},
		updateCarousels() {
			const head = $(
				'.moreconvert-compare-popup .moreconvert-compare-sticky-header'
			)[0];
			if (head && head.offsetHeight) {
				document.documentElement.style.setProperty(
					'--mc-head-h',
					head.offsetHeight + 'px'
				);
			}
			$('.mc-compare-carousel').each(function () {
				const grid = $(this).find(
					'.moreconvert-compare-grid-layout, .moreconvert-compare-specs-grid'
				)[0];
				if (!grid) {
					return;
				}
				const max = grid.scrollWidth - grid.clientWidth;
				const pos = Math.abs(grid.scrollLeft);
				$(this)
					.find('.mc-carousel-prev')
					.prop('hidden', max <= 2)
					.prop('disabled', pos <= 2);
				$(this)
					.find('.mc-carousel-next')
					.prop('hidden', max <= 2)
					.prop('disabled', pos >= max - 2);
			});
		},
		bindCarousel($scope, $grid) {
			const self = this;
			const $all = $grid.add(
				$scope.find('.moreconvert-compare-specs-grid')
			);
			$all.off('.mccar');
			let lock = false;
			let idle = null;
			$all.on('scroll.mccar', function () {
				const source = this;
				self.updateCarousels();
				if (lock) {
					return;
				}
				lock = true;
				window.clearTimeout(idle);
				$all.each(function () {
					if (this === source) {
						return;
					}
					// Disable snap on receivers so they mirror the exact offset.
					this.classList.add('mc-no-snap');
					this.scrollLeft = source.scrollLeft;
				});
				window.requestAnimationFrame(function () {
					lock = false;
				});
				idle = window.setTimeout(function () {
					$all.each(function () {
						this.classList.remove('mc-no-snap');
					});
				}, 140);
			});
			this.updateCarousels();
		},
		restoreSelectionsIn($scope, columns) {
			const self = this;
			columns.forEach(function (column) {
				const $card = $scope.find(
					'.moreconvert-compare-product-card[data-mc-key="' +
						column.key +
						'"]'
				);
				if ($card.length) {
					self.restoreIn($card, column);
				}
			});
		},
		restoreIn($scope, column) {
			if (!column.has_variations) {
				return;
			}
			const attrs = column.selected_attributes || {};
			Object.keys(attrs).forEach(function (key) {
				let $sel = $scope.find(
					'select[data-attribute_name="' + key + '"]'
				);
				if (!$sel.length) {
					$sel = $scope.find(
						'select[name="' +
							key +
							'"], select[name^="' +
							key +
							'_"]'
					);
				}
				$sel.val(attrs[key]);
			});
			const $combo = $scope.find('.mc-variation-combination');
			if ($combo.length) {
				$combo.val(
					column.variation_id ? String(column.variation_id) : ''
				);
			}
		},
		restoreSelections() {
			const $store = $(
				'.moreconvert-compare-popup, .mc-compare-sidebar, [data-mc-list]'
			);
			this.restoreSelectionsIn($store, this.columns);
			const self = this;
			this.quick.forEach(function (surface) {
				self.restoreSelectionsIn(surface.$el, surface.columns);
			});
		},
		syncButtons() {
			const blocked = guestBlocked();
			$('.moreconvert-compare-button').each(function () {
				const $button = $(this);
				const id = toId($button.attr('data-product-id'));
				let inList = false;
				if (VARIATION_UNIT === 'variation') {
					const picked = variationFromProduct()
						? readSingleSelection($button)
						: null;
					const vid = picked ? toId(picked.vid) : 0;
					inList =
						Store.hasKey(id + ':' + vid) ||
						(!!vid && Store.hasKey(id + ':0'));
				} else {
					inList = Store.hasProduct(id);
				}
				const $label = $button.find('.moreconvert-compare-text');
				if ($label.length) {
					if (typeof $button.data('mc-label') === 'undefined') {
						$button.data('mc-label', $label.text());
					}
					const addedText =
						$button.attr('data-text-added') ||
						txt('in_compare', 'View comparison');
					$label.text(inList ? addedText : $button.data('mc-label'));
				}
				$button
					.toggleClass('is-in-compare', inList)
					.attr('aria-pressed', inList ? 'true' : 'false');
				if (blocked) {
					$button
						.prop('disabled', true)
						.attr('aria-disabled', 'true')
						.attr(
							'title',
							txt(
								'need_login',
								'Please log in to compare products.'
							)
						);
				} else {
					$button.prop('disabled', false).removeAttr('aria-disabled');
					if (
						$button.attr('title') ===
						txt('need_login', 'Please log in to compare products.')
					) {
						$button.removeAttr('title');
					}
				}
			});
		},
		flash(key) {
			const $targets = $('[data-mc-key="' + String(key) + '"]').filter(
				'.mc-compare-bar__item, .moreconvert-compare-product-card, .mc-grid-head-cell'
			);
			$targets.addClass('is-added');
			window.setTimeout(function () {
				$targets.removeClass('is-added');
			}, 900);
		},
		/* ---------- sidebar ---------- */
		renderSidebar() {
			const self = this;
			if (!sidebarCfg.enabled || guestBlocked()) {
				return;
			}
			if (!$('.mc-compare-sidebar').length) {
				this.scope().append(
					this.t('moreconvert-compare-sidebar-template')({
						root_class:
							sidebarCfg.position === 'left'
								? 'mc-compare-sidebar--left'
								: '',
						width: sidebarCfg.width || '',
						title: txt('sidebar_title', 'Your comparison'),
						count: Store.items.length,
						compare_text: stickyCfg.compare_text || 'Compare now',
						continue_text: txt(
							'continue_shopping',
							'Continue shopping'
						),
					})
				);
			}
			const $sidebar = $('.mc-compare-sidebar');
			const $body = $sidebar.find('.mc-compare-sidebar__body');
			const scroll = $body.scrollTop();
			$body.empty();
			if (!this.columns.length) {
				$body.append(
					$('<div class="moreconvert-compare-message"></div>').text(
						txt('list_empty', 'Your comparison list is empty.')
					)
				);
			} else {
				this.columns.forEach(function (column) {
					$body.append(
						self.t('moreconvert-compare-sidebar-item-template')(
							$.extend(
								{},
								self.cardData(column, true, {
									variation_ui:
										sidebarCfg.variations !== false,
								}),
								{
									show_add_to_cart:
										sidebarCfg.add_to_cart !== false,
									show_variations:
										sidebarCfg.variations !== false,
									show_stock: sidebarCfg.stock !== false,
									show_price: sidebarCfg.price !== false,
								}
							)
						)
					);
				});
			}
			$body.scrollTop(scroll);
			this.restoreSelectionsIn($sidebar, this.columns);
			this.changeCount();
		},
		openSidebar() {
			if (!sidebarCfg.enabled || guestBlocked()) {
				return;
			}
			if (this.popupOpen) {
				this.popupOpen = false;
				$('.moreconvert-compare-popup').hide();
			}
			this._sidebarReturnFocus = activeElement();
			this.sidebarOpen = true;
			this.barExpanded = true;
			this.barHidden = false;
			this.renderSidebar();
			const $sidebar = $('.mc-compare-sidebar');
			$sidebar.addClass('is-open');
			this.lockScroll();
			this.renderBar();
			$(document.body).trigger('moreconvert_compare_sidebar_open');
			window.setTimeout(function () {
				$sidebar.find('.mc-compare-sidebar__close').trigger('focus');
			}, 140);
			Catalog.ensure(Store.ids());
		},
		closeSidebar() {
			if (!this.sidebarOpen) {
				return;
			}
			this.sidebarOpen = false;
			this.barHidden = false;
			const $sidebar = $('.mc-compare-sidebar');
			$sidebar.removeClass('is-open');
			window.setTimeout(function () {
				if (!App.sidebarOpen) {
					$sidebar.remove();
				}
			}, 300);
			if (!this.anyModalOpen()) {
				this.unlockScroll();
			}
			if (barCfg.hide_closed) {
				this.barExpanded = false;
			}
			this.renderBar();
			$(document.body).trigger('moreconvert_compare_sidebar_close');
			if (
				this._sidebarReturnFocus &&
				document.contains(this._sidebarReturnFocus)
			) {
				$(this._sidebarReturnFocus).trigger('focus');
			}
			this._sidebarReturnFocus = null;
		},
		/* ---------- list surface (My Account / shortcode) ---------- */
		renderList() {
			const self = this;
			$('[data-mc-list]').each(function () {
				const $el = $(this);
				if (guestBlocked()) {
					$el.html(
						$(
							'<div class="moreconvert-compare-message"></div>'
						).text(
							txt(
								'need_login',
								'Please log in to compare products.'
							)
						)
					);
					return;
				}
				if (!self.columns.length) {
					$el.html(
						$(
							'<div class="moreconvert-compare-message"></div>'
						).text(
							txt('list_empty', 'Your comparison list is empty.')
						)
					);
					return;
				}
				const hint = self.sameParentOnly()
					? $('<div class="mc-compare-mode-hint"></div>').text(
							txt(
								'variation_same_parent',
								'Comparing variations of the same product. Identical rows are hidden.'
							)
						)
					: null;
				if (self.layout() === 'table') {
					self.renderTable($el, self.columns, self.rows, {
						show_label: true,
						min_columns: tableCfg.min_columns || 3,
						add_slot: true,
						removable: true,
					});
					if (hint) {
						$el.prepend(hint);
					}
					return;
				}
				const $carousel = $('<div class="mc-compare-carousel"></div>');
				const $prev = $(
					'<button type="button" class="mc-carousel-nav mc-carousel-prev" hidden></button>'
				)
					.attr(
						'aria-label',
						txt('carousel_prev', 'Previous products')
					)
					.html('&lsaquo;');
				const $next = $(
					'<button type="button" class="mc-carousel-nav mc-carousel-next" hidden></button>'
				)
					.attr('aria-label', txt('carousel_next', 'Next products'))
					.html('&rsaquo;');
				const $grid = $(
					'<div class="moreconvert-compare-grid-layout moreconvert-compare-list-grid" tabindex="0"></div>'
				).attr(
					'aria-label',
					txt(
						'carousel_hint',
						'Compared products, scroll horizontally'
					)
				);
				self.columns.forEach(function (column) {
					$grid.append(
						self.t('moreconvert-compare-product-card-template')(
							self.cardData(column, true)
						)
					);
				});
				if (self.columns.length < self.max) {
					$grid.append(self.addSlotHTML());
				}
				$carousel.append($prev).append($grid).append($next);
				const $specs = $(
					'<div class="moreconvert-compare-specs-content moreconvert-compare-list-specs"></div>'
				);
				const context = self.gridContext(self.columns);
				self.rows.forEach(function (row) {
					$specs.append(self.specsRowHTML(row, context));
				});
				$el.empty();
				if (hint) {
					$el.append(hint);
				}
				$el.append($carousel).append($specs);
				self.restoreSelectionsIn($el, self.columns);
				self.bindCarousel($el, $grid);
			});
		},
		/* ---------- quick related-products tables ---------- */
		initQuick() {
			const self = this;
			$('[data-mc-quick]').each(function (index) {
				const el = this;
				const ids = String($(el).attr('data-mc-quick') || '')
					.split(',')
					.map(toId)
					.filter(function (id) {
						return id > 0;
					});
				if (ids.length < 2) {
					return;
				}
				const surface = {
					key: 'quick' + index,
					el,
					$el: $(el),
					label: $(el).attr('data-mc-quick-label') === '1',
					items: ids.map(function (id) {
						return { id, vid: 0, attrs: {}, cats: null };
					}),
					columns: [],
					rows: [],
				};
				self.quick.push(surface);
				self.renderQuickSurface(surface);
				Catalog.ensure(ids).then(function () {
					self.renderQuickSurface(surface);
					surface.items.forEach(function (item) {
						self.prefetchVariations(item.id, surface.key);
					});
				});
			});
		},
		quickSurface(el) {
			return (
				this.quick.filter(function (surface) {
					return surface.el === el;
				})[0] || null
			);
		},
		/* Local column models only: the visitor Store is never touched here. */
		buildQuickSurface(surface) {
			const self = this;
			surface.columns = surface.items.map(function (item) {
				const column = clone(self.baseProduct(item.id));
				if (column.quick_values) {
					column.values = column.quick_values;
				}
				column.key = itemKey(item);
				return self.decorate(
					self.applySelection(column, item, surface.key)
				);
			});
			const quickTools = Prefs.defaults().tools;
			surface.rows = this.buildRows(surface.columns, {
				usePrefs: false,
				tools: {
					only_diff: !!quickTools.only_diff,
					highlight: !!quickTools.highlight,
					show_empty: !!quickTools.show_empty,
				},
			});
		},
		renderQuickSurface(surface) {
			const $holder = surface.$el.find('.mc-compare-quick__table');
			if (!$holder.length) {
				return;
			}
			surface.items = surface.items.filter(function (item) {
				const entry = Catalog.entries[item.id];
				return !(entry && entry.data === null);
			});
			if (!surface.items.length) {
				surface.$el.hide();
				return;
			}
			surface.$el.show();
			if (guestBlocked()) {
				$holder.html(
					$('<div class="moreconvert-compare-message"></div>').text(
						txt('need_login', 'Please log in to compare products.')
					)
				);
				return;
			}
			this.buildQuickSurface(surface);
			this.renderTable($holder, surface.columns, surface.rows, {
				show_label: surface.label,
				min_columns: 0,
				add_slot: false,
				removable: false,
				fields: QUICK_FIELDS,
			});
		},
		renderQuick() {
			const self = this;
			this.quick.forEach(function (surface) {
				self.renderQuickSurface(surface);
			});
		},
		refreshQuickColumn(surfaceKey) {
			const surface = this.quickByKey(surfaceKey);
			if (surface) {
				this.renderQuickSurface(surface);
			}
		},
		setQuickVariation(surfaceKey, key, picked) {
			const surface = this.quickByKey(surfaceKey);
			if (!surface) {
				return;
			}
			key = String(key || '');
			let index = -1;
			surface.items.forEach(function (entry, i) {
				if (itemKey(entry) === key) {
					index = i;
				}
			});
			if (index < 0) {
				return;
			}
			const item = surface.items[index];
			const next = this.resolvePicked(item.id, picked);
			const nextItem = {
				id: item.id,
				vid: next.vid,
				attrs: next.attrs,
				cats: item.cats,
			};
			surface.items[index] = nextItem;
			if (itemKey(nextItem) !== key) {
				// The column identity changed (variation-unit mode): rebuild the table.
				this.renderQuickSurface(surface);
				return;
			}
			this.buildQuickSurface(surface);
			const column = findColumn(surface.columns, key);
			if (column) {
				this.patchTableDOM(
					column,
					surface.columns,
					surface.rows,
					surface.$el,
					QUICK_FIELDS
				);
			}
			this.restoreSelectionsIn(surface.$el, surface.columns);
		},
		changeQuickVariation(el, key, $card) {
			const surface = this.quickSurface(el);
			if (!surface) {
				return;
			}
			this.setQuickVariation(surface.key, key, readSelection($card));
		},
		/* ---------- prefs modal ---------- */
		openPrefs() {
			if (!tableCfg.prefs_enabled || guestBlocked()) {
				return;
			}
			this._prefsReturnFocus = activeElement();
			this.prefsOpen = true;
			const rows = this.allRows();
			const ordered = [];
			const fields = Prefs.get().fields;
			fields.forEach(function (key) {
				const match = rows.filter(function (row) {
					return row.key === key;
				})[0];
				if (match && ordered.indexOf(match) === -1) {
					ordered.push(match);
				}
			});
			rows.forEach(function (row) {
				if (ordered.indexOf(row) === -1) {
					ordered.push(row);
				}
			});
			const current = Prefs.get();
			$('.moreconvert-compare-prefs-wrapper').remove();
			this.scope().append(
				this.t('moreconvert-compare-prefs-template')({
					title: txt('prefs_title', 'Comparison settings'),
					show_layout: tableCfg.layout === 'user',
					layout_label: txt('prefs_layout', 'Layout'),
					layout: Prefs.layout(),
					layout_default: txt('layout_default', 'Default layout'),
					layout_grid: txt('layout_grid', 'Grid'),
					layout_table: txt('layout_table', 'Table'),
					tools_label: txt('prefs_tools', 'Tools'),
					tools: current.tools,
					only_diff_label: txt(
						'prefs_only_diff',
						'Show only differences'
					),
					highlight_label: txt(
						'prefs_highlight',
						'Highlight differences'
					),
					show_empty_label: txt(
						'prefs_show_empty',
						'Show fields without a value'
					),
					fields_label: txt('prefs_fields', 'Fields'),
					fields: ordered.map(function (row) {
						return {
							key: row.key,
							label: row.label,
							checked: Prefs.visible(row.key),
						};
					}),
					reset_text: txt('prefs_reset', 'Reset to defaults'),
					save_text: txt('prefs_save', 'Apply settings'),
				})
			);
			$('.moreconvert-compare-prefs-wrapper').fadeIn(120);
			this.lockScroll();
			window.setTimeout(function () {
				$('.moreconvert-compare-prefs-close').trigger('focus');
			}, 130);
		},
		savePrefs() {
			const fields = [];
			const hidden = [];
			$('.mc-prefs-fields li').each(function () {
				const key = String($(this).attr('data-key') || '');
				if (!key) {
					return;
				}
				if ($(this).find('.mc-prefs-field').is(':checked')) {
					fields.push(key);
				} else {
					hidden.push(key);
				}
			});
			const tools = {};
			$('.mc-prefs-tool').each(function () {
				tools[String($(this).attr('data-tool'))] =
					$(this).is(':checked');
			});
			const layout = $('.mc-prefs-layout').length
				? String($('.mc-prefs-layout').val() || 'user')
				: 'user';
			const previous = this.layout();
			Prefs.data = {
				fields,
				hidden,
				tools: {
					only_diff: !!tools.only_diff,
					highlight: !!tools.highlight,
					show_empty: !!tools.show_empty,
				},
				layout:
					layout === 'grid' || layout === 'table' ? layout : 'user',
			};
			Prefs.save();
			this.closePrefs();
			this.render();
			$(document.body).trigger('moreconvert_compare_prefs_changed', [
				Prefs.data,
			]);
			if (previous !== this.layout()) {
				$(document.body).trigger('moreconvert_compare_layout', [
					this.layout(),
				]);
			}
		},
		resetPrefs() {
			Prefs.reset();
			this.closePrefs();
			this.render();
			$(document.body).trigger('moreconvert_compare_prefs_changed', [
				null,
			]);
			$(document.body).trigger('moreconvert_compare_layout', [
				this.layout(),
			]);
		},
		closePrefs() {
			this.prefsOpen = false;
			$('.moreconvert-compare-prefs-wrapper').fadeOut(120, function () {
				$(this).remove();
			});
			if (!this.anyModalOpen()) {
				this.unlockScroll();
			}
			if (
				this._prefsReturnFocus &&
				document.contains(this._prefsReturnFocus)
			) {
				$(this._prefsReturnFocus).trigger('focus');
			}
			this._prefsReturnFocus = null;
		},
		closeSearch() {
			if (!this.searchOpen) {
				return;
			}
			window.clearTimeout(this._searchTimer);
			this._searchTimer = null;
			// Clear the flag BEFORE fadeOut: :visible stays true during the
			// animation, so unlockScroll must remain reachable here.
			this.searchOpen = false;
			$('.moreconvert-compare-add-product-popup-wrapper').fadeOut(120);
			if (this.observer) {
				this.observer.disconnect();
			}
			if (!this.anyModalOpen()) {
				this.unlockScroll();
			}
			if (
				this._searchReturnFocus &&
				document.contains(this._searchReturnFocus)
			) {
				$(this._searchReturnFocus).trigger('focus');
			}
			this._searchReturnFocus = null;
		},
		/* ---------- print ---------- */
		variationPrintRows() {
			if (
				!this.columns.some(function (column) {
					return !!column.has_variations;
				})
			) {
				return [];
			}
			return [
				{
					label: txt('variation_row', 'Variation'),
					cells: this.columns.map(function (column) {
						return column.has_variations
							? variationChipText(column) || '—'
							: '—';
					}),
				},
			];
		},
		/* Card-level facts (image, price, stock, SKU) are column properties,
		 * not specification rows: Field_Service never ships them in values[],
		 * so the printout must add them explicitly, mirroring the grid product
		 * rows and the same fields_to_show gates. */
		cardPrintRows() {
			const self = this;
			const out = [];
			this.productSections('print').forEach(function (meta) {
				const cells = self.columns.map(function (column) {
					if (meta.key === 'image') {
						// No loading="lazy": a lazy image inside a display:none container
						// may never load before window.print().
						return column.image
							? '<img src="' +
									esc(column.image) +
									'" alt="' +
									esc(column.title) +
									'" />'
							: '';
					}
					if (meta.key === 'price') {
						// wc_price HTML, already wp_kses_post'ed on the server.
						return column.price_html || '';
					}
					if (meta.key === 'stock') {
						return column.stock_html || '';
					}
					return column.sku ? esc(column.sku) : '';
				});
				if (!self.sectionVisible(meta, self.columns, cells)) {
					return;
				}
				out.push({ key: meta.key, label: meta.label, cells });
			});
			return out;
		},
		buildPrintHTML() {
			const self = this;
			let html =
				'<table class="mc-print-table"><thead><tr><th class="mc-print-lbl" scope="col"></th>';
			this.columns.forEach(function (column) {
				const suffix = column.variation_label
					? ' — ' + column.variation_label
					: '';
				html +=
					'<th scope="col">' + esc(column.title + suffix) + '</th>';
			});
			html += '</tr></thead><tbody>';
			this.cardPrintRows().forEach(function (row) {
				html +=
					'<tr><th class="mc-print-lbl" scope="row">' +
					esc(row.label) +
					'</th>';
				self.columns.forEach(function (column, index) {
					const value = row.cells[index];
					html +=
						'<td>' +
						(value || (row.key === 'image' ? '' : '—')) +
						'</td>';
				});
				html += '</tr>';
			});
			this.variationPrintRows().forEach(function (row) {
				html +=
					'<tr><th class="mc-print-lbl" scope="row">' +
					esc(row.label) +
					'</th>';
				self.columns.forEach(function (column, index) {
					html += '<td>' + esc(row.cells[index] || '—') + '</td>';
				});
				html += '</tr>';
			});
			this.rows.forEach(function (row) {
				html +=
					'<tr><th class="mc-print-lbl" scope="row">' +
					esc(row.label) +
					'</th>';
				self.columns.forEach(function (column, index) {
					if (row.pending[index]) {
						html +=
							'<td>' +
							esc(
								txt(
									'pending',
									'Choose options to fill this value'
								)
							) +
							'</td>';
					} else {
						// Server-rendered, wp_kses_post'ed field HTML.
						html += '<td>' + (row.values[index] || '') + '</td>';
					}
				});
				html += '</tr>';
			});
			html += '</tbody></table>';
			return html;
		},
		print() {
			if (!this.columns.length) {
				return;
			}
			let $container = $('#mc-compare-print');
			if (!$container.length) {
				$container = $(
					'<div id="mc-compare-print" class="mc-compare-scope" aria-hidden="true"></div>'
				).appendTo(document.body);
			}
			$container.find('.mc-print-generated').remove();
			$container.append(
				$('<div class="mc-print-generated"></div>').html(
					this.buildPrintHTML()
				)
			);
			let done = false;
			const cleanup = function () {
				document.documentElement.classList.remove('mc-printing');
				document.body.classList.remove('mc-printing');
			};
			const fire = function () {
				if (done) {
					return;
				}
				done = true;
				/* Print CSS is gated behind .mc-printing so native printing of
				 * other pages is never hijacked by the plugin stylesheet. */
				window.addEventListener('afterprint', cleanup, { once: true });
				document.documentElement.classList.add('mc-printing');
				document.body.classList.add('mc-printing');
				window.print();
				// Fallback for browsers that never emit afterprint.
				window.setTimeout(cleanup, 1000);
			};
			const pending = $container
				.find('img')
				.toArray()
				.filter(function (img) {
					return !img.complete;
				});
			if (!pending.length) {
				fire();
				return;
			}
			let left = pending.length;
			const tick = function () {
				left -= 1;
				if (left <= 0) {
					fire();
				}
			};
			pending.forEach(function (img) {
				img.addEventListener('load', tick, { once: true });
				img.addEventListener('error', tick, { once: true });
			});
			// Graceful cap: never block the print dialog on a slow image.
			window.setTimeout(fire, 1500);
		},
		/* ---------- smart taxonomy filter ---------- */
		buildFilter() {
			const $holder = $('.moreconvert-compare-filter');
			if (!$holder.length) {
				return;
			}
			if (FILTER_TAX === 'none' || !this.columns.length) {
				$holder.empty();
				return;
			}
			const counts = {};
			this.columns.forEach(function (column) {
				termSlugs(column).forEach(function (slug) {
					counts[slug] = (counts[slug] || 0) + 1;
				});
			});
			const slugs = Object.keys(counts).sort();
			if (!slugs.length) {
				$holder.empty();
				return;
			}
			let html =
				'<label class="mc-filter-label" data-mc-tip="' +
				esc(txt('filter_label', 'Filter')) +
				'">' +
				'<svg class="mc-filter-icon" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg>' +
				'<span class="mc-filter-label-text">' +
				esc(txt('filter_label', 'Filter')) +
				'</span>' +
				'<select class="mc-filter-select">';
			html +=
				'<option value="all">' +
				esc(txt('filter_all', 'All')) +
				' (' +
				this.columns.length +
				')</option>';
			slugs.forEach(function (slug) {
				html +=
					'<option value="' +
					esc(slug) +
					'">' +
					esc(prettySlug(slug)) +
					' (' +
					counts[slug] +
					')</option>';
			});
			html += '</select></label>';
			$holder.html(html);
			$holder.find('.mc-filter-select').val(this.filterSlug);
		},
		matchesFilter(column) {
			if (this.filterSlug === 'all' || FILTER_TAX === 'none') {
				return true;
			}
			return termSlugs(column).indexOf(this.filterSlug) !== -1;
		},
		applyFilter(slug) {
			this.filterSlug = slug || 'all';
			if (FILTER_TAX === 'none') {
				return;
			}
			const self = this;
			const $scopes = $(
				'.moreconvert-compare-popup, .mc-compare-sidebar, [data-mc-list]'
			);
			this.columns.forEach(function (column) {
				const match = self.matchesFilter(column);
				$scopes
					.find('[data-mc-key="' + column.key + '"]')
					.toggleClass('mc-col-hidden', !match);
				if (self.$bar) {
					self.$bar
						.find(
							'.mc-compare-bar__item[data-mc-key="' +
								column.key +
								'"]'
						)
						.toggleClass('mc-dim', !match);
				}
			});
			$scopes.find('[data-mc-group]').each(function () {
				const pid = toId($(this).attr('data-mc-group'));
				if (!pid) {
					return;
				}
				const visible = self.columns.some(function (column) {
					return column.id === pid && self.matchesFilter(column);
				});
				$(this).toggleClass('mc-row-hidden', !visible);
			});
			$('.mc-filter-select').val(this.filterSlug);
			if (!tableCfg.filter_hide_empty || this.filterSlug === 'all') {
				$scopes.find('[data-key]').removeClass('mc-row-hidden');
				return;
			}
			const visibleIndexes = [];
			this.columns.forEach(function (column, index) {
				if (self.matchesFilter(column)) {
					visibleIndexes.push(index);
				}
			});
			this.rows.forEach(function (row) {
				const allEmpty = visibleIndexes.every(function (index) {
					return (
						!row.pending[index] &&
						(row.values[index] === '' ||
							row.values[index] === null ||
							row.values[index] === undefined)
					);
				});
				$scopes
					.find('[data-key="' + row.key + '"]')
					.toggleClass(
						'mc-row-hidden',
						allEmpty && visibleIndexes.length > 0
					);
			});
		},
		/* ---------- instant operations (zero network) ---------- */
		afterAdd() {
			if (behavior === 'popup') {
				this.open();
			} else if (behavior === 'sidebar') {
				if (sidebarCfg.enabled) {
					this.openSidebar();
				} else {
					// Graceful fallback when the sidebar is disabled.
					this.pulseBar();
				}
			} else if (behavior === 'message') {
				this.notice(
					txt('added', 'Added to the comparison list.'),
					'success'
				);
			} else if (behavior === 'none') {
				// Silent: the counter and the button state already reflect the change.
			} else {
				this.pulseBar();
			}
			Catalog.ensure(Store.ids());
			this.prefetchAll();
		},
		add(id, $button) {
			id = toId(id);
			if (!id) {
				return;
			}
			if (this.guestGate()) {
				return;
			}
			const product = Catalog.get(id);
			const variable = product
				? !!product.has_variations
				: this.buttonIsVariable($button);
			const picked = variationFromProduct()
				? readSingleSelection($button)
				: null;
			const vid = picked ? toId(picked.vid) : 0;
			const targetKey =
				VARIATION_UNIT === 'variation' ? id + ':' + vid : String(id);
			// A pending parent-level entry is finalized by the freshly picked variation.
			if (
				VARIATION_UNIT === 'variation' &&
				vid &&
				!Store.hasKey(targetKey) &&
				Store.hasKey(id + ':0')
			) {
				const finalized = this.resolvePicked(id, picked);
				const rekeyed = Store.setSelection(
					id + ':0',
					finalized.attrs,
					finalized.vid
				);
				if (rekeyed) {
					this.render();
					this.flash(rekeyed);
					this.afterAdd();
				} else {
					this.notice(
						txt(
							'variation_duplicate',
							'This variation is already in the comparison.'
						),
						'info'
					);
				}
				return;
			}
			let existingKey = '';
			if (Store.hasKey(targetKey)) {
				existingKey = targetKey;
			} else if (VARIATION_UNIT !== 'variation' && Store.hasProduct(id)) {
				existingKey = String(id);
			}
			if (existingKey) {
				const again = cfg.click_again || 'open';
				if (again === 'remove') {
					this.remove(existingKey);
					if (this.searchOpen) {
						this.syncSearchCards();
					}
				} else if (again === 'open') {
					if (picked && picked.vid) {
						this.syncProductSelection(existingKey, picked);
					}
					if (!this.searchOpen) {
						this.open();
					}
					this.flash(existingKey);
				}
				return;
			}
			if (Store.items.length >= this.max) {
				this.notice(
					txt(
						'limit_reached',
						'You reached the maximum number of products.'
					),
					'error'
				);
				return;
			}
			const cats = this.buttonCats($button, id);
			if (!this.checkScope(id, cats, picked)) {
				return;
			}
			if (variable && variationFromProduct() && !vid) {
				// For parent-unit comparisons pre-selection stays optional; never block an instant add.
				const mode =
					VARIATION_UNIT === 'variation'
						? variationsCfg.missing || 'ask'
						: 'parent';
				if (mode === 'block') {
					this.notice(
						txt(
							'variation_choose_first',
							'Choose the options of this product first.'
						),
						'info'
					);
					return;
				}
				if (mode === 'ask') {
					this.openPicker(id, cats, $button);
					return;
				}
			}
			this.commitAdd(id, cats, picked, $button);
		},
		commitAdd(id, cats, picked, $button) {
			id = toId(id);
			if (!id || Store.items.length >= this.max) {
				return;
			}
			Placeholders.harvest(id, $button);
			const next = picked
				? this.resolvePicked(id, picked)
				: { vid: 0, attrs: {} };
			const key = Store.add({
				id,
				vid: next.vid,
				attrs: next.attrs,
				cats,
			});
			if (!key) {
				this.notice(
					txt(
						'variation_duplicate',
						'This variation is already in the comparison.'
					),
					'info'
				);
				return;
			}
			this.render();
			this.flash(key);
			if (this.searchOpen) {
				this.syncSearchCards();
			}
			this.afterAdd();
		},
		openPicker(id, cats, $button) {
			const self = this;
			const product = Catalog.get(id);
			if (product && product.html_variations) {
				VariationPicker.open(id, cats, $button, product);
				return;
			}
			if ($button && $button.length) {
				$button.addClass('is-loading').prop('disabled', true);
			}
			Catalog.ensure([id]).then(function () {
				if ($button && $button.length) {
					$button.removeClass('is-loading').prop('disabled', false);
				}
				const fresh = Catalog.get(id);
				if (!fresh) {
					self.notice(
						txt(
							'unavailable',
							'This product is no longer available.'
						),
						'error'
					);
					return;
				}
				if (!fresh.has_variations || !fresh.html_variations) {
					// Nothing selectable (no published variation): add it as-is.
					self.commitAdd(id, cats, null, $button);
					return;
				}
				VariationPicker.open(id, cats, $button, fresh);
			});
		},
		remove(key) {
			if (Store.remove(key)) {
				delete this.remote['store:' + String(key)];
				window.clearTimeout(this.remoteTimers['store:' + String(key)]);
				delete this.remoteTimers['store:' + String(key)];
				this.render();
				this.notice(
					txt('removed', 'Removed from the comparison list.'),
					'info'
				);
				if (!Store.items.length) {
					this.close();
					this.closeSidebar();
				}
			}
		},
		clear() {
			Store.clear();
			ShareCap.clear();
			this.render();
			this.close();
			this.closeSidebar();
		},
		setVariation(key, picked) {
			const item = Store.get(key);
			if (!item || entryLocked(item)) {
				return;
			}
			const next = this.resolvePicked(item.id, picked);
			const newKey = Store.setSelection(key, next.attrs, next.vid);
			if (!newKey) {
				this.notice(
					txt(
						'variation_duplicate',
						'This variation is already in the comparison.'
					),
					'info'
				);
				this.render();
				return;
			}
			if (newKey !== String(key)) {
				// The entry was finalized: the identity changed, rebuild every surface.
				this.render();
				this.flash(newKey);
				return;
			}
			this.refreshColumn(newKey);
		},
		syncProductSelection(key, picked) {
			const item = Store.get(key);
			if (!item || entryLocked(item)) {
				return false;
			}
			const next = this.resolvePicked(item.id, picked);
			if (!next.vid || next.vid === toId(item.vid)) {
				return false;
			}
			const newKey = Store.setSelection(key, next.attrs, next.vid);
			if (!newKey) {
				return false;
			}
			if (newKey !== String(key)) {
				this.render();
			} else {
				this.refreshColumn(newKey);
			}
			return true;
		},
		refreshColumn(key) {
			this.refreshColumns([key]);
		},
		refreshProduct(id) {
			id = toId(id);
			const keys = [];
			Store.items.forEach(function (item) {
				if (item.id === id) {
					keys.push(itemKey(item));
				}
			});
			if (keys.length) {
				this.refreshColumns(keys);
			}
		},
		/* Incremental refresh: only the changed column is patched in place.
		 * Rows are reconciled (added / removed / re-highlighted) without
		 * rebuilding the surface, so scroll offsets, focus and the open
		 * variation popover all survive a variation switch. */
		refreshColumns(keys) {
			const self = this;
			this.buildColumns();
			(keys || []).forEach(function (key) {
				const column = self.column(key);
				if (!column) {
					return;
				}
				self.patchColumnDOM(column);
				self.patchTableDOM(column, self.columns, self.rows);
				self.patchGridDOM(column, self.columns, self.rows);
				self.patchBarItem(column);
			});
			this.syncButtons();
			this.changeCount();
			this.restoreSelections();
			this.applyFilter(this.filterSlug);
			$(document.body).trigger('moreconvert_compare_changed', [
				Store.items.length,
			]);
		},
		patchCard($card, column) {
			const $img = $card.find(
				'.moreconvert-compare-product-image, .mc-compare-sidebar__thumb img'
			);
			$img.attr('src', column.image);
			if (column.image_srcset) {
				$img.attr('srcset', column.image_srcset);
			} else {
				$img.removeAttr('srcset'); // A stale srcset would override the variation src.
			}
			$card
				.find('.moreconvert-compare-price-text')
				.html(column.price_html);
			$card.find('.moreconvert-compare-sku').text(column.sku || '');
			$card.find('.moreconvert-compare-stock').html(column.stock_html);
			$card
				.find('.mc-variation-chip__text')
				.text(variationChipText(column));
			let $msg = $card.find('.moreconvert-compare-selection-state');
			if (column.selection_message) {
				if (!$msg.length) {
					$msg = $(
						'<div class="moreconvert-compare-selection-state"></div>'
					);
					const $holder = $card.find(
						'.moreconvert-compare-variation-holder'
					);
					if ($holder.length) {
						$holder.after($msg);
					} else {
						$card
							.find(
								'.moreconvert-compare-card-content, .mc-compare-sidebar__info'
							)
							.first()
							.append($msg);
					}
				}
				$msg.attr(
					'class',
					'moreconvert-compare-selection-state moreconvert-compare-selection-' +
						column.selection_state
				).text(column.selection_message);
			} else {
				$msg.remove();
			}
			let $subtitle = $card.find('.mc-variation-subtitle');
			if (column.variation_label) {
				if (!$subtitle.length) {
					const $anchor = $card
						.find(
							'.moreconvert-compare-product-title, .mc-compare-sidebar__name'
						)
						.first();
					if ($anchor.length) {
						$subtitle = $(
							'<div class="mc-variation-subtitle"></div>'
						);
						$anchor.after($subtitle);
					}
				}
				$subtitle.text(column.variation_label);
			} else {
				$subtitle.remove();
			}
			const incomplete =
				column.has_variations && column.selection_state !== 'complete';
			const $dot = $card.find('.mc-compare-bar__dot');
			if (
				incomplete &&
				!$dot.length &&
				$card.find('.mc-compare-sidebar__name').length
			) {
				$card
					.find('.mc-compare-sidebar__name')
					.append(
						$('<span class="mc-compare-bar__dot"></span>').attr(
							'title',
							txt('pending', 'Choose options to fill this value')
						)
					);
			} else {
				$dot.toggle(incomplete);
			}
			const $btn = $card.find('.moreconvert-compare-add-to-cart-button');
			$btn.prop('disabled', !column.is_purchasable || incomplete);
			if (incomplete) {
				$btn.attr(
					'title',
					txt('pending', 'Choose options to fill this value')
				);
			} else {
				$btn.removeAttr('title');
			}
		},
		patchColumnDOM(column) {
			const self = this;
			$('.moreconvert-compare-popup, .mc-compare-sidebar, [data-mc-list]')
				.find(
					'.moreconvert-compare-product-card[data-mc-key="' +
						column.key +
						'"]'
				)
				.each(function () {
					self.patchCard($(this), column);
				});
		},
		fillCell($td, row, index) {
			if (!$td.length) {
				return;
			}
			if (row.pending[index]) {
				$td.html(pendingSpan());
			} else {
				$td.html(row.values[index] || '');
			}
		},
		/* Single row renderer: markup lives only in
		 * tmpl-moreconvert-compare-table-row-template, shared by the full
		 * table render and every patch path. */
		tableRowHTML(row, columns, showLabel, addSlot, placeholders) {
			const cells =
				row.cells ||
				(columns || []).map(function (column, index) {
					return {
						key: column.key,
						col_class: column.col_class || colClass(column),
						value: row.values[index] || '',
						pending: !!(row.pending && row.pending[index]),
					};
				});
			return this.t('moreconvert-compare-table-row-template')({
				row,
				cells,
				show_label: !!showLabel,
				add_slot: !!addSlot,
				placeholders: parseInt(placeholders, 10) || 0,
				pending_label: txt(
					'pending',
					'Choose options to fill this value'
				),
			});
		},
		patchTableDOM(column, columns, rows, $scope, fields) {
			fields = fields || FIELDS;
			const self = this;
			const index = columnIndex(columns, column.key);
			if (index < 0) {
				return;
			}
			$scope = $scope || $('.moreconvert-compare-popup, [data-mc-list]');
			$scope.find('table.mc-compare-table').each(function () {
				const $table = $(this);
				const $tbody = $table.find('tbody');
				const showLabel = $table.find('thead .mc-lbl').length > 0;
				const addSlot = $table.find('thead .mc-col--add').length > 0;
				const placeholders = $table.find(
					'thead .mc-col--placeholder'
				).length;
				$table
					.find(
						'[data-mc-variation-cell="' +
							column.key +
							'"] .mc-variation-chip__text'
					)
					.text(variationChipText(column));
				/* Compact frozen head: only the variation subtitle can change. */
				const $head = $table.find(
					'thead th[data-mc-key="' +
						column.key +
						'"] .mc-grid-head-cell'
				);
				let $sub = $head.find('.mc-variation-subtitle');
				if (column.variation_label) {
					if (!$sub.length) {
						$sub = $(
							'<span class="mc-variation-subtitle mc-grid-head-sub"></span>'
						);
						const $main = $head.find('.mc-grid-head-main');
						if ($main.length) {
							$main.append($sub);
						} else {
							$head.find('.mc-grid-head-title').after($sub);
						}
					}
					$sub.text(column.variation_label);
				} else {
					$sub.remove();
				}
				/* Product fact rows + variation row (body, never frozen). */
				const facts = self.tableFactRows(columns, fields);
				const variationRow = self.tableVariationRow(columns, fields);
				const desired = [];
				let inserted = false;
				facts.forEach(function (row) {
					if (
						variationRow &&
						!inserted &&
						row.key === 'mc_product_add_to_cart'
					) {
						desired.push(variationRow);
						inserted = true;
					}
					desired.push(row);
				});
				if (variationRow && !inserted) {
					desired.push(variationRow);
				}
				const isProductRow = function () {
					const k = String($(this).attr('data-key') || '');
					return (
						k === 'mc_variation' || k.indexOf('mc_product_') === 0
					);
				};
				const $productRows = $tbody.children('tr').filter(isProductRow);
				const desiredKeys = desired
					.map(function (row) {
						return row.key;
					})
					.join('|');
				const existingKeys = $productRows
					.map(function () {
						return String($(this).attr('data-key') || '');
					})
					.get()
					.join('|');
				const $anchor = $tbody
					.children('tr')
					.filter(function () {
						return !isProductRow.call(this);
					})
					.first();
				if (desiredKeys !== existingKeys) {
					/* Rare: a whole fact row appeared/disappeared. Rebuild the block. */
					$productRows.remove();
					desired.forEach(function (row) {
						const $tr = $(
							self.tableRowHTML(
								row,
								null,
								showLabel,
								addSlot,
								placeholders
							)
						);
						if ($anchor.length) {
							$anchor.before($tr);
						} else {
							$tbody.append($tr);
						}
					});
				} else {
					facts.forEach(function (row) {
						const kind = row.key.replace(/^mc_product_/, '');
						$tbody
							.children('tr[data-key="' + row.key + '"]')
							.find('td[data-mc-key="' + column.key + '"]')
							.html(self.productCellHTML(column, kind));
					});
				}
				const byKey = {};
				rows.forEach(function (row) {
					byKey[row.key] = row;
				});
				/* Spec rows: patch the changed cell, refresh highlight, drop stale rows. */
				$tbody.children('tr[data-key]').each(function () {
					const $tr = $(this);
					const key = String($tr.attr('data-key') || '');
					if (
						key === 'mc_variation' ||
						key.indexOf('mc_product_') === 0
					) {
						return;
					}
					const row = byKey[key];
					if (!row) {
						$tr.remove();
						return;
					}
					$tr.toggleClass('is-different', !!row.highlight);
					self.fillCell(
						$tr.find('td[data-mc-key="' + column.key + '"]'),
						row,
						index
					);
				});
				/* Missing spec rows: insert at the sorted position. */
				rows.forEach(function (row, i) {
					if (
						$tbody.children('tr[data-key="' + row.key + '"]').length
					) {
						return;
					}
					const $tr = $(
						self.tableRowHTML(
							row,
							columns,
							showLabel,
							addSlot,
							placeholders
						)
					);
					let $before = null;
					for (let j = i + 1; j < rows.length; j++) {
						const $next = $tbody.children(
							'tr[data-key="' + rows[j].key + '"]'
						);
						if ($next.length) {
							$before = $next;
							break;
						}
					}
					if ($before) {
						$before.before($tr);
					} else {
						$tbody.append($tr);
					}
				});
			});
		},
		patchGridDOM(column, columns, rows) {
			const self = this;
			const index = columnIndex(columns, column.key);
			if (index < 0) {
				return;
			}
			const context = this.gridContext(columns);

			$('.moreconvert-compare-popup, [data-mc-list]').each(function () {
				const $surface = $(this);
				if (
					$surface.hasClass('moreconvert-compare-popup') &&
					(!self.popupOpen || self.layout() === 'table')
				) {
					return;
				}
				const $specs = $surface.find(
					'.moreconvert-compare-specs-content'
				);
				if (!$specs.length) {
					return;
				}
				let inserted = false;
				const byKey = {};
				rows.forEach(function (row) {
					byKey[row.key] = row;
				});

				// Specs rows: in-place cell patch + highlight, membership reconcile.
				$specs
					.children(
						'.moreconvert-compare-specs-text-center[data-key]'
					)
					.each(function () {
						const $row = $(this);
						const row = byKey[String($row.attr('data-key') || '')];
						if (!row) {
							$row.remove();
							return;
						}
						$row.toggleClass(
							'moreconvert-compare-is-different',
							!!row.highlight
						);
						const $value = $row.find(
							'.moreconvert-compare-specs-item[data-mc-key="' +
								column.key +
								'"] .moreconvert-compare-specs-value'
						);
						$value.html(
							row.pending[index]
								? pendingSpan()
								: row.values[index] || ''
						);
					});
				rows.forEach(function (row, i) {
					if (
						$specs.children(
							'.moreconvert-compare-specs-text-center[data-key="' +
								row.key +
								'"]'
						).length
					) {
						return;
					}
					const $frag = $(self.specsRowHTML(row, context));
					let $before = null;
					for (let j = i + 1; j < rows.length; j++) {
						const $next = $specs.children(
							'.moreconvert-compare-specs-text-center[data-key="' +
								rows[j].key +
								'"]'
						);
						if ($next.length) {
							$before = $next;
							break;
						}
					}
					if ($before) {
						$before.before($frag);
					} else {
						$specs.append($frag);
					}
					inserted = true;
				});
				$surface
					.find('.moreconvert-compare-specs-title')
					.toggle(rows.length > 0);

				// Product strips: patch only the changed column's cell.
				// 'variations' is skipped on purpose: patchCard already updated the chip
				// and the selection message without replacing the live selects.
				const $products = $surface.find(
					'.moreconvert-compare-products-rows'
				);
				if ($products.length) {
					const desired = [];
					self.productSections('grid').forEach(function (meta) {
						if (self.sectionVisible(meta, columns)) {
							desired.push(meta.key);
						}
					});
					const existing = $products
						.children(
							'.moreconvert-compare-specs-text-center[data-key]'
						)
						.map(function () {
							return String(
								$(this).attr('data-key') || ''
							).replace(/^mc_product_/, '');
						})
						.get();
					if (desired.join('|') !== existing.join('|')) {
						// Rare: a whole strip appeared/disappeared (e.g. SKU went from all-empty to filled).
						self.renderProductRows();
						inserted = true;
					} else {
						desired.forEach(function (kind) {
							if (kind === 'variations') {
								return;
							}
							$products
								.find(
									'.moreconvert-compare-specs-text-center[data-key="mc_product_' +
										kind +
										'"] .moreconvert-compare-specs-item[data-mc-key="' +
										column.key +
										'"] .moreconvert-compare-specs-value'
								)
								.html(self.productCellHTML(column, kind));
						});
					}
				}

				if (inserted) {
					// New scrollers start at 0: mirror the head offset, then rebind once.
					const $grid = $surface
						.find('.moreconvert-compare-grid-layout')
						.first();
					const offset = $grid.length ? $grid[0].scrollLeft : 0;
					$surface
						.find('.moreconvert-compare-specs-grid')
						.each(function () {
							this.scrollLeft = offset;
						});
					if ($grid.length) {
						self.bindCarousel($surface, $grid);
					}
				}
			});
		},
		patchBarItem(column) {
			if (!this.$bar) {
				return;
			}
			const $item = this.$bar.find(
				'.mc-compare-bar__item[data-mc-key="' + column.key + '"]'
			);
			if (!$item.length) {
				return;
			}
			const tip = columnTip(column);
			$item.attr({ 'data-mc-tip': tip, 'aria-label': tip });
			$item
				.find('.mc-compare-bar__thumb')
				.attr({ src: column.image, alt: tip });
			const incomplete =
				column.has_variations && column.selection_state !== 'complete';
			const $dot = $item.find('.mc-compare-bar__dot');
			if (incomplete && !$dot.length) {
				$item.append(
					$(
						'<span class="mc-compare-bar__dot" role="img"></span>'
					).attr(
						'aria-label',
						txt('pending', 'Choose options to fill this value')
					)
				);
			} else {
				$dot.toggle(incomplete);
			}
		},
		/* ---------- popup ---------- */
		lockScroll() {
			const width =
				window.innerWidth - document.documentElement.clientWidth;
			$('html')
				.css('--scrollbar-width', width + 'px')
				.addClass('no-scroll');
		},
		unlockScroll() {
			$('html').removeClass('no-scroll').css('--scrollbar-width', '');
		},
		open() {
			if (this.guestGate()) {
				return;
			}
			if (!Store.items.length) {
				// Empty list: keep the flow alive (menu / counter link / opener)
				// instead of silently doing nothing.
				this.openSearch();
				return;
			}
			if (this.sidebarOpen) {
				this.closeSidebar();
			}
			this._returnFocus = activeElement();
			this.popupOpen = true;
			this.barExpanded = true;
			this.barHidden = false;
			this.renderPopup();
			$('.moreconvert-compare-popup').fadeIn(140);
			this.lockScroll();
			this.renderBar();
			window.setTimeout(function () {
				$(
					'.moreconvert-compare-popup .moreconvert-compare-close-compare'
				).trigger('focus');
			}, 150);
			Catalog.ensure(Store.ids());
		},
		close() {
			this.popupOpen = false;
			this.barHidden = false;
			$('.moreconvert-compare-popup').fadeOut(120);
			this.closeSearch();
			if (!this.anyModalOpen()) {
				this.unlockScroll();
			}
			if (barCfg.hide_closed) {
				this.barExpanded = false;
			}
			this.renderBar();
			if (this._returnFocus && document.contains(this._returnFocus)) {
				$(this._returnFocus).trigger('focus');
			}
			this._returnFocus = null;
		},
		openSearch() {
			if (this.guestGate()) {
				return;
			}
			if (this.sidebarOpen) {
				this.closeSidebar();
			}
			this._searchReturnFocus = activeElement();
			this.searchOpen = true;
			$('.moreconvert-compare-input').val('');
			$('.moreconvert-compare-products-title').text(
				txt('top_products', 'Top Products for Comparison')
			);
			window.clearTimeout(this._searchTimer);
			$('.moreconvert-compare-add-product-popup-wrapper').fadeIn(120);
			this.lockScroll();
			$('.moreconvert-compare-input').trigger('focus');
			this.search('', 1, false);
		},
		/* ---------- server operations ---------- */
		/* Themes replace mini-cart fragments on added_to_cart; an empty object leaves
		 * the widget stale, so fetch the real fragments from WooCommerce first. */
		cartFragments() {
			const empty = { fragments: {}, cart_hash: '' };
			if (!cfg.wc_ajax_url) {
				return $.Deferred().resolve(empty).promise();
			}
			return $.ajax({
				url: cfg.wc_ajax_url,
				method: 'POST',
				dataType: 'json',
			}).then(
				function (data) {
					return data && data.fragments
						? {
								fragments: data.fragments,
								cart_hash: data.cart_hash || '',
							}
						: empty;
				},
				function () {
					return empty;
				}
			);
		},
		addToCart(key, $button, columnOverride) {
			const self = this;
			const column = columnOverride || this.column(key);
			if (!column) {
				return;
			}
			if (
				column.has_variations &&
				column.selection_state !== 'complete'
			) {
				this.notice(
					txt(
						'invalid_variation',
						'Select all options to add this product to the cart.'
					),
					'info'
				);
				return;
			}
			$button.prop('disabled', true).addClass('loading');
			let surface = 'compare';
			if ($button.closest('.mc-compare-sidebar').length) {
				surface = 'sidebar';
			} else if ($button.closest('[data-mc-quick]').length) {
				surface = 'quick';
			}
			this.request('POST', '/cart', {
				product_id: column.id,
				variation_id: column.variation_id || 0,
				attributes:
					column.cart_attributes || column.selected_attributes || {},
				quantity: 1,
				surface,
			})
				.then(function (data) {
					self.notice(
						data.message || txt('cart_added', 'Added to cart.'),
						'success'
					);
					return self.cartFragments().then(function (result) {
						$(document.body).trigger('added_to_cart', [
							result.fragments,
							result.cart_hash,
							$button,
						]);
					});
				})
				.catch(function (xhr) {
					self.notice(
						self.errorMessage(xhr) ||
							txt(
								'cart_error',
								'This product could not be added to the cart.'
							),
						'error'
					);
				})
				.always(function () {
					let fresh = null;
					const $quick = $button.closest('[data-mc-quick]');
					if ($quick.length) {
						const owner = self.quickSurface($quick[0]);
						fresh = owner ? findColumn(surface.columns, key) : null;
					} else {
						fresh = self.column(key);
					}
					const locked =
						!fresh ||
						!fresh.is_purchasable ||
						(fresh.has_variations &&
							fresh.selection_state !== 'complete');
					$button.prop('disabled', locked).removeClass('loading');
				});
		},
		copyText(value) {
			const deferred = $.Deferred();
			const fallback = function () {
				const area = document.createElement('textarea');
				const active = activeElement();
				area.value = value;
				area.setAttribute('readonly', '');
				area.style.position = 'fixed';
				area.style.top = '-9999px';
				area.style.opacity = '0';
				document.body.appendChild(area);
				area.select();
				area.setSelectionRange(0, area.value.length);
				let ok = false;
				try {
					ok = document.execCommand('copy');
				} catch {
					ok = false;
				}
				document.body.removeChild(area);
				if (active && active.focus) {
					active.focus();
				}
				deferred.resolve(ok);
			};
			if (
				window.navigator.clipboard &&
				window.navigator.clipboard.writeText &&
				window.isSecureContext
			) {
				window.navigator.clipboard.writeText(value).then(function () {
					deferred.resolve(true);
				}, fallback);
				return deferred.promise();
			}
			fallback();
			return deferred.promise();
		},
		share() {
			const self = this;
			if (!shareCfg.enabled) {
				this.notice(
					txt('share_disabled', 'Sharing is disabled.'),
					'error'
				);
				return;
			}
			if (!Store.items.length || this._sharing) {
				return;
			}
			this._sharing = true;
			const selector =
				'.mc-compare-bar__share, .moreconvert-compare-share-button';
			$(selector)
				.addClass('is-loading')
				.removeClass('is-done')
				.prop('disabled', true)
				.attr('aria-busy', 'true');
			/* The clipboard write must START inside the click gesture; the Blob arrives after the AJAX. */
			let writePromise = null;
			let resolveBlob = null;
			let rejectBlob = null;
			if (
				window.isSecureContext &&
				window.navigator.clipboard &&
				window.navigator.clipboard.write &&
				window.ClipboardItem
			) {
				try {
					writePromise = window.navigator.clipboard.write([
						new window.ClipboardItem({
							'text/plain': new Promise(function (
								resolve,
								reject
							) {
								resolveBlob = resolve;
								rejectBlob = reject;
							}),
						}),
					]);
					writePromise.catch(function () {}); // Avoid an unhandled rejection if the request fails.
				} catch {
					writePromise = null;
				}
			}
			// Cap to the live limit: a stale stored list (admin lowered max)
			// must still be shareable; the server truncates as well.
			this.request('POST', '/share', {
				items: Store.items.slice(0, this.max),
			})
				.then(function (data) {
					const expires = fill(
						txt('share_expires', 'Expires: {date}'),
						{ date: data.expires_at }
					);
					const markDone = function () {
						$(selector).addClass('is-done');
						window.setTimeout(function () {
							$(selector).removeClass('is-done');
						}, 1600);
					};
					if (writePromise) {
						resolveBlob(
							new Blob([data.url], { type: 'text/plain' })
						);
						return writePromise.then(
							function () {
								self.toast(
									txt('share_copied', 'Link copied.') +
										' ' +
										expires,
									'success',
									6000
								);
								markDone();
							},
							function () {
								self.shareLinkToast(data.url, expires);
							}
						);
					}
					self.shareLinkToast(data.url, expires);
				})
				.catch(function (xhr) {
					if (rejectBlob) {
						rejectBlob(new Error('share failed'));
					}
					self.notice(
						self.errorMessage(xhr) ||
							txt(
								'share_error',
								'Could not create the share link.'
							),
						'error'
					);
				})
				.always(function () {
					self._sharing = false;
					$(selector)
						.removeClass('is-loading')
						.prop('disabled', false)
						.removeAttr('aria-busy');
				});
		},
		shareLinkToast(url, expires) {
			const self = this;
			const $toast = this.ensureToast();
			$toast
				.attr('class', 'is-visible mc-toast-selectable mc-toast-share')
				.empty();
			$toast.append(
				$('<span></span>').text(
					txt(
						'share_manual_copy',
						'Could not copy automatically. Copy this link:'
					)
				)
			);
			$toast.append(
				$('<span class="mc-toast-share__url"></span>').text(url)
			);
			if (expires) {
				$toast.append(
					$('<span class="mc-toast-share__expires"></span>').text(
						expires
					)
				);
			}
			$toast.append(
				$(
					'<button type="button" class="mc-toast-share__copy"></button>'
				)
					.text(txt('share_copy', 'Copy link'))
					.on('click', function () {
						// Fresh user gesture: the clipboard APIs are allowed here.
						self.copyText(url).then(function (ok) {
							if (ok) {
								self.toast(
									txt('share_copied', 'Link copied.'),
									'success',
									4000
								);
							}
						});
					})
			);
			window.clearTimeout(this._toastTimer);
			this._toastTimer = window.setTimeout(function () {
				$toast.removeClass(
					'is-visible mc-toast-selectable mc-toast-share'
				);
			}, 20000);
		},
		loadShared(token) {
			const self = this;
			return this.request('GET', '/share/' + token)
				.then(function (data) {
					const incoming = data.items || [];
					const current = Store.items;
					const identical =
						current.length === incoming.length &&
						incoming.every(function (item, index) {
							return (
								current[index] &&
								itemKey(current[index]) ===
									itemKey({
										id: toId(item.id),
										vid: toId(item.vid),
									})
							);
						});
					// Never silently destroy a different existing list.
					if (
						current.length &&
						!identical &&
						!window.confirm(
							txt(
								'share_replace_confirm',
								'Opening this shared comparison will replace your current list. Continue?'
							)
						)
					) {
						return;
					}
					// The token is a capability: it keeps every shared entry (hidden products
					// included) readable, exactly as the author saw them.
					ShareCap.set(token);
					Store.replace(incoming, true);
					self.cleanUrlParam('mc_share');
					self.render();
					self.open();
					self.notice(
						txt('share_loaded', 'Shared comparison loaded.'),
						'info'
					);
					Catalog.ensure(Store.ids());
				})
				.catch(function (xhr) {
					self.notice(self.errorMessage(xhr), 'error');
				});
		},
		search(term, page, append) {
			const self = this;
			if (this.searching) {
				// Keep only the latest intent; it runs right after the current request.
				this._pendingSearch = {
					term,
					page,
					append,
				};
				return;
			}
			this.searching = true;
			this.searchTerm = term;
			this.searchPage = page || 1;
			if (term && term.trim()) {
				$('.moreconvert-compare-products-title').text(
					txt('search_products', 'Search a Product')
				);
			} else {
				$('.moreconvert-compare-products-title').text(
					txt('top_products', 'Top Products for Comparison')
				);
			}
			if (!append) {
				this._searchRendered = {};
				if (this.observer) {
					this.observer.disconnect();
				}
			}
			this._searchRendered = this._searchRendered || {};
			$('.moreconvert-compare-loading').show();
			// New feature: Do NOT exclude already-compared products; show all.
			const known = this.knownCats();
			const categoryId = known && known.length ? known[0] : 0;
			const query =
				'?page=' +
				this.searchPage +
				'&per_page=' +
				(cfg.limit || 10) +
				(categoryId ? '&category_id=' + categoryId : '') +
				(!categoryId ? '&unscoped=1' : '') +
				'&search=' +
				encodeURIComponent(term || '');
			this.request('GET', '/products' + query)
				.then(function (data) {
					const $grid = $('.moreconvert-compare-products-grid');
					if (!append) {
						$grid.empty();
					}
					self.searchHasMore = !!data.has_more;
					let newCount = 0;
					(data.items || []).forEach(function (product) {
						if (self._searchRendered[product.id]) {
							return;
						}
						self._searchRendered[product.id] = true;
						newCount++;
						$grid.append(
							self.t('moreconvert-compare-item-template')({
								product,
								add_to_compare_text: txt(
									'add_to_compare',
									'Add to Compare'
								),
							})
						);
					});
					// New feature: Sync button states for products already in comparison.
					self.syncSearchCards();
					const loaded = $grid.children(
						'.moreconvert-compare-product-card'
					).length;
					$('.moreconvert-compare-products-count').text(
						fill(
							txt(
								'product_count_template',
								'Showing {loaded} products'
							),
							{ loaded }
						)
					);
					if (!loaded && !(data.items && data.items.length)) {
						$grid.html(
							'<div class="moreconvert-compare-message moreconvert-compare-no-products"></div>'
						);
						$grid
							.find('.moreconvert-compare-no-products')
							.text(txt('no_products', 'No products found.'));
					} else if (self.searchHasMore && newCount > 0) {
						self.observeLast();
					}
				})
				.catch(function (xhr) {
					self.notice(self.errorMessage(xhr), 'error');
				})
				.always(function () {
					self.searching = false;
					$('.moreconvert-compare-loading').hide();
					if (self._pendingSearch) {
						const next = self._pendingSearch;
						self._pendingSearch = null;
						self.search(next.term, next.page, next.append);
					}
				});
		},
		observeLast() {
			const self = this;
			const last = $(
				'.moreconvert-compare-products-grid .moreconvert-compare-product-card:last-child'
			)[0];
			if (!last || !window.IntersectionObserver) {
				return;
			}
			if (this.observer) {
				this.observer.disconnect();
			}
			this.observer = new window.IntersectionObserver(
				function (entries) {
					entries.forEach(function (entry) {
						if (entry.isIntersecting && !self.searching) {
							self.observer.disconnect();
							self.search(
								self.searchTerm,
								self.searchPage + 1,
								true
							);
						}
					});
				},
				{ root: $('.moreconvert-compare-body')[0], threshold: 0.1 }
			);
			this.observer.observe(last);
		},
		/* New feature: Sync search result cards with comparison list state. */
		syncSearchCards() {
			$(
				'.moreconvert-compare-products-grid .moreconvert-compare-product-card'
			).each(function () {
				const $card = $(this);
				const $btn = $card.find(
					'.moreconvert-compare-add-to-compare-button'
				);
				const id = toId($btn.attr('data-product-id'));
				if (!id) {
					return;
				}
				let inList = false;
				let shouldDisable = false;
				if (VARIATION_UNIT === 'variation') {
					// Check if product has any entry in the list.
					inList = Store.items.some(function (item) {
						return item.id === id;
					});
					if (inList) {
						// Check if ALL variations are added.
						const product = Catalog.get(id);
						if (
							product &&
							product.has_variations &&
							product.variation_data &&
							product.variation_data.length
						) {
							const addedVids = Store.items
								.filter(function (item) {
									return item.id === id;
								})
								.map(function (item) {
									return toId(item.vid);
								});
							shouldDisable = product.variation_data.every(
								function (v) {
									return (
										addedVids.indexOf(
											toId(v.variation_id)
										) !== -1
									);
								}
							);
						} else {
							// Cannot confirm all variations; keep enabled.
							shouldDisable = false;
						}
					}
				} else {
					// Parent mode: product in list = fully added.
					inList = Store.hasProduct(id);
					shouldDisable = inList;
				}
				$card.toggleClass('is-in-compare', inList);
				$btn.toggleClass('is-in-compare', inList);
				if (inList) {
					if (shouldDisable) {
						$btn.prop('disabled', true).attr(
							'aria-disabled',
							'true'
						);
						$btn.text(txt('in_compare', 'View comparison'));
					} else {
						$btn.prop('disabled', false).removeAttr(
							'aria-disabled'
						);
						$btn.text(txt('add_to_compare', 'Add to Compare'));
					}
				} else {
					$btn.prop('disabled', false).removeAttr('aria-disabled');
					$btn.text(txt('add_to_compare', 'Add to Compare'));
				}
			});
		},
		/* ---------- events ---------- */
		trapFocus(event) {
			let $modal = null;
			if (VariationPicker.$el) {
				$modal = $('.mc-variation-picker');
			} else if (this.prefsOpen) {
				$modal = $('.moreconvert-compare-prefs-modal');
			} else if (this.searchOpen) {
				$modal = $('.moreconvert-compare-modal-content');
			} else if (this.sidebarOpen) {
				$modal = $('.mc-compare-sidebar__panel');
			} else if (this.popupOpen) {
				$modal = $('.moreconvert-compare-container');
			}
			if (!$modal) {
				return;
			}
			const $focusable = $modal
				.find(
					'a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])'
				)
				.filter(':visible');
			if (!$focusable.length) {
				return;
			}
			const first = $focusable[0];
			const last = $focusable[$focusable.length - 1];
			const focused = activeElement();
			if (event.shiftKey && focused === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && focused === last) {
				event.preventDefault();
				first.focus();
			}
		},
		menuAction(action) {
			if (this.guestGate()) {
				return false;
			}
			if (action === 'sidebar' && sidebarCfg.enabled) {
				this.openSidebar();
				return false;
			}
			if (action === 'page' && menuCfg.has_page && menuCfg.page_url) {
				const link = document.createElement('a');
				link.href = menuCfg.page_url;
				// Already on the comparison page: do not reload it.
				return link.pathname !== window.location.pathname;
			}
			if (action === 'page' && menuCfg.page_requires_login) {
				const loggedIn = visibility.logged_in || hasLoginCookie();
				if (!loggedIn) {
					// Guests would hit the My Account login wall; keep them in the flow.
					if (Store.items.length) {
						this.open();
					} else {
						this.openSearch();
					}
					return false;
				}
				return true;
			}
			if (action === 'popup' || action === 'sidebar') {
				this.open();
				return false;
			}
			return true;
		},
		outsideExcluded(target) {
			const $target = $(target);
			if (
				$target.closest(
					'.mc-compare-bar, .moreconvert-compare-popup, .moreconvert-compare-add-product-popup-wrapper, .moreconvert-compare-prefs-wrapper, .mc-compare-sidebar, .moreconvert-compare-button, .moreconvert-compare-menu-item, .moreconvert-compare-link, [data-mc-menu-action], .mc-variation-picker-wrapper, .mc-variation-popover'
				).length
			) {
				return true;
			}
			if (menuCfg.custom_selector) {
				try {
					if ($target.closest(menuCfg.custom_selector).length) {
						return true;
					}
				} catch {
					return false;
				}
			}
			return false;
		},
		bind() {
			const self = this;
			const $body = $(document.body);
			$body.on('click', '.moreconvert-compare-button', function (event) {
				event.preventDefault();
				self.add($(this).data('product-id'), $(this));
			});
			$body.on(
				'click',
				'.moreconvert-compare-add-to-compare-button',
				function (event) {
					event.preventDefault();
					self.add($(this).data('product-id'), $(this));
				}
			);
			$body.on(
				'click',
				'.moreconvert-compare-remove-from-compare, .mc-compare-bar__remove',
				function (event) {
					event.preventDefault();
					event.stopPropagation();
					self.remove(String($(this).attr('data-mc-key') || ''));
				}
			);
			$body.on('click', '.mc-compare-bar__item', function (event) {
				if ($(event.target).closest('.mc-compare-bar__remove').length) {
					return;
				}
				if (self._suppressBarClick) {
					self._suppressBarClick = false;
					return;
				}
				event.preventDefault();
				self.open();
			});
			$body.on('click', '.mc-compare-bar__compare', function (event) {
				event.preventDefault();
				// Toggle: hamburger opens, X closes. open() also closes the sidebar.
				if (self.popupOpen) {
					self.close();
				} else {
					self.open();
				}
			});
			$body.on('click', '.mc-compare-bar__fab', function (event) {
				event.preventDefault();
				self.barExpanded = true;
				self.renderBar();
				self.applyFilter(self.filterSlug);
			});
			$body.on('click', '.mc-compare-bar__collapse', function (event) {
				event.preventDefault();
				if (self.popupOpen || self.sidebarOpen) {
					// Hide the dock while a surface is open: the comparison gets the full viewport.
					self.barHidden = true;
					self.renderBar();
					if (self.$bar) {
						self.$bar
							.find('.mc-compare-bar__restore')
							.trigger('focus');
					}
					return;
				}
				self.barExpanded = false;
				self.renderBar();
			});
			$body.on('click', '.mc-compare-bar__restore', function (event) {
				event.preventDefault();
				self.barHidden = false;
				self.barExpanded = true;
				self.renderBar();
				self.applyFilter(self.filterSlug);
				if (self.$bar) {
					const $back = self.$bar.find('.mc-compare-bar__collapse');
					if ($back.length) {
						$back.trigger('focus');
					}
				}
			});
			$body.on(
				'click',
				'.mc-compare-bar__clear, .moreconvert-compare-clear-button',
				function (event) {
					event.preventDefault();
					if (
						barCfg.remove_confirm !== false &&
						!window.confirm(
							txt('clear_confirm', 'Clear the comparison list?')
						)
					) {
						return;
					}
					self.clear();
				}
			);
			$body.on(
				'click',
				'.mc-compare-bar__add, .moreconvert-compare-display-popup-button',
				function (event) {
					event.preventDefault();
					self.openSearch();
				}
			);
			$body.on(
				'click',
				'.mc-compare-bar__share, .moreconvert-compare-share-button',
				function (event) {
					event.preventDefault();
					self.share();
				}
			);
			$body.on(
				'click',
				'.mc-compare-bar__print, .moreconvert-compare-print-button',
				function (event) {
					event.preventDefault();
					self.print();
				}
			);
			/* Carousel arrows + keyboard */
			$body.on(
				'click',
				'.mc-carousel-prev, .mc-carousel-next',
				function (event) {
					event.preventDefault();
					const $grid = $(this)
						.closest('.mc-compare-carousel')
						.find(
							'.moreconvert-compare-grid-layout, .moreconvert-compare-specs-grid'
						)
						.first();
					self.carouselScroll(
						$grid,
						$(this).hasClass('mc-carousel-next') ? 1 : -1
					);
				}
			);
			$body.on(
				'keydown',
				'.moreconvert-compare-grid-layout',
				function (event) {
					if (event.target !== this) {
						return;
					} // Do not hijack inner selects/buttons.
					if (
						event.key !== 'ArrowLeft' &&
						event.key !== 'ArrowRight'
					) {
						return;
					}
					event.preventDefault();
					const dir = event.key === 'ArrowRight' ? 1 : -1;
					self.carouselScroll($(this), dir);
				}
			);
			$body.on(
				'click',
				'.moreconvert-compare-close-compare',
				function (event) {
					event.preventDefault();
					self.close();
				}
			);
			$body.on(
				'click',
				'.moreconvert-compare-close-button',
				function (event) {
					event.preventDefault();
					self.closeSearch();
				}
			);
			$body.on(
				'click',
				'.moreconvert-compare-add-product-popup',
				function (event) {
					if (
						$(event.target).hasClass(
							'moreconvert-compare-add-product-popup'
						)
					) {
						self.closeSearch();
					}
				}
			);
			/* Sidebar */
			$body.on(
				'click',
				'.mc-compare-sidebar__close, .mc-compare-sidebar__continue, .mc-compare-sidebar__scrim',
				function (event) {
					event.preventDefault();
					self.closeSidebar();
				}
			);
			$body.on('click', '.mc-compare-sidebar__compare', function (event) {
				event.preventDefault();
				self.open();
			});
			/* Prefs */
			$body.on(
				'click',
				'.moreconvert-compare-prefs-button',
				function (event) {
					event.preventDefault();
					self.openPrefs();
				}
			);
			$body.on(
				'click',
				'.moreconvert-compare-prefs-close',
				function (event) {
					event.preventDefault();
					self.closePrefs();
				}
			);
			$body.on(
				'click',
				'.moreconvert-compare-prefs-save',
				function (event) {
					event.preventDefault();
					self.savePrefs();
				}
			);
			$body.on(
				'click',
				'.moreconvert-compare-prefs-reset',
				function (event) {
					event.preventDefault();
					self.resetPrefs();
				}
			);
			/* Menu item, counter link and custom opener */
			$body.on('click', '[data-mc-menu-action]', function (event) {
				const action = String(
					$(this).attr('data-mc-menu-action') || 'popup'
				);
				if (!self.menuAction(action)) {
					event.preventDefault();
				}
			});
			if (menuCfg.custom_selector) {
				if (isValidSelector(menuCfg.custom_selector)) {
					$body.on(
						'click',
						menuCfg.custom_selector,
						function (event) {
							if (!self.menuAction(menuCfg.action || 'popup')) {
								event.preventDefault();
							}
						}
					);
				} else if (window.console && window.console.warn) {
					// Invalid CSS selector: skip binding so the rest of the handlers stay alive.

					window.console.warn(
						'MoreConvert Compare: invalid custom opener selector ignored:',
						menuCfg.custom_selector
					);
				}
			}
			/* Shared tooltips */
			$body.on('mouseover', function (event) {
				const target = $(event.target).closest('[data-mc-tip]')[0];
				if (target) {
					Tip.show(target);
				} else {
					Tip.hide();
				}
			});
			$body.on('focusin', '[data-mc-tip]', function () {
				Tip.show(this);
			});
			$body.on('focusout', '[data-mc-tip]', function () {
				Tip.hide();
			});
			$(document).on('click', function () {
				Tip.hide();
			});
			document.addEventListener(
				'scroll',
				function () {
					Tip.hide();
				},
				true
			);
			$(window).on('resize', function () {
				Tip.hide();
			});
			/* Filter */
			$body.on('change', '.mc-filter-select', function () {
				self.applyFilter(String($(this).val() || 'all'));
			});
			/* Search */
			$body.on(
				'submit',
				'.moreconvert-compare-search-form',
				function (event) {
					event.preventDefault();
				}
			);
			$body.on('input', '.moreconvert-compare-input', function () {
				const value = $(this).val();
				window.clearTimeout(self._searchTimer);
				self._searchTimer = window.setTimeout(function () {
					self.search(value, 1, false);
				}, 300);
			});
			/* Compact variation chip -> popover */
			$body.on(
				'click',
				'.mc-variation-chip[data-mc-variation]',
				function (event) {
					event.preventDefault();
					event.stopPropagation();
					const key = String($(this).attr('data-mc-variation') || '');
					const $quick = $(this).closest('[data-mc-quick]');
					let surface = 'store';
					if ($quick.length) {
						const owner = self.quickSurface($quick[0]);
						surface = owner ? owner.key : 'store';
					}
					Picker.open(key, surface, this);
				}
			);
			$body.on('change', '.mc-variation-popover select', function () {
				Picker.apply();
			});
			$body.on(
				'click',
				'.mc-variation-popover .moreconvert-compare-reset-variations',
				function (event) {
					event.preventDefault();
					if (Picker.$el) {
						Picker.$el.find('select').val('');
						Picker.apply();
					}
				}
			);
			$body.on(
				'click',
				'.mc-variation-popover__done, .mc-variation-popover__close',
				function (event) {
					event.preventDefault();
					Picker.close();
				}
			);
			$(document).on('click', function (event) {
				if (!Picker.$el) {
					return;
				}
				if (
					$(event.target).closest(
						'.mc-variation-popover, .mc-variation-chip'
					).length
				) {
					return;
				}
				Picker.close();
			});
			document.addEventListener(
				'scroll',
				function (event) {
					if (
						!Picker.$el ||
						!event.target ||
						!event.target.nodeType
					) {
						return;
					}
					if (!$.contains(Picker.$el[0], event.target)) {
						Picker.close();
					}
				},
				true
			);
			$(window).on('resize', function () {
				Picker.close();
			});
			/* Add-time variation picker */
			$body.on('change', '.mc-variation-picker select', function () {
				VariationPicker.refresh();
			});
			$body.on(
				'click',
				'.mc-variation-picker .moreconvert-compare-reset-variations',
				function (event) {
					event.preventDefault();
					if (VariationPicker.$el) {
						VariationPicker.$el.find('select').val('');
						VariationPicker.refresh();
					}
				}
			);
			$body.on('click', '.mc-variation-picker__add', function (event) {
				event.preventDefault();
				VariationPicker.commit();
			});
			$body.on(
				'click',
				'.mc-variation-picker__cancel, .mc-variation-picker__close',
				function (event) {
					event.preventDefault();
					VariationPicker.close();
				}
			);
			$body.on('click', '.mc-variation-picker-wrapper', function (event) {
				if ($(event.target).hasClass('mc-variation-picker-wrapper')) {
					VariationPicker.close();
				}
			});
			/* WooCommerce variation form: keep the button hint in sync (theme / swatch agnostic). */
			const syncForm = function () {
				window.setTimeout(function () {
					self.syncButtons();
				}, 0);
			};
			$body.on(
				'found_variation show_variation reset_data hide_variation woocommerce_variation_select_change',
				'form.variations_form',
				syncForm
			);
			$body.on(
				'change',
				'form.variations_form select, form.variations_form input[name^="attribute_"]',
				syncForm
			);
			/* Variation selectors — every surface */
			/* Inline attribute selects inside a column card. */
			$body.on(
				'change',
				'.moreconvert-compare-product-card select',
				function () {
					const $card = $(this).closest(
						'.moreconvert-compare-product-card'
					);
					const key = String($card.attr('data-mc-key') || '');
					const $quick = $card.closest('[data-mc-quick]');
					if ($quick.length) {
						self.changeQuickVariation($quick[0], key, $card);
						return;
					}
					self.setVariation(key, readSelection($card));
				}
			);
			$body.on(
				'click',
				'.moreconvert-compare-reset-variations',
				function (event) {
					event.preventDefault();
					const $card = $(this).closest(
						'.moreconvert-compare-product-card'
					);
					if (!$card.length) {
						return;
					}
					const key = String($card.attr('data-mc-key') || '');
					$card.find('select').val('');
					const $quick = $card.closest('[data-mc-quick]');
					if ($quick.length) {
						self.changeQuickVariation($quick[0], key, $card);
						return;
					}
					self.setVariation(key, readSelection($card));
				}
			);
			/* Add to cart — store and quick surfaces */
			$body.on(
				'click',
				'.moreconvert-compare-add-to-cart-button',
				function (event) {
					event.preventDefault();
					const $btn = $(this);
					const key = String($btn.attr('data-mc-key') || '');
					const $quick = $btn.closest('[data-mc-quick]');
					if ($quick.length) {
						const surface = self.quickSurface($quick[0]);
						const column = surface
							? findColumn(surface.columns, key)
							: null;
						self.addToCart(key, $btn, column);
						return;
					}
					self.addToCart(key, $btn);
				}
			);
			/* Native drag & drop: bar reordering */
			$body.on('dragstart', '.mc-compare-bar__item', function (event) {
				if (barCfg.reorder === false) {
					return;
				}
				self._dragBarKey = String($(this).attr('data-mc-key') || '');
				$(this).addClass('is-dragging');
				if (event.originalEvent && event.originalEvent.dataTransfer) {
					event.originalEvent.dataTransfer.effectAllowed = 'move';
					event.originalEvent.dataTransfer.setData(
						'text/plain',
						self._dragBarKey
					);
				}
			});
			$body.on('dragover', '.mc-compare-bar__item', function (event) {
				if (!self._dragBarKey) {
					return;
				}
				event.preventDefault();
				$(this).addClass('is-drop-target');
			});
			$body.on('dragleave', '.mc-compare-bar__item', function () {
				$(this).removeClass('is-drop-target');
			});
			$body.on('drop', '.mc-compare-bar__item', function (event) {
				event.preventDefault();
				const target = String($(this).attr('data-mc-key') || '');
				$(this).removeClass('is-drop-target');
				if (
					self._dragBarKey &&
					Store.reorder(self._dragBarKey, target)
				) {
					self.render();
				}
				self._dragBarKey = '';
			});
			$body.on('dragend', '.mc-compare-bar__item', function () {
				self._dragBarKey = '';
				$('.mc-compare-bar__item').removeClass(
					'is-dragging is-drop-target'
				);
			});
			/* Native drag & drop: prefs field order */
			$body.on('dragstart', '.mc-prefs-fields li', function (event) {
				self._dragKey = String($(this).attr('data-key') || '');
				$(this).addClass('is-dragging');
				if (event.originalEvent && event.originalEvent.dataTransfer) {
					event.originalEvent.dataTransfer.effectAllowed = 'move';
					event.originalEvent.dataTransfer.setData(
						'text/plain',
						self._dragKey
					);
				}
			});
			$body.on('dragover', '.mc-prefs-fields li', function (event) {
				if (!self._dragKey) {
					return;
				}
				event.preventDefault();
			});
			$body.on('drop', '.mc-prefs-fields li', function (event) {
				event.preventDefault();
				const $target = $(this);
				const key = String($target.attr('data-key') || '');
				if (!self._dragKey || key === self._dragKey) {
					return;
				}
				const $source = $(
					'.mc-prefs-fields li[data-key="' + self._dragKey + '"]'
				);
				if ($source.length) {
					$target.before($source);
				}
				self._dragKey = '';
			});
			$body.on('dragend', '.mc-prefs-fields li', function () {
				self._dragKey = '';
				$('.mc-prefs-fields li').removeClass('is-dragging');
			});
			$body.on(
				'click',
				'.mc-prefs-move-up, .mc-prefs-move-down',
				function () {
					const $li = $(this).closest('li');
					if ($(this).hasClass('mc-prefs-move-up')) {
						const $prev = $li.prev('li');
						if ($prev.length) {
							$li.insertBefore($prev);
						}
					} else {
						const $next = $li.next('li');
						if ($next.length) {
							$li.insertAfter($next);
						}
					}
					$(this).trigger('focus');
				}
			);
			/* Keyboard access: Enter/Space opens, Alt+Arrow reorders (RTL-aware). */
			$body.on('keydown', '.mc-compare-bar__item', function (event) {
				if (event.key === 'Enter' || event.key === ' ') {
					event.preventDefault();
					self.open();
					return;
				}
				if (!event.altKey || barCfg.reorder === false) {
					return;
				}
				let dir = 0;
				if (event.key === 'ArrowLeft') {
					dir = -1;
				} else if (event.key === 'ArrowRight') {
					dir = 1;
				}

				if (!dir) {
					return;
				}
				event.preventDefault();
				if (document.documentElement.dir === 'rtl') {
					dir = -dir;
				}
				const key = String($(this).attr('data-mc-key') || '');
				const keys = Store.keys();
				const target = keys[keys.indexOf(key) + dir];
				if (typeof target === 'undefined') {
					return;
				}
				if (Store.reorder(key, target)) {
					self.render();
					if (self.$bar) {
						self.$bar
							.find(
								'.mc-compare-bar__item[data-mc-key="' +
									key +
									'"]'
							)
							.trigger('focus');
					}
				}
			});
			/* Long-press drag for touch devices (HTML5 DnD has no touch support). */
			$body.on('touchstart', '.mc-compare-bar__item', function () {
				if (barCfg.reorder === false) {
					return;
				}
				const el = this;
				const $item = $(el);
				const state = {
					key: String($item.attr('data-mc-key') || ''),
					active: false,
					target: '',
					timer: 0,
				};
				const move = function (event) {
					if (!state.active) {
						// Movement before the long-press fired means the user is scrolling.
						window.clearTimeout(state.timer);
						return;
					}
					event.preventDefault();
					const touch = event.touches[0];
					const under = document.elementFromPoint(
						touch.clientX,
						touch.clientY
					);
					const $over = $(under).closest('.mc-compare-bar__item');
					if (self.$bar) {
						self.$bar
							.find('.mc-compare-bar__item')
							.removeClass('is-drop-target');
					}
					state.target = '';
					if ($over.length) {
						const overKey = String($over.attr('data-mc-key') || '');
						if (overKey && overKey !== state.key) {
							$over.addClass('is-drop-target');
							state.target = overKey;
						}
					}
				};
				const end = function () {
					window.clearTimeout(state.timer);
					el.removeEventListener('touchmove', move);
					el.removeEventListener('touchend', end);
					el.removeEventListener('touchcancel', end);
					$item.removeClass('is-dragging');
					if (self.$bar) {
						self.$bar
							.find('.mc-compare-bar__item')
							.removeClass('is-drop-target');
					}
					if (state.active) {
						// Swallow the synthetic click that follows a long-press drag.
						self._suppressBarClick = true;
						window.setTimeout(function () {
							self._suppressBarClick = false;
						}, 400);
						if (
							state.target &&
							Store.reorder(state.key, state.target)
						) {
							self.render();
						}
					}
				};
				state.timer = window.setTimeout(function () {
					state.active = true;
					$item.addClass('is-dragging');
				}, 450);
				// Element-level listener so preventDefault works (body-level touchmove is passive by default).
				el.addEventListener('touchmove', move, { passive: false });
				el.addEventListener('touchend', end);
				el.addEventListener('touchcancel', end);
			});
			/* Click outside collapses an expanded bubble bar */
			$(document).on('click', function (event) {
				if (
					!barCfg.bubble ||
					!self.barExpanded ||
					self.popupOpen ||
					self.sidebarOpen
				) {
					return;
				}
				const mode = barCfg.click_outside || 'yes';
				if (mode === 'no') {
					return;
				}
				if (mode === 'yes_empty' && Store.items.length) {
					return;
				}
				if (self.outsideExcluded(event.target)) {
					return;
				}
				self.barExpanded = false;
				self.renderBar();
			});
			/* Keyboard: focus trap, ESC, print shortcut */
			$(document).on('keydown', function (event) {
				if (
					(event.ctrlKey || event.metaKey) &&
					(event.key === 'p' || event.key === 'P')
				) {
					if (
						tableCfg.print_shortcut !== false &&
						barCfg.print &&
						(self.popupOpen || self.sidebarOpen)
					) {
						event.preventDefault();
						self.print();
					}
					return;
				}
				if (event.key === 'Tab') {
					self.trapFocus(event);
					return;
				}
				if (event.key !== 'Escape') {
					return;
				}
				if (Picker.$el) {
					Picker.close();
					return;
				}
				if (VariationPicker.$el) {
					VariationPicker.close();
					return;
				}
				if (self.prefsOpen) {
					self.closePrefs();
					return;
				}
				if (self.searchOpen) {
					self.closeSearch();
					return;
				}
				if (self.sidebarOpen) {
					self.closeSidebar();
					return;
				}
				if (self.popupOpen) {
					self.close();
				}
			});
			let lastWide = window.innerWidth > 992;
			let resizeTimer = null;
			$(window).on('resize', function () {
				window.clearTimeout(resizeTimer);
				resizeTimer = window.setTimeout(function () {
					self.syncBarHeight();
					self.updateCarousels();
					const wide = window.innerWidth > 992;
					if (wide !== lastWide) {
						lastWide = wide;
						if (self.popupOpen) {
							self.renderPopup();
						}
						self.renderList();
						self.applyFilter(self.filterSlug);
					}
				}, 150);
			});
			/* Cross-tab sync */
			$(window).on('storage', function (event) {
				const key = event.originalEvent ? event.originalEvent.key : '';
				if (key === LIST_KEY) {
					Store.load();
					self.render();
				} else if (key === CAT_KEY) {
					Catalog.load();
					self.render();
					self.renderQuick();
				} else if (key === PREFS_KEY) {
					Prefs.load();
					self.render();
				} else if (key === SHARE_KEY) {
					ShareCap.load();
				}
			});
		},
		boot() {
			if (
				this.booted ||
				!document.getElementById(
					'tmpl-moreconvert-compare-popup-template'
				)
			) {
				return;
			}
			this.booted = true;
			Store.load();
			Catalog.load();
			Prefs.load();
			ShareCap.load();
			this.barExpanded = !!barCfg.open_now && Store.items.length > 0;
			// Login state must never come from a possibly cached bootstrap.
			if (visibility.disable_guests) {
				visibility.logged_in = hasLoginCookie();
			}
			$(document.body).toggleClass('mc-guests-disabled', guestBlocked());
			this.ensureSurfaces();
			this.bind();
			this.render();
			this.initQuick();
			const share = window.location.search.match(
				/[?&]mc_share=([a-f0-9]{32})/
			);
			if (share) {
				this.loadShared(share[1]);
				return;
			}
			const addParam = window.location.search.match(
				/[?&]add-to-moreconvert_compare=(\d+)/
			);
			if (addParam) {
				this.cleanUrlParam('add-to-moreconvert_compare');
				this.add(toId(addParam[1]));
			}
			if (/[?&]mc_compare=1/.test(window.location.search)) {
				this.cleanUrlParam('mc_compare');
				if (Store.items.length) {
					this.open();
				}
			}
			// Only products that are missing or stale trigger a request.
			if (Store.items.length && !guestBlocked()) {
				Catalog.ensure(Store.ids());
			}
		},
	};
	$(function () {
		App.boot();
	});
})(jQuery, document, window);
