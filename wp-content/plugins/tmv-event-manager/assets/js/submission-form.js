document.addEventListener('DOMContentLoaded', function () {

	/* =============================
	 * CHARACTER COUNTERS
	 * ============================= */

	TMVEventUI.initCharacterCounters();

	/* =============================
	 * EVENT TYPE
	 * ============================= */

	const eventTypeDataElement = document.getElementById('tmv_event_type_data');

	let eventTypes = [];

	if (eventTypeDataElement) {
		try {
			eventTypes = JSON.parse(eventTypeDataElement.textContent);
		} catch (error) {
			eventTypes = [];
		}
	}

	const eventTypeInput = document.getElementById('tmv_event_type_input');
	const eventTypeChips = document.getElementById('tmv_event_type_chips');
	const eventTypeSuggestions = document.getElementById('tmv_event_type_suggestions');
	const eventTypeHiddenFields = document.getElementById('tmv_event_type_hidden_fields');
	const eventTypeMessage = document.getElementById('tmv_event_type_message');

	const selectedEventTypes = [];

	function normalizeEventType(text) {
		return String(text || '').toLowerCase().trim();
	}

	function findExactEventTypeMatch(text) {
		const normalized = normalizeEventType(text);

		return eventTypes.find(function (eventType) {
			return normalizeEventType(eventType.label) === normalized;
		});
	}

	function findEventTypeByValue(value) {
		return eventTypes.find(function (eventType) {
			return String(eventType.value) === String(value);
		});
	}

	function getEventTypeSuggestions(text) {
		const normalized = normalizeEventType(text);

		if (!normalized) {
			return [];
		}

		return eventTypes.filter(function (eventType) {
			return (
				normalizeEventType(eventType.label).includes(normalized) &&
				!selectedEventTypes.includes(eventType.value)
			);
		});
	}

	function levenshtein(a, b) {
		const matrix = [];

		for (let i = 0; i <= b.length; i++) {
			matrix[i] = [i];
		}

		for (let j = 0; j <= a.length; j++) {
			matrix[0][j] = j;
		}

		for (let i = 1; i <= b.length; i++) {
			for (let j = 1; j <= a.length; j++) {
				if (b.charAt(i - 1) === a.charAt(j - 1)) {
					matrix[i][j] = matrix[i - 1][j - 1];
				} else {
					matrix[i][j] = Math.min(
						matrix[i - 1][j - 1] + 1,
						matrix[i][j - 1] + 1,
						matrix[i - 1][j] + 1
					);
				}
			}
		}

		return matrix[b.length][a.length];
	}

	function getClosestEventTypeMatch(text) {
		const normalized = normalizeEventType(text);

		if (!normalized) {
			return null;
		}

		const availableEventTypes = eventTypes.filter(function (eventType) {
			return !selectedEventTypes.includes(eventType.value);
		});

		let bestMatch = null;
		let bestDistance = Infinity;

		availableEventTypes.forEach(function (eventType) {
			const distance = levenshtein(
				normalized,
				normalizeEventType(eventType.label)
			);

			if (distance < bestDistance) {
				bestDistance = distance;
				bestMatch = eventType;
			}
		});

		return bestDistance <= 5 ? bestMatch : null;
	}

	function renderClosestEventTypeMessage(closest) {
		if (!eventTypeMessage) {
			return;
		}

		eventTypeMessage.textContent = '';

		const textBefore = document.createTextNode('No exact match. Did you mean ');
		const button = document.createElement('button');
		const textAfter = document.createTextNode('?');

		button.type = 'button';
		button.textContent = closest.label;

		button.addEventListener('click', function () {
			addEventType(closest);
		});

		eventTypeMessage.appendChild(textBefore);
		eventTypeMessage.appendChild(button);
		eventTypeMessage.appendChild(textAfter);
	}

	function renderSelectedEventTypes() {
		if (!eventTypeChips || !eventTypeHiddenFields) {
			return;
		}

		eventTypeChips.innerHTML = '';
		eventTypeHiddenFields.innerHTML = '';

		selectedEventTypes.forEach(function (value) {
			const eventType = findEventTypeByValue(value);

			if (!eventType) {
				return;
			}

			const chip = document.createElement('span');
			chip.className = 'tmv-event-type-chip';

			const chipLabel = document.createElement('span');
			chipLabel.textContent = eventType.label;

			const removeButton = document.createElement('button');
			removeButton.type = 'button';
			removeButton.setAttribute('aria-label', 'Remove ' + eventType.label);
			removeButton.textContent = '×';

			removeButton.addEventListener('click', function () {
				removeEventType(value);
			});

			chip.appendChild(chipLabel);
			chip.appendChild(removeButton);

			eventTypeChips.appendChild(chip);

			const hiddenInput = document.createElement('input');

			hiddenInput.type = 'hidden';
			hiddenInput.name = 'tmv_event_types[]';
			hiddenInput.value = value;

			eventTypeHiddenFields.appendChild(hiddenInput);
		});
	}

	function addEventType(eventType) {
		if (!eventType || selectedEventTypes.includes(eventType.value)) {
			return;
		}

		selectedEventTypes.push(eventType.value);

		if (eventTypeInput) {
			eventTypeInput.value = '';
		}

		if (eventTypeMessage) {
			eventTypeMessage.textContent = '';
		}

		if (eventTypeSuggestions) {
			eventTypeSuggestions.innerHTML = '';
		}

		renderSelectedEventTypes();
	}

	function removeEventType(value) {
		const index = selectedEventTypes.indexOf(value);

		if (index !== -1) {
			selectedEventTypes.splice(index, 1);
		}

		renderSelectedEventTypes();
	}

	function renderEventTypeSuggestions() {
		const currentValue = eventTypeInput.value;
		const matches = getEventTypeSuggestions(currentValue);

		eventTypeSuggestions.innerHTML = '';
		eventTypeMessage.textContent = '';

		matches.forEach(function (eventType) {
			const option = document.createElement('button');

			option.type = 'button';
			option.className = 'tmv-event-type-suggestion';
			option.textContent = eventType.label;

			option.addEventListener('click', function () {
				addEventType(eventType);
			});

			eventTypeSuggestions.appendChild(option);
		});

		if (
			currentValue &&
			matches.length === 0 &&
			!findExactEventTypeMatch(currentValue)
		) {
			const closest = getClosestEventTypeMatch(currentValue);

			if (closest) {
				renderClosestEventTypeMessage(closest);
			} else {
				eventTypeMessage.textContent = 'No matching predefined event type found.';
			}
		}
	}

	function restoreEventTypesFromHiddenFields() {
		if (!eventTypeHiddenFields) {
			return;
		}

		const hiddenInputs = eventTypeHiddenFields.querySelectorAll('input[name="tmv_event_types[]"]');

		hiddenInputs.forEach(function (input) {
			const eventType = findEventTypeByValue(input.value);

			if (eventType && !selectedEventTypes.includes(eventType.value)) {
				selectedEventTypes.push(eventType.value);
			}
		});

		renderSelectedEventTypes();
	}

	if (
		eventTypeInput &&
		eventTypeChips &&
		eventTypeSuggestions &&
		eventTypeHiddenFields &&
		eventTypeMessage
	) {
		restoreEventTypesFromHiddenFields();

		eventTypeInput.addEventListener('input', renderEventTypeSuggestions);

		eventTypeInput.addEventListener('keydown', function (event) {
			if (event.key !== 'Enter') {
				return;
			}

			event.preventDefault();

			const exactMatch = findExactEventTypeMatch(eventTypeInput.value);

			if (exactMatch) {
				addEventType(exactMatch);
				return;
			}

			const closest = getClosestEventTypeMatch(eventTypeInput.value);

			if (closest) {
				renderClosestEventTypeMessage(closest);
			}
		});

		const form = eventTypeInput.closest('form');

		if (form) {
			form.addEventListener('submit', function (event) {
				const submittedEventTypes = eventTypeHiddenFields.querySelectorAll('input[name="tmv_event_types[]"]');
				
				if (selectedEventTypes.length === 0 && submittedEventTypes.length === 0) {
					event.preventDefault();
					eventTypeMessage.textContent = 'Please select at least one event type.';
					eventTypeInput.focus();
				}
			});
		}
	}


	/* =============================
	 * REQUIRED INSTITUTIONS
	 * ============================= */

	const institutionInputs = document.querySelectorAll('input[name="tmv_institutions[]"]');

	function validateInstitutions() {
		if (!institutionInputs.length) {
			return true;
		}

		const hasInstitution = Array.from(institutionInputs).some(function (input) {
			return input.checked;
		});

		institutionInputs.forEach(function (input) {
			input.setCustomValidity(
				hasInstitution ? '' : 'Please select at least one organizing institution.'
			);
		});

		return hasInstitution;
	}

	institutionInputs.forEach(function (input) {
		input.addEventListener('change', validateInstitutions);
	});

	if (institutionInputs.length) {
		const form = institutionInputs[0].closest('form');

		if (form) {
			form.addEventListener('submit', function () {
				validateInstitutions();
			});
		}
	}

	validateInstitutions();

	/* =============================
	 * DATE AND TIME
	 * ============================= */

	TMVEventUI.initDateTimeRules({
		startDateId: 'tmv_date_start',
		endDateId: 'tmv_date_end',
		multiDayCheckboxId: 'tmv_is_multi_day',
		timeCheckboxId: 'tmv_has_time',
		endDateBlockId: 'tmv_end_date_block',
		timeBlockId: 'tmv_time_block',
		startTimeId: 'tmv_time_start',
		endTimeId: 'tmv_time_end',
		hiddenClass: 'tmv-hidden',
		singleDayEndTimeError: 'For a single-day event, start time cannot be 23:59.'
	});

	/* =============================
	 * FORMAT
	 * ============================= */

	TMVEventUI.initFormatToggle({
		inputSelector: 'input[name="tmv_format"]',
		venueFieldsId: 'tmv_venue_fields',
		onlineFieldsId: 'tmv_online_fields',
		venueRequiredFieldId: 'tmv_venue_name',
		hiddenClass: 'tmv-hidden'
	});


	/* =============================
	 * SPEAKERS AND ORGANIZERS
	 * ============================= */

	TMVEventUI.initRepeatableGroup({
		containerId: 'tmv-speakers-container',
		addButtonId: 'tmv-add-speaker',
		templateId: 'tmv-speaker-template',
		blockSelector: '.tmv-speaker-block',
		removeSelector: '.tmv-remove-speaker',
		maxItems: 5,
		insertPosition: 'beforeend',
		ensureOne: true
	});

	TMVEventUI.initSpeakerPresenceDateRules({
		containerId: 'tmv-speakers-container',
		blockSelector: '.tmv-speaker-block',
		errorMessage: 'The final presence date cannot be earlier than the initial presence date.'
	});

	TMVEventUI.initRepeatableGroup({
		containerId: 'tmv-organizers-container',
		addButtonId: 'tmv-add-organizer',
		templateId: 'tmv-organizer-template',
		blockSelector: '.tmv-organizer-block',
		removeSelector: '.tmv-remove-organizer',
		maxItems: 5,
		insertPosition: 'beforeend',
		ensureOne: true
	});

	/* =============================
	 * VENUE
	 * ============================= */

	const venueFields = document.getElementById('tmv_venue_fields');
	const venueSelect = document.getElementById('tmv_venue_name');
	const knownVenueFields = document.getElementById('tmv_known_venue_fields');
	const otherVenueFields = document.getElementById('tmv_other_venue_fields');

	const buildingSelect = document.getElementById('tmv_venue_building');
	const roomSelect = document.getElementById('tmv_venue_room');

	const customVenueName = document.getElementById('tmv_venue_custom_name');

	const venueDataElement = document.getElementById('tmv_venue_data');

	let venueData = {};

	if (venueDataElement) {
		try {
			venueData = JSON.parse(venueDataElement.textContent);
		} catch (error) {
			venueData = {};
		}
	}

	let venueManuallyChanged = !!(venueSelect && venueSelect.value);

	function getFirstSelectedInstitution() {
		const selected = Array.from(institutionInputs).find(function (input) {
			return input.checked;
		});

		if (!selected) {
			return '';
		}

		return selected.getAttribute('data-slug') || selected.value || '';
	}

	function updateSelectPlaceholder(select) {
		if (!select) {
			return;
		}

		select.classList.toggle(
			'tmv-placeholder',
			!select.value && document.activeElement !== select
		);
	}

	function initPlaceholderSelect(select) {
		if (!select) {
			return;
		}

		updateSelectPlaceholder(select);

		select.addEventListener('focus', function () {
			select.classList.remove('tmv-placeholder');
		});

		select.addEventListener('blur', function () {
			updateSelectPlaceholder(select);
		});

		select.addEventListener('change', function () {
			updateSelectPlaceholder(select);
		});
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

		updateSelectPlaceholder(select);
	}

	function setSelectValueIfAvailable(select, value) {
		if (!select || !value) {
			return;
		}

		const optionExists = Array.from(select.options).some(function (option) {
			return option.value === value;
		});

		if (optionExists) {
			select.value = value;
		}

		updateSelectPlaceholder(select);
	}

	function getOldSelectValue(select) {
		if (!select) {
			return '';
		}

		return select.getAttribute('data-old-value') || '';
	}

	function populateBuildings(venue, restoreOldValue) {
		if (!buildingSelect || !roomSelect) {
			return;
		}

		resetSelect(buildingSelect, 'Select building');
		resetSelect(roomSelect, 'Select room');

		if (!venueData[venue] || !venueData[venue].buildings) {
			return;
		}

		Object.keys(venueData[venue].buildings).forEach(function (buildingName) {
			const option = document.createElement('option');

			option.value = buildingName;
			option.textContent = buildingName;

			buildingSelect.appendChild(option);
		});

		if (restoreOldValue) {
			setSelectValueIfAvailable(buildingSelect, getOldSelectValue(buildingSelect));

			if (buildingSelect.value) {
				populateRooms(venue, buildingSelect.value, true);
			}
		}

		updateSelectPlaceholder(buildingSelect);
		updateSelectPlaceholder(roomSelect);
	}

	function populateRooms(venue, building, restoreOldValue) {
		if (!roomSelect) {
			return;
		}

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

			roomSelect.appendChild(option);
		});

		if (restoreOldValue) {
			setSelectValueIfAvailable(roomSelect, getOldSelectValue(roomSelect));
		}

		updateSelectPlaceholder(roomSelect);
	}

	function updateVenueFields(restoreOldValues) {
		if (
			!venueSelect ||
			!knownVenueFields ||
			!otherVenueFields ||
			!customVenueName
		) {
			return;
		}

		const venue = venueSelect.value;
		const isKnownVenue = Object.prototype.hasOwnProperty.call(venueData, venue);
		const isOtherVenue = venue === 'other';

		updateSelectPlaceholder(venueSelect);

		knownVenueFields.classList.toggle(
			'tmv-hidden',
			!isKnownVenue
		);

		otherVenueFields.classList.toggle(
			'tmv-hidden',
			!isOtherVenue
		);

		const shouldRequireCustomVenue = isOtherVenue && venueFields && !venueFields.classList.contains('tmv-hidden');
		
		customVenueName.required = shouldRequireCustomVenue;
		customVenueName.disabled = !shouldRequireCustomVenue;
		
		if (!shouldRequireCustomVenue) {
			customVenueName.value = '';
			customVenueName.setCustomValidity('');
		}

		if (isKnownVenue) {
			populateBuildings(venue, !!restoreOldValues);
		}

		if (isOtherVenue) {
			resetSelect(buildingSelect, 'Select building');
			resetSelect(roomSelect, 'Select room');
		}

		if (!isKnownVenue && !isOtherVenue) {
			resetSelect(buildingSelect, 'Select building');
			resetSelect(roomSelect, 'Select room');
		}
	}

	function preselectVenueFromInstitution() {
		if (!venueSelect || venueManuallyChanged) {
			return;
		}

		const firstInstitution = getFirstSelectedInstitution();

		venueSelect.value = firstInstitution || '';

		updateVenueFields(false);
	}

	institutionInputs.forEach(function (input) {
		input.addEventListener('change', preselectVenueFromInstitution);
	});

	if (venueSelect) {
		venueSelect.addEventListener('change', function () {
			venueManuallyChanged = true;
			updateVenueFields(false);
		});

		initPlaceholderSelect(venueSelect);
	}

	if (buildingSelect) {
		buildingSelect.addEventListener('change', function () {
			populateRooms(
				venueSelect.value,
				buildingSelect.value,
				false
			);

			updateSelectPlaceholder(buildingSelect);
			updateSelectPlaceholder(roomSelect);
		});

		initPlaceholderSelect(buildingSelect);
	}

	if (roomSelect) {
		roomSelect.addEventListener('change', function () {
			updateSelectPlaceholder(roomSelect);
		});

		initPlaceholderSelect(roomSelect);
	}

	if (venueSelect && venueSelect.value) {
		updateVenueFields(true);
	} else {
		preselectVenueFromInstitution();
		updateVenueFields(false);
	}

	/* =============================
	 * DATE AND TIME PLACEHOLDERS
	 * ============================= */

	const eventForm = document.querySelector('.tmv-public-event-form');

	if (eventForm) {
		TMVEventUI.initDateTimePlaceholders(eventForm);
	}

});
