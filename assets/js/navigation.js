const prmsHeader = document.querySelector('[data-prms-header]');
const prmsMenuToggle = prmsHeader?.querySelector('.prms-header__toggle');

const prmsSectionLink = prmsHeader?.querySelector('[data-prms-services-link]');

if (prmsSectionLink) {
	const sectionItem = prmsSectionLink.parentElement;
	const homeLinks = [...prmsHeader.querySelectorAll('.prms-header__menu > .current-menu-item > a')]
		.map((link) => ({ link, current: link.getAttribute('aria-current') }));

	const syncSection = () => {
		const active = window.location.hash === '#services';

		sectionItem.classList.toggle('current-menu-item', active);
		if (active) {
			prmsSectionLink.setAttribute('aria-current', 'location');
		} else {
			prmsSectionLink.removeAttribute('aria-current');
		}

		homeLinks.forEach(({ link, current }) => {
			link.parentElement.classList.toggle('current-menu-item', !active);
			if (active || current === null) {
				link.removeAttribute('aria-current');
			} else {
				link.setAttribute('aria-current', current);
			}
		});
	};

	window.addEventListener('hashchange', syncSection);
	syncSection();
}

if (prmsMenuToggle) {
	const panel = document.getElementById(prmsMenuToggle.getAttribute('aria-controls'));
	const compact = window.matchMedia('(max-width: 1200px)');
	const submenus = [];

	const setExpanded = (button, content, expanded) => {
		button.setAttribute('aria-expanded', String(expanded));
		content.hidden = !expanded;
	};

	const closeSubmenus = () => {
		submenus.forEach(({ button, menu }) => setExpanded(button, menu, false));
	};

	prmsHeader.querySelectorAll('.sub-menu').forEach((menu, index) => {
		const item = menu.parentElement;
		const link = item.querySelector(':scope > a');

		if (!link) {
			return;
		}

		const button = document.createElement('button');
		button.type = 'button';
		button.className = 'prms-header__submenu-toggle';
		button.setAttribute('aria-label', prmsHeader.dataset.submenuLabel.replace('%s', () => link.textContent.trim()));
		menu.id = `prms-header-submenu-${index + 1}`;
		menu.classList.add('prms-header__submenu');
		button.setAttribute('aria-controls', menu.id);
		setExpanded(button, menu, false);
		menu.before(button);
		submenus.push({ button, menu });

		button.addEventListener('click', () => {
			setExpanded(button, menu, menu.hidden);
		});

		item.addEventListener('focusout', (event) => {
			if (!item.contains(event.relatedTarget)) {
				setExpanded(button, menu, false);
			}
		});

		item.addEventListener('keydown', (event) => {
			if (event.key === 'Escape' && !menu.hidden) {
				event.stopPropagation();
				setExpanded(button, menu, false);
				button.focus();
			}
		});
	});

	const syncViewport = () => {
		const focusInPanel = panel.contains(document.activeElement);
		const focusOnToggle = document.activeElement === prmsMenuToggle;

		if (compact.matches) {
			prmsMenuToggle.hidden = false;
			if (focusInPanel) {
				prmsMenuToggle.focus();
			}
		}

		closeSubmenus();
		setExpanded(prmsMenuToggle, panel, !compact.matches);

		if (!compact.matches) {
			if (focusOnToggle || (focusInPanel && document.activeElement.closest('[hidden]'))) {
				panel.querySelector('a, button')?.focus();
			}
			prmsMenuToggle.hidden = true;
		}
	};

	prmsMenuToggle.addEventListener('click', () => {
		setExpanded(prmsMenuToggle, panel, panel.hidden);
		if (panel.hidden) {
			closeSubmenus();
		}
	});

	prmsHeader.addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && compact.matches && !panel.hidden) {
			closeSubmenus();
			setExpanded(prmsMenuToggle, panel, false);
			prmsMenuToggle.focus();
		}
	});

	compact.addEventListener('change', syncViewport);
	syncViewport();
}
