/* ====================================================================================
   SUBMISSION FORM JAVASCRIPT
---------------------------------------------------------------------------------------
   Initialises validation and interactive fields in the public event submission form
==================================================================================== */

document.addEventListener('DOMContentLoaded', function () {
	
	/* -------- CHARACTER COUNTERS -------- */

	TMVEventUI.initCharacterCounters();

	/* -------- EVENT TYPES -------- */

	const eventTypeSelect = document.getElementById('tmv_event_type');

	if (eventTypeSelect) {
	
		function updateEventTypePlaceholder() {
			eventTypeSelect.classList.toggle('tmv-placeholder', eventTypeSelect.value === '');
		}
	
		eventTypeSelect.addEventListener('change', updateEventTypePlaceholder);
	
		updateEventTypePlaceholder();
	}
	
	/* -------- EVENT RELATIONSHIPS -------- */

	const relationshipDateTimeRestrictions = TMVEventUI.initMultipleOccurrenceRelationshipRestrictions({
		containerId: 'tmv-occurrences-container',
		blockSelector: '.tmv-form-input-block',
		singleErrorMessage: tmvSubmissionFormL10n.singleRelationshipError,
		containerErrorMessage: tmvSubmissionFormL10n.containerRelationshipError
	});

	TMVEventUI.initEventRelationshipFields({
		eventTypeSelector: '#tmv_event_type',
		eventTypeMode: 'select',

		singleRelationshipBlockId: 'tmv-single-event-relationship',
		containerRelationshipBlockId: 'tmv-container-event-relationship',

		configElementId: 'tmv-relationship-autocomplete-config',
		hiddenClass: 'tmv-hidden',

		onContainerSelectionChange:
			function (items) {
				if (relationshipDateTimeRestrictions) {
					relationshipDateTimeRestrictions.setContainerItems(items);
				}
			},

		onContainedSelectionChange:
			function (items) {
				if (relationshipDateTimeRestrictions) {
					relationshipDateTimeRestrictions.setContainedItems(items);
				}
			},

		containerAutocomplete: {
			rootId: 'tmv-container-event-autocomplete',
			inputId: 'tmv_container_event_search',
			resultsId: 'tmv-container-event-results',
			selectedContainerId: 'tmv-container-event-selected',
			hiddenInputsContainerId: 'tmv-container-event-hidden-inputs',
			hiddenInputName: 'tmv_container_event_id'
		},

		containedAutocomplete: {
			rootId: 'tmv-contained-events-autocomplete',
			inputId: 'tmv_contained_events_search',
			resultsId: 'tmv-contained-events-results',
			selectedContainerId: 'tmv-contained-events-selected',
			hiddenInputsContainerId: 'tmv-contained-events-hidden-inputs',
			hiddenInputName: 'tmv_contained_event_ids[]'
		}
	});
	
	/* -------- REQUIRED INSTITUTIONS -------- */

	const institutionInputs = document.querySelectorAll('input[name="tmv_institutions[]"]');

	/* Require at least one organizing institution */
	function validateInstitutions() {
		if (!institutionInputs.length) {
			return true;
		}

		const hasInstitution = Array.from(institutionInputs).some(function (input) {
			return input.checked;
		});

		institutionInputs.forEach(function (input) {
			input.setCustomValidity(hasInstitution ? '' : tmvSubmissionFormL10n.institutionRequired);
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
	
	/* -------- DATE AND TIME -------- */

	TMVEventUI.initOccurrenceGroup({
		containerId: 'tmv-occurrences-container',
		addButtonId: 'tmv-add-occurrence',
		templateId: 'tmv-occurrence-template',
		blockSelector: '.tmv-form-input-block',
		removeSelector: '.tmv-button--remove',
		hiddenClass: 'tmv-hidden',
		maxItems: 50
	});

	if (relationshipDateTimeRestrictions) {
		relationshipDateTimeRestrictions.update();
	}
	
	/* -------- FORMAT -------- */

	TMVEventUI.initFormatToggle({
		inputSelector: 'input[name="tmv_format"]',
		venueFieldsId: 'tmv_venue_fields',
		onlineFieldsId: 'tmv_online_fields',
		venueRequiredFieldId: 'tmv_venue_name',
		hiddenClass: 'tmv-hidden'
	});
	
	/* -------- SPEAKERS AND ORGANIZERS -------- */

	TMVEventUI.initRepeatableGroup({
		containerId: 'tmv-speakers-container',
		addButtonId: 'tmv-add-speaker',
		templateId: 'tmv-speaker-template',
		blockSelector: '.tmv-form-input-block',
		removeSelector: '.tmv-button--remove',
		maxItems: 5,
		insertPosition: 'beforeend'
	});

	TMVEventUI.initSpeakerPresenceDateRules({
		containerId: 'tmv-speakers-container',
		blockSelector: '.tmv-form-input-block',
		errorMessage: tmvSubmissionFormL10n.presenceDateError
	});

	TMVEventUI.initRepeatableGroup({
		containerId: 'tmv-organizers-container',
		addButtonId: 'tmv-add-organizer',
		templateId: 'tmv-organizer-template',
		blockSelector: '.tmv-form-input-block',
		removeSelector: '.tmv-button--remove',
		maxItems: 5,
		insertPosition: 'beforeend'
	});
	
	/* -------- VENUE -------- */

	TMVEventUI.initVenueFields({
		institutionSelector: 'input[name="tmv_institutions[]"]',
		venueSelectId: 'tmv_venue_name',
		knownFieldsId: 'tmv_known_venue_fields',
		otherFieldsId: 'tmv_other_venue_fields',
		buildingSelectId: 'tmv_venue_building',
		roomSelectId: 'tmv_venue_room',
		customVenueNameId: 'tmv_venue_custom_name',
		venueFieldsId: 'tmv_venue_fields',
		venueDataElementId: 'tmv_venue_data',
		hiddenClass: 'tmv-hidden',

		labels: {
			selectBuilding: tmvSubmissionFormL10n.selectBuilding,
			selectRoom: tmvSubmissionFormL10n.selectRoom
		}
	});
	
	/* -------- DATE AND TIME PLACEHOLDERS -------- */

	const eventForm = document.querySelector('.tmv-form');

	if (eventForm) {
		TMVEventUI.initDateTimePlaceholders(eventForm);
	}

});
