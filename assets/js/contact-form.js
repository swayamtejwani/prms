document.querySelectorAll('[data-prms-enquiry]').forEach((form) => {
	const phone = form.elements.namedItem('prms_phone');
	const requiredText = ['prms_name', 'prms_message'].map((name) => form.elements.namedItem(name));

	function validatePhone() {
		const value = phone.value.trim();
		const digits = value.replace(/[^0-9]/g, '').length;
		const valid = !value || (/^\+?[0-9() .-]+$/.test(value) && digits >= 7 && digits <= 15);
		phone.setCustomValidity(valid ? '' : form.dataset.phoneError);
	}

	phone.addEventListener('input', validatePhone);
	requiredText.forEach((field) => field.addEventListener('input', () => {
		field.setCustomValidity(field.value.trim() ? '' : form.dataset.requiredError);
	}));
	form.addEventListener('submit', (event) => {
		validatePhone();
		requiredText.forEach((field) => field.setCustomValidity(field.value.trim() ? '' : form.dataset.requiredError));
		if (!form.reportValidity()) {
			event.preventDefault();
		}
	});
});
