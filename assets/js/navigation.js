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
	const closeButton = panel.querySelector('.prms-header__close');
	const backdrop = prmsHeader.querySelector('.prms-header__backdrop');
	const compact = window.matchMedia('(max-width: 1200px)');
	const submenus = [];
	const background = [];
	let unlockScroll;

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
			if (!compact.matches && event.key === 'Escape' && !menu.hidden) {
				event.stopPropagation();
				setExpanded(button, menu, false);
				button.focus();
			}
		});
	});

	const lockScroll = () => {
		const { body, documentElement } = document;
		const { scrollX, scrollY, innerWidth } = window;
		const gutter = innerWidth - documentElement.clientWidth;
		const padding = parseFloat(getComputedStyle(body).paddingRight);
		const restore = [];

		const setStyle = (element, property, value) => {
			const previous = element.style.getPropertyValue(property);
			const priority = element.style.getPropertyPriority(property);
			restore.push(() => element.style.setProperty(property, previous, priority));
			element.style.setProperty(property, value);
		};

		setStyle(body, 'position', 'fixed');
		setStyle(body, 'top', `-${scrollY}px`);
		setStyle(body, 'left', `-${scrollX}px`);
		setStyle(body, 'right', '0');
		setStyle(body, 'padding-right', `${padding + gutter}px`);
		setStyle(documentElement, 'overflow', 'hidden');

		return () => {
			restore.forEach((reset) => reset());
			window.scrollTo({ left: scrollX, top: scrollY, behavior: 'instant' });
		};
	};

	const openPanel = () => {
		if (!compact.matches || unlockScroll || document.querySelector('.prms-service-modal[open]')) {
			return;
		}

		unlockScroll = lockScroll();
		panel.inert = false;
		panel.setAttribute('role', 'dialog');
		panel.setAttribute('aria-modal', 'true');
		panel.setAttribute('aria-label', panel.dataset.dialogLabel);
		prmsMenuToggle.setAttribute('aria-expanded', 'true');
		prmsHeader.setAttribute('data-drawer-activated', '');
		prmsHeader.setAttribute('data-menu-open', '');
		closeButton.focus({ preventScroll: true });

		for (let current = panel; current !== document.body; current = current.parentElement) {
			for (const sibling of current.parentElement.children) {
				if (sibling !== current && sibling !== backdrop && !sibling.inert) {
					sibling.inert = true;
					background.push(sibling);
				}
			}
		}
	};

	const closePanel = ({ returnFocus = true } = {}) => {
		if (!unlockScroll) {
			return;
		}

		background.splice(0).forEach((element) => { element.inert = false; });
		unlockScroll();
		unlockScroll = undefined;
		if (returnFocus) {
			prmsMenuToggle.focus({ preventScroll: true });
		}
		prmsMenuToggle.setAttribute('aria-expanded', 'false');
		prmsHeader.removeAttribute('data-menu-open');
		panel.inert = compact.matches;
		panel.removeAttribute('role');
		panel.removeAttribute('aria-modal');
		panel.removeAttribute('aria-label');
		closeSubmenus();
	};

	const syncViewport = () => {
		const focused = document.activeElement;
		const focusInPanel = panel.contains(focused);
		const desktop = !compact.matches;
		const wasOpen = Boolean(unlockScroll);

		closePanel({ returnFocus: false });
		prmsHeader.removeAttribute('data-drawer-activated');
		closeSubmenus();
		prmsMenuToggle.hidden = desktop;

		if (!desktop && focusInPanel) {
			prmsMenuToggle.focus({ preventScroll: true });
		}
		panel.inert = !desktop;

		if (desktop && (wasOpen || focused === prmsMenuToggle || (focusInPanel && focused.closest('[hidden]')))) {
			panel.querySelector('.prms-header__panel-content a[href]')?.focus({ preventScroll: true });
		}
	};

	prmsMenuToggle.addEventListener('click', openPanel);
	closeButton.addEventListener('click', () => closePanel());
	backdrop.addEventListener('click', () => closePanel());

	panel.addEventListener('click', (event) => {
		const link = event.target.closest('a[href]');
		if (link && !event.defaultPrevented) {
			const opensElsewhere = link.target === '_blank' || event.metaKey || event.ctrlKey || event.shiftKey;
			closePanel({ returnFocus: opensElsewhere });
		}
	});

	document.addEventListener('keydown', (event) => {
		if (!unlockScroll) {
			return;
		}

		if (event.key === 'Escape') {
			event.preventDefault();
			closePanel();
		} else if (event.key === 'Tab') {
			const focusable = [...panel.querySelectorAll('a[href], button:not([disabled]), [tabindex]')]
				.filter((element) => element.tabIndex >= 0 && !element.closest('[hidden], [inert]') && element.getClientRects().length);
			const first = focusable[0];
			const last = focusable.at(-1);

			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		}
	});

	prmsHeader.setAttribute('data-offcanvas', '');
	compact.addEventListener('change', syncViewport);
	syncViewport();
}
