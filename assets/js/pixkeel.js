/**
 * PixKeel browser runtime.
 *
 * Reads window.pixkeelConfig (printed by PHP), waits for consent when
 * required, loads the platform scripts (fbevents.js, gtag.js) and fires the
 * page events. Extensions register more platforms and triggers through
 * window.PixKeel before DOMContentLoaded (see docs/HOOKS.md).
 *
 * @package PixKeel
 */
(function (window, document) {
	'use strict';

	var cfg = window.pixkeelConfig || {};
	var platformsCfg = cfg.platforms || {};

	/* ------------------------------------------------------------------
	 * Helpers
	 * ---------------------------------------------------------------- */

	function each(obj, fn) {
		if (!obj) { return; }
		if (Array.isArray(obj) || (typeof obj.length === 'number' && typeof obj !== 'string' && typeof obj !== 'function')) {
			for (var i = 0; i < obj.length; i++) { fn(obj[i], i); }
			return;
		}
		Object.keys(obj).forEach(function (k) { fn(obj[k], k); });
	}

	function assign(target) {
		for (var i = 1; i < arguments.length; i++) {
			var src = arguments[i];
			if (src) { Object.keys(src).forEach(function (k) { target[k] = src[k]; }); }
		}
		return target;
	}

	function clone(value) {
		return value == null ? value : JSON.parse(JSON.stringify(value));
	}

	function uuid() {
		if (window.crypto && window.crypto.randomUUID) { return window.crypto.randomUUID(); }
		return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
			var r = Math.random() * 16 | 0;
			return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
		});
	}

	function log() {
		if (cfg.debug && window.console) {
			window.console.log.apply(window.console, ['[PixKeel]'].concat([].slice.call(arguments)));
		}
	}

	function loadScript(src, attrs) {
		var s = document.createElement('script');
		s.async = true;
		s.src = src;
		each(attrs, function (v, k) { s.setAttribute(k, v); });
		(document.head || document.body).appendChild(s);
		return s;
	}

	/* ------------------------------------------------------------------
	 * Hooks for extensions
	 * ---------------------------------------------------------------- */

	var hooks = { filter: {}, action: {} };

	function addHook(type, name, fn, priority) {
		var list = hooks[type][name] = hooks[type][name] || [];
		list.push({ fn: fn, priority: typeof priority === 'number' ? priority : 10 });
		list.sort(function (a, b) { return a.priority - b.priority; });
	}

	function applyFilters(name, value) {
		var args = [].slice.call(arguments, 2);
		each(hooks.filter[name] || [], function (h) {
			try { value = h.fn.apply(null, [value].concat(args)); } catch (e) { log('filter failed', name, e); }
		});
		return value;
	}

	function doAction(name) {
		var args = [].slice.call(arguments, 1);
		each(hooks.action[name] || [], function (h) {
			try { h.fn.apply(null, args); } catch (e) { log('action failed', name, e); }
		});
	}

	/* ------------------------------------------------------------------
	 * Consent (WP Consent API)
	 * ---------------------------------------------------------------- */

	function consentGiven(slug) {
		var category = (platformsCfg[slug] || {}).consentCategory || 'marketing';
		var granted = true;
		if ((cfg.consent || {}).required) {
			granted = typeof window.wp_has_consent === 'function' ? !!window.wp_has_consent(category) : false;
		}
		return !!applyFilters('consent', granted, slug, category);
	}

	/* ------------------------------------------------------------------
	 * gtag.js (shared by GA4 and Google Ads)
	 * ---------------------------------------------------------------- */

	var gtagLoaded = false;

	function gtag() {
		window.dataLayer = window.dataLayer || [];
		window.dataLayer.push(arguments);
	}

	function gtagInit(firstId) {
		window.dataLayer = window.dataLayer || [];
		window.gtag = window.gtag || gtag;
		if (gtagLoaded) { return; }
		gtagLoaded = true;
		doAction('gtagInit', window.gtag);
		window.gtag('js', new Date());
		loadScript('https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(firstId));
	}

	/* ------------------------------------------------------------------
	 * Platforms
	 * ---------------------------------------------------------------- */

	var Platforms = {};
	var loaded = {};

	var META_STANDARD = ['AddPaymentInfo', 'AddToCart', 'AddToWishlist', 'CompleteRegistration', 'Contact', 'CustomizeProduct', 'Donate', 'FindLocation', 'InitiateCheckout', 'Lead', 'PageView', 'Purchase', 'Schedule', 'Search', 'StartTrial', 'SubmitApplication', 'Subscribe', 'ViewContent'];

	Platforms.meta = {
		load: function (options) {
			if (!window.fbq) {
				// Meta's base code, unminified.
				var fbq = function () {
					if (fbq.callMethod) {
						fbq.callMethod.apply(fbq, arguments);
					} else {
						fbq.queue.push(arguments);
					}
				};
				window.fbq = fbq;
				if (!window._fbq) { window._fbq = fbq; }
				fbq.push = fbq;
				fbq.loaded = true;
				fbq.version = '2.0';
				fbq.queue = [];
				loadScript('https://connect.facebook.net/en_US/fbevents.js');
			}
			var userData = applyFilters('metaUserData', assign({}, options.userData || {}), options);
			each(options.ids, function (id) { window.fbq('init', id, userData); });
		},
		fire: function (payload, eventID) {
			var method = META_STANDARD.indexOf(payload.name) !== -1 ? 'trackSingle' : 'trackSingleCustom';
			each(payload.ids, function (id) {
				window.fbq(method, id, payload.name, payload.params, { eventID: eventID });
			});
		}
	};

	Platforms.ga4 = {
		load: function (options) {
			if (!options.ids.length) { return; }
			gtagInit(options.ids[0]);
			each(options.ids, function (id) {
				window.gtag('config', id, applyFilters('ga4Config', assign({}, (options.config || {})[id] || {}), id, options));
			});
		},
		fire: function (payload, eventID) {
			if (payload.configOnly) { return; }
			var params = assign({}, payload.params, { send_to: payload.ids, event_id: eventID });
			window.gtag('event', payload.name, params);
		}
	};

	Platforms.google_ads = {
		load: function (options) {
			if (!options.ids.length) { return; }
			gtagInit(options.ids[0]);
			each(options.ids, function (id) {
				window.gtag('config', id, applyFilters('googleAdsConfig', {}, id, options));
			});
		},
		fire: function (payload) {
			var labels = payload.labels && payload.labels.length ? payload.labels : payload.ids;
			window.gtag('event', payload.name, assign({}, payload.params, { send_to: labels }));
		}
	};

	function registerPlatform(slug, impl) {
		Platforms[slug] = impl;
	}

	function ensureLoaded(slug) {
		if (loaded[slug]) { return true; }
		if (!platformsCfg[slug] || !Platforms[slug] || !consentGiven(slug)) { return false; }
		try {
			Platforms[slug].load(platformsCfg[slug]);
			loaded[slug] = true;
			log('loaded', slug);
			doAction('platformLoaded', slug, platformsCfg[slug]);
		} catch (e) {
			log('load failed', slug, e);
		}
		return !!loaded[slug];
	}

	/* ------------------------------------------------------------------
	 * Firing
	 * ---------------------------------------------------------------- */

	/**
	 * Fire an event on every platform (or only on the slugs in `only`).
	 *
	 * @param {Object} event Event descriptor ({ key, kind, name, eventID, platforms }).
	 * @param {Object} extra Extra params merged into every platform's params.
	 * @param {Array}  only  Optional list of platform slugs.
	 */
	function fire(event, extra, only) {
		event = applyFilters('event', event, extra, only);
		if (!event) { return; }
		var eventID = (event.kind === 'static' && event.eventID) ? event.eventID : uuid();
		each(event.platforms, function (payload, slug) {
			if (only && only.indexOf(slug) === -1) { return; }
			if (!ensureLoaded(slug)) { return; }
			var p = assign({}, payload, { params: assign({}, payload.params, extra || {}) });
			p = applyFilters('payload', p, slug, event, eventID);
			if (!p) { return; }
			try {
				Platforms[slug].fire(p, eventID, event);
				log(slug, p.name, p.params, eventID);
				doAction('fired', slug, p, event, eventID);
			} catch (e) {
				log('fire failed', slug, e);
			}
		});
		try {
			window.dispatchEvent(new CustomEvent('pixkeel:event', { detail: { key: event.key, name: event.name, eventID: eventID } }));
		} catch (e) { /* Old browsers. */ }
	}

	function catalogEntry(group, id) {
		var c = cfg.catalog || {};
		return c[group] && c[group][String(id)] ? c[group][String(id)] : null;
	}

	/** Multiply quantities and values of a per-item payload. */
	function scaleParams(params, qty) {
		if (!qty || qty === 1) { return params; }
		var p = clone(params);
		if (typeof p.value === 'number') { p.value = Math.round(p.value * qty * 100) / 100; }
		each(['contents', 'items'], function (k) {
			each(p[k] || [], function (it) { if (it && typeof it.quantity === 'number') { it.quantity = it.quantity * qty; } });
		});
		if (typeof p.num_items === 'number') { p.num_items = p.num_items * qty; }
		return applyFilters('scaleParams', p, params, qty);
	}

	/**
	 * Fire a per-item event of the catalog, gated by the page event that
	 * declared the trigger.
	 */
	function fireCatalog(group, id, gate, qty) {
		var entry = catalogEntry(group, id);
		if (!entry) { return false; }
		qty = Math.max(1, Math.min(999, Math.round(qty || 1)));
		var platforms = {};
		each(entry.platforms, function (payload, slug) {
			if (gate && gate.platforms && !gate.platforms[slug]) { return; }
			platforms[slug] = assign({}, payload, { params: scaleParams(payload.params, qty), baseParams: payload.params });
		});
		fire({ key: entry.key, kind: 'dynamic', name: entry.name, platforms: platforms, quantity: qty, item: String(id) }, {});
		return true;
	}

	/* ------------------------------------------------------------------
	 * Triggers
	 * ---------------------------------------------------------------- */

	var Triggers = {};

	Triggers.woo_add_to_cart = function (event) {
		document.addEventListener('click', function (e) {
			var btn = e.target.closest && e.target.closest('.add_to_cart_button:not(.product_type_variable):not(.product_type_grouped):not(.product_type_external), .single_add_to_cart_button, .wc-block-components-product-button__button');
			if (!btn || btn.classList.contains('disabled') || btn.getAttribute('aria-disabled') === 'true') { return; }
			var form = btn.closest('form.cart');
			var id = '';
			var qty = 1;
			if (form) {
				if (form.classList.contains('grouped_form')) {
					each(form.querySelectorAll('input[name^="quantity["]'), function (input) {
						var q = parseFloat(input.value) || 0;
						var gid = (input.name.match(/quantity\[(\d+)\]/) || [])[1];
						if (q > 0 && gid) { fireCatalog('woo_add_to_cart', gid, event, q); }
					});
					return;
				}
				var variation = form.querySelector('[name="variation_id"]');
				var product = form.querySelector('[name="add-to-cart"], [name="product_id"]');
				id = (variation && variation.value && variation.value !== '0') ? variation.value : (product ? product.value : btn.value);
				var q = form.querySelector('[name="quantity"]');
				qty = q ? parseFloat(q.value) || 1 : 1;
			} else {
				id = btn.getAttribute('data-product_id') || '';
				qty = parseFloat(btn.getAttribute('data-quantity')) || 1;
			}
			if (id) { fireCatalog('woo_add_to_cart', id, event, qty); }
		}, true);
	};

	function registerTrigger(type, binder) {
		Triggers[type] = binder;
	}

	/* ------------------------------------------------------------------
	 * Boot
	 * ---------------------------------------------------------------- */

	var booted = {};
	var started = false;

	/** Load consented platforms and fire static events not fired yet. */
	function boot() {
		each(platformsCfg, function (options, slug) { ensureLoaded(slug); });
		each(cfg.events || [], function (event) {
			if (event.kind !== 'static') { return; }
			var pending = Object.keys(event.platforms || {}).filter(function (slug) {
				return loaded[slug] && !booted[event.key + '|' + slug];
			});
			if (!pending.length) { return; }
			each(pending, function (slug) { booted[event.key + '|' + slug] = true; });
			fire(event, {}, pending);
		});
	}

	function bindTriggers() {
		each(cfg.events || [], function (event) {
			if (event.kind === 'static') { return; }
			var type = (event.trigger || {}).type;
			if (type && Triggers[type]) {
				try { Triggers[type](event, event.trigger, api); } catch (e) { log('trigger failed', type, e); }
			}
		});
	}

	function init() {
		if (started) { return; }
		started = true;
		log('v' + cfg.version, cfg);
		doAction('init', api);
		bindTriggers();
		boot();
		document.addEventListener('wp_listen_for_consent_change', function () { boot(); });
		doAction('ready', api);
	}

	var api = {
		version: cfg.version,
		config: cfg,
		registerPlatform: registerPlatform,
		registerTrigger: registerTrigger,
		addFilter: function (name, fn, priority) { addHook('filter', name, fn, priority); },
		addAction: function (name, fn, priority) { addHook('action', name, fn, priority); },
		applyFilters: applyFilters,
		doAction: doAction,
		fire: fire,
		fireCatalog: fireCatalog,
		fireKey: function (key, extra) {
			each(cfg.events || [], function (e) { if (e.key === key) { fire(e, extra || {}); } });
		},
		consentGiven: consentGiven,
		consentChanged: boot,
		loadScript: loadScript,
		isLoaded: function (slug) { return !!loaded[slug]; },
		utils: { each: each, assign: assign, clone: clone, uuid: uuid, log: log }
	};

	window.PixKeel = api;

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		setTimeout(init, 0);
	}
}(window, document));
