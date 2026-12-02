/* Block editor UI for spotthemes/map. Plain JS (no build step), server-side rendered preview. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__;
	var be = wp.blockEditor, C = wp.components;
	var maps = (window.SpotThemesMapsBlock && window.SpotThemesMapsBlock.maps) || [];
	wp.blocks.registerBlockType('spotthemes/map', {
		edit: function (props) {
			var id = props.attributes.id;
			var opts = [{ value: 0, label: __('Choose a map', 'spotthemes-interactive-maps') }].concat(maps.map(function (m) { return { value: m.id, label: m.title }; }));
			var picker = el(C.SelectControl, { label: __('Map', 'spotthemes-interactive-maps'), value: id, options: opts, onChange: function (v) { props.setAttributes({ id: parseInt(v, 10) || 0 }); } });
			var bp = be.useBlockProps();
			return el('div', bp,
				el(be.InspectorControls, null, el(C.PanelBody, { title: __('Map', 'spotthemes-interactive-maps') }, picker,
					maps.length ? null : el('p', null, el('a', { href: window.SpotThemesMapsBlock.newUrl }, __('Create your first map', 'spotthemes-interactive-maps'))))),
				id ? el(wp.serverSideRender, { block: 'spotthemes/map', attributes: { id: id } })
					: el(C.Placeholder, { icon: 'location-alt', label: __('Interactive map', 'spotthemes-interactive-maps') }, picker)
			);
		},
		save: function () { return null; }
	});
})(window.wp);
