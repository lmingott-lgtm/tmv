/* =========================================================================================================
   TMV EVENT SHARED UI JAVASCRIPT
------------------------------------------------------------------------------------------------------------
   Provides shared validation, formatting, autocomplete, and event-data utilities used across TMV scripts
========================================================================================================= */

window.TMVEventUI = window.TMVEventUI || {};

(function (api) {
	'use strict';
	
	/* -------- GENERAL UTILITIES -------- */

	/* Escape HTML text safely */
	api.escapeHtml = function (value) {
		return String(value ?? '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	};	

	/* Accept only HTTP and HTTPS URLs */
	api.getSafeUrl = function (value) {
		if (!value) {
			return '';
		}

		try {
			const url = new URL(value, window.location.origin);

			if (url.protocol !== 'http:' && url.protocol !== 'https:') {
				return '';
			}

			return url.href;
		} catch (error) {
			return '';
		}
	};

	/* Return taxonomy term names as comma-separated text */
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

	/* Return selected checkbox values as comma-separated text */
	api.getSelectedValues = function (form, fieldName) {
		if (!form) {
			return '';
		}

		return Array.from(
			form.querySelectorAll(
				`input[name="${fieldName}[]"]:checked`
			)
		)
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

	/* Return the active taxonomy filter values of a filter form */
	api.getFilterParameters = function (form) {
		const parameters = {};

		FILTER_FIELDS.forEach(function (field) {
			parameters[field] = api.getSelectedValues(form, field);
		});

		return parameters;
	};

	/* Initialize URL synchronization for a taxonomy-filter form */
	api.initUrlSyncedFilters = function (config) {
		const form = typeof config.form === 'string' ? document.querySelector(config.form) : config.form;
	
		if (!form) {
			return null;
		}
	
		const filters = Array.isArray(config.filters)
			? config.filters
			: FILTER_FIELDS.map(function (field) {
				return {field: field, parameter: field};
			});
	
		/* Return the URL values assigned to one parameter */
		function getParameterValues(parameter) {
			const url = new URL(window.location.href);
	
			return (url.searchParams.get(parameter) || '').split(',').map(function (value) {
				return value.trim();
			}).filter(Boolean);
		}
	
		/* Restore checkbox selections from the current URL */
		function restore() {
			filters.forEach(function (filter) {
				if (!filter.field || !filter.parameter) {
					return;
				}
	
				const values = getParameterValues(
					filter.parameter
				);
	
				form.querySelectorAll(`input[name="${filter.field}[]"]`).forEach(function (input) {
					input.checked = values.includes(input.value);
				});
			});
		}
	
		/* Synchronize the current filter values with the URL */
		function update(extraParameters = {}) {
			const url = new URL(window.location.href);
	
			filters.forEach(function (filter) {
				if (!filter.field || !filter.parameter) {
					return;
				}
	
				const value = api.getSelectedValues(form, filter.field);
	
				if (value) {
					url.searchParams.set(filter.parameter, value);
				} else {
					url.searchParams.delete(filter.parameter);
				}
			});
	
			Object.entries(extraParameters).forEach(function ([parameter, value]) {
				if (value === null || value === undefined || value === '' || value === false) {
					url.searchParams.delete(parameter);
				} else {
					url.searchParams.set(parameter, String(value));
				}
			});
	
			window.history.replaceState({}, '', url.pathname + url.search + url.hash);
		}
	
		restore();
	
		return {
			update: update
		};
	};
	
	/* -------- DATE AND TIME UTILITIES -------- */

	/* Update placeholder styling for one date or time field */
	function updateDateTimePlaceholder(field) {
		if (field) {
			field.classList.toggle('tmv-placeholder', !field.value);
		}
	}

	/* Assign a value to a date or time field keeping its placeholder styling in sync */
	function setDateTimeValue(field, value) {
		if (!field) {
			return;
		}

		field.value = value;
		updateDateTimePlaceholder(field);
	}

	/* Initialize placeholder styling for date and time inputs */
	api.initDateTimePlaceholders = function (container = document) {
		const fieldSelector = 'input[type="date"], input[type="time"]';

		/* Update every date and time field currently in the container */
		function updateAllFields() {
			container.querySelectorAll(fieldSelector).forEach(updateDateTimePlaceholder);
		}

		['input', 'change'].forEach(function (eventName) {
			container.addEventListener(eventName, function (event) {
				if (event.target.matches(fieldSelector)) {
					updateDateTimePlaceholder(event.target);
				}
			});
		});

		['tmv:occurrences-changed', 'tmv:repeatable-changed'].forEach(function (eventName) {
			container.addEventListener(eventName, updateAllFields);
		});

		updateAllFields();
	};

	/* Parse the datetime formats used across the plugin into a Date object */
	/* NOTE: 'YYYY-MM-DD' and 'YYYY-MM-DDTHH:mm:ss' are read as local time, as returned by
	   the public REST API; 'YYYY-MM-DD HH:mm:ss' is read as UTC, the raw database format */
	function parseDatetime(value) {
		if (!value || typeof value !== 'string') {
			return null;
		}
	
		if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
			const parts = value.split('-');
	
			const year  = parseInt(parts[0], 10);
			const month = parseInt(parts[1], 10) - 1;
			const day   = parseInt(parts[2], 10);
	
			const date = new Date(year, month, day);
	
			return Number.isNaN(date.getTime()) ? null : date;
		}
	
		if (value.includes('T')) {
			const date = new Date(value);
	
			return Number.isNaN(date.getTime()) ? null : date;
		}
	
		const normalizedValue = value.replace(' ', 'T') + 'Z';
		const date = new Date(normalizedValue);
	
		return Number.isNaN(date.getTime()) ? null : date;
	};

	/* Format a date using the public TMV format */
	api.formatDateOnly = function (date, showWeekday = true) {
		if (!(date instanceof Date)) {
			return '';
		}

		const options = {
			day: '2-digit',
			month: 'long',
			year: 'numeric'
		};

		if (showWeekday) {
			options.weekday = 'long';
		}

		return date.toLocaleDateString('en-GB', options);
	};

	/* Format a time as HH:MM */
	api.formatTimeOnly = function (date) {
		if (!(date instanceof Date)) {
			return '';
		}

		return date.toLocaleTimeString('en-GB', {
			hour: '2-digit',
			minute: '2-digit',
			hour12: false
		});
	};

	/* Return the day after an exact YYYY-MM-DD date */
	function getNextDate(dateString) {
		if (!/^\d{4}-\d{2}-\d{2}$/.test(dateString)) {
			return '';
		}
	
		const [year, month, day] = dateString.split('-').map(Number);
	
		const timestamp = Date.UTC(year, month - 1, day);
	
		const date = new Date(timestamp);
	
		if (date.getUTCFullYear() !== year || date.getUTCMonth() !== month - 1 || date.getUTCDate() !== day) {
			return '';
		}
	
		date.setUTCDate(date.getUTCDate() + 1);
	
		const nextYear  = date.getUTCFullYear();
		const nextMonth = String(date.getUTCMonth() + 1).padStart(2, '0');
		const nextDay   = String(date.getUTCDate()).padStart(2, '0');
	
		return `${nextYear}-${nextMonth}-${nextDay}`;
	}

	/* Return the time immediately after an exact HH:MM value */
	function addOneMinute(timeString) {
		if (!/^\d{2}:\d{2}$/.test(timeString)) {
			return '';
		}
	
		const [hours, minutes] = timeString.split(':').map(Number);
	
		if (!Number.isInteger(hours) || !Number.isInteger(minutes) || hours < 0 || hours > 23 || minutes < 0 || minutes > 59) {
			return '';
		}
	
		const totalMinutes = (hours * 60) + minutes + 1;
	
		if (totalMinutes >= 24 * 60) {
			return '';
		}
	
		const nextHours   = String(Math.floor(totalMinutes / 60)).padStart(2, '0');
		const nextMinutes = String(totalMinutes % 60).padStart(2, '0');
	
		return `${nextHours}:${nextMinutes}`;
	}

	/* -------- RELATIONSHIP DATE AND TIME VALIDATION -------- */

	/* Validate multiple current occurrences against selected related events */
	api.initMultipleOccurrenceRelationshipRestrictions = function (config) {
		const container = document.getElementById(config.containerId);
	
		if (!container) {
			return null;
		}
	
		const blockSelector = config.blockSelector;
	
		const singleErrorMessage	= typeof config.singleErrorMessage === 'string' ? config.singleErrorMessage : '';
		const containerErrorMessage = typeof config.containerErrorMessage === 'string' ? config.containerErrorMessage : '';
		const overlapErrorMessage	= typeof config.overlapErrorMessage === 'string' ? config.overlapErrorMessage : '';

		const invalidFields = new Set();
	
		let selectedContainerItems = [];
		let selectedContainedItems = [];
	
		/* Convert an exact local YYYY-MM-DDTHH:mm value into a timezone-independent number suitable for comparisons */
		function parseLocalDateTime(value) {
			if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(value)) {
				return null;
			}
	
			const [datePart, timePart] = value.split('T');
			const [year, month, day] = datePart.split('-').map(Number);
			const [hours, minutes] = timePart.split(':').map(Number);
	
			const timestamp = Date.UTC(year, month - 1, day, hours, minutes);
	
			const check = new Date(timestamp);
	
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
	
		/* Return whether one occurrence field is currently visible */
		function fieldIsVisible(field) {
			return Boolean(field && !field.disabled && field.offsetParent !== null);
		}
	
		/* Return the complete range represented by one occurrence block */
		function getBlockRange(block) {
			const startDate = block.querySelector('input[name$="[date_start]"]');
			const endDate	= block.querySelector('input[name$="[date_end]"]');
			const startTime = block.querySelector('input[name$="[time_start]"]');
			const endTime	= block.querySelector('input[name$="[time_end]"]');
	
			const multiDayCheckbox	= block.querySelector('input[name$="[is_multi_day]"]');
			const timeCheckbox 		= block.querySelector('input[name$="[has_time]"]');
	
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
			const hasTime = timeCheckbox.checked;
	
			const finalEndDate = isMultiDay ? endDate.value : startDate.value;
	
			if (!finalEndDate) {
				return null;
			}
	
			const finalStartTime = hasTime ? startTime.value : '00:00';
			const finalEndTime	 = hasTime ? endTime.value : '23:59';
	
			if (!finalStartTime || !finalEndTime) {
				return null;
			}
	
			const startValue = startDate.value + 'T' + finalStartTime;
			const endValue	 = finalEndDate + 'T' + finalEndTime;
	
			const start = parseLocalDateTime(startValue);
			const end   = parseLocalDateTime(endValue);
	
			if (start === null || end === null || end <= start) {
				return null;
			}
	
			return {
				start: start,
				end: end,
				hasTime: hasTime,
	
				fields: {
					startDate: startDate,
					endDate: endDate,
					startTime: startTime,
					endTime: endTime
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
			const endValue	 = typeof occurrence.end === 'string' ? occurrence.end : '';
	
			const start = parseLocalDateTime(startValue);
			const end = parseLocalDateTime(endValue);
	
			if (start === null || end === null || end <= start) {
				return null;
			}
	
			return {
				start: start,
				end: end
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
			return Boolean(
				containerRange
				&& childRange
				&& Number.isFinite(containerRange.start)
				&& Number.isFinite(containerRange.end)
				&& Number.isFinite(childRange.start)
				&& Number.isFinite(childRange.end)
				&& childRange.start >= containerRange.start
				&& childRange.end <= containerRange.end
			);
		}
	
		/* Check whether an occurrence fits at least one allowed range */
		function occurrenceFitsRanges(occurrence, ranges) {
			return ranges.some(function (range) {
				return rangeContains(range, occurrence);
			});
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
	
			if (!field || invalidFields.has(field)) {
				return;
			}

			field.setCustomValidity(message);
			invalidFields.add(field);
		}
	
		/* Return the best start-boundary field */
		function getStartFieldName(occurrence) {
			if (occurrence.hasTime && fieldIsVisible(occurrence.fields.startTime)) {
				return 'startTime';
			}
	
			return 'startDate';
		}
	
		/* Return the best end-boundary field */
		function getEndFieldName(occurrence) {
			if (occurrence.hasTime && fieldIsVisible(occurrence.fields.endTime)) {
				return 'endTime';
			}
	
			if (fieldIsVisible(occurrence.fields.endDate)) {
				return 'endDate';
			}
	
			return 'startDate';
		}
	
		/* Return the field corresponding to a containment violation */
		function getViolationField(occurrence, latestAllowedEnd) {
			return occurrence.end > latestAllowedEnd
				? getEndFieldName(occurrence)
				: getStartFieldName(occurrence);
		}
	
		/* Apply container errors to the relevant current occurrence */
		function applyContainedOccurrenceError(containedOccurrence, orderedOccurrences) {
			const lastOccurrence = orderedOccurrences[orderedOccurrences.length - 1];

			if (containedOccurrence.end > lastOccurrence.end) {
				setOccurrenceError(lastOccurrence, containerErrorMessage, getEndFieldName(lastOccurrence));

				return;
			}

			const target = orderedOccurrences.find(function (occurrence) {
				return occurrence.start > containedOccurrence.start;
			}) || orderedOccurrences[0];

			setOccurrenceError(target, containerErrorMessage, getStartFieldName(target));
		}

		/* Report occurrences of the same event that overlap each other */
		function applyOverlapValidation(occurrences) {
			if (!overlapErrorMessage || occurrences.length < 2) {
				return;
			}

			const ordered = occurrences.slice().sort(function (first, second) {
				return (first.start - second.start) || (first.end - second.end);
			});

			ordered.forEach(function (occurrence, index) {
				const overlaps = ordered.slice(0, index).some(function (previous) {
					return occurrence.start < previous.end && occurrence.end > previous.start;
				});

				if (overlaps) {
					setOccurrenceError(occurrence, overlapErrorMessage, getStartFieldName(occurrence));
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

					setOccurrenceError(occurrence, singleErrorMessage, getViolationField(occurrence, latestAllowedEnd));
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
	
		/* Initialize listeners that refresh occurrence restrictions */
		function initializeFieldListeners() {
			container.addEventListener('input', function (event) {
				if (event.target.matches('input[type="date"], input[type="time"]')) {
					updateRestrictions();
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
					updateRestrictions();
				}
			});
	
			container.addEventListener('tmv:occurrences-changed', updateRestrictions);
		}
	
		initializeFieldListeners();
	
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

	/* Update placeholder styling for one select field */
	function updateSelectPlaceholder(select) {
		if (!select) {
			return;
		}

		select.classList.toggle('tmv-placeholder', !select.value && document.activeElement !== select);
	};

	/* Initialize placeholder styling listeners for one select field */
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

	/* Initialize shared format-dependent Venue/Online field visibility */
	api.initFormatToggle = function (config) {
		const formatInputs 		 = document.querySelectorAll(config.inputSelector);
		const venueFields 		 = document.getElementById(config.venueFieldsId);
		const onlineFields 		 = document.getElementById(config.onlineFieldsId);
		const venueRequiredField = config.venueRequiredFieldId ? document.getElementById(config.venueRequiredFieldId) : null;
		const hiddenClass		 = config.hiddenClass || 'tmv-hidden';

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

			const showVenue  = (tmvEventUIL10n.formatsWithVenue || []).includes(format);
			const showOnline = (tmvEventUIL10n.formatsWithOnline || []).includes(format);

			setVisible(venueFields, showVenue);
			setVisible(onlineFields, showOnline);

			if (venueRequiredField) {
				venueRequiredField.required = showVenue;
			}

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

	/* Initialize the institution-driven Venue / Building / Room fields */
	api.initVenueFields = function (config) {
		const venueSelect      = document.getElementById(config.venueSelectId);
		const knownVenueFields = document.getElementById(config.knownFieldsId);
		const otherVenueFields = document.getElementById(config.otherFieldsId);

		if (!venueSelect || !knownVenueFields || !otherVenueFields) {
			return null;
		}

		const institutionInputs = document.querySelectorAll(config.institutionSelector);

		const buildingSelect   = document.getElementById(config.buildingSelectId);
		const roomSelect       = document.getElementById(config.roomSelectId);
		const customVenueName  = document.getElementById(config.customVenueNameId);
		const venueFields      = config.venueFieldsId ? document.getElementById(config.venueFieldsId) : null;
		const venueDataElement = document.getElementById(config.venueDataElementId);

		const hiddenClass = config.hiddenClass || 'tmv-hidden';
		const labels      = config.labels || {};

		let venueData = {};

		if (venueDataElement) {
			try {
				venueData = JSON.parse(venueDataElement.textContent);
			} catch (error) {
				venueData = {};
			}
		}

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

		/* Return the value stored on a select before the last page load */
		function getStoredValue(select) {
			return select ? (select.dataset.currentValue || '') : '';
		}

		/* Reset a select field and restore its placeholder option */
		function resetSelect(select, placeholder) {
			if (!select) {
				return;
			}

			select.innerHTML = '';

			const option = document.createElement('option');

			option.value = '';
			option.textContent = placeholder || '';
			option.disabled = true;
			option.selected = true;
			option.hidden = true;

			select.appendChild(option);

			updateSelectPlaceholder(select);
		}

		/* Fill one select with the given option values */
		function fillSelect(select, values, selectedValue) {
			values.forEach(function (value) {
				const option = document.createElement('option');

				option.value = value;
				option.textContent = value;
				option.selected = value === selectedValue;

				select.appendChild(option);
			});

			updateSelectPlaceholder(select);
		}

		/* Populate the room options for the selected venue and building */
		function populateRooms(venue, building, restoreStoredValue) {
			resetSelect(roomSelect, labels.selectRoom);

			if (!roomSelect
				|| !venueData[venue]
				|| !venueData[venue].buildings
				|| !venueData[venue].buildings[building]
			) {
				return;
			}

			fillSelect(roomSelect, venueData[venue].buildings[building], restoreStoredValue ? getStoredValue(roomSelect) : '');
		}

		/* Populate the building options for the selected venue */
		function populateBuildings(venue, restoreStoredValue) {
			resetSelect(buildingSelect, labels.selectBuilding);
			resetSelect(roomSelect, labels.selectRoom);

			if (!buildingSelect || !venueData[venue] || !venueData[venue].buildings) {
				return;
			}

			fillSelect(buildingSelect, Object.keys(venueData[venue].buildings), restoreStoredValue ? getStoredValue(buildingSelect) : '');

			if (restoreStoredValue && buildingSelect.value) {
				populateRooms(venue, buildingSelect.value, true);
			}
		}

		const requireFields = config.requireFields !== false;

		/* Update the custom venue name requirement */
		function updateCustomVenueRequirement() {
			if (!customVenueName) {
				return;
			}

			const venueFieldsVisible = !venueFields || !venueFields.classList.contains(hiddenClass);
			const requireCustomVenue = venueSelect.value === 'other' && venueFieldsVisible;

			customVenueName.required = requireFields && requireCustomVenue;
			customVenueName.disabled = !requireCustomVenue;

			if (!requireCustomVenue) {
				customVenueName.value = '';
				customVenueName.setCustomValidity('');
			}
		}

		/* Update venue field visibility, requirements and available options */
		function updateVenueFields(restoreStoredValues) {
			const venue = venueSelect.value;
			const isKnownVenue = Object.prototype.hasOwnProperty.call(venueData, venue);

			updateSelectPlaceholder(venueSelect);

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

		venueSelect.addEventListener('change', function () {
			venueManuallyChanged = true;

			if (buildingSelect) {
				buildingSelect.dataset.currentValue = '';
			}

			if (roomSelect) {
				roomSelect.dataset.currentValue = '';
			}

			updateVenueFields(false);
		});

		if (buildingSelect) {
			buildingSelect.addEventListener('change', function () {
				buildingSelect.dataset.currentValue = buildingSelect.value;

				if (roomSelect) {
					roomSelect.dataset.currentValue = '';
				}

				populateRooms(venueSelect.value, buildingSelect.value, false);
			});
		}

		if (roomSelect) {
			roomSelect.addEventListener('change', function () {
				roomSelect.dataset.currentValue = roomSelect.value;
			});
		}

		if (venueFields) {
			venueFields.addEventListener('tmv:format-changed', updateCustomVenueRequirement);
		}

		[venueSelect, buildingSelect, roomSelect].forEach(api.initSelectPlaceholder);

		if (venueSelect.value) {
			updateVenueFields(true);
		} else {
			preselectVenueFromInstitution();
			updateVenueFields(false);
		}
	};

	/* -------- PUBLIC EVENT DATA UTILITIES -------- */

	/* Return Venue, Building, Room and Address as text */
	api.getVenueText = function (venue) {
		if (!venue || typeof venue !== 'object') {
			return '';
		}

		return [
			venue.name || '',
			venue.building || '',
			venue.room || '',
			venue.address || ''
		]
			.filter(Boolean)
			.join(', ');
	};

	/* Return a Date object from either a Date or a datetime string */
	api.getEventDate = function (value) {
		if (value instanceof Date) {
			return value;
		}
	
		return parseDatetime(value);
	};

	/* Return normalized occurrences from a REST event or FullCalendar event */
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
				start: event.start,
				end: event.end || '',
				allDay: Boolean(event.allDay)
			}
		];
	};

	/* -------- SHARED DOM UTILITIES -------- */

	/* Clone a template: its first root element, or its whole content for multi-root templates */
	api.cloneTemplate = function (templateId, wholeContent = false) {
		const template = document.getElementById(templateId);

		if (!(template instanceof HTMLTemplateElement) || !template.content.firstElementChild) {
			return null;
		}

		return wholeContent
			? template.content.cloneNode(true)
			: template.content.firstElementChild.cloneNode(true);
	};

	/* Set one element's text and visibility */
	api.setText = function (element, value) {
		if (!element) {
			return;
		}

		const text = String(value || '');

		element.textContent = text;
		element.hidden = !text;
	};

	/* Return the last date actually covered by one occurrence */
	/* NOTE: FullCalendar treats the all-day end date as exclusive, so the last visible day is the
	   previous one; the start date is returned when the end is missing or precedes it */
	api.getOccurrenceLastDate = function (occurrence) {
		if (!occurrence || typeof occurrence !== 'object') {
			return null;
		}

		const startDate = api.getEventDate(occurrence.start);
		const endDate = api.getEventDate(occurrence.end);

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

	/* Renumber the field names, IDs and labels of a set of repeatable blocks after add or remove */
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

			block.querySelectorAll('label[for]').forEach(function (label) {
				label.htmlFor = label.htmlFor.replace(/_\d+_/, '_' + index + '_');
			});

			const number = block.querySelector('.tmv-item-number');

			if (number) {
				number.textContent = String(index + 1);
			}
		});
	}

	/* Build the per-block initialiser that applies the date and time rules of one occurrence */
	/* NOTE: Returns a function, because the rules need the hidden class and the validation mode of the
	   group they belong to; the admin editor disables browser validation to allow incomplete drafts */
	function createOccurrenceBlockInitialiser(options) {
		const hiddenClass	= options.hiddenClass || 'tmv-hidden';
		const requireFields = options.requireFields !== false;

		return function (block) {
			if (!block || block.dataset.tmvOccurrenceInitialised === 'true') {
				return;
			}

			const startDate = block.querySelector('input[name$="[date_start]"]');
			const endDate	= block.querySelector('input[name$="[date_end]"]');
			const startTime	= block.querySelector('input[name$="[time_start]"]');
			const endTime	= block.querySelector('input[name$="[time_end]"]');
			const multiDay	= block.querySelector('input[name$="[is_multi_day]"]');
			const hasTime	= block.querySelector('input[name$="[has_time]"]');

			const endDateBlock 	= block.querySelector('[data-tmv-occurrence-end-date-block]');
			const timeBlock		= block.querySelector('[data-tmv-occurrence-time-block]');

			if (!startDate || !endDate || !startTime || !endTime || !multiDay || !hasTime || !endDateBlock || !timeBlock) {
				return;
			}

			block.dataset.tmvOccurrenceInitialised = 'true';

			/* Apply the multi-day date rules */
			function updateDateRules() {
				const isMultiDay = multiDay.checked;

				endDateBlock.classList.toggle(hiddenClass, !isMultiDay);
				endDate.required = requireFields && isMultiDay;

				if (!isMultiDay || !startDate.value) {
					setDateTimeValue(endDate, '');
					endDate.removeAttribute('min');

					return;
				}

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
				endTime.required = requireFields && specifiesTime;

				startTime.setCustomValidity('');
				endTime.setCustomValidity('');
				endTime.removeAttribute('min');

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

			startTime.addEventListener('input', updateRules);
			endTime.addEventListener('input', updateRules);

			updateRules();
		};
	}

	/* Initialize a repeatable collection of blocks with add/remove buttons and automatic reindexing */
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

			const blocks = getBlocks();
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
		function addBlock() {
			const index = getBlocks().length;

			if (maxItems > 0 && index >= maxItems) {
				return;
			}

			if (!template.innerHTML.trim()) {
				return;
			}

			container.insertAdjacentHTML(insertPosition, template.innerHTML.replace(/__INDEX__/g, String(index)));

			refresh();
		}

		addButton.addEventListener('click', function (event) {
			event.preventDefault();

			addBlock();
		});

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

			block.remove();

			refresh();
		});

		if (minItems > 0 && !getBlocks().length) {
			addBlock();
		} else {
			refresh(false);
		}

		return {
			refresh: refresh
		};
	};

	/* Initialize a repeatable collection of event occurrences */
	/* NOTE: A thin wrapper over initRepeatableGroup() carrying the occurrence-specific defaults:
	   at least one block, date and time rules, and a change event for the relationship validation */
	api.initOccurrenceGroup = function (config) {
		return api.initRepeatableGroup(Object.assign({}, config, {
			minItems: 1,
			maxItems: Number(config.maxItems) || Number(tmvEventUIL10n.maxOccurrences) || 0,
			changeEventName: 'tmv:occurrences-changed',

			initialiseBlock: createOccurrenceBlockInitialiser({
				hiddenClass: config.hiddenClass,
				requireFields: config.requireFields
			})
		}));
	};

	/* -------- CHARACTER COUNTER -------- */

	/* Initialize all character counters using data-tmv-counter-for attributes */
	api.initCharacterCounters = function () {
		document.querySelectorAll('[data-tmv-counter-for]').forEach(function (counter) {
			const field = document.getElementById(counter.getAttribute('data-tmv-counter-for'));

			if (!field) {
				return;
			}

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

	/* Initialize a remote event autocomplete */
	api.initRemoteEventAutocomplete = function (config) {
		const input = document.getElementById(config.inputId);
		const results = document.getElementById(config.resultsId);

		const selectedContainer = document.getElementById(config.selectedContainerId);
		const hiddenInputsContainer = document.getElementById(config.hiddenInputsContainerId);
		const autocompleteRoot = config.rootId ? document.getElementById(config.rootId) : null;

		if (!input || !results || !selectedContainer || !hiddenInputsContainer || !config.endpoint) {
			return null;
		}

		const hiddenClass = config.hiddenClass || 'tmv-hidden';

		const multiple = Boolean(config.multiple);

		let selectedItems = Array.isArray(config.selectedItems) ? config.selectedItems.slice() : [];

		let visibleItems = [];
		let resultButtons = [];
		let debounceTimer = null;
		let requestController = null;
		let activeResultIndex = -1;

		/* Return the visible label of one event */
		function getItemLabel(item) {
			const title = item.title || '';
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

		function closeResults() {
			visibleItems = [];
			resultButtons = [];
			activeResultIndex = -1;
		
			results.innerHTML = '';
			results.classList.add(hiddenClass);
		
			setExpanded(false);
		}

		/* Render selected events and their hidden inputs */
		function renderSelectedItems() {
			selectedContainer.innerHTML = '';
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
		
			if (typeof config.onSelectionChange === 'function') {
				config.onSelectionChange(selectedItems.slice());
			}
		}

		/* Select one autocomplete result */
		function selectItem(item) {
			if (!item || !item.id) {
				return;
			}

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
		
			input.setAttribute('aria-activedescendant', activeButton.id);
		
			activeButton.scrollIntoView({
				block: 'nearest'
			});
		}

		/* Render results returned by the REST endpoint */
		function renderResults(items) {
			results.innerHTML = '';
			resultButtons = [];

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
			const searchValue = input.value.trim();
			const eventTypeSlug = typeof config.getEventTypeSlug === 'function' ? config.getEventTypeSlug() : '';

			/* NOTE: Two characters are enough for prefix and substring matches; fuzzy matching starts
			   at three, see MIN_FUZZY_SEARCH_LENGTH in TMV_EM_Event_Search */
			if (searchValue.length < 2 || !eventTypeSlug) {
				closeResults();
				return;
			}

			if (requestController) {
				requestController.abort();
			}

			requestController = new AbortController();

			const params = new URLSearchParams({
				search: searchValue,
				role: config.role,
				event_type: eventTypeSlug,
				current_event_id: String(config.currentEventId || 0)
			});

			try {
				const response = await fetch(config.endpoint + '?' + params.toString(),
					{
						method: 'GET',
						credentials: 'same-origin',
						headers: {
							'X-WP-Nonce':
							config.nonce || ''
						},
						signal: requestController.signal
					}
				);

				if (!response.ok) {
					throw new Error(tmvEventUIL10n.suggestionsError);
				}

				const items = await response.json();

				if (input.value.trim() !== searchValue) {
					return;
				}

				renderResults(items);
			} catch (error) {
				if (error.name === 'AbortError') {
					return;
				}

				closeResults();
			}
		}

		/* Load results while the user types */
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
		
			if (event.key === 'Home' && visibleItems.length) {
				event.preventDefault();
				setActiveResult(0);
				return;
			}
		
			if (event.key === 'End' && visibleItems.length) {
				event.preventDefault();
				setActiveResult(visibleItems.length - 1);
				return;
			}
		
			if (event.key === 'Enter') {
				event.preventDefault();
		
				if (activeResultIndex >= 0 && visibleItems[activeResultIndex]) {
					selectItem(visibleItems[activeResultIndex]);
				} else if (visibleItems.length > 0) {
					selectItem(visibleItems[0]);
				}
		
				return;
			}
		
			if (event.key === 'Escape' || event.key === 'Esc') {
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

		renderSelectedItems();

		return {
			clear: function () {
				selectedItems = [];
				input.value = '';

				closeResults();
				renderSelectedItems();
			}
		};
	};

	/* -------- EVENT RELATIONSHIPS -------- */

	/* Initialize single/container event relationship fields */
	api.initEventRelationshipFields = function (config) {
		const eventTypeInputs = document.querySelectorAll(config.eventTypeSelector);
		
		const singleRelationshipBlock    = document.getElementById(config.singleRelationshipBlockId);
		const containerRelationshipBlock = document.getElementById(config.containerRelationshipBlockId);
		const relationshipConfigElement  = document.getElementById(config.configElementId);

		let relationshipConfig = {};

		if (relationshipConfigElement) {
			try {
				relationshipConfig = JSON.parse(relationshipConfigElement.textContent) || {};
			} catch (error) {
				relationshipConfig = {};
			}
		}

		/* Return the currently selected Event Type control */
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
				rootId:						elements.rootId,
				inputId:					elements.inputId,
				resultsId:					elements.resultsId,
				selectedContainerId:		elements.selectedContainerId,
				hiddenInputsContainerId:	elements.hiddenInputsContainerId,
				hiddenInputName:			elements.hiddenInputName,

				endpoint:	relationshipConfig.endpoint || '',
				nonce:		relationshipConfig.nonce || '',

				role:				settings.role,
				multiple:			settings.multiple,
				selectedItems:		Array.isArray(settings.selectedItems) ? settings.selectedItems : [],
				currentEventId:		relationshipConfig.current_event_id || 0,
				getEventTypeSlug:	getSelectedEventTypeSlug,

				hiddenClass: config.hiddenClass,

				onSelectionChange: typeof settings.onSelectionChange === 'function' ? settings.onSelectionChange : null
			});
		}

		const containerAutocomplete = createRelationshipAutocomplete({
			elements: config.containerAutocomplete,
			role: 'container',
			multiple: false,
			selectedItems: relationshipConfig.selected_container_items,
			onSelectionChange: config.onContainerSelectionChange
		});

		const containedEventsAutocomplete = createRelationshipAutocomplete({
			elements: config.containedAutocomplete,
			role: 'contained',
			multiple: true,
			selectedItems: relationshipConfig.selected_contained_items,
			onSelectionChange: config.onContainedSelectionChange
		});

		/* Update fields after an Event Type change */
		function updateRelationshipFields(clearSelections = false) {
			const eventTypeRole = getSelectedEventTypeRole();
			const isSingleEvent = eventTypeRole === 'single';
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

			if (containerAutocomplete) {
				containerAutocomplete.clear();
			}

			if (containedEventsAutocomplete) {
				containedEventsAutocomplete.clear();
			}
		}

		eventTypeInputs.forEach(function (input) {
			input.addEventListener('change', function () {
				updateRelationshipFields(true);
			});
		});

		updateRelationshipFields(false);
	};

	/* -------- SPEAKER PRESENCE DATES -------- */

	/* Initialize validation rules for repeatable Speaker presence dates */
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
			const endDate = block.querySelector(endSelector);

			if (!startDate || !endDate) {
				return;
			}

			if (!startDate.value) {
				endDate.removeAttribute('min');

				return;
			}

			endDate.min = startDate.value;

			if (prefillEndDate === true && !endDate.value) {
				setDateTimeValue(endDate, startDate.value);

				return;
			}

			if (endDate.value && endDate.value < startDate.value) {
				setDateTimeValue(endDate, startDate.value);
			}
		}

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
