document.querySelectorAll('[data-prms-submissions-bulk]').forEach((form) => {
	const all = form.querySelector('[data-prms-select-all]');
	const rows = Array.from(form.querySelectorAll('input[name="applications[]"]'));
	if (!all || !rows.length) {
		return;
	}

	function reflectSelection() {
		const selected = rows.filter((row) => row.checked).length;
		all.checked = selected === rows.length;
		all.indeterminate = selected > 0 && selected < rows.length;
	}

	all.hidden = false;
	reflectSelection();
	all.addEventListener('change', () => {
		rows.forEach((row) => {
			row.checked = all.checked;
		});
		reflectSelection();
	});
	rows.forEach((row) => row.addEventListener('change', reflectSelection));
});
