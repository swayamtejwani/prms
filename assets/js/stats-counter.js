(function ($) {
	'use strict';

	const initialize = (section) => {
		if (!$ || !('IntersectionObserver' in window) || section.hasAttribute('data-prms-counter-ready')) {
			return;
		}

		const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
		if (reducedMotion.matches) {
			return;
		}

		const counters = Array.from(section.querySelectorAll('[data-prms-counter]'), (element) => ({
			element,
			target: Number(element.dataset.prmsCounter)
		})).filter(({ target }) => Number.isSafeInteger(target) && target > 0);

		if (!counters.length) {
			return;
		}

		const observer = new IntersectionObserver(([entry]) => {
			// On a short viewport, start at entry if the section is taller than the viewport.
			const viewportHeight = entry.rootBounds?.height ?? window.innerHeight;
			if (!entry.isIntersecting || (entry.intersectionRatio < 0.25 && entry.boundingClientRect.height <= viewportHeight)) {
				return;
			}

			observer.disconnect();
			if (reducedMotion.matches) {
				return;
			}

			const render = (progress) => {
				counters.forEach(({ element, target }) => {
					element.textContent = String(Math.round(target * progress));
				});
			};

			render(0);
			$({ progress: 0 }).animate({ progress: 1 }, {
				duration: 1600,
				easing: 'swing',
				step: render,
				complete: () => render(1)
			});
		}, { threshold: [0, 0.25] });

		section.setAttribute('data-prms-counter-ready', '');
		observer.observe(section);
	};

	document.querySelectorAll('[data-prms-stats]').forEach(initialize);
})(window.jQuery);
