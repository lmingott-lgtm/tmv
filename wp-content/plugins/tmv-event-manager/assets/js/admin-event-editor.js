/* ================================================
   ADMIN EVENT EDITOR JAVASCRIPT
---------------------------------------------------
   Initializes the custom WordPress event editor
================================================ */

document.addEventListener('DOMContentLoaded', function () {

	/* -------- EVENT RELATIONSHIPS -------- */

	/* Date compatibility rules between this event and the ones it is associated with */
	const relationshipDateTimeRestrictions = TMVEventUI.initMultipleOccurrenceRelationshipRestrictions({
		containerId:           'tmv-admin-occurrences-container',
		blockSelector:         '.tmv-admin-input-block',
		singleErrorMessage:    tmvEventUIL10n.singleRelationshipError,
		containerErrorMessage: tmvEventUIL10n.containerRelationshipError,
		overlapErrorMessage:   tmvEventUIL10n.occurrenceOverlapError
	});

	/* Autocomplete fields, shown according to the selected Event Type */
	TMVEventUI.initEventRelationshipFields({
		eventTypeSelector:            'input[name="tmv_tax_event_type"]',
		eventTypeMode:                'radio',
		singleRelationshipBlockId:    'tmv-admin-single-event-relationship',
		containerRelationshipBlockId: 'tmv-admin-container-event-relationship',
		configElementId:              'tmv-admin-relationship-autocomplete-config',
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
			rootId:                  'tmv-admin-container-event-autocomplete',
			inputId:                 'tmv_container_event_search_admin',
			resultsId:               'tmv-admin-container-event-results',
			selectedContainerId:     'tmv-admin-container-event-selected',
			hiddenInputsContainerId: 'tmv-admin-container-event-hidden-inputs',
			hiddenInputName:         'tmv_container_event_id_admin'
		},

		/* Contained events field: multiple selection, hence the [] in the field name */
		containedAutocomplete: {
			rootId:                  'tmv-admin-contained-events-autocomplete',
			inputId:                 'tmv_contained_events_search_admin',
			resultsId:               'tmv-admin-contained-events-results',
			selectedContainerId:     'tmv-admin-contained-events-selected',
			hiddenInputsContainerId: 'tmv-admin-contained-events-hidden-inputs',
			hiddenInputName:         'tmv_contained_event_ids_admin[]'
		}
	});

	/* -------- DATE AND TIME -------- */

	/* NOTE: requireFields is false because the admin editor may save an incomplete event as a draft */
	TMVEventUI.initOccurrenceGroup({
		containerId:    'tmv-admin-occurrences-container',
		addButtonId:    'tmv-admin-add-occurrence',
		templateId:     'tmv-admin-occurrence-template',
		blockSelector:  '.tmv-admin-input-block',
		removeSelector: '.tmv-admin-button--remove',
		hiddenClass:    'tmv-hidden',
		maxItems:       tmvEventUIL10n.maxOccurrences,
		requireFields:  false
	});

	/* First check against the occurrences already present when the page loads */
	if (relationshipDateTimeRestrictions) {
		relationshipDateTimeRestrictions.update();
	}

	/* -------- FORMAT -------- */

	/* Show the venue fields, the online ones, or both, according to the selected Format */
	TMVEventUI.initFormatToggle({
		inputSelector:  'input[name="tmv_tax_format"]',
		venueFieldsId:  'tmv-admin-venue-fields',
		onlineFieldsId: 'tmv-admin-online-fields',
		hiddenClass:    'tmv-hidden'
	});

	/* -------- SPEAKERS AND ORGANIZERS -------- */

	TMVEventUI.initRepeatableGroup({
		containerId:    'tmv-admin-speakers-container',
		addButtonId:    'tmv-admin-add-speaker',
		templateId:     'tmv-admin-speaker-template',
		blockSelector:  '.tmv-admin-input-block',
		removeSelector: '.tmv-admin-button--remove',
		maxItems:       tmvEventUIL10n.maxPeople,
		insertPosition: 'beforeend'
	});

	/* Coherence between the presence dates of each speaker */
	TMVEventUI.initSpeakerPresenceDateRules({
		containerId:   'tmv-admin-speakers-container',
		blockSelector: '.tmv-admin-input-block'
	});

	TMVEventUI.initRepeatableGroup({
		containerId:    'tmv-admin-organizers-container',
		addButtonId:    'tmv-admin-add-organizer',
		templateId:     'tmv-admin-organizer-template',
		blockSelector:  '.tmv-admin-input-block',
		removeSelector: '.tmv-admin-button--remove',
		maxItems:       tmvEventUIL10n.maxPeople,
		insertPosition: 'beforeend'
	});

	/* -------- VENUE -------- */

	/* Building and room dropdowns follow the selected venue, which follows the institutions */
	TMVEventUI.initVenueFields({
		institutionSelector: 'input[name="tmv_tax_institutions[]"]',
		venueSelectId:       'tmv_venue_name_admin',
		knownFieldsId:       'tmv-admin-known-venue-fields',
		otherFieldsId:       'tmv-admin-other-venue-fields',
		buildingSelectId:    'tmv_venue_building_admin',
		roomSelectId:        'tmv_venue_room_admin',
		customVenueNameId:   'tmv_venue_custom_name_admin',
		venueFieldsId:       'tmv-admin-venue-fields',
		venueDataElementId:  'tmv_admin_venue_data',
		hiddenClass:         'tmv-hidden',
		requireFields:       false,

		labels: {
			selectBuilding: tmvEventUIL10n.selectBuilding,
			selectRoom:     tmvEventUIL10n.selectRoom
		}
	});

	/* -------- PLACEHOLDERS -------- */

	const editorForm = document.getElementById('post'); /* The native WordPress editor form */

	if (editorForm) {
		TMVEventUI.initDateTimePlaceholders(editorForm);
	}
});
