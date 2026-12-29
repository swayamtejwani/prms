document.querySelectorAll('[data-job-application]').forEach((form) => {
	const submit = form.querySelector('[data-job-submit]');
	const status = form.querySelector('[data-job-application-status]');
	const { attempt, phone, resume } = form.elements;

	if (!window.fetch || !window.crypto?.getRandomValues) {
		return;
	}

	attempt.value = Array.from(window.crypto.getRandomValues(new Uint8Array(16)), (byte) => byte.toString(16).padStart(2, '0')).join('');
	const label = submit.textContent;
	let sending = false;
	let submitted = false;
	submit.disabled = false;

	phone.addEventListener('input', () => phone.setCustomValidity(''));
	resume.addEventListener('change', () => resume.setCustomValidity(''));

	form.addEventListener('submit', async (event) => {
		event.preventDefault();
		if (sending || submitted) {
			return;
		}

		const digits = phone.value.replace(/\D/g, '').length;
		const validPhone = /^\+?[0-9 .()-]{7,30}$/.test(phone.value.trim()) && digits >= 7 && digits <= 15;
		const file = resume.files[0];
		const validFile = file && file.size > 0 && file.size <= 5 * 1024 * 1024 && /\.(pdf|doc|docx)$/i.test(file.name);
		phone.setCustomValidity(validPhone ? '' : form.dataset.phoneError);
		resume.setCustomValidity(validFile ? '' : form.dataset.fileError);
		if (!form.reportValidity()) {
			return;
		}

		sending = true;
		submit.disabled = true;
		submit.textContent = submit.dataset.loading;
		form.setAttribute('aria-busy', 'true');
		status.textContent = submit.dataset.loading;
		status.removeAttribute('data-state');

		try {
			const response = await fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' });
			const result = await response.json();

			submitted = response.ok && result.success === true;
			status.textContent = result.data?.message || form.dataset.networkError;
			status.dataset.state = submitted ? 'success' : 'error';
			if (submitted) {
				form.reset();
			}
		} catch {
			status.textContent = form.dataset.networkError;
			status.dataset.state = 'error';
		} finally {
			sending = false;
			form.removeAttribute('aria-busy');
			submit.disabled = submitted;
			submit.textContent = label;
			status.focus({ preventScroll: true });
		}
	});
});
