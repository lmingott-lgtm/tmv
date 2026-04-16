document.addEventListener('DOMContentLoaded', function () {
	const startInput = document.getElementById('tmv_datetime_start');
	const endInput = document.getElementById('tmv_datetime_end');
	const modalityFields = document.querySelectorAll('input[name="tmv_modality"]');
	const venueFields = document.getElementById('tmv_venue_fields');
	const onlineFields = document.getElementById('tmv_online_fields');
	const venueName = document.getElementById('tmv_venue_name');
	const parentCheckboxes = document.querySelectorAll('.tmv-parent-topic-checkbox');
	const speakersContainer = document.getElementById('tmv-speakers-container');
	const addSpeakerButton = document.getElementById('tmv-add-speaker');
	const speakerTemplate = document.getElementById('tmv-speaker-template');
	const organizersContainer = document.getElementById('tmv-organizers-container');
	const addOrganizerButton = document.getElementById('tmv-add-organizer');
	const organizerTemplate = document.getElementById('tmv-organizer-template');

  function initDateValidation() {
  	if (!startInput || !endInput) {
  		return;
  	}
  
  	if (startInput.value) {
  		endInput.min = startInput.value;
  	}
  
  	startInput.addEventListener('change', function () {
  		endInput.min = startInput.value;
  
  		if (endInput.value && endInput.value < startInput.value) {
  			endInput.value = startInput.value;
  		}
  	});
  }

	function getSelectedModality() {
		const selected = document.querySelector('input[name="tmv_modality"]:checked');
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

	function toggleModalityFields() {
		if (!venueFields || !onlineFields || !venueName) {
			return;
		}

		const selectedValue = getSelectedModality();

		if (selectedValue === 'in-person') {
			venueFields.style.display = 'block';
			onlineFields.style.display = 'none';
			clearFields(onlineFields);
			venueName.required = true;
		} else if (selectedValue === 'online') {
			venueFields.style.display = 'none';
			onlineFields.style.display = 'block';
			clearFields(venueFields);
			venueName.required = false;
		} else if (selectedValue === 'hybrid') {
			venueFields.style.display = 'block';
			onlineFields.style.display = 'block';
			venueName.required = true;
		} else {
			venueFields.style.display = 'none';
			onlineFields.style.display = 'none';
			clearFields(venueFields);
			clearFields(onlineFields);
			venueName.required = false;
		}
	}

	function initModalityFields() {
		if (!modalityFields.length || !venueFields || !onlineFields || !venueName) {
			return;
		}

		modalityFields.forEach(function (field) {
			field.addEventListener('change', toggleModalityFields);
		});

		toggleModalityFields();
	}

	function initTopics() {
		if (!parentCheckboxes.length) {
			return;
		}

		parentCheckboxes.forEach(function (checkbox) {
			function toggleChildTopics() {
				const targetId = checkbox.getAttribute('data-child-target');
				const childContainer = document.getElementById(targetId);

				if (!childContainer) {
					return;
				}

				if (checkbox.checked) {
					childContainer.style.display = 'flex';
				} else {
					childContainer.style.display = 'none';

					const childInputs = childContainer.querySelectorAll('.tmv-child-topic-input');
					childInputs.forEach(function (input) {
						input.checked = false;
					});
				}
			}

			checkbox.addEventListener('change', toggleChildTopics);
			toggleChildTopics();
		});
	}

	function initRepeatableBlocks(container, addButton, template, blockClass, removeButtonClass, maxItems) {
		if (!container || !addButton || !template) {
			return;
		}

		function updateAddButtonState() {
			const count = container.querySelectorAll('.' + blockClass).length;
			addButton.style.display = count >= maxItems ? 'none' : '';
		}

    let nextIndex = container.querySelectorAll('.' + blockClass).length;
    
    function addBlock() {
    	const count = container.querySelectorAll('.' + blockClass).length;
    
    	if (count >= maxItems) {
    		return;
    	}
    
    	const html = template.innerHTML.replace(/__INDEX__/g, nextIndex);
    	container.insertAdjacentHTML('afterbegin', html);
    	nextIndex++;
    	updateAddButtonState();
    }

    addButton.addEventListener('click', function (event) {
    	event.preventDefault();
    	addBlock();
    });

    container.addEventListener('click', function (event) {
    	if (event.target.classList.contains(removeButtonClass)) {
    		event.preventDefault();
    		const block = event.target.closest('.' + blockClass);
    		if (block) {
    			block.remove();
    			updateAddButtonState();
    		}
    	}
    });

		addBlock();
		updateAddButtonState();
  }

	initDateValidation();
	initModalityFields();
	initTopics();

	initRepeatableBlocks(
		speakersContainer,
		addSpeakerButton,
		speakerTemplate,
		'tmv-speaker-block',
		'tmv-remove-speaker',
		5
	);

	initRepeatableBlocks(
		organizersContainer,
		addOrganizerButton,
		organizerTemplate,
		'tmv-organizer-block',
		'tmv-remove-organizer',
		5
	);
});
