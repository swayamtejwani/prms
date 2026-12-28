document.querySelectorAll('[data-job-directory]').forEach((directory) => {
	const results = directory.querySelector('[data-job-results]');
	const status = directory.querySelector('[data-job-status]');
	const filters = Array.from(directory.querySelectorAll('[data-job-category]'));

	if (!results || !status || !window.fetch || !window.AbortController) {
		return;
	}

	let pending;
	directory.addEventListener('click', async (event) => {
		const link = event.target.closest('[data-job-category], [data-job-show-all]');
		if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
			return;
		}

		event.preventDefault();
		pending?.abort();
		const request = new AbortController();
		pending = request;
		const showAll = link.hasAttribute('data-job-show-all');

		results.setAttribute('aria-busy', 'true');
		status.textContent = '';
		status.classList.add('screen-reader-text');

		try {
			const response = await fetch(link.href, { credentials: 'same-origin', signal: request.signal });
			if (!response.ok) {
				throw new Error('Could not load job results.');
			}

			const page = new DOMParser().parseFromString(await response.text(), 'text/html');
			const nextContent = page.getElementById(results.id)?.querySelector('[data-job-content]');
			const currentContent = results.querySelector('[data-job-content]');
			if (!nextContent || !currentContent) {
				throw new Error('Job results were missing.');
			}
			if (pending !== request) {
				return;
			}

			const hadFocus = document.activeElement === link;
			const previous = new Set(Array.from(currentContent.querySelectorAll('[data-job-card]'), (card) => card.dataset.jobCard));
			currentContent.replaceWith(nextContent);
			if (showAll) {
				const newCard = Array.from(nextContent.querySelectorAll('[data-job-card]')).find((card) => !previous.has(card.dataset.jobCard));
				if (hadFocus) {
					(newCard?.querySelector('h3') || results.querySelector('h2'))?.focus();
				}
			} else {
				filters.forEach((filter) => {
					if (filter === link) {
						filter.setAttribute('aria-current', 'true');
					} else {
						filter.removeAttribute('aria-current');
					}
				});
				if (hadFocus) {
					results.querySelector('h2')?.focus({ preventScroll: true });
				}
				results.scrollIntoView({
					block: 'start',
					behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
				});
			}
			status.textContent = showAll ? status.dataset.loaded : nextContent.dataset.summary;
		} catch {
			if (!request.signal.aborted) {
				status.textContent = status.dataset.error;
				status.classList.remove('screen-reader-text');
			}
		} finally {
			if (pending === request) {
				results.removeAttribute('aria-busy');
				pending = undefined;
			}
		}
	});
});
