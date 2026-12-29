document.querySelectorAll('[data-prms-article]').forEach((article) => {
	const toc = article.querySelector('[data-article-toc]');
	const headings = Array.from(article.querySelectorAll('[data-article-content] :is(h2, h3)')).filter((heading) => heading.textContent.trim());

	if (toc && headings.length) {
		const list = toc.querySelector('ul');
		let restoreAnchor;
		const links = headings.map((heading, index) => {
			if (!heading.id || document.getElementById(heading.id) !== heading) {
				const base = heading.textContent.trim().toLowerCase().normalize('NFKD').replace(/\p{Mark}/gu, '').replace(/[^\p{Letter}\p{Number}]+/gu, '-').replace(/^-|-$/g, '');
				const prefix = 'article-' + (base || (index + 1));
				let id = prefix;
				for (let duplicate = 2; document.getElementById(id); duplicate += 1) {
					id = prefix + '-' + duplicate;
				}
				heading.id = id;
				if (window.location.hash === '#' + encodeURIComponent(id)) {
					restoreAnchor = heading;
				}
			}

			const item = document.createElement('li');
			const link = document.createElement('a');
			link.href = '#' + encodeURIComponent(heading.id);
			link.textContent = heading.textContent.trim();
			if (heading.tagName === 'H3') {
				item.classList.add('prms-article__toc-subheading');
			}
			item.append(link);
			list.append(item);
			return link;
		});

		toc.hidden = false;
		let active = -1;
		let scheduled = false;
		function highlightSection() {
			scheduled = false;
			const threshold = 140;
			let index = 0;
			headings.forEach((heading, i) => {
				if (heading.getBoundingClientRect().top <= threshold) {
					index = i;
				}
			});
			if (active !== index) {
				links[active]?.removeAttribute('aria-current');
				links[index].setAttribute('aria-current', 'location');
				active = index;
			}
		}
		window.addEventListener('scroll', () => {
			if (!scheduled) {
				scheduled = true;
				window.requestAnimationFrame(highlightSection);
			}
		}, { passive: true });
		window.requestAnimationFrame(() => {
			restoreAnchor?.scrollIntoView();
			highlightSection();
		});
	}

	const copy = article.querySelector('[data-article-copy]');
	const field = article.querySelector('[data-article-link]');
	const status = article.querySelector('[data-article-share-status]');
	if (copy && field && status) {
		copy.hidden = false;
		copy.addEventListener('click', async () => {
			try {
				await navigator.clipboard.writeText(field.value);
				status.textContent = copy.dataset.copied;
				status.classList.remove('screen-reader-text');
			} catch {
				field.hidden = false;
				field.focus();
				field.select();
				status.textContent = copy.dataset.select;
				status.classList.remove('screen-reader-text');
			}
		});
	}
});
