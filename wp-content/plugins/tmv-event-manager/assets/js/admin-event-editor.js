document.addEventListener('DOMContentLoaded', function () {
	const modalityInputs = document.querySelectorAll('input[name="tmv_tax_modality"]');
	const venueFields = document.getElementById('tmv-admin-venue-fields');
	const onlineFields = document.getElementById('tmv-admin-online-fields');

	// Get the slug of the selected modality
	function getSelectedModalitySlug() {
		const selected = document.querySelector('input[name="tmv_tax_modality"]:checked');
		return selected ? (selected.getAttribute('data-slug') || '') : '';
	}

	// Set visible fields
	function setVisible(element, visible) {
		if (!element) {
			return;
		}

		element.classList.toggle('tmv-admin-hidden', !visible);
	}

	// Display Venue or Online fields depending on Modality
	function toggleModalityDependentFields() {
		const modality = getSelectedModalitySlug();

		setVisible(venueFields, modality === 'in-person' || modality === 'hybrid');
		setVisible(onlineFields, modality === 'online' || modality === 'hybrid');
	}

	modalityInputs.forEach(function (input) {
		input.addEventListener('change', toggleModalityDependentFields);
	});

	toggleModalityDependentFields();
});
