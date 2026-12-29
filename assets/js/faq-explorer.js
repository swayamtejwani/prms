document.querySelectorAll('[data-prms-faq]').forEach((section) => {
	const filter = section.querySelector('[data-faq-filter]');
	if (!filter) {
		return;
	}

	const search = filter.querySelector('input[type="search"]');
	const buttons = Array.from(filter.querySelectorAll('[data-faq-category]'));
	const items = Array.from(section.querySelectorAll('[data-faq-item]'), (item) => ({
		element: item,
		text: item.textContent.toLocaleLowerCase().replace(/\s+/g, ' '),
	}));
	const empty = section.querySelector('[data-faq-empty]');
	const status = section.querySelector('[data-faq-status]');
	let category = '';

	function filterQuestions() {
		const terms = (search?.value ?? '').toLocaleLowerCase().trim().split(/\s+/).filter(Boolean);
		let count = 0;
		items.forEach(({ element, text }) => {
			const matches = (!category || element.dataset.faqItem === category) &&
				terms.every((term) => text.includes(term));
			element.hidden = !matches;
			count += Number(matches);
		});
		empty.hidden = count > 0;
		status.textContent = count ? '' : empty.textContent;
	}

	search?.addEventListener('input', filterQuestions);
	buttons.forEach((button) => {
		button.addEventListener('click', () => {
			category = button.dataset.faqCategory;
			buttons.forEach((option) => option.setAttribute('aria-pressed', String(option === button)));
			filterQuestions();
		});
	});
	filter.hidden = false;
});
