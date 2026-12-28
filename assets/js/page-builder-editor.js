(() => {
	const acf = window.acf;
	if (!acf) {
		return;
	}

	const key = (name) => `[data-key="field_prms_pb_faq_explorer_${name}"]`;
	acf.addFilter('wysiwyg_tinymce_settings', (settings, id, field) => {
		if (field.get('key') === 'field_prms_pb_hero_heading') {
			settings.style_formats = [{ title: 'Highlight', inline: 'span', classes: 'prms-hero__highlight' }];
			settings.content_style = `${settings.content_style || ''} .prms-hero__highlight { color: #dc2626; }`;
		}
		return settings;
	});
	const refresh = () => {
		document.querySelectorAll('.prms-builder-internal').forEach((field) => { field.hidden = true; });
		document.querySelectorAll('.layout[data-layout="faq_explorer"]').forEach((layout) => {
			if (layout.closest('.acf-clone')) {
				return;
			}

			const choices = new Map();
			layout.querySelectorAll(`${key('categories')} .acf-row:not(.acf-clone)`).forEach((row) => {
				const value = row.querySelector(`${key('categories_key')} input`)?.value.trim();
				const label = row.querySelector(`${key('categories_label')} input`)?.value.trim();
				if (value && label) {
					choices.set(value, label);
				}
			});

			layout.querySelectorAll(`${key('questions_category_key')} select`).forEach((select) => {
				if (select.closest('.acf-clone')) {
					return;
				}

				const selected = select.value;
				const blank = select.querySelector('option[value=""]');
				const options = [new Option(blank?.textContent ?? '', '')];
				choices.forEach((label, value) => options.push(new Option(label, value)));
				select.replaceChildren(...options);
				select.value = choices.has(selected) ? selected : '';
			});
		});
	};

	acf.addAction('ready', refresh);
	acf.addAction('append', refresh);
	acf.addAction('remove', () => window.requestAnimationFrame(refresh));
	document.addEventListener('input', ({ target }) => {
		if (target.closest(`${key('categories_key')}, ${key('categories_label')}`)) {
			refresh();
		}
	});
})();
