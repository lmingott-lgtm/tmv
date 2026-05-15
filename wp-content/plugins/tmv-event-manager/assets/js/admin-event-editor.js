document.addEventListener('DOMContentLoaded', function () {

	/* =============================
	 * DATE AND TIME
	 * ============================= */

	const startDate = document.getElementById('tmv_date_start_admin');
	const endDate = document.getElementById('tmv_date_end_admin');
	const multiDayCheckbox = document.getElementById('tmv_is_multi_day_admin');
	const timeCheckbox = document.getElementById('tmv_has_time_admin');
	const endDateBlock = document.getElementById('tmv-admin-end-date-block');
	const timeBlock = document.getElementById('tmv-admin-time-block');
	const startTime = document.getElementById('tmv_time_start_admin');
	const endTime = document.getElementById('tmv_time_end_admin');

	// Return the day after a YYYY-MM-DD date string.
	function getNextDate(dateString) {
		const parts = dateString.split('-');

		const year = parseInt(parts[0], 10);
		const month = parseInt(parts[1], 10) - 1;
		const day = parseInt(parts[2], 10);

		const date = new Date(year, month, day);
		date.setDate(date.getDate() + 1);

		const nextYear = date.getFullYear();
		const nextMonth = String(date.getMonth() + 1).padStart(2, '0');
		const nextDay = String(date.getDate()).padStart(2, '0');

		return `${nextYear}-${nextMonth}-${nextDay}`;
	}

	// Return the time immediately after a HH:MM time string.
	function addOneMinute(timeString) {
		const parts = timeString.split(':');

		const hours = parseInt(parts[0], 10);
		const minutes = parseInt(parts[1], 10);

		const totalMinutes = (hours * 60) + minutes + 1;

		if (totalMinutes >= 24 * 60) {
			return '';
		}

		const nextHours = String(Math.floor(totalMinutes / 60)).padStart(2, '0');
		const nextMinutes = String(totalMinutes % 60).padStart(2, '0');

		return `${nextHours}:${nextMinutes}`;
	}

	// Show End Date only for multi-day events and force it to be after Start Date.
	function updateEndDateVisibility() {
		if (!startDate || !endDate || !multiDayCheckbox || !endDateBlock) {
			return;
		}

		const isMultiDay = multiDayCheckbox.checked;

		endDateBlock.classList.toggle('tmv-admin-hidden', !isMultiDay);
		endDate.required = isMultiDay;

		if (!isMultiDay) {
			endDate.value = '';
			endDate.min = '';
			return;
		}

		if (!startDate.value) {
			endDate.min = '';
			return;
		}

		const minEndDate = getNextDate(startDate.value);

		endDate.min = minEndDate;

		if (!endDate.value || endDate.value < minEndDate) {
			endDate.value = minEndDate;
		}
	}

	// Show time fields only when "Specify time" is checked.
	function updateTimeVisibility() {
		if (!timeCheckbox || !timeBlock || !startTime || !endTime) {
			return;
		}

		const hasTime = timeCheckbox.checked;

		timeBlock.classList.toggle('tmv-admin-hidden', !hasTime);

		startTime.required = hasTime;
		endTime.required = hasTime;

		if (!hasTime) {
			startTime.value = '';
			endTime.value = '';
			endTime.removeAttribute('min');
			endTime.setCustomValidity('');
		}
	}

	// For single-day events, force End Time to be strictly after Start Time.
	function validateEndTime() {
		if (!multiDayCheckbox || !timeCheckbox || !startTime || !endTime) {
			return;
		}

		endTime.setCustomValidity('');
		endTime.removeAttribute('min');

		if (
			!timeCheckbox.checked ||
			multiDayCheckbox.checked ||
			!startTime.value
		) {
			return;
		}

		const minEndTime = addOneMinute(startTime.value);

		if (minEndTime === '') {
			endTime.value = '';
			endTime.setCustomValidity('For a single-day event, start time cannot be 23:59.');
			return;
		}

		endTime.min = minEndTime;

		if (!endTime.value || endTime.value < minEndTime) {
			endTime.value = minEndTime;
		}
	}

	// Apply all date/time visibility and validation rules.
	function updateAllDateTimeRules() {
		updateEndDateVisibility();
		updateTimeVisibility();
		validateEndTime();
	}

	if (multiDayCheckbox) {
		multiDayCheckbox.addEventListener('change', updateAllDateTimeRules);
	}

	if (timeCheckbox) {
		timeCheckbox.addEventListener('change', updateAllDateTimeRules);
	}

	if (startDate) {
		startDate.addEventListener('change', updateAllDateTimeRules);
	}

	if (endDate) {
		endDate.addEventListener('change', updateAllDateTimeRules);
	}

	if (startTime) {
		startTime.addEventListener('change', updateAllDateTimeRules);
		startTime.addEventListener('input', updateAllDateTimeRules);
	}

	if (endTime) {
		endTime.addEventListener('change', validateEndTime);
		endTime.addEventListener('input', validateEndTime);
	}

	updateAllDateTimeRules();


	/* =============================
	 * MODALITY
	 * ============================= */

	const modalityInputs = document.querySelectorAll('input[name="tmv_tax_modality"]');
	const venueFields = document.getElementById('tmv-admin-venue-fields');
	const onlineFields = document.getElementById('tmv-admin-online-fields');

	// Get the slug of the selected modality term.
	function getSelectedModalitySlug() {
		const selected = document.querySelector('input[name="tmv_tax_modality"]:checked');

		return selected ? (selected.getAttribute('data-slug') || '') : '';
	}

	// Show or hide an element through the shared hidden class.
	function setVisible(element, visible) {
		if (!element) {
			return;
		}

		element.classList.toggle('tmv-admin-hidden', !visible);
	}

	// Show Venue fields for in-person/hybrid events and Online fields for online/hybrid events.
	function toggleModalityDependentFields() {
		const modality = getSelectedModalitySlug();

		setVisible(venueFields, modality === 'in-person' || modality === 'hybrid');
		setVisible(onlineFields, modality === 'online' || modality === 'hybrid');
	}

	modalityInputs.forEach(function (input) {
		input.addEventListener('change', toggleModalityDependentFields);
	});

	toggleModalityDependentFields();

	/* =============================
	 * VENUE
	 * ============================= */
	
	const institutionInputs = document.querySelectorAll('input[name="tmv_tax_institutions[]"]');
	
	const venueSelect = document.getElementById('tmv_venue_name_admin');
	const knownVenueFields = document.getElementById('tmv-admin-known-venue-fields');
	const otherVenueFields = document.getElementById('tmv-admin-other-venue-fields');
	
	const buildingSelect = document.getElementById('tmv_venue_building_admin');
	const roomSelect = document.getElementById('tmv_venue_room_admin');
	const customVenueName = document.getElementById('tmv_venue_custom_name_admin');
	
	const venueDataElement = document.getElementById('tmv_admin_venue_data');
	
	let venueData = {};
	let venueManuallyChanged = Boolean(venueSelect && venueSelect.value);
	
	if (venueDataElement) {
		try {
			venueData = JSON.parse(venueDataElement.textContent);
		} catch (error) {
			venueData = {};
		}
	}
	
	function getFirstSelectedInstitutionSlug() {
		const selected = Array.from(institutionInputs).find(function (input) {
			return input.checked;
		});
	
		return selected ? (selected.getAttribute('data-slug') || '') : '';
	}
	
	function resetSelect(select, placeholder) {
		if (!select) {
			return;
		}
	
		select.innerHTML = '';
	
		const option = document.createElement('option');
		option.value = '';
		option.textContent = placeholder;
		option.disabled = true;
		option.selected = true;
	
		select.appendChild(option);
	}
	
	function populateBuildings(venue, selectedBuilding = '') {
		resetSelect(buildingSelect, 'Select building');
		resetSelect(roomSelect, 'Select room');
	
		if (!venueData[venue] || !venueData[venue].buildings) {
			return;
		}
	
		Object.keys(venueData[venue].buildings).forEach(function (buildingName) {
			const option = document.createElement('option');
	
			option.value = buildingName;
			option.textContent = buildingName;
			option.selected = buildingName === selectedBuilding;
	
			buildingSelect.appendChild(option);
		});
	}
	
	function populateRooms(venue, building, selectedRoom = '') {
		resetSelect(roomSelect, 'Select room');
	
		if (
			!venueData[venue] ||
			!venueData[venue].buildings ||
			!venueData[venue].buildings[building]
		) {
			return;
		}
	
		venueData[venue].buildings[building].forEach(function (roomName) {
			const option = document.createElement('option');
	
			option.value = roomName;
			option.textContent = roomName;
			option.selected = roomName === selectedRoom;
	
			roomSelect.appendChild(option);
		});
	}
	
	function updateVenueFields() {
		if (!venueSelect || !knownVenueFields || !otherVenueFields) {
			return;
		}
	
		const venue = venueSelect.value;
		const isKnownVenue = Object.prototype.hasOwnProperty.call(venueData, venue);
		const isOtherVenue = venue === 'other';
	
		knownVenueFields.classList.toggle('tmv-admin-hidden', !isKnownVenue);
		otherVenueFields.classList.toggle('tmv-admin-hidden', !isOtherVenue);
	
		if (customVenueName) {
			customVenueName.required = isOtherVenue;
		}
	
		if (isKnownVenue) {
			const currentBuilding = buildingSelect ? buildingSelect.dataset.currentValue || buildingSelect.value : '';
			const currentRoom = roomSelect ? roomSelect.dataset.currentValue || roomSelect.value : '';
	
			populateBuildings(venue, currentBuilding);
	
			if (currentBuilding) {
				populateRooms(venue, currentBuilding, currentRoom);
			}
	
			if (customVenueName) {
				customVenueName.value = '';
			}
		}
	
		if (isOtherVenue) {
			resetSelect(buildingSelect, 'Select building');
			resetSelect(roomSelect, 'Select room');
		}
	}
	
	function preselectVenueFromInstitution() {
		if (!venueSelect || venueManuallyChanged) {
			return;
		}
	
		const firstInstitutionSlug = getFirstSelectedInstitutionSlug();
	
		if (!firstInstitutionSlug) {
			return;
		}
	
		venueSelect.value = firstInstitutionSlug;
		updateVenueFields();
	}
	
	institutionInputs.forEach(function (input) {
		input.addEventListener('change', preselectVenueFromInstitution);
	});
	
	if (venueSelect) {
		venueSelect.addEventListener('change', function () {
			venueManuallyChanged = true;
	
			if (buildingSelect) {
				buildingSelect.dataset.currentValue = '';
			}
	
			if (roomSelect) {
				roomSelect.dataset.currentValue = '';
			}
	
			updateVenueFields();
		});
	}
	
	if (buildingSelect) {
		buildingSelect.addEventListener('change', function () {
			if (!venueSelect) {
				return;
			}
	
			buildingSelect.dataset.currentValue = buildingSelect.value;
	
			if (roomSelect) {
				roomSelect.dataset.currentValue = '';
			}
	
			populateRooms(venueSelect.value, buildingSelect.value);
		});
	}
	
	if (roomSelect) {
		roomSelect.addEventListener('change', function () {
			roomSelect.dataset.currentValue = roomSelect.value;
		});
	}
	
	preselectVenueFromInstitution();
	updateVenueFields();

	/* =============================
	 * SPEAKERS AND ORGANIZERS
	 * ============================= */

	// Initialise a repeatable admin group with add/remove buttons and automatic reindexing.
	function initAdminRepeatableGroup(config) {
		const container = document.getElementById(config.containerId);
		const addButton = document.getElementById(config.addButtonId);
		const template = document.getElementById(config.templateId);

		if (!container || !addButton || !template) {
			return;
		}

		function getBlocks() {
			return container.querySelectorAll(config.blockSelector);
		}

		function getCount() {
			return getBlocks().length;
		}

		// Keep names, IDs and labels sequential after adding/removing blocks.
		function renumberBlocks() {
			getBlocks().forEach(function (block, index) {
				block.querySelectorAll('[name]').forEach(function (field) {
					field.name = field.name.replace(/\[\d+\]/, '[' + index + ']');
				});

				block.querySelectorAll('[id]').forEach(function (field) {
					field.id = field.id.replace(/_\d+_/, '_' + index + '_');
				});

				block.querySelectorAll('label[for]').forEach(function (label) {
					label.htmlFor = label.htmlFor.replace(/_\d+_/, '_' + index + '_');
				});
			});
		}

		// Hide the add button once the maximum number of blocks is reached.
		function updateAddButtonState() {
			addButton.style.display = getCount() >= config.maxItems ? 'none' : '';
		}

		// Add an empty block from the HTML template.
		function addBlock() {
			if (getCount() >= config.maxItems) {
				return;
			}
		
			if (!template.innerHTML.trim()) {
				return;
			}
		
			const html = template.innerHTML.replace(/__INDEX__/g, getCount());
		
			container.insertAdjacentHTML('afterbegin', html);
			renumberBlocks();
			updateAddButtonState();
		}

		addButton.addEventListener('click', function (event) {
			event.preventDefault();
			addBlock();
		});

		container.addEventListener('click', function (event) {
			if (!event.target.matches(config.removeSelector)) {
				return;
			}

			event.preventDefault();

			const block = event.target.closest(config.blockSelector);

			if (!block) {
				return;
			}

			if (block) {
				block.remove();
			}
			
			renumberBlocks();
			updateAddButtonState();
		});

		updateAddButtonState();
	}

	initAdminRepeatableGroup({
		containerId: 'tmv-admin-speakers-container',
		addButtonId: 'tmv-admin-add-speaker',
		templateId: 'tmv-admin-speaker-template',
		blockSelector: '.tmv-admin-speaker-block',
		removeSelector: '.tmv-admin-remove-speaker',
		maxItems: 5
	});

	initAdminRepeatableGroup({
		containerId: 'tmv-admin-organizers-container',
		addButtonId: 'tmv-admin-add-organizer',
		templateId: 'tmv-admin-organizer-template',
		blockSelector: '.tmv-admin-organizer-block',
		removeSelector: '.tmv-admin-remove-organizer',
		maxItems: 5
	});
});
