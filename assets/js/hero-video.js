(() => {
	const media = document.querySelector('[data-prms-hero-media]');
	const video = media?.querySelector('video');
	const toggle = media?.querySelector('.prms-hero__video-toggle');

	if (!video || !toggle) {
		return;
	}

	const playLabel = toggle.querySelector('[data-prms-hero-play]');
	const pauseLabel = toggle.querySelector('[data-prms-hero-pause]');
	const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

	const syncLabel = () => {
		const paused = video.paused || video.ended;
		playLabel.hidden = !paused;
		pauseLabel.hidden = paused;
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
				syncLabel();
			}
		});
	};

	for (const event of ['play', 'pause', 'ended']) {
		video.addEventListener(event, syncLabel);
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
	syncLabel();
})();
