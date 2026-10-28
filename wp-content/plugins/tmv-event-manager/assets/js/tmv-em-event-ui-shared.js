/* =========================================================================================================
   TMV EVENT SHARED UI JAVASCRIPT
------------------------------------------------------------------------------------------------------------
   Provides shared validation, formatting, autocomplete, and event-data utilities used across TMV scripts
========================================================================================================= */

window.TMVEventUI = window.TMVEventUI || {};

(function (api) {
	'use strict';

	/* -------- GENERAL UTILITIES -------- */

	/* ACCEPT ONLY HTTP AND HTTPS URLS */
	api.getSafeUrl = function (value) {
		if (!value) {
			return '';
		}

		try {
			const url = new URL(value, window.location.origin); /* Relative URLs are resolved against the site */

			/* Any other scheme could carry executable content */
			if (url.protocol !== 'http:' && url.protocol !== 'https:') {
				return '';
			}

			return url.href;
		} catch (error) {
			return ''; /* A malformed URL is discarded */
		}
	};


	/* RETURN TAXONOMY TERM NAMES AS COMMA-SEPARATED TEXT */
	api.getTermNames = function (terms) {
		if (!Array.isArray(terms)) {
			return '';
		}

		return terms.map(function (term) {
			return term && term.name ? term.name : '';
		})
			.filter(Boolean)
			.join(', ');
	};


	/* RETURN SELECTED CHECKBOX VALUES AS COMMA-SEPARATED TEXT */
	api.getSelectedValues = function (form, fieldName) {
		if (!form) {
			return '';
		}

		return Array.from(form.querySelectorAll(`input[name="${fieldName}[]"]:checked`))
			.map(function (input) {
				return input.value;
			})
			.filter(Boolean)
			.join(',');
	};

	/* -------- FILTERS -------- */

	/* The public taxonomy filters, in the order they appear in the filter form */
	/* NOTE: Field name and URL parameter are intentionally identical, so a filter needs no per-page
	   configuration; keep this list aligned with TAXONOMY_FILTER_PARAMETERS in TMV_EM_REST_API */
	const FILTER_FIELDS = ['institution', 'format', 'research_area', 'event_type'];


	/* RETURN THE ACTIVE TAXONOMY FILTER VALUES OF A FILTER FORM */
	api.getFilterParameters = function (form) {
		const parameters = {};

		FILTER_FIELDS.forEach(function (field) {
			parameters[field] = api.getSelectedValues(form, field);
		});

		return parameters;
	};


	/* INITIALIZE URL SYNCHRONIZATION FOR A TAXONOMY-FILTER FORM */
	api.initUrlSyncedFilters = function (config) {
		const form = typeof config.form === 'string' ? document.querySelector(config.form) : config.form;

		if (!form) {
			return null;
		}

		/* Return the URL values assigned to one parameter */
		function getParameterValues(parameter) {
			const url = new URL(window.location.href);

			return (url.searchParams.get(parameter) || '').split(',').map(function (value) {
				return value.trim();
			}).filter(Boolean);
		}

		/* Restore checkbox selections from the current URL */
		function restore() {
			FILTER_FIELDS.forEach(function (field) {
				const values = getParameterValues(field);

				form.querySelectorAll(`input[name="${field}[]"]`).forEach(function (input) {
					input.checked = values.includes(input.value);
				});
			});
		}

		/* Synchronize the current filter values with the URL */
		function update(extraParameters = {}) {
			const url = new URL(window.location.href);

			/* An empty filter leaves no parameter behind */
			FILTER_FIELDS.forEach(function (field) {
				const value = api.getSelectedValues(form, field);

				if (value) {
					url.searchParams.set(field, value);
				} else {
					url.searchParams.delete(field);
				}
			});

			/* Parameters the caller adds, such as the archive page number */
			Object.entries(extraParameters).forEach(function ([parameter, value]) {
				if (value === null || value === undefined || value === '' || value === false) {
					url.searchParams.delete(parameter);
				} else {
					url.searchParams.set(parameter, String(value));
				}
			});

			/* replaceState rewrites the URL without adding an entry to the browser history */
			window.history.replaceState({}, '', url.pathname + url.search + url.hash);
		}

		restore(); /* The page opens with the filters carried by its own URL */

		return {
			update: update
		};
	};

	/* -------- DATE AND TIME UTILITIES -------- */

	/* UPDATE PLACEHOLDER STYLING FOR ONE DATE OR TIME FIELD */
	/* NOTE: Date and time inputs ignore the placeholder attribute, so an empty field is styled
	   through a class instead */
	function updateDateTimePlaceholder(field) {
		if (field) {
			field.classList.toggle('tmv-placeholder', !field.value);
		}
	}


	/* ASSIGN A VALUE TO A DATE OR TIME FIELD KEEPING ITS PLACEHOLDER STYLING IN SYNC */
	function setDateTimeValue(field, value) {
		if (!field) {
			return;
		}

		field.value = value;
		updateDateTimePlaceholder(field);
	}


	/* INITIALIZE PLACEHOLDER STYLING FOR DATE AND TIME INPUTS */
	api.initDateTimePlaceholders = function (container = document) {
		const fieldSelector = 'input[type="date"], input[type="time"]';

		/* Update every date and time field currently in the container */
		function updateAllFields() {
			container.querySelectorAll(fieldSelector).forEach(updateDateTimePlaceholder);
		}

		/* Delegated listeners, so that fields added later are covered too */
		['input', 'change'].forEach(function (eventName) {
			container.addEventListener(eventName, function (event) {
				if (event.target.matches(fieldSelector)) {
					updateDateTimePlaceholder(event.target);
				}
			});
		});

		/* Adding or removing a repeatable block requires a full pass */
		['tmv:occurrences-changed', 'tmv:repeatable-changed'].forEach(function (eventName) {
			container.addEventListener(eventName, updateAllFields);
		});

		updateAllFields();
	};


	/* PARSE THE DATETIME FORMATS USED ACROSS THE PLUGIN INTO A DATE OBJECT */
	/* NOTE: 'YYYY-MM-DD' and 'YYYY-MM-DDTHH:mm:ss' are read as local time, as returned by
	   the public REST API; 'YYYY-MM-DD HH:mm:ss' is read as UTC, the raw database format */
	function parseDatetime(value) {
		if (!value || typeof value !== 'string') {
			return null;
		}

		/* Date only: built from its parts, so it is not read as UTC midnight */
		if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
			const parts = value.split('-');

			const year  = parseInt(parts[0], 10);
			const month = parseInt(parts[1], 10) - 1;
			const day   = parseInt(parts[2], 10);

			const date = new Date(year, month, day);

			return Number.isNaN(date.getTime()) ? null : date;
		}

		/* ISO 8601 with a T separator: already local time */
		if (value.includes('T')) {
			const date = new Date(value);

			return Number.isNaN(date.getTime()) ? null : date;
		}

		/* Database format: the trailing Z marks it as UTC */
		const normalizedValue = value.replace(' ', 'T') + 'Z';
		const date            = new Date(normalizedValue);

		return Number.isNaN(date.getTime()) ? null : date;
	}


	/* FORMAT A DATE USING THE PUBLIC TMV FORMAT */
	api.formatDateOnly = function (date, showWeekday = true) {
		if (!(date instanceof Date)) {
			return '';
		}

		const options = {
			day:   '2-digit',
			month: 'long',
			year:  'numeric'
		};

		if (showWeekday) {
			options.weekday = 'long';
		}

		return date.toLocaleDateString('en-GB', options);
	};


	/* FORMAT A TIME AS HH:MM */
	api.formatTimeOnly = function (date) {
		if (!(date instanceof Date)) {
			return '';
		}

		return date.toLocaleTimeString('en-GB', {
			hour:   '2-digit',
			minute: '2-digit',
			hour12: false
		});
	};


	/* RETURN THE DAY AFTER AN EXACT YYYY-MM-DD DATE */
	/* NOTE: The arithmetic runs in UTC so that a daylight-saving change cannot shift the result */
	function getNextDate(dateString) {
		if (!/^\d{4}-\d{2}-\d{2}$/.test(dateString)) {
			return '';
		}

		const [year, month, day] = dateString.split('-').map(Number);

		const timestamp = Date.UTC(year, month - 1, day);

		const date = new Date(timestamp);

		/* Reading the parts back rejects overflowing dates such as 2026-02-31 */
		if (date.getUTCFullYear() !== year || date.getUTCMonth() !== month - 1 || date.getUTCDate() !== day) {
			return '';
		}

		date.setUTCDate(date.getUTCDate() + 1);

		const nextYear  = date.getUTCFullYear();
		const nextMonth = String(date.getUTCMonth() + 1).padStart(2, '0');
		const nextDay   = String(date.getUTCDate()).padStart(2, '0');

		return `${nextYear}-${nextMonth}-${nextDay}`;
	}


	/* RETURN THE TIME IMMEDIATELY AFTER AN EXACT HH:MM VALUE */
	function addOneMinute(timeString) {
		if (!/^\d{2}:\d{2}$/.test(timeString)) {
			return '';
		}

		const [hours, minutes] = timeString.split(':').map(Number);

		if (!Number.isInteger(hours) || !Number.isInteger(minutes) || hours < 0 || hours > 23 || minutes < 0 || minutes > 59) {
			return '';
		}

		const totalMinutes = (hours * 60) + minutes + 1;

		/* 23:59 has no next minute within the same day */
		if (totalMinutes >= 24 * 60) {
			return '';
		}

		const nextHours   = String(Math.floor(totalMinutes / 60)).padStart(2, '0');
		const nextMinutes = String(totalMinutes % 60).padStart(2, '0');

		return `${nextHours}:${nextMinutes}`;
	}

	/* -------- RELATIONSHIP DATE AND TIME VALIDATION -------- */

	/* VALIDATE MULTIPLE CURRENT OCCURRENCES AGAINST SELECTED RELATED EVENTS */
	api.initMultipleOccurrenceRelationshipRestrictions = function (config) {
		const container = document.getElementById(config.containerId);

		if (!container) {
			return null;
		}

		const blockSelector = config.blockSelector;

		const singleErrorMessage    = typeof config.singleErrorMessage === 'string' ? config.singleErrorMessage : '';
		const containerErrorMessage = typeof config.containerErrorMessage === 'string' ? config.containerErrorMessage : '';
		const overlapErrorMessage   = typeof config.overlapErrorMessage === 'string' ? config.overlapErrorMessage : '';

		const invalidFields = new Set(); /* Fields already carrying a message, so it is not overwritten */

		let selectedContainerItems = [];
		let selectedContainedItems = [];

		/* Convert an exact local YYYY-MM-DDTHH:mm value into a timezone-independent number suitable for comparisons */
		function parseLocalDateTime(value) {
			if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(value)) {
				return null;
			}

			const [datePart, timePart] = value.split('T');
			const [year, month, day]   = datePart.split('-').map(Number);
			const [hours, minutes]     = timePart.split(':').map(Number);

			const timestamp = Date.UTC(year, month - 1, day, hours, minutes);

			const check = new Date(timestamp);

			/* Reading the parts back rejects impossible dates and times */
			if (
				check.getUTCFullYear() !== year
				|| check.getUTCMonth() !== month - 1
				|| check.getUTCDate() !== day
				|| check.getUTCHours() !== hours
				|| check.getUTCMinutes() !== minutes
			) {
				return null;
			}

			return timestamp;
		}

		/* Return the complete range represented by one occurrence block */
		function getBlockRange(block) {
			const startDate = block.querySelector('input[name$="[date_start]"]');
			const endDate   = block.querySelector('input[name$="[date_end]"]');
			const startTime = block.querySelector('input[name$="[time_start]"]');
			const endTime   = block.querySelector('input[name$="[time_end]"]');

			const multiDayCheckbox = block.querySelector('input[name$="[is_multi_day]"]');
			const timeCheckbox     = block.querySelector('input[name$="[has_time]"]');

			/* An incomplete block cannot be compared with anything */
			if (
				!startDate
				|| !endDate
				|| !startTime
				|| !endTime
				|| !multiDayCheckbox
				|| !timeCheckbox
				|| !startDate.value
			) {
				return null;
			}

			const isMultiDay = multiDayCheckbox.checked;
			const hasTime    = timeCheckbox.checked;

			/* A single-day occurrence ends on its own start date */
			const finalEndDate = isMultiDay ? endDate.value : startDate.value;

			if (!finalEndDate) {
				return null;
			}

			/* A date-only occurrence spans the whole day */
			const finalStartTime = hasTime ? startTime.value : '00:00';
			const finalEndTime   = hasTime ? endTime.value : '23:59';

			if (!finalStartTime || !finalEndTime) {
				return null;
			}

			const startValue = startDate.value + 'T' + finalStartTime;
			const endValue   = finalEndDate + 'T' + finalEndTime;

			const start = parseLocalDateTime(startValue);
			const end   = parseLocalDateTime(endValue);

			if (start === null || end === null || end <= start) {
				return null;
			}

			/* The fields travel with the range, so a message can be written back onto them */
			return {
				start:   start,
				end:     end,
				hasTime: hasTime,

				fields: {
					startDate: startDate,
					endDate:   endDate,
					startTime: startTime,
					endTime:   endTime
				}
			};
		}

		/* Return all valid occurrences currently entered in the form */
		function getCurrentOccurrences() {
			return Array.from(container.querySelectorAll(blockSelector)).map(getBlockRange).filter(Boolean);
		}

		/* Normalize one occurrence received with a related event */
		function normalizeRelatedOccurrence(occurrence) {
			if (!occurrence || typeof occurrence !== 'object') {
				return null;
			}

			const startValue = typeof occurrence.start === 'string' ? occurrence.start : '';
			const endValue   = typeof occurrence.end === 'string' ? occurrence.end : '';

			const start = parseLocalDateTime(startValue);
			const end   = parseLocalDateTime(endValue);

			if (start === null || end === null || end <= start) {
				return null;
			}

			return {
				start: start,
				end:   end
			};
		}

		/* Return normalized occurrences from one related event */
		function getItemOccurrences(item) {
			if (!item || !Array.isArray(item.occurrences)) {
				return [];
			}

			return item.occurrences.map(normalizeRelatedOccurrence).filter(Boolean);
		}

		/* Check whether one range fully contains another */
		function rangeContains(containerRange, childRange) {
			return Boolean(containerRange && childRange)
				&& childRange.start >= containerRange.start
				&& childRange.end <= containerRange.end;
		}

		/* Check whether an occurrence fits at least one allowed range */
		function occurrenceFitsRanges(occurrence, ranges) {
			return ranges.some(function (range) {
				return rangeContains(range, occurrence);
			});
		}

		/* Return the range that best matches one occurrence */
		/* NOTE: min(ends) - max(starts) is positive when two ranges overlap and negative when they
		   do not, and grows as they get closer. Maximising it therefore picks the overlapping range
		   when one exists and the nearest range otherwise, with no separate branch.
		   Ties go to the earliest range, because the list is sorted by start. */
		function findClosestRange(occurrence, ranges) {
			let closestRange = null;
			let bestOverlap  = -Infinity;

			ranges.forEach(function (range) {
				const overlap = Math.min(occurrence.end, range.end) - Math.max(occurrence.start, range.start);

				if (overlap > bestOverlap) {
					bestOverlap  = overlap;
					closestRange = range;
				}
			});

			return closestRange;
		}

		/* Clear occurrence validation messages */
		function clearValidation() {
			invalidFields.clear();

			container.querySelectorAll(blockSelector)
				.forEach(function (block) {
					block.querySelectorAll(
						[
							'input[name$="[date_start]"]',
							'input[name$="[date_end]"]',
							'input[name$="[time_start]"]',
							'input[name$="[time_end]"]'
						].join(', ')).forEach(function (field) {
						field.setCustomValidity('');
					});
				}
			);
		}

		/* Apply one validation message to one occurrence field */
		function setOccurrenceError(occurrence, message, fieldName) {
			if (!occurrence || !occurrence.fields || !message) {
				return;
			}

			const field = occurrence.fields[fieldName];

			/* The first message wins, so a field never loses its most specific one */
			if (!field || invalidFields.has(field)) {
				return;
			}

			field.setCustomValidity(message);
			invalidFields.add(field);
		}

		/* Apply container errors to the current occurrence that should have covered the contained one */
		function applyContainedOccurrenceError(containedOccurrence, orderedOccurrences) {
			const target = findClosestRange(containedOccurrence, orderedOccurrences) || orderedOccurrences[0];

			setOccurrenceError(target, containerErrorMessage, 'startDate');
		}

		/* Report occurrences of the same event that overlap each other */
		function applyOverlapValidation(occurrences) {
			if (!overlapErrorMessage || occurrences.length < 2) {
				return;
			}

			const ordered = occurrences.slice().sort(function (first, second) {
				return (first.start - second.start) || (first.end - second.end);
			});

			/* Each occurrence is compared with the ones that start before it, so only the later of
			   an overlapping pair is marked */
			ordered.forEach(function (occurrence, index) {
				const overlaps = ordered.slice(0, index).some(function (previous) {
					return occurrence.start < previous.end && occurrence.end > previous.start;
				});

				if (overlaps) {
					setOccurrenceError(occurrence, overlapErrorMessage, 'startDate');
				}
			});
		}

		/* Recalculate relationship-based validation */
		function updateRestrictions() {
			clearValidation();

			const currentOccurrences = getCurrentOccurrences();

			if (!currentOccurrences.length) {
				return;
			}

			applyOverlapValidation(currentOccurrences);

			/* Single event: every current occurrence must fit inside one container occurrence */
			if (selectedContainerItems.length) {
				const containerOccurrences = getItemOccurrences(selectedContainerItems[0]);

				if (!containerOccurrences.length) {
					return;
				}

				const latestAllowedEnd = Math.max(...containerOccurrences.map(function (range) {
					return range.end;
				}));

				currentOccurrences.forEach(function (occurrence) {
					if (occurrenceFitsRanges(occurrence, containerOccurrences)) {
						return;
					}

					/* NOTE: The message always lands on the start date. Which boundary "really"
					   violates the container is ambiguous whenever the occurrence sits outside it
					   entirely, and the message text states the rule in full anyway */
					setOccurrenceError(occurrence, singleErrorMessage, 'startDate');
				});

				return;
			}

			/* Container event: every contained occurrence must fit inside one current occurrence */
			if (!selectedContainedItems.length) {
				return;
			}

			const containedOccurrences = selectedContainedItems.flatMap(getItemOccurrences);

			if (!containedOccurrences.length) {
				return;
			}

			/* Sorted by start, as findClosestRange() expects for its tie-breaking */
			const orderedOccurrences = currentOccurrences.slice().sort(function (first, second) {
				return first.start - second.start;
			});

			containedOccurrences.forEach(function (containedOccurrence) {
				if (occurrenceFitsRanges(containedOccurrence, currentOccurrences)) {
					return;
				}

				applyContainedOccurrenceError(containedOccurrence, orderedOccurrences);
			});
		}

		let validationScheduled = false; /* Prevents several validation passes from being queued at once */

		/* Schedule validation */
		function scheduleValidation() {
			if (validationScheduled) {
				return;
			}

			validationScheduled = true;

			window.requestAnimationFrame(function () {
				validationScheduled = false;

				updateRestrictions();
			});
		}

		/* Initialize listeners that refresh occurrence restrictions */
		function initializeFieldListeners() {
			container.addEventListener('input', function (event) {
				if (event.target.matches('input[type="date"], input[type="time"]')) {
					scheduleValidation();
				}
			});

			container.addEventListener('change', function (event) {
				if (event.target.matches(
						[
							'input[type="date"]',
							'input[type="time"]',
							'input[type="checkbox"]'
						].join(', ')
					)
				) {
					scheduleValidation();
				}
			});

			/* Adding or removing an occurrence block validates immediately, with no deferral */
			container.addEventListener('tmv:occurrences-changed', updateRestrictions);
		}

		initializeFieldListeners();

		/* NOTE: The two selections are mutually exclusive: an event is either contained in a
		   container or a container itself, so setting one clears the other */
		return {
			setContainerItems: function (items) {
				selectedContainerItems = Array.isArray(items) ? items.slice(0, 1) : [];

				if (selectedContainerItems.length) {
					selectedContainedItems = [];
				}

				updateRestrictions();
			},

			setContainedItems: function (items) {
				selectedContainedItems = Array.isArray(items) ? items.slice() : [];

				if (selectedContainedItems.length) {
					selectedContainerItems = [];
				}

				updateRestrictions();
			},

			update: updateRestrictions
		};
	};

	/* -------- FORMAT-DEPENDENT FIELDS -------- */

	/* UPDATE PLACEHOLDER STYLING FOR ONE SELECT FIELD */
	/* NOTE: The styling is dropped while the field has the focus, so the open dropdown is not greyed out */
	function updateSelectPlaceholder(select) {
		if (!select) {
			return;
		}

		select.classList.toggle('tmv-placeholder', !select.value && document.activeElement !== select);
	}


	/* INITIALIZE PLACEHOLDER STYLING LISTENERS FOR ONE SELECT FIELD */
	api.initSelectPlaceholder = function (select) {
		if (!select) {
			return;
		}

		select.addEventListener('focus', function () {
			select.classList.remove('tmv-placeholder');
		});

		['blur', 'change'].forEach(function (eventName) {
			select.addEventListener(eventName, function () {
				updateSelectPlaceholder(select);
			});
		});

		updateSelectPlaceholder(select);
	};


	/* INITIALIZE SHARED FORMAT-DEPENDENT VENUE/ONLINE FIELD VISIBILITY */
	api.initFormatToggle = function (config) {
		const formatInputs       = document.querySelectorAll(config.inputSelector);
		const venueFields        = document.getElementById(config.venueFieldsId);
		const onlineFields       = document.getElementById(config.onlineFieldsId);
		const venueRequiredField = config.venueRequiredFieldId ? document.getElementById(config.venueRequiredFieldId) : null;
		const hiddenClass        = config.hiddenClass || 'tmv-hidden';

		/* Return the currently selected format slug */
		function getSelectedFormatSlug() {
			const selected = document.querySelector(config.inputSelector + ':checked');

			return selected ? (selected.getAttribute('data-slug') || '') : '';
		}

		/* Toggle one element according to the requested visibility */
		function setVisible(element, visible) {
			if (!element) {
				return;
			}

			element.classList.toggle(hiddenClass, !visible);
		}

		/* Update venue and online fields for the selected format */
		function toggleFormatDependentFields() {
			const format = getSelectedFormatSlug();

			/* The two lists come from PHP, so the rule lives in one place only */
			const showVenue  = (tmvEventUIL10n.formatsWithVenue || []).includes(format);
			const showOnline = (tmvEventUIL10n.formatsWithOnline || []).includes(format);

			setVisible(venueFields, showVenue);
			setVisible(onlineFields, showOnline);

			/* The venue name is only mandatory while its fields are visible */
			if (venueRequiredField) {
				venueRequiredField.required = showVenue;
			}

			/* NOTE: initVenueFields() listens for this event to recompute the custom venue requirement */
			if (venueFields) {
				venueFields.dispatchEvent(new CustomEvent('tmv:format-changed'));
			}
		}

		formatInputs.forEach(function (input) {
			input.addEventListener('change', toggleFormatDependentFields);
		});

		toggleFormatDependentFields();
	};

	/* -------- VENUE FIELDS -------- */

	/* INITIALIZE THE INSTITUTION-DRIVEN VENUE / BUILDING / ROOM FIELDS */
	api.initVenueFields = function (config) {
		const venueSelect      = document.getElementById(config.venueSelectId);
		const knownVenueFields = document.getElementById(config.knownFieldsId);
		const otherVenueFields = document.getElementById(config.otherFieldsId);

		if (!venueSelect || !knownVenueFields || !otherVenueFields) {
			return;
		}

		const institutionInputs = document.querySelectorAll(config.institutionSelector);

		const buildingSelect   = document.getElementById(config.buildingSelectId);
		const roomSelect       = document.getElementById(config.roomSelectId);
		const customVenueName  = document.getElementById(config.customVenueNameId);
		const venueFields      = config.venueFieldsId ? document.getElementById(config.venueFieldsId) : null;
		const venueDataElement = document.getElementById(config.venueDataElementId);

		const hiddenClass = config.hiddenClass || 'tmv-hidden';
		const labels      = config.labels || {};

		/* Buildings and rooms of every institutional venue, printed as JSON by PHP */
		let venueData = {};

		if (venueDataElement) {
			try {
				venueData = JSON.parse(venueDataElement.textContent);
			} catch (error) {
				venueData = {};
			}
		}

		/* A venue already stored counts as a deliberate choice, and is never overwritten */
		let venueManuallyChanged = Boolean(venueSelect.value);

		/* Return the slug of the first selected institution */
		function getFirstSelectedInstitutionSlug() {
			const selected = Array.from(institutionInputs).find(function (input) {
				return input.checked;
			});

			if (!selected) {
				return '';
			}

			return selected.getAttribute('data-slug') || selected.value || '';
		}

		/* Remember the value stored on a select */
		function rememberSelection(select, value) {
			if (select) {
				select.dataset.currentValue = value || '';
			}
		}

		/* Read or write the selection remembered on one select */
		/* NOTE: The options are rebuilt from scratch whenever the venue changes, so the chosen value
		   is kept aside on the element itself and restored afterwards */
		function storedSelection(select, value) {
			if (!select) {
				return '';
			}

			if (value !== undefined) {
				select.dataset.currentValue = value;
			}

			return select.dataset.currentValue || '';
		}

		/* Reset a select field and restore its placeholder option */
		function resetSelect(select, placeholder) {
			if (!select) {
				return;
			}

			select.innerHTML = '';

			/* The placeholder is selected but not selectable, and stays out of the dropdown */
			const option = document.createElement('option');

			option.value       = '';
			option.textContent = placeholder || '';
			option.disabled    = true;
			option.selected    = true;
			option.hidden      = true;

			select.appendChild(option);

			updateSelectPlaceholder(select);
		}

		/* Fill one select with the given option values */
		function fillSelect(select, values, selectedValue) {
			values.forEach(function (value) {
				const option = document.createElement('option');

				option.value       = value;
				option.textContent = value;
				option.selected    = value === selectedValue;

				select.appendChild(option);
			});

			updateSelectPlaceholder(select);
		}

		/* Populate the room options for the selected venue and building */
		function populateRooms(venue, building, restoreStoredValue) {
			resetSelect(roomSelect, labels.selectRoom);

			const rooms = venueData[venue]?.buildings?.[building];

			if (!roomSelect || !Array.isArray(rooms)) {
				return;
			}

			fillSelect(roomSelect, venueData[venue].buildings[building], restoreStoredValue ? storedSelection(roomSelect) : '');
		}

		/* Populate the building options for the selected venue */
		function populateBuildings(venue, restoreStoredValue) {
			resetSelect(buildingSelect, labels.selectBuilding);
			resetSelect(roomSelect, labels.selectRoom);

			const buildings = venueData[venue]?.buildings;

			if (!buildingSelect || !buildings) {
				return;
			}

			fillSelect(buildingSelect, Object.keys(venueData[venue].buildings), restoreStoredValue ? storedSelection(buildingSelect) : '');

			/* The rooms follow the restored building */
			if (restoreStoredValue && buildingSelect.value) {
				populateRooms(venue, buildingSelect.value, true);
			}
		}

		const requireFields = config.requireFields !== false; /* The admin editor allows incomplete drafts */

		/* Update the custom venue name requirement */
		function updateCustomVenueRequirement() {
			if (!customVenueName) {
				return;
			}

			const venueFieldsVisible = !venueFields || !venueFields.classList.contains(hiddenClass);
			const requireCustomVenue = venueSelect.value === 'other' && venueFieldsVisible;

			customVenueName.required = requireFields && requireCustomVenue;
			customVenueName.disabled = !requireCustomVenue; /* A disabled field is not submitted at all */

			/* Leaving the custom venue clears whatever was typed into it */
			if (!requireCustomVenue) {
				customVenueName.value = '';
				customVenueName.setCustomValidity('');
			}
		}

		/* Update venue field visibility, requirements and available options */
		function updateVenueFields(restoreStoredValues) {
			const venue        = venueSelect.value;
			const isKnownVenue = Object.prototype.hasOwnProperty.call(venueData, venue);

			updateSelectPlaceholder(venueSelect);

			/* Building and room for institutional venues, address and notes for custom ones */
			knownVenueFields.classList.toggle(hiddenClass, !isKnownVenue);
			otherVenueFields.classList.toggle(hiddenClass, venue !== 'other');

			updateCustomVenueRequirement();

			if (isKnownVenue) {
				populateBuildings(venue, Boolean(restoreStoredValues));

				return;
			}

			resetSelect(buildingSelect, labels.selectBuilding);
			resetSelect(roomSelect, labels.selectRoom);
		}

		/* Preselect the venue from the first selected institution */
		function preselectVenueFromInstitution() {
			if (venueManuallyChanged) {
				return;
			}

			venueSelect.value = getFirstSelectedInstitutionSlug();

			updateVenueFields(false);
		}

		institutionInputs.forEach(function (input) {
			input.addEventListener('change', preselectVenueFromInstitution);
		});

		/* Choosing a venue by hand stops the automatic preselection and drops building and room */
		venueSelect.addEventListener('change', function () {
			venueManuallyChanged = true;

			storedSelection(buildingSelect, '');
			storedSelection(roomSelect, '');

			updateVenueFields(false);
		});

		if (buildingSelect) {
			buildingSelect.addEventListener('change', function () {
				storedSelection(buildingSelect, buildingSelect.value);
				storedSelection(roomSelect, ''); /* The previous room belongs to another building */

				populateRooms(venueSelect.value, buildingSelect.value, false);
			});
		}

		if (roomSelect) {
			roomSelect.addEventListener('change', function () {
				storedSelection(roomSelect, roomSelect.value);
			});
		}

		if (venueFields) {
			venueFields.addEventListener('tmv:format-changed', updateCustomVenueRequirement);
		}

		[venueSelect, buildingSelect, roomSelect].forEach(api.initSelectPlaceholder);

		/* An event being edited restores its stored values, a new one starts from its institution */
		if (venueSelect.value) {
			updateVenueFields(true);
		} else {
			preselectVenueFromInstitution();
			updateVenueFields(false);
		}
	};

	/* -------- PUBLIC EVENT DATA UTILITIES -------- */

	/* RETURN VENUE, BUILDING, ROOM AND ADDRESS AS TEXT */
	api.getVenueText = function (venue) {
		if (!venue || typeof venue !== 'object') {
			return '';
		}

		/* Empty parts are dropped, so no stray separators are produced */
		return [
			venue.name || '',
			venue.building || '',
			venue.room || '',
			venue.address || ''
		]
			.filter(Boolean)
			.join(', ');
	};


	/* RETURN A DATE OBJECT FROM EITHER A DATE OR A DATETIME STRING */
	api.getEventDate = function (value) {
		if (value instanceof Date) {
			return value;
		}

		return parseDatetime(value);
	};


	/* RETURN NORMALIZED OCCURRENCES FROM A REST EVENT OR FULLCALENDAR EVENT */
	/* NOTE: A REST event carries its whole schedule, while a FullCalendar event is already one
	   single occurrence: wrapping it in an array lets both be read the same way */
	api.getEventOccurrences = function (event) {
		if (!event || typeof event !== 'object') {
			return [];
		}

		if (Array.isArray(event.occurrences)) {
			return event.occurrences.filter(
				function (occurrence) {
					return (occurrence && typeof occurrence === 'object' && occurrence.start);
				}
			);
		}

		if (!event.start) {
			return [];
		}

		return [
			{
				start:  event.start,
				end:    event.end || '',
				allDay: Boolean(event.allDay)
			}
		];
	};

	/* -------- SHARED DOM UTILITIES -------- */

	/* CLONE A TEMPLATE: ITS FIRST ROOT ELEMENT, OR ITS WHOLE CONTENT FOR MULTI-ROOT TEMPLATES */
	api.cloneTemplate = function (templateId, wholeContent = false) {
		const template = document.getElementById(templateId);

		if (!(template instanceof HTMLTemplateElement) || !template.content.firstElementChild) {
			return null;
		}

		return wholeContent
			? template.content.cloneNode(true)
			: template.content.firstElementChild.cloneNode(true);
	};


	/* SET THE TEXT AND THE VISIBILITY OF ONE ELEMENT */
	/* NOTE: textContent, never innerHTML: the values come from the REST API and must never be
	   interpreted as markup */
	api.setText = function (element, value) {
		if (!element) {
			return;
		}

		const text = String(value || '');

		element.textContent = text;
		element.hidden      = !text; /* An element with no text is hidden */
	};


	/* RETURN THE LAST DATE ACTUALLY COVERED BY ONE OCCURRENCE */
	/* NOTE: FullCalendar treats the all-day end date as exclusive, so the last visible day is the
	   previous one; the start date is returned when the end is missing or precedes it */
	api.getOccurrenceLastDate = function (occurrence) {
		if (!occurrence || typeof occurrence !== 'object') {
			return null;
		}

		const startDate = api.getEventDate(occurrence.start);
		const endDate   = api.getEventDate(occurrence.end);

		if (!endDate) {
			return startDate;
		}

		const lastDate = new Date(endDate);

		if (occurrence.allDay) {
			lastDate.setDate(lastDate.getDate() - 1);
		}

		return (startDate && lastDate < startDate) ? startDate : lastDate;
	};

	/* -------- REPEATABLE FORM GROUPS -------- */

	/* RENUMBER THE FIELD NAMES, IDS AND LABELS OF A SET OF REPEATABLE BLOCKS AFTER ADD OR REMOVE */
	/* NOTE: Both replacements are deliberately non-global and match the FIRST index segment only:
	   "tmv_speakers_admin[0][first_name]" and "tmv_occurrence_admin_0_date_start" each contain
	   exactly one, so the first match is always the block index.
	   This holds only because no ID prefix contains a digit between two underscores. An ID such as
	   "tmv_venue_2_room_0_name" would rewrite "_2_" and leave the real index untouched, silently
	   giving two blocks the same ID and pointing every label[for] at the wrong field.
	   Before introducing a new repeatable block, check its IDs against this constraint. */
	function renumberRepeatableBlocks(blocks) {
		Array.from(blocks).forEach(function (block, index) {
			block.querySelectorAll('[name]').forEach(function (field) {
				field.name = field.name.replace(/\[\d+\]/, '[' + index + ']');
			});

			block.querySelectorAll('[id]').forEach(function (field) {
				field.id = field.id.replace(/_\d+_/, '_' + index + '_');
			});

			/* The labels must keep pointing at the fields they belong to */
			block.querySelectorAll('label[for]').forEach(function (label) {
				label.htmlFor = label.htmlFor.replace(/_\d+_/, '_' + index + '_');
			});

			/* The number shown to the user counts from one */
			const number = block.querySelector('.tmv-item-number');

			if (number) {
				number.textContent = String(index + 1);
			}
		});
	}


	/* BUILD THE PER-BLOCK INITIALISER THAT APPLIES THE DATE AND TIME RULES OF ONE OCCURRENCE */
	/* NOTE: Returns a function, because the rules need the hidden class and the validation mode of the
	   group they belong to; the admin editor disables browser validation to allow incomplete drafts */
	function createOccurrenceBlockInitialiser(options) {
		const hiddenClass   = options.hiddenClass || 'tmv-hidden';
		const requireFields = options.requireFields !== false;

		return function (block) {
			/* Each block is initialised once, however many times the group is refreshed */
			if (!block || block.dataset.tmvOccurrenceInitialised === 'true') {
				return;
			}

			const startDate = block.querySelector('input[name$="[date_start]"]');
			const endDate   = block.querySelector('input[name$="[date_end]"]');
			const startTime = block.querySelector('input[name$="[time_start]"]');
			const endTime   = block.querySelector('input[name$="[time_end]"]');
			const multiDay  = block.querySelector('input[name$="[is_multi_day]"]');
			const hasTime   = block.querySelector('input[name$="[has_time]"]');

			const endDateBlock = block.querySelector('[data-tmv-occurrence-end-date-block]');
			const timeBlock    = block.querySelector('[data-tmv-occurrence-time-block]');

			if (!startDate || !endDate || !startTime || !endTime || !multiDay || !hasTime || !endDateBlock || !timeBlock) {
				return;
			}

			block.dataset.tmvOccurrenceInitialised = 'true';

			/* Apply the multi-day date rules */
			function updateDateRules() {
				const isMultiDay = multiDay.checked;

				endDateBlock.classList.toggle(hiddenClass, !isMultiDay);
				endDate.required = requireFields && isMultiDay;

				/* A single-day occurrence carries no end date at all */
				if (!isMultiDay || !startDate.value) {
					setDateTimeValue(endDate, '');
					endDate.removeAttribute('min');

					return;
				}

				/* A multi-day occurrence must end at least one day after it starts */
				const minimumEndDate = getNextDate(startDate.value);

				endDate.min = minimumEndDate;

				if (!endDate.value || endDate.value < minimumEndDate) {
					setDateTimeValue(endDate, minimumEndDate);
				}
			}

			/* Apply the start and end time rules */
			function updateTimeRules() {
				const specifiesTime = hasTime.checked;

				timeBlock.classList.toggle(hiddenClass, !specifiesTime);

				startTime.required = requireFields && specifiesTime;
				endTime.required   = requireFields && specifiesTime;

				/* Start from a clean state, since the rules below depend on the current values */
				startTime.setCustomValidity('');
				endTime.setCustomValidity('');
				endTime.removeAttribute('min');

				/* A date-only occurrence carries no times at all */
				if (!specifiesTime) {
					setDateTimeValue(startTime, '');
					setDateTimeValue(endTime, '');

					return;
				}

				if (!startTime.value) {
					return;
				}

				/* A multi-day occurrence ends on a later date, so its end time has no minimum:
				   it is only prefilled with the start time to avoid leaving the field empty */
				if (multiDay.checked) {
					if (!endTime.value) {
						setDateTimeValue(endTime, startTime.value);
					}

					return;
				}

				const minimumEndTime = addOneMinute(startTime.value);

				/* A single-day occurrence starting at 23:59 has no room left to end in */
				if (!minimumEndTime) {
					setDateTimeValue(endTime, '');

					if (requireFields) {
						startTime.setCustomValidity(tmvEventUIL10n.singleDayLastMinuteError);
					}

					return;
				}

				endTime.min = minimumEndTime;

				if (!endTime.value || endTime.value < minimumEndTime) {
					setDateTimeValue(endTime, minimumEndTime);
				}
			}

			/* Apply all rules for one occurrence block */
			function updateRules() {
				updateDateRules();
				updateTimeRules();
			}

			[startDate, endDate, startTime, endTime, multiDay, hasTime].forEach(function (field) {
				field.addEventListener('change', updateRules);
			});

			/* The time fields also react while they are being typed into */
			startTime.addEventListener('input', updateRules);
			endTime.addEventListener('input', updateRules);

			updateRules();
		};
	}


	/* INITIALIZE A REPEATABLE COLLECTION OF BLOCKS WITH ADD/REMOVE BUTTONS AND AUTOMATIC REINDEXING */
	api.initRepeatableGroup = function (config) {
		const container = document.getElementById(config.containerId);
		const addButton = document.getElementById(config.addButtonId);
		const template  = document.getElementById(config.templateId);

		if (!container || !addButton || !template) {
			return null;
		}

		const blockSelector  = config.blockSelector;
		const removeSelector = config.removeSelector;

		const hiddenClass    = config.hiddenClass || 'tmv-hidden';
		const insertPosition = config.insertPosition || 'beforeend';

		/* Zero means no limit */
		const maxItems = Number(config.maxItems) || 0;

		/* Groups with a minimum keep that many blocks and hide their remove buttons */
		const minItems = Number(config.minItems) || 0;

		const initialiseBlock = typeof config.initialiseBlock === 'function' ? config.initialiseBlock : null;
		const changeEventName = typeof config.changeEventName === 'string' ? config.changeEventName : 'tmv:repeatable-changed';

		/* Return the repeatable blocks currently present */
		function getBlocks() {
			return Array.from(container.querySelectorAll(blockSelector));
		}

		/* Notify dependent components that the blocks changed */
		function notifyChange() {
			if (!changeEventName) {
				return;
			}

			container.dispatchEvent(new CustomEvent(changeEventName, {bubbles: true}));
		}

		/* Update add-button availability */
		function updateAddButton() {
			addButton.hidden = maxItems > 0 && getBlocks().length >= maxItems;
		}

		/* Update remove-button availability, preserving the minimum number of blocks */
		function updateRemoveButtons() {
			if (minItems <= 0) {
				return;
			}

			const blocks         = getBlocks();
			const disableRemoval = blocks.length <= minItems;

			blocks.forEach(function (block) {
				const button = block.querySelector(removeSelector);

				if (!button) {
					return;
				}

				button.disabled = disableRemoval;
				button.classList.toggle(hiddenClass, disableRemoval);
			});
		}

		/* Refresh numbering, per-block rules and controls */
		function refresh(notify = true) {
			const blocks = getBlocks();

			renumberRepeatableBlocks(blocks);

			if (initialiseBlock) {
				blocks.forEach(initialiseBlock);
			}

			updateRemoveButtons();
			updateAddButton();

			if (notify) {
				notifyChange();
			}
		}

		/* Add one repeatable block from its template */
		function addBlock(moveFocus = false) {
			const index = getBlocks().length;

			if (maxItems > 0 && index >= maxItems) {
				return;
			}

			if (!template.innerHTML.trim()) {
				return;
			}

			/* The placeholder in the template becomes the index of the new block */
			container.insertAdjacentHTML(insertPosition, template.innerHTML.replace(/__INDEX__/g, String(index)));

			refresh();

			/* NOTE: The focus follows the new block only on an explicit click, never on the initial
			block a group with a minimum creates for itself */
			if (!moveFocus) {
				return;
			}

			const blocks   = getBlocks();
			const newBlock = insertPosition === 'afterbegin' ? blocks[0] : blocks[blocks.length - 1];

			const firstField = newBlock ? newBlock.querySelector('input:not([type="hidden"]), select, textarea') : null;

			if (firstField) {
				firstField.focus();
			}
		}

		addButton.addEventListener('click', function (event) {
			event.preventDefault();

			addBlock(true);
		});

		/* Delegated on the container, so that blocks added later are covered too */
		container.addEventListener('click', function (event) {
			const removeButton = event.target.closest(removeSelector);

			if (!removeButton) {
				return;
			}

			event.preventDefault();

			if (getBlocks().length <= minItems) {
				return;
			}

			const block = removeButton.closest(blockSelector);

			if (!block) {
				return;
			}

			/* NOTE: Read before the removal: once the focused element leaves the page, the browser
			   drops the focus back to the document and the keyboard user is thrown to the top */
			const removedIndex = getBlocks().indexOf(block);

			block.remove();

			refresh();

			/* The block that took its place, or the one before it; the add button when none is left */
			const remainingBlocks = getBlocks();
			const targetBlock     = remainingBlocks[removedIndex] || remainingBlocks[removedIndex - 1] || null;

			const focusTarget = targetBlock
				? targetBlock.querySelector('input:not([type="hidden"]), select, textarea')
				: addButton;

			if (focusTarget) {
				focusTarget.focus();
			}
		});

		/* A group with a minimum opens with its first block already present */
		if (minItems > 0 && !getBlocks().length) {
			addBlock();
		} else {
			refresh(false);
		}

		return {
			refresh: refresh
		};
	};


	/* INITIALIZE A REPEATABLE COLLECTION OF EVENT OCCURRENCES */
	/* NOTE: A thin wrapper over initRepeatableGroup() carrying the occurrence-specific defaults:
	   at least one block, date and time rules, and a change event for the relationship validation */
	api.initOccurrenceGroup = function (config) {
		return api.initRepeatableGroup(Object.assign({}, config, {
			minItems:        1,
			maxItems:        Number(config.maxItems) || Number(tmvEventUIL10n.maxOccurrences) || 0,
			changeEventName: 'tmv:occurrences-changed',

			initialiseBlock: createOccurrenceBlockInitialiser({
				hiddenClass:   config.hiddenClass,
				requireFields: config.requireFields
			})
		}));
	};

	/* -------- CHARACTER COUNTER -------- */

	/* INITIALIZE ALL CHARACTER COUNTERS USING DATA-TMV-COUNTER-FOR ATTRIBUTES */
	api.initCharacterCounters = function () {
		document.querySelectorAll('[data-tmv-counter-for]').forEach(function (counter) {
			const field = document.getElementById(counter.getAttribute('data-tmv-counter-for'));

			if (!field) {
				return;
			}

			/* The limit is read from the field itself, so it is declared in one place only */
			const maxLength = parseInt(field.getAttribute('maxlength'), 10);

			if (!maxLength) {
				return;
			}

			/* Update this counter with the current field length */
			function updateCounter() {
				counter.textContent = field.value.length + ' / ' + maxLength + ' ' + tmvEventUIL10n.characters;
			}

			field.addEventListener('input', updateCounter);

			updateCounter();
		});
	};

	/* -------- EVENT AUTOCOMPLETE -------- */

	/* INITIALIZE A REMOTE EVENT AUTOCOMPLETE */
	api.initRemoteEventAutocomplete = function (config) {
		const input   = document.getElementById(config.inputId);
		const results = document.getElementById(config.resultsId);

		const selectedContainer     = document.getElementById(config.selectedContainerId);
		const hiddenInputsContainer = document.getElementById(config.hiddenInputsContainerId);
		const autocompleteRoot      = config.rootId ? document.getElementById(config.rootId) : null;

		if (!input || !results || !selectedContainer || !hiddenInputsContainer || !config.endpoint) {
			return null;
		}

		const hiddenClass = config.hiddenClass || 'tmv-hidden';

		const multiple = Boolean(config.multiple); /* Container fields take one event, contained fields several */

		let selectedItems = Array.isArray(config.selectedItems) ? config.selectedItems.slice() : [];

		let visibleItems      = []; /* Results currently displayed */
		let resultButtons     = []; /* Their buttons, for keyboard navigation */
		let debounceTimer     = null;
		let requestController = null; /* Lets a request be aborted when a newer one starts */
		let activeResultIndex = -1;   /* Result highlighted with the arrow keys */

		/* Return the visible label of one event */
		function getItemLabel(item) {
			const title         = item.title || '';
			const eventTypeName = item.event_type_name || '';

			return eventTypeName ? title + ' – ' + eventTypeName : title;
		}

		/* Update the autocomplete expanded state */
		function setExpanded(expanded) {
			input.setAttribute('aria-expanded', expanded ? 'true' : 'false');

			if (!expanded) {
				input.removeAttribute('aria-activedescendant');
			}
		}

		/* Close the result list and forget its state */
		function closeResults() {
			visibleItems      = [];
			resultButtons     = [];
			activeResultIndex = -1;

			results.innerHTML = '';
			results.classList.add(hiddenClass);

			setExpanded(false);
		}

		/* Render selected events and their hidden inputs */
		/* NOTE: The badges are what the user sees, the hidden inputs are what the form submits:
		   the two are rebuilt together, so they can never disagree */
		function renderSelectedItems() {
			selectedContainer.innerHTML     = '';
			hiddenInputsContainer.innerHTML = '';

			selectedItems.forEach(function (item) {
				const badge = document.createElement('span');
				badge.className = 'tmv-autocomplete-selected-item';

				const label = document.createElement('span');
				label.textContent = getItemLabel(item);

				const removeButton = document.createElement('button');
				removeButton.type = 'button';
				removeButton.className = 'tmv-autocomplete-selected-item-remove';
				removeButton.setAttribute('aria-label', tmvEventUIL10n.removeEvent);

				/* The symbol is decorative, the button already carries its own label */
				const removeIcon = document.createElement('span');
				removeIcon.setAttribute('aria-hidden', 'true');
				removeIcon.textContent = '×';

				removeButton.appendChild(removeIcon);

				removeButton.addEventListener('click', function () {
					selectedItems = selectedItems.filter(function (selectedItem) {
						return String(selectedItem.id) !== String(item.id);
					});

					renderSelectedItems();
				});

				const hiddenInput = document.createElement('input');
				hiddenInput.type = 'hidden';
				hiddenInput.name = config.hiddenInputName;
				hiddenInput.value = String(item.id);

				badge.appendChild(label);
				badge.appendChild(removeButton);

				selectedContainer.appendChild(badge);
				hiddenInputsContainer.appendChild(hiddenInput);
			});

			/* The caller is told about every change, to revalidate the dates */
			if (typeof config.onSelectionChange === 'function') {
				config.onSelectionChange(selectedItems.slice());
			}
		}

		/* Select one autocomplete result */
		function selectItem(item) {
			if (!item || !item.id) {
				return;
			}

			/* A single-selection field replaces its item, a multiple one adds to the list */
			if (!multiple) {
				selectedItems = [item];
			} else {
				const alreadySelected = selectedItems.some(function (selectedItem) {
					return String(selectedItem.id) === String(item.id);
				});

				if (!alreadySelected) {
					selectedItems.push(item);
				}
			}

			input.value = '';

			closeResults();
			renderSelectedItems();
		}

		/* Set the active autocomplete result */
		function setActiveResult(index) {
			if (!resultButtons.length) {
				activeResultIndex = -1;
				input.removeAttribute('aria-activedescendant');
				return;
			}

			/* The two ends of the list wrap around to each other */
			if (index < 0) {
				index = resultButtons.length - 1;
			}

			if (index >= resultButtons.length) {
				index = 0;
			}

			activeResultIndex = index;

			resultButtons.forEach(function (button, buttonIndex) {
				const isActive = buttonIndex === activeResultIndex;

				button.setAttribute('aria-selected', isActive ? 'true' : 'false');
				button.classList.toggle('is-active', isActive);
			});

			const activeButton = resultButtons[activeResultIndex];

			input.setAttribute('aria-activedescendant', activeButton.id); /* Announced by screen readers */

			activeButton.scrollIntoView({
				block: 'nearest'
			});
		}

		/* Render results returned by the REST endpoint */
		function renderResults(items) {
			results.innerHTML = '';
			resultButtons = [];

			/* Events already selected are not offered again */
			visibleItems = Array.isArray(items) ? items.filter(function (item) {
				return !selectedItems.some(function (selectedItem) {
					return String(selectedItem.id) === String(item.id);
				});
			}) : [];

			if (!visibleItems.length) {
				results.classList.add(hiddenClass);

				return;
			}

			visibleItems.forEach(function (item, index) {
				const button = document.createElement('button');

				button.type = 'button';
				button.className = 'tmv-autocomplete-result';
				button.textContent = getItemLabel(item);
				button.id = config.resultsId + '-option-' + index;
				button.setAttribute('role', 'option');
				button.setAttribute('aria-selected', 'false');

				/* Prevent the input from losing focus before the click selection has been registered */
				button.addEventListener('mousedown', function (event) {
					event.preventDefault();
				});

				button.addEventListener('click', function () {
					selectItem(item);
				});

				results.appendChild(button);
				resultButtons.push(button);
			});

			results.classList.remove(hiddenClass);

			activeResultIndex = -1;
			setExpanded(true);
		}

		/* Request fuzzy-matched events from the REST API */
		async function loadResults() {
			const searchValue   = input.value.trim();
			const eventTypeSlug = typeof config.getEventTypeSlug === 'function' ? config.getEventTypeSlug() : '';

			/* NOTE: Two characters are enough for prefix and substring matches; fuzzy matching starts
			   at three, see MIN_FUZZY_LENGTH in TMV_EM_Event_Search */
			if (searchValue.length < 2 || !eventTypeSlug) {
				closeResults();
				return;
			}

			/* A request still in flight is abandoned: its results are already out of date */
			if (requestController) {
				requestController.abort();
			}

			requestController = new AbortController();

			const params = new URLSearchParams({
				search:           searchValue,
				role:             config.role,
				event_type:       eventTypeSlug,
				current_event_id: String(config.currentEventId || 0)
			});

			try {
				const response = await fetch(config.endpoint + '?' + params.toString(), {
					method: 'GET',
					credentials: 'same-origin',
					headers: {
						'X-WP-Nonce': config.nonce || ''
					},
					signal: requestController.signal
				});

				if (!response.ok) {
					throw new Error(`HTTP ${response.status}`);
				}

				const items = await response.json();

				/* The field changed while the answer was travelling: these results are stale */
				if (input.value.trim() !== searchValue) {
					return;
				}

				renderResults(items);
			} catch (error) {
				/* An aborted request was replaced by a newer one, and is not a failure */
				if (error.name === 'AbortError') {
					return;
				}

				closeResults();
			}
		}

		/* Load results while the user types */
		/* NOTE: The delay keeps one keystroke from producing one request */
		input.addEventListener('input', function () {
			window.clearTimeout(debounceTimer);
			debounceTimer = window.setTimeout(loadResults, 250);
		});

		/* Prevent Enter from submitting the whole form; select the first ranked result instead */
		input.addEventListener('keydown', function (event) {
			if (event.key === 'ArrowDown') {
				if (!visibleItems.length) {
					return;
				}

				event.preventDefault();
				setActiveResult(activeResultIndex + 1);
				return;
			}

			if (event.key === 'ArrowUp') {
				if (!visibleItems.length) {
					return;
				}

				event.preventDefault();
				setActiveResult(activeResultIndex - 1);
				return;
			}

			if (event.key === 'Enter') {
				event.preventDefault();

				/* The highlighted result, or the best ranked one when none is highlighted */
				if (activeResultIndex >= 0 && visibleItems[activeResultIndex]) {
					selectItem(visibleItems[activeResultIndex]);
				} else if (visibleItems.length > 0) {
					selectItem(visibleItems[0]);
				}

				return;
			}

			/* stopPropagation keeps Escape from also closing the event modal behind the field */
			if (event.key === 'Escape') {
				event.preventDefault();
				event.stopPropagation();

				closeResults();
			}
		});

		/* Close the suggestions when the user clicks outside the autocomplete field and result list */
		if (autocompleteRoot) {
			document.addEventListener('click', function (event) {
				if (!autocompleteRoot.contains(event.target)) {
					closeResults();
				}
			});
		}

		renderSelectedItems(); /* The field opens showing the events already associated */

		return {
			clear: function () {
				selectedItems = [];
				input.value   = '';

				closeResults();
				renderSelectedItems();
			},

			/* Number of events currently linked, read before a change of Event Type clears them */
			getSelectedCount: function () {
				return selectedItems.length;
			}
		};
	};

	/* -------- EVENT RELATIONSHIPS -------- */

	/* INITIALIZE SINGLE/CONTAINER EVENT RELATIONSHIP FIELDS */
	api.initEventRelationshipFields = function (config) {
		const eventTypeInputs = document.querySelectorAll(config.eventTypeSelector);

		const singleRelationshipBlock    = document.getElementById(config.singleRelationshipBlockId);
		const containerRelationshipBlock = document.getElementById(config.containerRelationshipBlockId);
		const relationshipConfigElement  = document.getElementById(config.configElementId);

		/* Endpoint, nonce and current selections, printed as JSON by PHP */
		let relationshipConfig = {};

		if (relationshipConfigElement) {
			try {
				relationshipConfig = JSON.parse(relationshipConfigElement.textContent) || {};
			} catch (error) {
				relationshipConfig = {};
			}
		}

		/* Return the currently selected Event Type control */
		/* NOTE: The submission form uses a select, the admin editor a group of radio buttons */
		function getSelectedEventTypeInput() {
			if (config.eventTypeMode === 'select') {
				return eventTypeInputs[0] ? eventTypeInputs[0].selectedOptions[0] || null : null;
			}

			return Array.from(eventTypeInputs).find(function (input) {
				return input.checked;
			}) || null;
		}

		/* Return the selected Event Type slug */
		function getSelectedEventTypeSlug() {
			const selectedInput = getSelectedEventTypeInput();

			return selectedInput ? selectedInput.dataset.slug || '' : '';
		}

		/* Return the selected Event Type role */
		function getSelectedEventTypeRole() {
			const selectedInput = getSelectedEventTypeInput();

			return selectedInput ? selectedInput.dataset.eventRole || '' : '';
		}

		/* Build one relationship autocomplete from its role-specific settings */
		function createRelationshipAutocomplete(settings) {
			const elements = settings.elements;

			if (!elements) {
				return null;
			}

			return api.initRemoteEventAutocomplete({
				rootId:                  elements.rootId,
				inputId:                 elements.inputId,
				resultsId:               elements.resultsId,
				selectedContainerId:     elements.selectedContainerId,
				hiddenInputsContainerId: elements.hiddenInputsContainerId,
				hiddenInputName:         elements.hiddenInputName,

				endpoint: relationshipConfig.endpoint || '',
				nonce:    relationshipConfig.nonce || '',

				role:             settings.role,
				multiple:         settings.multiple,
				selectedItems:    Array.isArray(settings.selectedItems) ? settings.selectedItems : [],
				currentEventId:   relationshipConfig.current_event_id || 0,
				getEventTypeSlug: getSelectedEventTypeSlug, /* Read at request time, not now */

				hiddenClass: config.hiddenClass,

				onSelectionChange: typeof settings.onSelectionChange === 'function' ? settings.onSelectionChange : null
			});
		}

		/* Both fields are built, and the Event Type decides which one is shown */
		const containerAutocomplete = createRelationshipAutocomplete({
			elements:          config.containerAutocomplete,
			role:              'container',
			multiple:          false,
			selectedItems:     relationshipConfig.selected_container_items,
			onSelectionChange: config.onContainerSelectionChange
		});

		const containedEventsAutocomplete = createRelationshipAutocomplete({
			elements:          config.containedAutocomplete,
			role:              'contained',
			multiple:          true,
			selectedItems:     relationshipConfig.selected_contained_items,
			onSelectionChange: config.onContainedSelectionChange
		});

		/* Update fields after an Event Type change */
		function updateRelationshipFields(clearSelections = false) {
			const eventTypeRole    = getSelectedEventTypeRole();
			const isSingleEvent    = eventTypeRole === 'single';
			const isContainerEvent = eventTypeRole === 'container';

			if (singleRelationshipBlock) {
				singleRelationshipBlock.classList.toggle(config.hiddenClass, !isSingleEvent);
			}

			if (containerRelationshipBlock) {
				containerRelationshipBlock.classList.toggle(config.hiddenClass, !isContainerEvent);
			}

			if (!clearSelections) {
				return;
			}

			/* NOTE: A new Event Type invalidates the previous selections, which were made against
			   the compatibility rules of the old one */
			if (containerAutocomplete) {
				containerAutocomplete.clear();
			}

			if (containedEventsAutocomplete) {
				containedEventsAutocomplete.clear();
			}
		}

		/* Return the value of the selected Event Type control, used to restore a refused change */
		function getSelectedEventTypeValue() {
			const selectedInput = getSelectedEventTypeInput();

			return selectedInput ? selectedInput.value : '';
		}

		/* Put the Event Type control back on a previous value */
		function restoreEventTypeValue(value) {
			if (config.eventTypeMode === 'select') {
				if (eventTypeInputs[0]) {
					eventTypeInputs[0].value = value;
				}

				return;
			}

			eventTypeInputs.forEach(function (input) {
				input.checked = (input.value === value);
			});
		}

		/* Number of events currently linked through either relationship field */
		function getLinkedEventCount() {
			let count = 0;

			if (containerAutocomplete && typeof containerAutocomplete.getSelectedCount === 'function') {
				count += containerAutocomplete.getSelectedCount();
			}

			if (containedEventsAutocomplete && typeof containedEventsAutocomplete.getSelectedCount === 'function') {
				count += containedEventsAutocomplete.getSelectedCount();
			}

			return count;
		}

		/* Ask before an Event Type change drops the events already linked */
		/* NOTE: The links are dropped whatever the new Event Type is, so the loss is announced rather
		   than left silent: an unanswered change would remove data the user cannot see disappearing */
		function confirmSelectionLoss() {
			const linkedEventCount = getLinkedEventCount();

			if (linkedEventCount === 0) {
				return true; /* Nothing to lose, nothing to ask */
			}

			const message = linkedEventCount === 1
				? tmvEventUIL10n.eventTypeChangeSingleWarning
				: tmvEventUIL10n.eventTypeChangePluralWarning.replace('%d', String(linkedEventCount));

			return window.confirm(message);
		}

		let previousEventTypeValue = getSelectedEventTypeValue(); /* Value to fall back on if the change is refused */

		eventTypeInputs.forEach(function (input) {
			input.addEventListener('change', function () {
				/* A change that does not alter the value cannot invalidate anything */
				if (getSelectedEventTypeValue() === previousEventTypeValue) {
					return;
				}

				if (!confirmSelectionLoss()) {
					restoreEventTypeValue(previousEventTypeValue);

					return;
				}

				previousEventTypeValue = getSelectedEventTypeValue();

				updateRelationshipFields(true);
			});
		});

		updateRelationshipFields(false); /* The page opens keeping the stored selections */
	};

	/* -------- SPEAKER PRESENCE DATES -------- */

	/* INITIALIZE VALIDATION RULES FOR REPEATABLE SPEAKER PRESENCE DATES */
	api.initSpeakerPresenceDateRules = function (config) {
		const container = document.getElementById(config.containerId);

		if (!container || !config.blockSelector) {
			return;
		}

		const startSelector = config.startSelector || 'input[name$="[presence_date_start]"]';
		const endSelector   = config.endSelector || 'input[name$="[presence_date_end]"]';

		/* Update the valid presence-date range for one speaker */
		/* NOTE: The end date is only prefilled while the user edits the start date, never on page load:
		   an existing speaker may deliberately have an open-ended stay */
		function updateDateRange(block, prefillEndDate) {
			if (!block) {
				return;
			}

			const startDate = block.querySelector(startSelector);
			const endDate   = block.querySelector(endSelector);

			if (!startDate || !endDate) {
				return;
			}

			/* Without a start date there is no minimum to enforce */
			if (!startDate.value) {
				endDate.removeAttribute('min');

				return;
			}

			endDate.min = startDate.value;

			if (prefillEndDate === true && !endDate.value) {
				setDateTimeValue(endDate, startDate.value);

				return;
			}

			/* An end date now earlier than the start one is pulled forward */
			if (endDate.value && endDate.value < startDate.value) {
				setDateTimeValue(endDate, startDate.value);
			}
		}

		/* Delegated listeners, so that speakers added later are covered too */
		['input', 'change'].forEach(function (eventName) {
			container.addEventListener(eventName, function (event) {
				if (event.target.matches(startSelector)) {
					updateDateRange(event.target.closest(config.blockSelector), true);

					return;
				}

				if (event.target.matches(endSelector)) {
					updateDateRange(event.target.closest(config.blockSelector));
				}
			});
		});

		/* NOTE: forEach passes the index as second argument, which would be read as prefillEndDate
		   for every block after the first */
		container.querySelectorAll(config.blockSelector).forEach(function (block) {
			updateDateRange(block);
		});
	};

})(window.TMVEventUI);
