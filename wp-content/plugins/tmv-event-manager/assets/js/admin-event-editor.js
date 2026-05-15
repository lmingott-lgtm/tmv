document.addEventListener('DOMContentLoaded', function () {
	const modalityInputs = document.querySelectorAll('input[name="tmv_tax_modality"]');
	const venueFields = document.getElementById('tmv-admin-venue-fields');
	const onlineFields = document.getElementById('tmv-admin-online-fields');

	function getSelectedModalitySlug() {
		const selected = document.querySelector('input[name="tmv_tax_modality"]:checked');
		return selected ? (selected.getAttribute('data-slug') || '') : '';
	}

	function clearFields(container) {
		if (!container) {
			return;
		}

		const inputs = container.querySelectorAll('input, textarea, select');

		inputs.forEach(function (input) {
			if (input.type === 'checkbox' || input.type === 'radio') {
				input.checked = false;
			} else {
				input.value = '';
			}
		});
	}

	function toggleModalityDependentFields() {
		if (!venueFields || !onlineFields) {
			return;
		}

		const modality = getSelectedModalitySlug();

		if (modality === 'in-person') {
			venueFields.style.display = '';
			onlineFields.style.display = 'none';
		} else if (modality === 'online') {
			venueFields.style.display = 'none';
			onlineFields.style.display = '';
		} else if (modality === 'hybrid') {
			venueFields.style.display = '';
			onlineFields.style.display = '';
		} else {
			venueFields.style.display = 'none';
			onlineFields.style.display = 'none';
		}
	}

	modalityInputs.forEach(function (input) {
		input.addEventListener('change', toggleModalityDependentFields);
	});
	toggleModalityDependentFields();
});
