document.addEventListener('DOMContentLoaded', function () {
	const parentCheckboxes = document.querySelectorAll('.tmv-admin-parent-topic');

	parentCheckboxes.forEach(function (checkbox) {
		function toggleChildren() {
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
		}

		checkbox.addEventListener('change', toggleChildren);
		toggleChildren();
	});
});
