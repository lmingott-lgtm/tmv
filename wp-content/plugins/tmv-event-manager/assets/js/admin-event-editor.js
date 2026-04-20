document.addEventListener('DOMContentLoaded', function () {
	const parentCheckboxes = document.querySelectorAll('.tmv-admin-parent-topic');
	const modalityInputs = document.querySelectorAll('input[name="tmv_tax_modality"]');
	const venueFields = document.getElementById('tmv-admin-venue-fields');
	const onlineFields = document.getElementById('tmv-admin-online-fields');

	function toggleChildren() {
		parentCheckboxes.forEach(function (checkbox) {
			const targetId = checkbox.getAttribute('data-child-target');
			const childContainer = document.getElementById(targetId);

			if (!childContainer) {
				return;
			}

			const childInputs = childContainer.querySelectorAll('.tmv-admin-child-topic');

			if (checkbox.checked) {
				childContainer.classList.remove('is-disabled');
				childInputs.forEach(function (input) {
					input.disabled = false;
				});
			} else {
				childContainer.classList.add('is-disabled');
				childInputs.forEach(function (input) {
					input.checked = false;
					input.disabled = true;
				});
			}
		});
	}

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

	parentCheckboxes.forEach(function (checkbox) {
		checkbox.addEventListener('change', toggleChildren);
	});
	toggleChildren();

	modalityInputs.forEach(function (input) {
		input.addEventListener('change', toggleModalityDependentFields);
	});
	toggleModalityDependentFields();
});
