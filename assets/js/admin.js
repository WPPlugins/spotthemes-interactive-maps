/* SpotThemes Interactive Maps — builder. Uses the same renderer as the front-end (window.SpotThemesMaps). */
(function () {
	'use strict';
	var A = window.SpotThemesMapsAdmin, T = A.i18n;
	var ta = document.getElementById('spotthemes-map-data');
	var root = document.getElementById('spotthemes-builder');
	if (!ta || !root || !window.SpotThemesMaps) { return; }

	var st;
	try { st = JSON.parse(ta.value); } catch (e) { st = {}; }
	st.map = st.map || 'world';
	st.theme = st.theme || 'light';
	st.markers = Array.isArray(st.markers) ? st.markers : [];
	if (typeof st.zoom !== 'boolean') { st.zoom = true; }
	if (typeof st.caption !== 'boolean') { st.caption = true; }

	var VB = { world: [0, 36, 1000, 448] };
	var sel = null, placing = false, inst = null;

	function sync() { ta.value = JSON.stringify(st); }
	/* Add-ons add builder panels: window.SpotThemesMapsBuilderAddons = [{ top, side, pin, panel, itemClick, preview,
	 * mapFile, mapBox, canSearch }]. Hooks return true when they handled something, or a value for ask(). */
	var H = {};
	function addon(name) {
		var args = Array.prototype.slice.call(arguments, 1), any = false;
		(window.SpotThemesMapsBuilderAddons || []).forEach(function (a) {
			if (typeof a[name] === 'function') { try { if (a[name].apply(null, args.concat([H]))) { any = true; } } catch (err) { if (window.console) { window.console.error(err); } } }
		});
		return any;
	}
	/* First answer an add-on gives (null when none). */
	function ask(name) {
		var args = Array.prototype.slice.call(arguments, 1), out = null;
		(window.SpotThemesMapsBuilderAddons || []).some(function (a) {
			if (typeof a[name] !== 'function') { return false; }
			try { out = a[name].apply(null, args.concat([H])); } catch (err) { out = null; }
			return out != null;
		});
		return out;
	}
	// This plugin draws the world map; an add-on may supply other map files.
	function src(map) { return ask('mapFile', map) || A.base + 'world.json?v=' + A.ver; }
	function vbOf(map) { return ask('mapBox', map) || VB.world; }

	/* ---------- tiny DOM helpers (no innerHTML with user data) ---------- */
	function el(tag, attrs, kids) {
		var e = document.createElement(tag);
		attrs = attrs || {};
		Object.keys(attrs).forEach(function (k) {
			var v = attrs[k];
			if (k === 'text') { e.textContent = v; } else if (k === 'class') { e.className = v; } else if (k.indexOf('on') === 0) { e.addEventListener(k.slice(2), v); } else if (v === true) { e.setAttribute(k, ''); } else if (v !== false && v != null) { e.setAttribute(k, v); }
		});
		(kids || []).forEach(function (c) { if (c) { e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); } });
		return e;
	}
	function field(label, input, hint) {
		return el('label', { class: 'spotthemes-b-field' }, [el('span', { text: label }), input, hint ? el('small', { text: hint }) : null]);
	}
	function btn(text, cls, fn) { return el('button', { type: 'button', class: 'button ' + (cls || ''), text: text, onclick: fn }); }
	function select(opts, value, onchange) {
		var s = el('select', { onchange: function () { onchange(s.value); } });
		opts.forEach(function (o) {
			var op = el('option', { value: o[0], text: o[1] });
			if (o[0] === value) { op.selected = true; }
			s.appendChild(op);
		});
		return s;
	}

	/* ---------- layout ---------- */
	root.textContent = '';
	var top = el('div', { class: 'spotthemes-b-top' });
	var main = el('div', { class: 'spotthemes-b-main' });
	var prev = el('div', { class: 'spotthemes-b-preview' });
	var side = el('div', { class: 'spotthemes-b-side' });
	var hint = el('p', { class: 'spotthemes-b-hint' });
	main.appendChild(prev); main.appendChild(side);
	root.appendChild(top); root.appendChild(main);

	function drawTop() {
		top.textContent = '';
		var z = el('input', { type: 'checkbox', checked: st.zoom, onchange: function () { st.zoom = z.checked; sync(); draw(); } });
		var c = el('input', { type: 'checkbox', checked: st.caption, onchange: function () { st.caption = c.checked; sync(); draw(); } });
		top.appendChild(el('label', { class: 'spotthemes-b-chk' }, [z, T.zoom]));
		top.appendChild(el('label', { class: 'spotthemes-b-chk' }, [c, T.caption]));
		addon('top', top, st);
	}

	/* ---------- preview ---------- */
	function draw() {
		if (inst) { inst.destroy(); inst = null; }
		prev.className = 'spotthemes-b-preview spotthemes-map spotthemes-t-light' + (placing ? ' is-placing' : '');
		prev.textContent = '';
		var vb = vbOf(st.map);
		var box = el('div', { class: 'spotthemes-map-box', style: 'aspect-ratio:' + vb[2] + ' / ' + vb[3] });
		prev.appendChild(box);
		prev.appendChild(hint);
		hint.textContent = placing ? T.placeHint : T.empty;
		window.SpotThemesMaps.render(box, {
			src: src(st.map), vb: vb, zoom: st.zoom, caption: st.caption,
			markers: st.markers, i18n: A.front
		}, {
			isPlacing: function () { return placing; },
			onItem: function (it) { if (!placing) { addon('itemClick', it, st); } },
			onMarker: function (i) { if (!placing) { sel = { kind: 'marker', i: i }; panel(); mark(); } },
			onBackground: function (x, y) {
				if (!placing) { return; }
				placing = false;
				addPin({ x: x, y: y, lat: null, lng: null, title: '' });
			}
		}).then(function (r) { inst = r; mark(); addon('preview', r, st); });
	}
	function mark() {
		if (!inst) { return; }
		var list = inst.stage.querySelectorAll('.spotthemes-map-pin');
		for (var i = 0; i < list.length; i++) { list[i].classList.toggle('is-sel', !!(sel && sel.kind === 'marker' && sel.i === i)); }
	}

	function addPin(p) {
		st.markers.push({ x: p.x, y: p.y, lat: p.lat, lng: p.lng, title: p.title || '', html: '', url: '', size: 14, color: 'ink' });
		sel = { kind: 'marker', i: st.markers.length - 1 };
		sync(); draw(); panel();
	}

	/* ---------- side panel ---------- */
	function panel() {
		side.textContent = '';
		if (sel && sel.kind === 'marker' && st.markers[sel.i]) { return pinPanel(sel.i); }
		// Panels that add-ons own (they set sel through H.select_).
		if (sel && sel.kind !== 'marker' && addon('panel', side, sel, st)) { return; }
		sel = null;
		listPanel();
	}

	function listPanel() {
		side.appendChild(el('h3', { text: T.pins + ' · ' + st.markers.length }));
		if (!st.markers.length) { side.appendChild(el('p', { class: 'description', text: T.noPins })); }
		var ul = el('ol', { class: 'spotthemes-b-list' });
		st.markers.forEach(function (m, i) {
			ul.appendChild(el('li', {}, [el('button', { type: 'button', class: 'spotthemes-b-row', onclick: function () { sel = { kind: 'marker', i: i }; panel(); mark(); } }, [
				el('span', { class: 'n', text: String(i + 1).padStart(2, '0') }), el('span', { class: 'x', text: m.title || T.untitled })
			])]));
		});
		side.appendChild(ul);

		side.appendChild(btn(placing ? T.cancel : T.addPin, placing ? '' : 'button-primary', function () { placing = !placing; draw(); panel(); }));
		// Address search works on the world map, and on add-on maps that say they support it.
		if (st.map === 'world' || ask('canSearch', st.map)) {

			var q = el('input', { type: 'search', class: 'widefat', onkeydown: function (e) { if (e.key === 'Enter') { e.preventDefault(); find(); } } });
			var out = el('div', { class: 'spotthemes-b-results' });
			var fb = btn(T.find, '', find);
			side.appendChild(el('h4', { text: T.search }));
			side.appendChild(el('div', { class: 'spotthemes-b-inline' }, [q, fb]));
			side.appendChild(el('small', { class: 'spotthemes-b-small', text: T.searchHint }));
			side.appendChild(out);
			var busy = false;
			function find() {
				var v = q.value.trim();
				if (!v || busy) { return; }
				busy = true; fb.disabled = true;
				fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=5&q=' + encodeURIComponent(v), { headers: { 'Accept-Language': document.documentElement.lang || 'en' } })
					.then(function (r) { return r.ok ? r.json() : []; })
					.then(function (rows) {
						out.textContent = '';
						if (!rows || !rows.length) { out.appendChild(el('p', { class: 'description', text: T.noResult })); return; }
						rows.forEach(function (r) {
							out.appendChild(el('button', { type: 'button', class: 'spotthemes-b-row', text: r.display_name, onclick: function () { placeLatLng(+r.lat, +r.lon, String(r.display_name).split(',')[0], out); } }));
						});
					})
					.catch(function () { out.textContent = T.noResult; })
					.then(function () { setTimeout(function () { busy = false; fb.disabled = false; }, 1200); }); // Nominatim policy: max 1 request/second.
			}

			var la = el('input', { type: 'number', step: 'any', min: -90, max: 90, placeholder: T.lat, onkeydown: noEnter });
			var lo = el('input', { type: 'number', step: 'any', min: -180, max: 180, placeholder: T.lng, onkeydown: noEnter });
			var msg = el('div', {});
			side.appendChild(el('h4', { text: T.useLatLng }));
			side.appendChild(el('div', { class: 'spotthemes-b-inline' }, [la, lo, btn(T.addPin, '', function () {
				if (la.value.trim() === '' || lo.value.trim() === '' || isNaN(+la.value) || isNaN(+lo.value)) { msg.textContent = T.outside; return; }
				placeLatLng(+la.value, +lo.value, '', msg);
			})]));
			side.appendChild(msg);
		}

		addon('side', side, st);
	}

	function placeLatLng(lat, lng, title, msgEl) {
		window.SpotThemesMaps.load(src(st.map)).then(function (d) {
			if (!d || !d.proj) { msgEl.textContent = T.outside; return; }
			var xy = window.spotthemesProject(d.proj, lng, lat);
			var vb = vbOf(st.map);
			if (!xy || xy[0] < vb[0] || xy[1] < vb[1] || xy[0] > vb[0] + vb[2] || xy[1] > vb[1] + vb[3]) {
				msgEl.textContent = T.outside;
				return;
			}
			addPin({ x: xy[0], y: xy[1], lat: lat, lng: lng, title: title });
		}).catch(function () { msgEl.textContent = T.outside; });
	}

	function noEnter(e) { if (e.key === 'Enter') { e.preventDefault(); } }

	function text(label, value, onchange, multi) {
		var i = multi ? el('textarea', { rows: 4, class: 'widefat' }) : el('input', { type: 'text', class: 'widefat', onkeydown: noEnter });
		i.value = value || '';
		i.addEventListener('input', function () { onchange(i.value); sync(); });
		i.addEventListener('change', function () { draw(); });
		return field(label, i);
	}

	function pinPanel(i) {
		var m = st.markers[i];
		side.appendChild(el('h3', { text: T.pins + ' · ' + String(i + 1).padStart(2, '0') }));
		side.appendChild(text(T.title, m.title, function (v) { m.title = v; }));
		side.appendChild(text(T.popup, m.html, function (v) { m.html = v; }, true));
		side.appendChild(text(T.link, m.url, function (v) { m.url = v; }));
		var size = el('input', { type: 'range', min: 8, max: 40, value: m.size || 14, oninput: function () { m.size = +size.value; sync(); }, onchange: draw });
		side.appendChild(field(T.size, size));
		side.appendChild(field(T.color, select([['ink', T.ink], ['green', T.green]], m.color || 'ink', function (v) { m.color = v; sync(); draw(); })));
		addon('pin', side, m, i);
		if (m.lat != null) { side.appendChild(el('p', { class: 'spotthemes-b-small', text: m.lat.toFixed(4) + ', ' + m.lng.toFixed(4) })); }
		side.appendChild(el('div', { class: 'spotthemes-b-actions' }, [
			btn(T.done, 'button-primary', function () { sel = null; draw(); panel(); }),
			btn(T.delete, 'button-link-delete', function () { st.markers.splice(i, 1); sel = null; sync(); draw(); panel(); })
		]));
	}

	H.el = el; H.field = field; H.text = text; H.btn = btn; H.select = select; H.noEnter = noEnter;
	H.sync = sync; H.draw = draw; H.panel = panel; H.drawTop = drawTop; H.src = src; H.T = T; H.A = A; H.vbOf = vbOf;
	H.state = function () { return st; };
	H.select_ = function (s) { sel = s; panel(); };
	function start() { drawTop(); draw(); panel(); sync(); }
	// Wait until every footer script (including add-ons) has loaded.
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
