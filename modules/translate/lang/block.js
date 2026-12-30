// Blocco "Selettore della lingua": anteprima dal server e opzioni di lato.
(function (blocks, el, editor, ui, Preview) {
	blocks.registerBlockType('ad-addons/lingue', {
		edit: function (props) {
			var toggles = Object.keys(window.AD_LINGUE).map(function (key) {
				return el.createElement(ui.ToggleControl, {
					key: key, label: window.AD_LINGUE[key], checked: !!props.attributes[key], __nextHasNoMarginBottom: true,
					onChange: function (value) { var next = {}; next[key] = value; props.setAttributes(next); }
				});
			});
			return el.createElement('div', editor.useBlockProps(),
				el.createElement(editor.InspectorControls, null, el.createElement(ui.PanelBody, { title: window.AD_LINGUE_TITLE }, toggles)),
				el.createElement(ui.Disabled, null, el.createElement(Preview.default || Preview, { block: 'ad-addons/lingue', attributes: props.attributes, skipBlockSupportAttributes: true })));
		},
		save: function () { return null; }
	});
})(wp.blocks, wp.element, wp.blockEditor, wp.components, wp.serverSideRender);
