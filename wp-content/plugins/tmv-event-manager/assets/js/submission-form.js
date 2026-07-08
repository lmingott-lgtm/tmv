document.addEventListener('DOMContentLoaded', function () {

	/* =============================
	 * CHARACTER COUNTERS
	 * ============================= */

	TMVEventUI.initCharacterCounters();
	

	/* =============================
	 * EVENT RELATIONSHIPS
	 * ============================= */

	const eventTypeSelect = document.getElementById('tmv_event_type');

	const singleRelationshipBlock = document.getElementById(
		'tmv-single-event-relationship'
	);

	const containerRelationshipBlock = document.getElementById(
		'tmv-container-event-relationship'
	);

	const containerEventSelect = document.getElementById(
		'tmv_container_event_id'
	);

	const containedEventOptions = document.querySelectorAll(
		'.tmv-contained-event-option'
	);

	const noCompatibleContainedEvents = document.getElementById(
		'tmv-no-compatible-contained-events'
	);

	const singleEventTypeAssociations = {
		colloquium: [
			'conference',
			'school',
			'symposium'
		],
		exam: [
			'course'
		],
		lecture: [
			'course',
			'school',
			'workshop'
		],
		seminar: [
			'conference',
			'seminar-series',
			'symposium'
		],
		'talk-session': [
			'conference',
			'symposium',
			'workshop'
		],
		tutorial: [
			'course',
			'conference',
			'school',
			'workshop'
		]
	};

	const containerEventTypeAssociations = {
		conference: [
			'colloquium',
			'seminar',
			'talk-session',
			'tutorial'
		],
		course: [
			'exam',
			'lecture',
			'tutorial'
		],
		school: [
			'exam',
			'lecture',
			'tutorial'
		],
		'seminar-series': [
			'seminar'
		],
		symposium: [
			'colloquium',
			'seminar',
			'talk-session'
		],
		workshop: [
			'lecture',
			'talk-session',
			'tutorial'
		]
	};

	/* Return the slug of the currently selected Event Type */
	function getSelectedEventTypeSlug() {
		if (!eventTypeSelect) {
			return '';
		}

		const selectedOption = eventTypeSelect.options[
			eventTypeSelect.selectedIndex
		];

		return selectedOption
			? selectedOption.dataset.eventTypeSlug || ''
			: '';
	}

	/* Show only container events compatible with the selected single type */
	function filterCompatibleContainerEvents(singleTypeSlug) {
		if (!containerEventSelect) {
			return;
		}

		const allowedContainerTypes =
			singleEventTypeAssociations[singleTypeSlug] || [];

		let selectedOptionIsValid =
			containerEventSelect.value === '';

		Array.from(containerEventSelect.options).forEach(function (option) {
			if (!option.value) {
				option.hidden = false;
				return;
			}

			const isCompatible = allowedContainerTypes.includes(
				option.dataset.eventTypeSlug || ''
			);

			option.hidden = !isCompatible;

			if (
				isCompatible
				&& option.value === containerEventSelect.value
			) {
				selectedOptionIsValid = true;
			}
		});

		if (!selectedOptionIsValid) {
			containerEventSelect.value = '';
		}
	}

	/* Show only single events compatible with the selected container type */
	function filterCompatibleContainedEvents(containerTypeSlug) {
		const allowedSingleTypes =
			containerEventTypeAssociations[containerTypeSlug] || [];

		let visibleOptions = 0;

		containedEventOptions.forEach(function (label) {
			const singleTypeSlug =
				label.dataset.eventTypeSlug || '';

			const isCompatible = allowedSingleTypes.includes(
				singleTypeSlug
			);

			label.classList.toggle(
				'tmv-hidden',
				!isCompatible
			);

			const input = label.querySelector(
				'input[type="checkbox"]'
			);

			if (!isCompatible && input) {
				input.checked = false;
			}

			if (isCompatible) {
				visibleOptions += 1;
			}
		});

		if (noCompatibleContainedEvents) {
			noCompatibleContainedEvents.classList.toggle(
				'tmv-hidden',
				visibleOptions > 0
			);
		}
	}

	/* Update relationship fields according to the selected Event Type */
	function updateEventRelationshipFields() {
		const eventTypeSlug = getSelectedEventTypeSlug();

		const isSingleEvent = Object.prototype.hasOwnProperty.call(
			singleEventTypeAssociations,
			eventTypeSlug
		);

		const isContainerEvent = Object.prototype.hasOwnProperty.call(
			containerEventTypeAssociations,
			eventTypeSlug
		);

		if (singleRelationshipBlock) {
			singleRelationshipBlock.classList.toggle(
				'tmv-hidden',
				!isSingleEvent
			);
		}

		if (containerRelationshipBlock) {
			containerRelationshipBlock.classList.toggle(
				'tmv-hidden',
				!isContainerEvent
			);
		}

		if (containerEventSelect) {
			containerEventSelect.disabled = !isSingleEvent;

			if (isSingleEvent) {
				filterCompatibleContainerEvents(eventTypeSlug);
			} else {
				containerEventSelect.value = '';
			}
		}

		containedEventOptions.forEach(function (label) {
			const input = label.querySelector(
				'input[type="checkbox"]'
			);

			if (!input) {
				return;
			}

			if (!isContainerEvent) {
				input.checked = false;
			}
		});

		if (isContainerEvent) {
			filterCompatibleContainedEvents(eventTypeSlug);
		}
	}

	if (eventTypeSelect) {
		eventTypeSelect.addEventListener(
			'change',
			updateEventRelationshipFields
		);
	}

	updateEventRelationshipFields();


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
