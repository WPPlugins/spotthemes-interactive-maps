/* SpotThemes Interactive Maps — front-end renderer. Vanilla JS, no dependencies.
 * Layout is percent-based (pins sit at % of the viewBox), so maps render correctly
 * inside hidden tabs/accordions without re-measuring. */
(function () {
	'use strict';

	var NS = 'http://www.w3.org/2000/svg';
	var cache = {};

	function load(src) {
		if (!cache[src]) {
			cache[src] = fetch(src, { credentials: 'same-origin' }).then(function (r) {
				if (!r.ok) { throw new Error('HTTP ' + r.status); }
				return r.json();
			});
			cache[src].catch(function () { delete cache[src]; });
		}
		return cache[src];
	}

	function h(tag, cls, parent) {
		var e = document.createElement(tag);
		if (cls) { e.className = cls; }
		if (parent) { parent.appendChild(e); }
		return e;
	}
	function s(tag, attrs, parent) {
		var e = document.createElementNS(NS, tag);
		for (var k in attrs) { if (Object.prototype.hasOwnProperty.call(attrs, k)) { e.setAttribute(k, attrs[k]); } }
		if (parent) { parent.appendChild(e); }
		return e;
	}
	function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
	function has(it) { return !!(it && (it.title || it.html || it.url)); }

	/**
	 * Render a map into `box`.
	 * @param {HTMLElement} box
	 * @param {Object} cfg   {src, vb, zoom, caption, markers, i18n}
	 * @param {Object} [hooks] admin only: {onMarker(i), onItem(item), onBackground(x,y), isPlacing()}
	 * @return {Promise<{destroy:Function, stage:HTMLElement}>}
	 */
	function render(box, cfg, hooks) {
		hooks = hooks || null;
		var t = cfg.i18n || {};
		return load(cfg.src).then(function (data) {
			box.textContent = '';
			var vb = cfg.vb || data.vb;
			var stage = h('div', 'spotthemes-map-stage', box);
			var layer = h('div', 'spotthemes-map-layer', stage);
			var svg = s('svg', { viewBox: vb.join(' '), class: 'spotthemes-map-svg', focusable: 'false' }, layer);
			if (data.grat) { s('path', { d: data.grat, class: 'spotthemes-grat' }, svg); }
			if (data.sphere) { s('path', { d: data.sphere, class: 'spotthemes-sph' }, svg); }

			var items = [];
			var shapes = {}, pinEls = [], viewFns = [], tipFns = [];
			/* Registers an element that opens a popup: it = {el, title, html, url}. Pins use it; add-ons may too. */
			function addItem(it) {
				var e = it.el;
				if (!/^(button|a)$/i.test(e.tagName)) {
					e.setAttribute('tabindex', '0');
					e.setAttribute('role', 'button');
				}
				e.setAttribute('aria-label', it.title || (t.open || 'Open'));
				e.__spotthemes = items.push(it) - 1;
				return it;
			}
			// Each country is drawn with its name, so screen readers and a mouse hover can tell which one it is.
			data.f.forEach(function (f) {
				var p = s('path', { d: f.d, class: 'spotthemes-land', 'data-id': f.id }, svg);
				if (f.n) { s('title', {}, p).textContent = f.n; }
				shapes[f.id] = p;
			});

			var pins = h('div', 'spotthemes-map-pins', layer);
			(cfg.markers || []).forEach(function (m, i) {
				var it = { kind: 'marker', index: i, title: m.title || '', html: m.html || '', url: m.url || '' };
				var live = hooks || has(it);
				var b = h(live ? 'button' : 'span', 'spotthemes-map-pin' + (m.color === 'green' ? ' is-g' : ''), pins);
				if (live) { b.type = 'button'; }
				b.style.left = ((m.x - vb[0]) / vb[2] * 100) + '%';
				b.style.top = ((m.y - vb[1]) / vb[3] * 100) + '%';
				b.style.setProperty('--s', (m.size || 14) + 'px');
				it.el = b;
				pinEls[i] = b;
				if (live) { addItem(it); }
			});

			var tip = h('div', 'spotthemes-map-tip', stage);
			tip.hidden = true;
			tip.setAttribute('role', 'dialog');

			var z = 1, tx = 0, ty = 0;
			if (cfg.zoom) {
				var ctrl = h('div', 'spotthemes-map-ctrl', stage);
				[['+', t.zoomIn, function () { zoomBy(1.6); }],
				 ['−', t.zoomOut, function () { zoomBy(1 / 1.6); }],
				 ['⟲', t.reset, function () { setView(1, 0, 0); }]].forEach(function (c) {
					var b = h('button', 'spotthemes-map-rb', ctrl);
					b.type = 'button';
					b.textContent = c[0];
					b.setAttribute('aria-label', c[1] || c[0]);
					b.addEventListener('click', c[2]);
				});
				if (cfg.caption) { h('div', 'spotthemes-map-cap', stage).textContent = t.caption || ''; }
			}

			// will-change only while moving: a layer that keeps it is drawn once at 1x and gets blurry when zoomed in.
			var still = 0;
			function apply() {
				layer.style.willChange = 'transform';
				clearTimeout(still);
				still = setTimeout(function () { layer.style.willChange = ''; }, 200);
				layer.style.transform = 'translate(' + tx + 'px,' + ty + 'px) scale(' + z + ')';
				layer.style.setProperty('--z', z);
				stage.classList.toggle('is-zoomed', z > 1.001);
				for (var v = 0; v < viewFns.length; v++) { viewFns[v](z, tx, ty); }
			}
			function setView(nz, nx, ny) {
				var W = stage.clientWidth, H = stage.clientHeight;
				z = clamp(nz, 1, 8);
				tx = z <= 1 ? 0 : clamp(nx, W - W * z, 0);
				ty = z <= 1 ? 0 : clamp(ny, H - H * z, 0);
				apply();
				hideTip();
			}
			function zoomAt(nz, cx, cy, base) {
				base = base || { z: z, tx: tx, ty: ty, cx: cx, cy: cy };
				nz = clamp(nz, 1, 8);
				setView(nz, cx - (base.cx - base.tx) * nz / base.z, cy - (base.cy - base.ty) * nz / base.z);
			}
			function zoomBy(f) { zoomAt(z * f, stage.clientWidth / 2, stage.clientHeight / 2); }

			/* ---------- tooltip ---------- */
			var cur = null;
			function itemOf(target) {
				var e = target;
				while (e && e !== stage) {
					if (typeof e.__spotthemes === 'number') { return items[e.__spotthemes]; }
					e = e.parentNode;
				}
				return null;
			}
			function showTip(it, pt, pinned) {
				if (!has(it) && !hooks) { return; }
				tip.textContent = '';
				h('div', 'spotthemes-map-h', tip).textContent = it.title || '';
				if (it.html) { h('div', 'spotthemes-map-m', tip).innerHTML = it.html; } // Cleaned with wp_kses_post on save.
				if (it.url && !hooks && /^(https?:\/\/|\/)/i.test(it.url)) {
					var a = h('a', 'spotthemes-map-go', tip);
					a.href = it.url;
					a.textContent = (t.open || 'Open') + ' →';
				}
				if (pinned) {
					var x = h('button', 'spotthemes-map-x', tip);
					x.type = 'button';
					x.setAttribute('aria-label', t.close || 'Close');
					x.textContent = '×';
					x.addEventListener('click', function () { hideTip(true); });
				}
				tipFns.forEach(function (fn) { try { fn(tip, it); } catch (err) { /* ignore */ } });
				tip.hidden = false;
				tip.classList.toggle('is-pinned', !!pinned);
				var sr = stage.getBoundingClientRect();
				if (!pt) {
					var r = it.el.getBoundingClientRect();
					pt = { x: r.left + r.width / 2, y: r.top + r.height / 2 };
				}
				var W = sr.width, H = sr.height, tw = tip.offsetWidth, th = tip.offsetHeight;
				var px = pt.x - sr.left, py = pt.y - sr.top;
				// Design 01: popup sits to the right of the pin, a little above it; flips left near the edge.
				var left = px + 18;
				if (left + tw > W - 8) { left = px - 18 - tw; }
				if (left < 8) { left = clamp(px - tw / 2, 8, Math.max(8, W - tw - 8)); }
				var top = clamp(py - 30, 8, Math.max(8, H - th - 8));
				tip.style.left = left + 'px';
				tip.style.top = top + 'px';
				cur = { it: it, pinned: !!pinned };
			}
			function hideTip(refocus) {
				if (!cur) { return; }
				var el = cur.it.el;
				tip.hidden = true;
				cur = null;
				if (refocus && el && el.focus) { el.focus(); }
			}

			/* ---------- pointer: pan, pinch, hover, tap ---------- */
			var pts = {}, count = 0, start = null, moved = false, lastType = 'mouse';
			function rel(e) { var r = stage.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; }
			function pinchBase() {
				var k = Object.keys(pts), a = pts[k[0]], b = pts[k[1]];
				var r = stage.getBoundingClientRect();
				return { d: Math.hypot(a.x - b.x, a.y - b.y) || 1, cx: (a.x + b.x) / 2 - r.left, cy: (a.y + b.y) / 2 - r.top, z: z, tx: tx, ty: ty };
			}
			function onDown(e) {
				lastType = e.pointerType || 'mouse';
				if (e.target.closest && e.target.closest('.spotthemes-map-ctrl,.spotthemes-map-tip')) { return; }
				if (e.pointerType === 'mouse' && e.button !== 0) { return; }
				pts[e.pointerId] = { x: e.clientX, y: e.clientY };
				count = Object.keys(pts).length;
				moved = false;
				start = count === 2 ? pinchBase() : { x: e.clientX, y: e.clientY, tx: tx, ty: ty, cap: false };
			}
			function onMove(e) {
				if (!pts[e.pointerId]) { return; }
				pts[e.pointerId] = { x: e.clientX, y: e.clientY };
				if (count === 2 && start && start.d) {
					var b = pinchBase();
					moved = true;
					zoomAt(start.z * b.d / start.d, b.cx, b.cy, start);
					e.preventDefault();
				} else if (count === 1 && start && z > 1.001) {
					var dx = e.clientX - start.x, dy = e.clientY - start.y;
					if (!moved && Math.hypot(dx, dy) < 5) { return; }
					moved = true;
					if (!start.cap) { try { stage.setPointerCapture(e.pointerId); } catch (err) { /* ignore */ } start.cap = true; }
					var W = stage.clientWidth, H = stage.clientHeight;
					tx = clamp(start.tx + dx, W - W * z, 0);
					ty = clamp(start.ty + dy, H - H * z, 0);
					apply();
					hideTip();
				}
			}
			function onUp(e) {
				if (!pts[e.pointerId]) { return; }
				delete pts[e.pointerId];
				count = Object.keys(pts).length;
				if (count === 1) {
					var k = Object.keys(pts)[0];
					start = { x: pts[k].x, y: pts[k].y, tx: tx, ty: ty, cap: false };
				} else if (!count) { start = null; }
			}
			function onClickCapture(e) {
				if (moved) { e.stopPropagation(); e.preventDefault(); moved = false; }
			}
			function onClick(e) {
				var it = itemOf(e.target);
				if (hooks) {
					var placing = hooks.isPlacing && hooks.isPlacing();
					if (!placing && it && it.kind === 'marker' && hooks.onMarker) { hooks.onMarker(it.index); return; }
					if (!placing && it && hooks.onItem) { hooks.onItem(it); return; }
					if ((placing || !it) && hooks.onBackground && !e.target.closest('.spotthemes-map-ctrl,.spotthemes-map-tip')) {
						var m = svg.getScreenCTM();
						if (m) {
							var p = svg.createSVGPoint();
							p.x = e.clientX; p.y = e.clientY;
							p = p.matrixTransform(m.inverse());
							hooks.onBackground(Math.round(p.x * 10) / 10, Math.round(p.y * 10) / 10);
						}
					}
					return;
				}
				if (!it) {
					if (!e.target.closest('.spotthemes-map-tip')) { hideTip(); }
					return;
				}
				// Mouse: a link-only item opens directly. Touch: first tap shows the popup with the link.
				if (lastType === 'mouse' && it.url && !it.html && /^https?:\/\//i.test(it.url)) { window.location.href = it.url; return; }
				// A click from Enter or Space has no pointer position (detail 0): place the popup at the item.
				showTip(it, e.detail ? { x: e.clientX, y: e.clientY } : null, true);
			}
			function onOver(e) {
				if (e.pointerType !== 'mouse' || (cur && cur.pinned)) { return; }
				var it = itemOf(e.target);
				if (it) { showTip(it, { x: e.clientX, y: e.clientY }, false); }
			}
			function onOut(e) {
				if (e.pointerType !== 'mouse' || !cur || cur.pinned) { return; }
				var to = itemOf(e.relatedTarget);
				if (to !== cur.it) { hideTip(); }
			}
			function onWheel(e) {
				if (!cfg.zoom || !(e.ctrlKey || e.metaKey)) { return; }
				e.preventDefault();
				var p = rel(e);
				zoomAt(z * Math.exp(-e.deltaY * 0.01), p.x, p.y);
			}
			function onKey(e) {
				var it = itemOf(e.target);
				if (e.key === 'Escape') { if (cur) { hideTip(true); e.preventDefault(); } return; }
				// Pins are buttons (Enter clicks them); other registered elements open their popup on Enter or Space.
				if (it && !/^(button|a)$/i.test(it.el.tagName) && (e.key === 'Enter' || e.key === ' ')) {
					e.preventDefault();
					if (hooks && hooks.onItem) { hooks.onItem(it); return; }
					showTip(it, null, true);
					var a = tip.querySelector('a,button');
					if (a) { a.focus(); }
				}
			}
			function onFocusIn(e) {
				var it = itemOf(e.target);
				if (it && (!cur || !cur.pinned)) { showTip(it, null, false); }
			}
			function onFocusOut(e) {
				if (cur && !cur.pinned && !stage.contains(e.relatedTarget)) { hideTip(); }
			}
			function onDoc(e) { if (cur && cur.pinned && !stage.contains(e.target)) { hideTip(); } }

			stage.addEventListener('pointerdown', onDown);
			stage.addEventListener('pointermove', onMove);
			stage.addEventListener('pointerup', onUp);
			stage.addEventListener('pointercancel', onUp);
			stage.addEventListener('click', onClickCapture, true);
			stage.addEventListener('click', onClick);
			stage.addEventListener('pointerover', onOver);
			stage.addEventListener('pointerout', onOut);
			stage.addEventListener('wheel', onWheel, { passive: false });
			stage.addEventListener('keydown', onKey);
			stage.addEventListener('focusin', onFocusIn);
			stage.addEventListener('focusout', onFocusOut);
			document.addEventListener('click', onDoc);

			var lastW = 0, ro = null;
			if (window.ResizeObserver) {
				ro = new ResizeObserver(function () {
					var w = stage.clientWidth;
					if (w && w !== lastW) { lastW = w; if (z > 1.001) { setView(1, 0, 0); } else { hideTip(); } }
				});
				ro.observe(stage);
			}
			apply();

			return {
				stage: stage,
				svg: svg,
				layer: layer,
				pins: pins,
				vb: vb,
				data: data,
				items: items,
				shapes: shapes,
				pinEls: pinEls,
				setView: setView,
				zoom: function () { return z; },
				onView: function (fn) { viewFns.push(fn); },
				addItem: addItem,
				/* fn(tipElement, item) runs each time a popup is filled, before it is shown. */
				onTip: function (fn) { tipFns.push(fn); },
				hideTip: hideTip,
				/* Open the popup of any registered element. */
				openItem: function (el) {
					if (el && typeof el.__spotthemes === 'number') { showTip(items[el.__spotthemes], null, true); }
				},
				destroy: function () {
					document.removeEventListener('click', onDoc);
					if (ro) { ro.disconnect(); }
					box.textContent = '';
				}
			};
		});
	}

	function mount(el) {
		if (el.classList.contains('is-init')) { return; }
		el.classList.add('is-init');
		var box = el.querySelector('.spotthemes-map-box');
		if (!box) { return; }
		var cfg;
		try { cfg = JSON.parse(el.getAttribute('data-spotthemes-map')); } catch (e) { return; }
		var go = function () {
			render(box, cfg).then(function (api) {
				el.classList.add('is-ready');
				el.__spotthemesApi = api;
				for (var a = 0; a < addons.length; a++) { try { addons[a](el, cfg, api); } catch (err) { if (window.console) { window.console.error(err); } } }
			}, function () {
				box.textContent = (cfg.i18n && cfg.i18n.failed) || '';
				el.classList.add('is-failed');
			});
		};
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (en) {
				if (en.some(function (x) { return x.isIntersecting; })) { io.disconnect(); go(); }
			}, { rootMargin: '400px' });
			io.observe(el);
		} else { go(); }
	}

	function scan(root) {
		var list = (root || document).querySelectorAll('[data-spotthemes-map]:not(.is-init)');
		for (var i = 0; i < list.length; i++) { mount(list[i]); }
	}

	var addons = [];
	/* Add-ons register here: fn(rootEl, cfg, api) runs for every map, also ones already on the page. */
	function use(fn) {
		addons.push(fn);
		var ready = document.querySelectorAll('[data-spotthemes-map].is-ready');
		for (var i = 0; i < ready.length; i++) {
			if (ready[i].__spotthemesApi) { try { fn(ready[i], JSON.parse(ready[i].getAttribute('data-spotthemes-map')), ready[i].__spotthemesApi); } catch (err) { /* ignore */ } }
		}
	}

	window.SpotThemesMaps = { render: render, scan: scan, load: load, use: use };

	function init() {
		scan();
		if ('MutationObserver' in window) {
			var queued = false;
			new MutationObserver(function () {
				if (queued) { return; }
				queued = true;
				(window.requestAnimationFrame || setTimeout)(function () { queued = false; scan(); });
			}).observe(document.documentElement, { childList: true, subtree: true }); // Not body: in the block editor frame it may not exist yet.
		}
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
