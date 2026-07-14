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

	const relationshipDateTimeRestrictions =
	TMVEventUI.initRelationshipDateTimeRestrictions({
		startDateId:
			'tmv_date_start_admin',

		endDateId:
			'tmv_date_end_admin',

		startTimeId:
			'tmv_time_start_admin',

		endTimeId:
			'tmv_time_end_admin',

		multiDayCheckboxId:
			'tmv_is_multi_day_admin',

		timeCheckboxId:
				'tmv_has_time_admin',

		singleErrorMessage:
			'The single event must take place entirely within the selected container event.',
			
		containerErrorMessage:
			'The container event must include the complete date and time range of all selected contained events.'
	});

	/* =============================
	 * EVENT RELATIONSHIPS
	 * ============================= */

	TMVEventUI.initEventRelationshipFields({
		eventTypeSelector:
			'input[name="tmv_tax_event_type"]',

		eventTypeMode:
			'radio',

		singleRelationshipBlockId:
			'tmv-admin-single-event-relationship',

		containerRelationshipBlockId:
			'tmv-admin-container-event-relationship',

		configElementId:
			'tmv-admin-relationship-autocomplete-config',

		hiddenClass:
			'tmv-admin-hidden',

		onContainerSelectionChange:
			function (items) {
				if (
					relationshipDateTimeRestrictions
				) {
					relationshipDateTimeRestrictions
						.setContainerItems(items);
				}
			},

		onContainedSelectionChange:
			function (items) {
				if (
					relationshipDateTimeRestrictions
				) {
					relationshipDateTimeRestrictions
						.setContainedItems(items);
				}
			},

		containerAutocomplete: {
			rootId:
				'tmv-admin-container-event-autocomplete',

			inputId:
				'tmv_container_event_search_admin',

			resultsId:
				'tmv-admin-container-event-results',

			selectedContainerId:
				'tmv-admin-container-event-selected',

			hiddenInputsContainerId:
				'tmv-admin-container-event-hidden-inputs',

			hiddenInputName:
				'tmv_container_event_id_admin'
		},

		containedAutocomplete: {
			rootId:
				'tmv-admin-contained-events-autocomplete',

			inputId:
				'tmv_contained_events_search_admin',

			resultsId:
				'tmv-admin-contained-events-results',

			selectedContainerId:
				'tmv-admin-contained-events-selected',

			hiddenInputsContainerId:
				'tmv-admin-contained-events-hidden-inputs',

			hiddenInputName:
				'tmv_contained_event_ids_admin[]'
		}
	});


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
