document.querySelectorAll('[data-blog-listing]').forEach((listing) => {
	const status = listing.querySelector('[data-blog-status]');
	if (!status || !window.fetch || !window.AbortController) {
		return;
	}

	let pending;
	listing.addEventListener('click', async (event) => {
		const link = event.target.closest('[data-blog-category], [data-blog-next]');
		if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
			return;
		}

		event.preventDefault();
		const loadingMore = link.hasAttribute('data-blog-next');
		if (loadingMore && pending) {
			return;
		}
		pending?.abort();
		const request = new AbortController();
		pending = request;
		const content = listing.querySelector('[data-blog-content]');

		content.setAttribute('aria-busy', 'true');
		status.classList.add('screen-reader-text');
		status.textContent = status.dataset.loading;

		try {
			const response = await fetch(link.href, { credentials: 'same-origin', signal: request.signal });
			if (!response.ok) {
				throw new Error('Could not load articles.');
			}
			const page = new DOMParser().parseFromString(await response.text(), 'text/html');
			const nextContent = page.querySelector('[data-blog-listing] [data-blog-content]');
			if (!nextContent) {
				throw new Error('The article list was missing.');
			}
			if (pending !== request) {
				return;
			}

			if (loadingMore) {
				const cards = content.querySelector('[data-blog-cards]');
				const incoming = nextContent.querySelector('[data-blog-cards]');
				const more = content.querySelector('[data-blog-more]');
				const next = nextContent.querySelector('[data-blog-next]');
				if (!cards || !incoming || !more) {
					throw new Error('The next page was incomplete.');
				}
				const hadFocus = document.activeElement === link;
				const known = new Set(Array.from(cards.querySelectorAll('.prms-blog-card__title a'), (anchor) => anchor.href));
				const additions = Array.from(incoming.children).filter((card) => !known.has(card.querySelector('.prms-blog-card__title a')?.href));
				cards.append(...additions);
				more.replaceChildren(...(next ? [next] : []));
				if (hadFocus) {
					(additions[0] || cards.lastElementChild)?.querySelector('.prms-blog-card__title a')?.focus();
				}
			} else {
				content.replaceWith(nextContent);
				listing.querySelector('[data-blog-category][aria-current]')?.removeAttribute('aria-current');
				link.setAttribute('aria-current', 'true');
			}
			status.textContent = loadingMore ? status.dataset.more : nextContent.dataset.count;
		} catch {
			if (!request.signal.aborted) {
				status.classList.remove('screen-reader-text');
				status.textContent = status.dataset.error;
			}
		} finally {
			if (pending === request) {
				content.removeAttribute('aria-busy');
				pending = undefined;
			}
		}
	});
});
