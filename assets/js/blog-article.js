document.querySelectorAll('[data-prms-article]').forEach((article) => {
	const toc = article.querySelector('[data-article-toc]');
	const content = article.querySelector('[data-article-content]');
	const headings = Array.from(content.querySelectorAll('h2, h3')).filter((heading) => heading.textContent.trim());
	if (!headings.length && content.hasAttribute('data-article-legacy-headings')) {
		content.querySelectorAll(':scope > p').forEach((paragraph) => {
			const bold = paragraph.firstElementChild;
			const title = paragraph.textContent.trim();
			if (!bold?.matches('strong, b') || paragraph.childElementCount !== 1 ||
				!title || title.length > 140 || bold.textContent.trim() !== title) {
				return;
			}
			const heading = document.createElement('h2');
			Array.from(paragraph.attributes).forEach(({ name, value }) => heading.setAttribute(name, value));
			heading.append(...paragraph.childNodes);
			paragraph.replaceWith(heading);
			headings.push(heading);
		});
	}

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
		function setActiveSection(index) {
			if (active !== index) {
				links[active]?.removeAttribute('aria-current');
				links[index].setAttribute('aria-current', 'location');
				active = index;
			}
		}
		function highlightSection() {
			scheduled = false;
			const padding = parseFloat(getComputedStyle(document.documentElement).scrollPaddingBlockStart) || 0;
			let index = 0;
			headings.forEach((heading, i) => {
				const margin = parseFloat(getComputedStyle(heading).scrollMarginBlockStart) || 0;
				// Native anchor scrolling can round the final position to a device pixel.
				if (heading.getBoundingClientRect().top <= padding + margin + 2) {
					index = i;
				}
			});
			setActiveSection(index);
		}
		function highlightHash() {
			const index = links.findIndex((link) => link.hash === window.location.hash);
			if (index >= 0) {
				setActiveSection(index);
			} else {
				highlightSection();
			}
		}
		window.addEventListener('hashchange', highlightHash);
		window.addEventListener('scroll', () => {
			if (!scheduled) {
				scheduled = true;
				window.requestAnimationFrame(highlightSection);
			}
		}, { passive: true });
		window.requestAnimationFrame(() => {
			restoreAnchor?.scrollIntoView();
			highlightHash();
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
