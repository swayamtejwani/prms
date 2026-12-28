document.querySelectorAll('[data-job-directory]').forEach((directory) => {
	const link = directory.querySelector('[data-job-show-all]');
	const list = directory.querySelector('[data-job-list]');
	const status = directory.querySelector('[data-job-status]');

	if (!link || !list || !status || !window.fetch) {
		return;
	}

	let loading = false;
	link.addEventListener('click', async (event) => {
		if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
			return;
		}

		event.preventDefault();
		if (loading) {
			return;
		}

		loading = true;
		list.setAttribute('aria-busy', 'true');
		status.textContent = '';

		try {
			const response = await fetch(link.href, { credentials: 'same-origin' });
			if (!response.ok) {
				throw new Error('Could not load job results.');
			}

			const page = new DOMParser().parseFromString(await response.text(), 'text/html');
			const fullList = page.getElementById(directory.id)?.querySelector('[data-job-list]');
			if (!fullList) {
				throw new Error('Job results were missing.');
			}

			const visible = new Set(Array.from(list.children, (card) => card.dataset.jobCard));
			const newCards = Array.from(fullList.children).filter((card) => !visible.has(card.dataset.jobCard));
			list.append(...newCards);
			(newCards[0] || list.lastElementChild)?.querySelector('h3')?.focus();
			link.remove();
			status.textContent = status.dataset.loaded;
		} catch {
			status.textContent = status.dataset.error;
			status.classList.remove('screen-reader-text');
		} finally {
			list.removeAttribute('aria-busy');
			loading = false;
		}
	});
});
