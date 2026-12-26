(() => {
	const initialize = (media) => {
		const video = media?.querySelector('video');
		const toggle = media?.querySelector('.prms-hero__video-toggle');

		if (!video || !toggle || media.hasAttribute('data-prms-hero-ready')) {
			return;
		}

		media.setAttribute('data-prms-hero-ready', '');
		const playIcon = toggle.querySelector('[data-prms-hero-play]');
		const pauseIcon = toggle.querySelector('[data-prms-hero-pause]');
		const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

		const syncControl = () => {
			const paused = video.paused || video.ended;
			playIcon.toggleAttribute('hidden', !paused);
			pauseIcon.toggleAttribute('hidden', paused);
			toggle.setAttribute('aria-label', paused ? toggle.dataset.playLabel : toggle.dataset.pauseLabel);
		};

		const showFallback = () => {
			video.hidden = true;
			toggle.hidden = true;
			media.hidden = !media.querySelector('.prms-hero__image');
		};

		const playVideo = () => {
			video.play().catch(() => {
				if (video.error) {
					showFallback();
				} else {
					syncControl();
				}
			});
		};

		for (const event of ['play', 'playing', 'pause', 'ended']) {
			video.addEventListener(event, syncControl);
		}
		video.addEventListener('error', showFallback);

		if (video.error) {
			showFallback();
			return;
		}

		toggle.hidden = false;
		toggle.addEventListener('click', () => {
			if (video.paused) {
				playVideo();
			} else {
				video.autoplay = false;
				video.pause();
			}
		});

		reduceMotion.addEventListener('change', () => {
			if (reduceMotion.matches) {
				video.autoplay = false;
				video.pause();
			}
		});

		// Only enable autoplay after checking the visitor's motion preference.
		video.muted = true;
		if (!reduceMotion.matches) {
			video.autoplay = true;
			playVideo();
		}
		syncControl();
	};

	document.querySelectorAll('[data-prms-hero-media]').forEach(initialize);
})();
