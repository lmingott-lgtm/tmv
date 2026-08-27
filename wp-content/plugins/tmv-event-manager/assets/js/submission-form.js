/* ====================================================================================
   SUBMISSION FORM JAVASCRIPT
---------------------------------------------------------------------------------------
   Initialises validation and interactive fields in the public event submission form
==================================================================================== */

document.addEventListener('DOMContentLoaded', function () {

	/* -------- CHARACTER COUNTERS -------- */

	TMVEventUI.initCharacterCounters();

	/* -------- EVENT TYPES -------- */

	TMVEventUI.initSelectPlaceholder(document.getElementById('tmv_event_type'));

	/* -------- EVENT RELATIONSHIPS -------- */

	/* Date compatibility rules between this event and the ones it is associated with */
	const relationshipDateTimeRestrictions = TMVEventUI.initMultipleOccurrenceRelationshipRestrictions({
		containerId:           'tmv-occurrences-container',
		blockSelector:         '.tmv-form-input-block',
		singleErrorMessage:    tmvEventUIL10n.singleRelationshipError,
		containerErrorMessage: tmvEventUIL10n.containerRelationshipError,
		overlapErrorMessage:   tmvEventUIL10n.occurrenceOverlapError
	});

	/* Autocomplete fields, shown according to the selected Event Type */
	TMVEventUI.initEventRelationshipFields({
		eventTypeSelector:            '#tmv_event_type',
		eventTypeMode:                'select',
		singleRelationshipBlockId:    'tmv-single-event-relationship',
		containerRelationshipBlockId: 'tmv-container-event-relationship',
		configElementId:              'tmv-relationship-autocomplete-config',
		hiddenClass:                  'tmv-hidden',

		/* Every change of the selection is forwarded to the date rules above */
		onContainerSelectionChange: function (items) {
			if (relationshipDateTimeRestrictions) {
				relationshipDateTimeRestrictions.setContainerItems(items);
			}
		},

		onContainedSelectionChange: function (items) {
			if (relationshipDateTimeRestrictions) {
				relationshipDateTimeRestrictions.setContainedItems(items);
			}
		},

		/* Container event field: one single selection */
		containerAutocomplete: {
			rootId:                  'tmv-container-event-autocomplete',
			inputId:                 'tmv_container_event_search',
			resultsId:               'tmv-container-event-results',
			selectedContainerId:     'tmv-container-event-selected',
			hiddenInputsContainerId: 'tmv-container-event-hidden-inputs',
			hiddenInputName:         'tmv_container_event_id'
		},

		/* Contained events field: multiple selection, hence the [] in the field name */
		containedAutocomplete: {
			rootId:                  'tmv-contained-events-autocomplete',
			inputId:                 'tmv_contained_events_search',
			resultsId:               'tmv-contained-events-results',
			selectedContainerId:     'tmv-contained-events-selected',
			hiddenInputsContainerId: 'tmv-contained-events-hidden-inputs',
			hiddenInputName:         'tmv_contained_event_ids[]'
		}
	});

	/* -------- REQUIRED INSTITUTIONS -------- */

	const institutionInputs = document.querySelectorAll('input[name="tmv_institutions[]"]');


	/* REQUIRE AT LEAST ONE ORGANIZING INSTITUTION */
	/* NOTE: The first checkbox carries the validity message of the whole group */
	function validateInstitutions() {
		if (!institutionInputs.length) {
			return;
		}

		const hasInstitution = Array.from(institutionInputs).some(function (input) {
			return input.checked;
		});

		/* An empty message marks the group as valid */
		institutionInputs[0].setCustomValidity(hasInstitution ? '' : tmvEventUIL10n.institutionRequired);
	}


	institutionInputs.forEach(function (input) {
		input.addEventListener('change', validateInstitutions);
	});

	validateInstitutions(); /* First check on the values already present when the page loads */

	/* -------- DATE AND TIME -------- */

	TMVEventUI.initOccurrenceGroup({
		containerId:    'tmv-occurrences-container',
		addButtonId:    'tmv-add-occurrence',
		templateId:     'tmv-occurrence-template',
		blockSelector:  '.tmv-form-input-block',
		removeSelector: '.tmv-button--remove',
		hiddenClass:    'tmv-hidden',
		maxItems:       tmvEventUIL10n.maxOccurrences
	});

	/* First check against the occurrences already present when the page loads */
	if (relationshipDateTimeRestrictions) {
		relationshipDateTimeRestrictions.update();
	}

	/* -------- FORMAT -------- */

	/* Show the venue fields, the online ones, or both, according to the selected Format */
	TMVEventUI.initFormatToggle({
		inputSelector:        'input[name="tmv_format"]',
		venueFieldsId:        'tmv_venue_fields',
		onlineFieldsId:       'tmv_online_fields',
		venueRequiredFieldId: 'tmv_venue_name',
		hiddenClass:          'tmv-hidden'
	});

	/* -------- SPEAKERS AND ORGANIZERS -------- */

	TMVEventUI.initRepeatableGroup({
		containerId:    'tmv-speakers-container',
		addButtonId:    'tmv-add-speaker',
		templateId:     'tmv-speaker-template',
		blockSelector:  '.tmv-form-input-block',
		removeSelector: '.tmv-button--remove',
		maxItems:       tmvEventUIL10n.maxPeople,
		insertPosition: 'beforeend'
	});

	/* Coherence between the presence dates of each speaker */
	TMVEventUI.initSpeakerPresenceDateRules({
		containerId:   'tmv-speakers-container',
		blockSelector: '.tmv-form-input-block'
	});

	TMVEventUI.initRepeatableGroup({
		containerId:    'tmv-organizers-container',
		addButtonId:    'tmv-add-organizer',
		templateId:     'tmv-organizer-template',
		blockSelector:  '.tmv-form-input-block',
		removeSelector: '.tmv-button--remove',
		maxItems:       tmvEventUIL10n.maxPeople,
		insertPosition: 'beforeend'
	});

	/* -------- VENUE -------- */

	/* Building and room dropdowns follow the selected venue, which follows the institutions */
	TMVEventUI.initVenueFields({
		institutionSelector: 'input[name="tmv_institutions[]"]',
		venueSelectId:       'tmv_venue_name',
		knownFieldsId:       'tmv_known_venue_fields',
		otherFieldsId:       'tmv_other_venue_fields',
		buildingSelectId:    'tmv_venue_building',
		roomSelectId:        'tmv_venue_room',
		customVenueNameId:   'tmv_venue_custom_name',
		venueFieldsId:       'tmv_venue_fields',
		venueDataElementId:  'tmv_venue_data',
		hiddenClass:         'tmv-hidden',

		labels: {
			selectBuilding: tmvEventUIL10n.selectBuilding,
			selectRoom:     tmvEventUIL10n.selectRoom
		}
	});

	/* -------- DATE AND TIME PLACEHOLDERS -------- */

	const eventForm = document.querySelector('.tmv-form');

	if (eventForm) {
		TMVEventUI.initDateTimePlaceholders(eventForm);
	}
});
