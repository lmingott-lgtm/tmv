/* ================================================
   ADMIN EVENT EDITOR JAVASCRIPT
---------------------------------------------------
   Initialises the custom WordPress event editor
================================================ */

document.addEventListener('DOMContentLoaded', function () {
	
	/* -------- DATE AND TIME -------- */

	TMVEventUI.initOccurrenceGroup({
		containerId: 'tmv-admin-occurrences-container',
		addButtonId: 'tmv-admin-add-occurrence',
		templateId: 'tmv-admin-occurrence-template',
		blockSelector: '.tmv-admin-input-block',
		removeSelector: '.tmv-admin-button--remove',
		hiddenClass: 'tmv-hidden',
		maxItems: 50
	});

	const relationshipDateTimeRestrictions =
		TMVEventUI.initMultipleOccurrenceRelationshipRestrictions({
			containerId: 'tmv-admin-occurrences-container',
			blockSelector: '.tmv-admin-input-block',
			singleErrorMessage: 'Every occurrence of the single event must take place entirely within one occurrence of the selected container event.',
			containerErrorMessage: 'Every occurrence of each selected contained event must take place entirely within one occurrence of the container event.'
		});
	
	/* -------- EVENT RELATIONSHIPS -------- */

	TMVEventUI.initEventRelationshipFields({
		eventTypeSelector: 'input[name="tmv_tax_event_type"]',
		eventTypeMode: 'radio',
		singleRelationshipBlockId: 'tmv-admin-single-event-relationship',
		containerRelationshipBlockId: 'tmv-admin-container-event-relationship',
		configElementId: 'tmv-admin-relationship-autocomplete-config',
		hiddenClass: 'tmv-hidden',

		onContainerSelectionChange: function (items) {
			if (relationshipDateTimeRestrictions) {
				relationshipDateTimeRestrictions.setContainerItems(items);
			}
		},

		onContainedSelectionChange:	function (items) {
			if (relationshipDateTimeRestrictions) {
				relationshipDateTimeRestrictions.setContainedItems(items);
			}
		},

		containerAutocomplete: {
			rootId: 'tmv-admin-container-event-autocomplete',
			inputId: 'tmv_container_event_search_admin',
			resultsId: 'tmv-admin-container-event-results',
			selectedContainerId: 'tmv-admin-container-event-selected',
			hiddenInputsContainerId: 'tmv-admin-container-event-hidden-inputs',
			hiddenInputName: 'tmv_container_event_id_admin'
		},

		containedAutocomplete: {
			rootId: 'tmv-admin-contained-events-autocomplete',
			inputId: 'tmv_contained_events_search_admin',
			resultsId: 'tmv-admin-contained-events-results',
			selectedContainerId: 'tmv-admin-contained-events-selected',
			hiddenInputsContainerId: 'tmv-admin-contained-events-hidden-inputs',
			hiddenInputName: 'tmv_contained_event_ids_admin[]'
		}
	});

	if (relationshipDateTimeRestrictions) {
		relationshipDateTimeRestrictions.update();
	}
	
	/* -------- FORMAT -------- */

	TMVEventUI.initFormatToggle({
		inputSelector: 'input[name="tmv_tax_format"]',
		venueFieldsId: 'tmv-admin-venue-fields',
		onlineFieldsId: 'tmv-admin-online-fields',
		hiddenClass: 'tmv-hidden'
	});
	
	/* -------- VENUE -------- */

	const institutionInputs = document.querySelectorAll('input[name="tmv_tax_institutions[]"]');
	
	const venueSelect		= document.getElementById('tmv_venue_name_admin');
	const knownVenueFields	= document.getElementById('tmv-admin-known-venue-fields');
	const otherVenueFields	= document.getElementById('tmv-admin-other-venue-fields');
	
	const buildingSelect	= document.getElementById('tmv_venue_building_admin');
	const roomSelect		= document.getElementById('tmv_venue_room_admin');
	const customVenueName	= document.getElementById('tmv_venue_custom_name_admin');
	
	const venueDataElement	= document.getElementById('tmv_admin_venue_data');
	
	let venueData = {};
	let venueManuallyChanged = Boolean(venueSelect && venueSelect.value);
	
	if (venueDataElement) {
		try {
			venueData = JSON.parse(venueDataElement.textContent);
		} catch (error) {
			venueData = {};
		}
	}
	
	/* Return the slug of the first selected institution */
	function getFirstSelectedInstitutionSlug() {
		const selected = Array.from(institutionInputs).find(function (input) {
			return input.checked;
		});
	
		return selected ? (selected.getAttribute('data-slug') || '') : '';
	}
	
	/* Reset a select field and restore its placeholder option */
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
		option.hidden = true;
	
		select.appendChild(option);
	}
	
	/* Populate the building options for the selected venue */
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
	
	/* Populate the room options for the selected venue and building */
	function populateRooms(venue, building, selectedRoom = '') {
		resetSelect(roomSelect, 'Select room');
	
		if (!venueData[venue] || !venueData[venue].buildings || !venueData[venue].buildings[building]) {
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
	
	/* Update venue field visibility, requirements and available options */
	function updateVenueFields() {
		if (!venueSelect || !knownVenueFields || !otherVenueFields) {
			return;
		}
	
		const venue = venueSelect.value;
		const isKnownVenue = Object.prototype.hasOwnProperty.call(venueData, venue);
		const isOtherVenue = venue === 'other';
	
		knownVenueFields.classList.toggle('tmv-hidden', !isKnownVenue);
		otherVenueFields.classList.toggle('tmv-hidden', !isOtherVenue);
	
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
	
	/* Preselect the venue from the first selected institution */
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
	
	/* -------- SPEAKERS AND ORGANIZERS -------- */

	TMVEventUI.initRepeatableGroup({
		containerId: 'tmv-admin-speakers-container',
		addButtonId: 'tmv-admin-add-speaker',
		templateId: 'tmv-admin-speaker-template',
		blockSelector: '.tmv-admin-input-block',
		removeSelector: '.tmv-admin-button--remove',
		maxItems: 5,
		insertPosition: 'afterbegin',
		ensureOne: false
	});

	TMVEventUI.initSpeakerPresenceDateRules({
		containerId: 'tmv-admin-speakers-container',
		blockSelector: '.tmv-admin-person-block',
		errorMessage: 'The final presence date cannot be earlier than the initial presence date.'
	});

	TMVEventUI.initRepeatableGroup({
		containerId: 'tmv-admin-organizers-container',
		addButtonId: 'tmv-admin-add-organizer',
		templateId: 'tmv-admin-organizer-template',
		blockSelector: '.tmv-admin-input-block',
		removeSelector: '.tmv-admin-button--remove',
		maxItems: 5,
		insertPosition: 'afterbegin',
		ensureOne: false
	});
});
