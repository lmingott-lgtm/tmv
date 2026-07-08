document.addEventListener('DOMContentLoaded', function () {

	/* =============================
	 * DATE AND TIME
	 * ============================= */

	TMVEventUI.initDateTimeRules({
		startDateId: 'tmv_date_start_admin',
		endDateId: 'tmv_date_end_admin',
		multiDayCheckboxId: 'tmv_is_multi_day_admin',
		timeCheckboxId: 'tmv_has_time_admin',
		endDateBlockId: 'tmv-admin-end-date-block',
		timeBlockId: 'tmv-admin-time-block',
		startTimeId: 'tmv_time_start_admin',
		endTimeId: 'tmv_time_end_admin',
		hiddenClass: 'tmv-admin-hidden',
		singleDayEndTimeError: 'For a single-day event, start time cannot be 23:59.'
	});

		/* =============================
	 * EVENT RELATIONSHIPS
	 * ============================= */

	const eventTypeInputs = document.querySelectorAll(
		'input[name="tmv_tax_event_type"]'
	);

	const singleRelationshipBlock = document.getElementById(
		'tmv-admin-single-event-relationship'
	);

	const containerRelationshipBlock = document.getElementById(
		'tmv-admin-container-event-relationship'
	);

	const containerEventSelect = document.getElementById(
		'tmv_container_event_id_admin'
	);

	const containedEventOptions = document.querySelectorAll(
		'.tmv-admin-contained-event-option'
	);

	const noCompatibleContainedEvents = document.getElementById(
		'tmv-admin-no-compatible-contained-events'
	);

	const singleEventTypeAssociations = {
		colloquium: [
			'conference',
			'school',
			'symposium'
		],
		exam: [
			'course',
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

	/* Return the slug of the selected admin Event Type */
	function getSelectedAdminEventTypeSlug() {
		const selectedInput = Array.from(
			eventTypeInputs
		).find(function (input) {
			return input.checked;
		});

		return selectedInput
			? selectedInput.dataset.slug || ''
			: '';
	}

	/* Filter the available container events in the admin editor */
	function filterAdminContainerEvents(singleTypeSlug) {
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

	/* Filter the available single events in the admin editor */
	function filterAdminContainedEvents(containerTypeSlug) {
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
				'tmv-admin-hidden',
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
				'tmv-admin-hidden',
				visibleOptions > 0
			);
		}
	}

	/* Update admin relationship fields after an Event Type change */
	function updateAdminEventRelationshipFields() {
		const eventTypeSlug =
			getSelectedAdminEventTypeSlug();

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
				'tmv-admin-hidden',
				!isSingleEvent
			);
		}

		if (containerRelationshipBlock) {
			containerRelationshipBlock.classList.toggle(
				'tmv-admin-hidden',
				!isContainerEvent
			);
		}

		if (containerEventSelect) {
			containerEventSelect.disabled = !isSingleEvent;

			if (isSingleEvent) {
				filterAdminContainerEvents(eventTypeSlug);
			} else {
				containerEventSelect.value = '';
			}
		}

		if (isContainerEvent) {
			filterAdminContainedEvents(eventTypeSlug);
		} else {
			containedEventOptions.forEach(function (label) {
				const input = label.querySelector(
					'input[type="checkbox"]'
				);

				if (input) {
					input.checked = false;
				}
			});
		}
	}

	eventTypeInputs.forEach(function (input) {
		input.addEventListener(
			'change',
			updateAdminEventRelationshipFields
		);
	});

	updateAdminEventRelationshipFields();

	/* =============================
	 * FORMAT
	 * ============================= */

	TMVEventUI.initFormatToggle({
		inputSelector: 'input[name="tmv_tax_format"]',
		venueFieldsId: 'tmv-admin-venue-fields',
		onlineFieldsId: 'tmv-admin-online-fields',
		hiddenClass: 'tmv-admin-hidden'
	});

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

	TMVEventUI.initRepeatableGroup({
		containerId: 'tmv-admin-speakers-container',
		addButtonId: 'tmv-admin-add-speaker',
		templateId: 'tmv-admin-speaker-template',
		blockSelector: '.tmv-admin-speaker-block',
		removeSelector: '.tmv-admin-remove-speaker',
		maxItems: 5,
		insertPosition: 'afterbegin',
		ensureOne: false
	});

	TMVEventUI.initSpeakerPresenceDateRules({
		containerId: 'tmv-admin-speakers-container',
		blockSelector: '.tmv-admin-speaker-block',
		errorMessage: 'The final presence date cannot be earlier than the initial presence date.'
	});

	TMVEventUI.initRepeatableGroup({
		containerId: 'tmv-admin-organizers-container',
		addButtonId: 'tmv-admin-add-organizer',
		templateId: 'tmv-admin-organizer-template',
		blockSelector: '.tmv-admin-organizer-block',
		removeSelector: '.tmv-admin-remove-organizer',
		maxItems: 5,
		insertPosition: 'afterbegin',
		ensureOne: false
	});
});
