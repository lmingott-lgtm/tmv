/* ================================================
   ADMIN EVENT EDITOR JAVASCRIPT
---------------------------------------------------
   Initializes the custom WordPress event editor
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
		maxItems: tmvEventUIL10n.maxOccurrences,
		requireFields: false
	});

	const relationshipDateTimeRestrictions = TMVEventUI.initMultipleOccurrenceRelationshipRestrictions({
		containerId: 'tmv-admin-occurrences-container',
		blockSelector: '.tmv-admin-input-block',
		singleErrorMessage: tmvAdminEventEditorL10n.singleRelationshipError,
		containerErrorMessage: tmvAdminEventEditorL10n.containerRelationshipError,
		overlapErrorMessage: tmvAdminEventEditorL10n.occurrenceOverlapError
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

	TMVEventUI.initVenueFields({
		institutionSelector: 'input[name="tmv_tax_institutions[]"]',
		venueSelectId: 'tmv_venue_name_admin',
		knownFieldsId: 'tmv-admin-known-venue-fields',
		otherFieldsId: 'tmv-admin-other-venue-fields',
		buildingSelectId: 'tmv_venue_building_admin',
		roomSelectId: 'tmv_venue_room_admin',
		customVenueNameId: 'tmv_venue_custom_name_admin',
		venueFieldsId: 'tmv-admin-venue-fields',
		venueDataElementId: 'tmv_admin_venue_data',
		hiddenClass: 'tmv-hidden',

		labels: {
			selectBuilding: tmvAdminEventEditorL10n.selectBuilding,
			selectRoom: tmvAdminEventEditorL10n.selectRoom
		}
	});
	
	/* -------- SPEAKERS AND ORGANIZERS -------- */

	TMVEventUI.initRepeatableGroup({
		containerId: 'tmv-admin-speakers-container',
		addButtonId: 'tmv-admin-add-speaker',
		templateId: 'tmv-admin-speaker-template',
		blockSelector: '.tmv-admin-input-block',
		removeSelector: '.tmv-admin-button--remove',
		maxItems: tmvEventUIL10n.maxPeople,
		insertPosition: 'beforeend'
	});

	TMVEventUI.initSpeakerPresenceDateRules({
		containerId: 'tmv-admin-speakers-container',
		blockSelector: '.tmv-admin-input-block',
	});

	TMVEventUI.initRepeatableGroup({
		containerId: 'tmv-admin-organizers-container',
		addButtonId: 'tmv-admin-add-organizer',
		templateId: 'tmv-admin-organizer-template',
		blockSelector: '.tmv-admin-input-block',
		removeSelector: '.tmv-admin-button--remove',
		maxItems: tmvEventUIL10n.maxPeople,
		insertPosition: 'beforeend'
	});

	/* -------- PLACEHOLDERS -------- */

	const editorForm = document.getElementById('post');

	if (editorForm) {
		TMVEventUI.initDateTimePlaceholders(editorForm);
	}
});
