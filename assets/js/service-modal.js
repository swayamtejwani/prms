(() => {
	const initialize = (section) => {
		const dialog = section?.querySelector('.prms-service-modal');

		if (!dialog || typeof dialog.showModal !== 'function' || section.hasAttribute('data-service-dialog-ready')) {
			return;
		}

		const closeButton = dialog.querySelector('.prms-service-modal__close');
		const title = dialog.querySelector('[data-service-modal-title]');
		const icon = dialog.querySelector('[data-service-modal-icon]');
		const body = dialog.querySelector('[data-service-modal-body]');
		let trigger;
		let unlock;
		let backdropPress = false;

		const lockScroll = () => {
			const root = document.documentElement;
			const page = document.body;
			const { scrollX, scrollY } = window;
			const gutter = window.innerWidth - root.clientWidth;
			const padding = parseFloat(getComputedStyle(page).paddingRight);
			const previous = [
				[root, 'overflow'],
				[page, 'padding-right'],
			].map(([element, property]) => [
				element, property, element.style.getPropertyValue(property), element.style.getPropertyPriority(property),
			]);

			root.style.setProperty('overflow', 'hidden');
			if (gutter) {
				page.style.setProperty('padding-right', `${padding + gutter}px`);
			}

			return () => {
				previous.forEach(([element, property, value, priority]) => element.style.setProperty(property, value, priority));
				window.scrollTo({ left: scrollX, top: scrollY, behavior: 'instant' });
			};
		};

		const restorePage = () => {
			unlock?.();
			unlock = undefined;
			trigger?.focus({ preventScroll: true });
			trigger = undefined;
		};

		section.addEventListener('click', (event) => {
			const button = event.target.closest('button.prms-service-card__control');
			if (!button || !section.contains(button) || document.querySelector('.prms-service-modal[open], [data-prms-header][data-menu-open]')) {
				return;
			}

			const card = button.closest('.prms-service-card');
			const source = card.querySelector('.prms-service-card__details');
			if (!source) {
				return;
			}

			const content = source.cloneNode(true);
			content.classList.remove('prms-service-card__details');
			content.querySelectorAll('[id]').forEach((element) => element.removeAttribute('id'));

			title.textContent = card.querySelector('.prms-service-card__title').textContent;
			const cardIcon = card.querySelector('.prms-service-icon img');
			icon.hidden = !cardIcon;
			icon.replaceChildren(...(cardIcon ? [cardIcon.cloneNode(true)] : []));
			body.replaceChildren(...content.childNodes);
			trigger = button;
			unlock = lockScroll();
			try {
				dialog.showModal();
			} catch {
				restorePage();
				return;
			}
			body.scrollTop = 0;
			closeButton.focus({ preventScroll: true });
		});

		const close = () => {
			dialog.close();
			restorePage();
		};

		closeButton.addEventListener('click', close);
		dialog.addEventListener('cancel', (event) => {
			event.preventDefault();
			close();
		});
		dialog.addEventListener('close', () => {
			if (!dialog.open && unlock) {
				restorePage();
			}
		});
		dialog.addEventListener('pointerdown', (event) => { backdropPress = event.target === dialog; });
		dialog.addEventListener('click', (event) => {
			if (backdropPress && event.target === dialog) {
				close();
			}
			backdropPress = false;
		});
		dialog.addEventListener('keydown', (event) => {
			if (event.key !== 'Tab') {
				return;
			}
			const focusable = [...dialog.querySelectorAll('a[href], button:not([disabled]), [tabindex]')]
				.filter((element) => element.tabIndex >= 0 && element.getClientRects().length);
			const first = focusable[0];
			const last = focusable.at(-1);
			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		});

		section.querySelectorAll('button.prms-service-card__control').forEach((button) => { button.hidden = false; });
		section.setAttribute('data-service-dialog-ready', '');
	};

	document.querySelectorAll('.prms-services, [data-prms-service-dialog]').forEach(initialize);
})();
