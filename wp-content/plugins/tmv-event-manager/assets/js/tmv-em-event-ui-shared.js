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

	/* Initialize URL synchronization for a taxonomy-filter form */
	api.initUrlSyncedFilters = function (config) {
		const form = typeof config.form === 'string' ? document.querySelector(config.form) : config.form;
	
		if (!form) {
			return null;
		}
	
		const filters = Array.isArray(config.filters) ? config.filters : [];
	
		const managedParameters = filters.map(function (filter) {
			return filter.parameter;
		}).filter(Boolean);
	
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
	
		/* Remove all managed filter parameters from the URL */
		function clear(extraParameters = []) {
			const url = new URL(window.location.href);
	
			managedParameters.concat(extraParameters).forEach(function (parameter) {
				url.searchParams.delete(parameter);
			});
	
			window.history.replaceState({}, '', url.pathname + url.search + url.hash);
		}
	
		restore();
	
		return {
			form: form,
			restore: restore,
			update: update,
			clear: clear
		};
	};
	
	/* -------- DATE AND TIME UTILITIES -------- */

	/* Initialize placeholder styling for date and time inputs */
	api.initDateTimePlaceholders = function (container = document) {
		
		/* Update placeholder styling for a date or time field */
		function updateField(field) {
			field.classList.toggle('tmv-placeholder', !field.value);
		}
	
		/* Initialize placeholder behaviour for one date or time field */
		function initialiseField(field) {
			if (field.dataset.tmvPlaceholderInitialised === 'true') {
				return;
			}
	
			field.dataset.tmvPlaceholderInitialised = 'true';
	
			field.addEventListener('input', function () {
				updateField(field);
			});
	
			field.addEventListener('change', function () {
				updateField(field);
			});
	
			field.addEventListener('focus', function () {
				updateField(field);
			});
	
			field.addEventListener('blur', function () {
				updateField(field);
			});
	
			updateField(field);
		}
	
		container.querySelectorAll('input[type="date"], input[type="time"]').forEach(initialiseField);
	
		const observer = new MutationObserver(function (mutations) {
			mutations.forEach(function (mutation) {
				mutation.addedNodes.forEach(function (node) {
					if (!(node instanceof Element)) {
						return;
					}
	
					if (node.matches('input[type="date"], input[type="time"]')) {
						initialiseField(node);
					}
	
					node.querySelectorAll('input[type="date"], input[type="time"]').forEach(initialiseField);
				});
			});
		});
	
		observer.observe(container, {childList: true, subtree: true});
	};

	/* Parse a UTC MySQL datetime */
	api.parseUtcDatetime = function (value) {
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
	api.formatDateOnly = function (date) {
		if (!(date instanceof Date)) {
			return '';
		}

		return date.toLocaleDateString('en-GB', {
			weekday: 'long',
			day: '2-digit',
			month: 'long',
			year: 'numeric'
		});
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
	api.getNextDate = function (dateString) {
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
	};

	/* Return the time immediately after an exact HH:MM value */
	api.addOneMinute = function (timeString) {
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
	};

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
			if (item && Array.isArray(item.occurrences) && item.occurrences.length) {
				return item.occurrences.map(normalizeRelatedOccurrence).filter(Boolean);
			}
	
			if (item && item.datetime && typeof item.datetime === 'object') {
				const occurrence = normalizeRelatedOccurrence(item.datetime);
	
				return occurrence ? [occurrence] : [];
			}
	
			return [];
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
	
			if (field) {
				field.setCustomValidity(message);
			}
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
		function getViolationField(occurrence, allowedRanges) {
			if (!allowedRanges.length) {
				return getStartFieldName(occurrence);
			}
	
			const earliestStart = Math.min(...allowedRanges.map(function (range) {
				return range.start;
			}));
	
			const latestEnd = Math.max(...allowedRanges.map(function (range) {
					return range.end;
			}));
	
			if (occurrence.start < earliestStart) {
				return getStartFieldName(occurrence);
			}
	
			if (occurrence.end > latestEnd) {
				return getEndFieldName(occurrence);
			}
	
			return getStartFieldName(occurrence);
		}
	
		/* Apply container errors to the relevant current occurrence */
		function applyContainedOccurrenceError(containedOccurrence, currentOccurrences) {
			if (!currentOccurrences.length) {
				return;
			}
	
			const orderedOccurrences = currentOccurrences.slice().sort(function (first, second) {
				return first.start - second.start;
			});
	
			const firstOccurrence = orderedOccurrences[0];
	
			const lastOccurrence = orderedOccurrences[orderedOccurrences.length - 1];
	
			if (containedOccurrence.start < firstOccurrence.start) {
				setOccurrenceError(firstOccurrence, containerErrorMessage, getStartFieldName(firstOccurrence));
	
				return;
			}
	
			if (containedOccurrence.end > lastOccurrence.end) {
				setOccurrenceError(lastOccurrence, containerErrorMessage, getEndFieldName(lastOccurrence));
	
				return;
			}
	
			const followingOccurrence = orderedOccurrences.find(function (occurrence) {
				return occurrence.start > containedOccurrence.start;
			});
	
			const target = followingOccurrence || firstOccurrence;
	
			setOccurrenceError(target, containerErrorMessage, getStartFieldName(target));
		}
	
		/* Recalculate relationship-based validation */
		function updateRestrictions() {
			clearValidation();
	
			const currentOccurrences = getCurrentOccurrences();
	
			if (!currentOccurrences.length) {
				return;
			}
	
			if (selectedContainerItems.length) {
				const containerOccurrences = getItemOccurrences(selectedContainerItems[0]);
	
				if (!containerOccurrences.length) {
					return;
				}
	
				currentOccurrences.forEach(
					function (occurrence) {
						if (occurrenceFitsRanges(occurrence, containerOccurrences)) {
							return;
						}
	
						setOccurrenceError(occurrence, singleErrorMessage, getViolationField(occurrence, containerOccurrences));
					}
				);
	
				return;
			}
	
			if (!selectedContainedItems.length) {
				return;
			}
	
			const containedOccurrences = selectedContainedItems.flatMap(getItemOccurrences);
	
			if (!containedOccurrences.length) {
				return;
			}
	
			containedOccurrences.forEach(function (containedOccurrence) {
				if (occurrenceFitsRanges(containedOccurrence, currentOccurrences)) {
					return;
				}
	
				applyContainedOccurrenceError(containedOccurrence, currentOccurrences);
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
	api.updateSelectPlaceholder = function (select) {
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
				api.updateSelectPlaceholder(select);
			});
		});

		api.updateSelectPlaceholder(select);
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

			const showVenue  = format === 'in-person' || format === 'hybrid';
			const showOnline = format === 'online' || format === 'hybrid';

			setVisible(venueFields, showVenue);
			setVisible(onlineFields, showOnline);

			if (venueRequiredField) {
				venueRequiredField.required = showVenue;
			}
		}

		formatInputs.forEach(function (input) {
			input.addEventListener('change', toggleFormatDependentFields);
		});

		toggleFormatDependentFields();

		return {
			getSelectedFormatSlug: getSelectedFormatSlug,
			update: toggleFormatDependentFields
		};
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

			api.updateSelectPlaceholder(select);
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

			api.updateSelectPlaceholder(select);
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

		/* Update venue field visibility, requirements and available options */
		function updateVenueFields(restoreStoredValues) {
			const venue = venueSelect.value;
			const isKnownVenue = Object.prototype.hasOwnProperty.call(venueData, venue);
			const isOtherVenue = venue === 'other';

			api.updateSelectPlaceholder(venueSelect);

			knownVenueFields.classList.toggle(hiddenClass, !isKnownVenue);
			otherVenueFields.classList.toggle(hiddenClass, !isOtherVenue);

			if (customVenueName) {
				const venueFieldsVisible = !venueFields || !venueFields.classList.contains(hiddenClass);
				const requireCustomVenue = isOtherVenue && venueFieldsVisible;

				customVenueName.required = requireCustomVenue;
				customVenueName.disabled = !requireCustomVenue;

				if (!requireCustomVenue) {
					customVenueName.value = '';
					customVenueName.setCustomValidity('');
				}
			}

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

		[venueSelect, buildingSelect, roomSelect].forEach(api.initSelectPlaceholder);

		if (venueSelect.value) {
			updateVenueFields(true);
		} else {
			preselectVenueFromInstitution();
			updateVenueFields(false);
		}

		return {
			update: updateVenueFields
		};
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

	/* Return a Date object from either a Date or UTC string */
	api.getEventDate = function (value) {
		if (value instanceof Date) {
			return value;
		}
	
		return api.parseUtcDatetime(value);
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

	/* -------- REPEATABLE FORM GROUPS -------- */

	/* Reindex the fields, ids and labels of a set of repeatable blocks */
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

	/* Initialize a repeatable collection of event occurrences */
	api.initOccurrenceGroup = function (config) {
		const container = document.getElementById(config.containerId);
		const addButton = document.getElementById(config.addButtonId);
		const template  = document.getElementById(config.templateId);
	
		if (!container || !addButton || !template) {
			return null;
		}
	
		const hiddenClass = config.hiddenClass || 'tmv-hidden';
		const maxItems = Number(config.maxItems) || 50;

		/* Notify dependent components that occurrence blocks changed */
		function notifyOccurrenceChange() {
			container.dispatchEvent(new CustomEvent('tmv:occurrences-changed', {bubbles: false}));
		}
	
		/* Return the repeatable blocks currently present */
		function getBlocks() {
			return Array.from(container.querySelectorAll(config.blockSelector));
		}
	
		/* Update occurrence removal-button availability */
		function updateRemoveButtons() {
			const blocks = getBlocks();
			const disableRemoval = blocks.length <= 1;
		
			blocks.forEach(function (block) {
				const button = block.querySelector(config.removeSelector);
		
				if (!button) {
					return;
				}
		
				button.disabled = disableRemoval;
				button.classList.toggle(hiddenClass, disableRemoval);
			});
		}
	
		/* Update occurrence add-button visibility */
		function updateAddButton() {
			addButton.hidden = getBlocks().length >= maxItems;
		}
	
		/* Initialize date and time rules for one occurrence block */
		function initialiseBlock(block) {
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
	
			/* Apply the rules for one occurrence block */
			function updateRules() {
				const isMultiDay = multiDay.checked;
				const specifiesTime = hasTime.checked;
	
				endDateBlock.classList.toggle(hiddenClass, !isMultiDay);
	
				endDate.required = isMultiDay;
	
				if (isMultiDay && startDate.value) {
					const minimumEndDate = api.getNextDate(startDate.value);
	
					endDate.min = minimumEndDate;
	
					if (!endDate.value || endDate.value < minimumEndDate) {
						endDate.value = minimumEndDate;
					}
				} else {
					endDate.value = '';
					endDate.removeAttribute('min');
				}
	
				timeBlock.classList.toggle(hiddenClass, !specifiesTime);
	
				startTime.required = specifiesTime;
				endTime.required = specifiesTime;
	
				startTime.setCustomValidity('');
				endTime.setCustomValidity('');
				endTime.removeAttribute('min');
	
				if (!specifiesTime) {
					startTime.value = '';
					endTime.value = '';
					return;
				}
	
				if (isMultiDay) {
					endTime.removeAttribute('min');
					return;
				}
				
				if (!startTime.value) {
					endTime.removeAttribute('min');
					return;
				}
				
				const minimumEndTime = api.addOneMinute(startTime.value);
				
				if (!minimumEndTime) {
					endTime.value = '';
					startTime.setCustomValidity(tmvEventUIL10n.singleDayLastMinuteError);
				
					return;
				}
				
				endTime.min = minimumEndTime;
				
				if (!endTime.value || endTime.value < minimumEndTime) {
					endTime.value = minimumEndTime;
				}
			}
	
			[startDate, endDate, startTime, endTime, multiDay, hasTime].forEach(function (field) {
				field.addEventListener('change', updateRules);
			});
	
			startTime.addEventListener('input', updateRules);
			endTime.addEventListener('input', updateRules);
	
			updateRules();
		}
	
		/* Refresh numbering, listeners and controls for all occurrence blocks */
		function refresh(notify = true) {
			renumberRepeatableBlocks(getBlocks());
			getBlocks().forEach(initialiseBlock);
			updateRemoveButtons();
			updateAddButton();

			if (notify) {
				notifyOccurrenceChange();
			}
		}
	
		/* Add one repeatable block from its template */
		function addBlock() {
			if (getBlocks().length >= maxItems) {
				return;
			}
	
			const index = getBlocks().length;
			const html = template.innerHTML.replace(/__INDEX__/g, String(index));
	
			container.insertAdjacentHTML('beforeend', html);
	
			refresh();
		}
	
		addButton.addEventListener('click', function (event) {
			event.preventDefault();
			addBlock();
		});
	
		container.addEventListener('click', function (event) {
			const removeButton = event.target.closest(config.removeSelector);
	
			if (!removeButton) {
				return;
			}
	
			event.preventDefault();
	
			if (getBlocks().length <= 1) {
				return;
			}
	
			const block = removeButton.closest(config.blockSelector);
	
			if (block) {
				block.remove();
				refresh();
			}
		});

		api.initDateTimePlaceholders(container);
	
		if (!getBlocks().length) {
			addBlock();
		} else {
			refresh(false);
		}
	
		return {
			refresh: refresh,
			getBlocks: getBlocks
		};
	};
	
	/* Initialize a repeatable group with add/remove buttons and automatic reindexing */
	api.initRepeatableGroup = function (config) {
		const container = document.getElementById(config.containerId);
		const addButton = document.getElementById(config.addButtonId);
		const template = document.getElementById(config.templateId);

		const insertPosition = config.insertPosition || 'beforeend';

		if (!container || !addButton || !template) {
			return;
		}

		/* Return the repeatable blocks currently present */
		function getBlocks() {
			return container.querySelectorAll(config.blockSelector);
		}

		/* Return the number of repeatable blocks */
		function getCount() {
			return getBlocks().length;
		}

		/* Update repeatable-group add-button availability */
		function updateAddButtonState() {
			if (!config.maxItems) {
			    return;
			}
			
			addButton.hidden = getCount() >= config.maxItems;
		}

		/* Add one repeatable block from its template */
		function addBlock() {
			if (!config.maxItems) {
			    return;
			}
			
			if (getCount() >= config.maxItems) {
				return;
			}

			if (!template.innerHTML.trim()) {
				return;
			}

			const html = template.innerHTML.replace(/__INDEX__/g, getCount());

			container.insertAdjacentHTML(insertPosition, html);
			renumberRepeatableBlocks(getBlocks());
			updateAddButtonState();
		}

		addButton.addEventListener('click', function (event) {
			event.preventDefault();
			addBlock();
		});

		container.addEventListener('click', function (event) {
			const removeButton = event.target.closest(config.removeSelector);

			if (!removeButton) {
			    return;
			}

			event.preventDefault();

			const block = event.target.closest(config.blockSelector);

			if (!block) {
				return;
			}

			block.remove();
			renumberRepeatableBlocks(getBlocks());
			updateAddButtonState();
		});

		renumberRepeatableBlocks(getBlocks());
		updateAddButtonState();
	};

	/* -------- CHARACTER COUNTER -------- */

	/* Initialize all character counters using data-tmv-counter-for attributes */
	api.initCharacterCounters = function () {
		const characterCounters = document.querySelectorAll('[data-tmv-counter-for]');

		/* Update one field character counter */
		function updateCharacterCounter(counter) {
			const fieldId = counter.getAttribute('data-tmv-counter-for');
			const field = document.getElementById(fieldId);

			if (!field) {
				return;
			}

			const maxLength = parseInt(field.getAttribute('maxlength'), 10);

			if (!maxLength) {
				return;
			}

			counter.textContent = field.value.length + ' / ' + maxLength + ' ' + tmvEventUIL10n.characters;
		}

		characterCounters.forEach(function (counter) {
			const fieldId = counter.getAttribute('data-tmv-counter-for');
			const field = document.getElementById(fieldId);

			if (!field) {
				return;
			}

			field.addEventListener('input', function () {
				updateCharacterCounter(counter);
			});

			updateCharacterCounter(counter);
		});
	};

	/* -------- EVENT AUTOCOMPLETE -------- */

	/* Initialize a remote event autocomplete */
	api.initRemoteEventAutocomplete = function (config) {
		const input = document.getElementById(config.inputId);
		const results = document.getElementById(config.resultsId);

		const selectedContainer = document.getElementById(config.selectedContainerId);
		const hiddenInputsContainer = document.getElementById(config.hiddenInputsContainerId);

		if (!input || !results || !selectedContainer || !hiddenInputsContainer || !config.endpoint) {
			return null;
		}

		const hiddenClass = config.hiddenClass || 'tmv-hidden';

		const multiple = Boolean(config.multiple);

		let selectedItems = Array.isArray(config.selectedItems) ? config.selectedItems.slice() : [];

		let visibleItems = [];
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

		/* Close and clear the result list */
		function closeResults() {
			visibleItems = [];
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
				label.className = 'tmv-autocomplete-selected-item-label';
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
			const resultButtons = Array.from(results.querySelectorAll('.tmv-autocomplete-result'));
		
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
			});

			results.classList.remove(hiddenClass);

			activeResultIndex = -1;
			setExpanded(true);
		}

		/* Request fuzzy-matched events from the REST API */
		async function loadResults() {
			const searchValue = input.value.trim();
			const eventTypeSlug = typeof config.getEventTypeSlug === 'function' ? config.getEventTypeSlug() : '';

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

				/* Ignore results belonging to an older search value */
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
		
			if (event.key === 'Escape') {
				closeResults();
			}
		});

		/* Close the suggestions when focus leaves the autocomplete field and result list */
		document.addEventListener('click', function (event) {
			const autocompleteRoot = config.rootId ? document.getElementById(config.rootId) : null;

			if (autocompleteRoot && !autocompleteRoot.contains(event.target)) {
				closeResults();
			}
		});

		renderSelectedItems();

		return {
			clear: function () {
				selectedItems = [];
				input.value = '';

				closeResults();
				renderSelectedItems();
			},

			setSelectedItems: function (items) {
				selectedItems = Array.isArray(items) ? items.slice() : [];
				input.value = '';

				closeResults();
				renderSelectedItems();
			},

			getSelectedItems: function () {
				return selectedItems.slice();
			}
		};
	};

	/* -------- EVENT RELATIONSHIPS -------- */

	/* Initialize single/container event relationship fields */
	api.initEventRelationshipFields = function (config) {
		const eventTypeInputs = document.querySelectorAll(config.eventTypeSelector);
		const singleRelationshipBlock = document.getElementById(config.singleRelationshipBlockId);
		const containerRelationshipBlock = document.getElementById(config.containerRelationshipBlockId);
		const relationshipConfigElement = document.getElementById(config.configElementId);

		let relationshipConfig = {
			endpoint: '',
			current_event_id: 0,
			selected_container_items: [],
			selected_contained_items: []
		};

		if (relationshipConfigElement) {
			try {
				relationshipConfig = JSON.parse(relationshipConfigElement.textContent);
			} catch (error) {
				relationshipConfig = {
					endpoint: '',
					current_event_id: 0,
					selected_container_items: [],
					selected_contained_items: []
				};
			}
		}

		/* Return the currently selected Event Type control */
		function getSelectedEventTypeInput() {
			if (config.eventTypeMode === 'select') {
				const select = eventTypeInputs[0];

				if (!select) {
					return null;
				}

				return select.options[select.selectedIndex] || null;
			}

			return Array.from(eventTypeInputs).find(function (input) {
				return input.checked;
			}) || null;
		}

		/* Return the selected Event Type slug */
		function getSelectedEventTypeSlug() {
			const selectedInput = getSelectedEventTypeInput();

			if (!selectedInput) {
				return '';
			}

			return config.eventTypeMode === 'select'
				? selectedInput.dataset.eventTypeSlug || ''
				: selectedInput.dataset.slug || '';
		}

		/* Return the selected Event Type role */
		function getSelectedEventTypeRole() {
			const selectedInput = getSelectedEventTypeInput();

			return selectedInput ? selectedInput.dataset.eventRole || '' : '';
		}

		const containerAutocomplete =
			api.initRemoteEventAutocomplete({
				rootId:		config.containerAutocomplete.rootId,
				inputId:	config.containerAutocomplete.inputId,
				resultsId:	config.containerAutocomplete.resultsId,
				
				selectedContainerId:		config.containerAutocomplete.selectedContainerId,
				hiddenInputsContainerId:	config.containerAutocomplete.hiddenInputsContainerId,
				hiddenInputName:			config.containerAutocomplete.hiddenInputName,
				
				endpoint:	relationshipConfig.endpoint,
				nonce:		relationshipConfig.nonce || '',
				
				role: 'container',
				
				currentEventId:		relationshipConfig.current_event_id,
				getEventTypeSlug:	getSelectedEventTypeSlug,
				selectedItems:		relationshipConfig.selected_container_items,
				
				multiple: false,
				
				hiddenClass: config.hiddenClass,
				
				onSelectionChange: typeof config.onContainerSelectionChange === 'function'
					? config.onContainerSelectionChange
					: null
			});

		const containedEventsAutocomplete =
			api.initRemoteEventAutocomplete({
				rootId:		config.containedAutocomplete.rootId,
				inputId:	config.containedAutocomplete.inputId,
				resultsId:	config.containedAutocomplete.resultsId,
				
				selectedContainerId:		config.containedAutocomplete.selectedContainerId,
				hiddenInputsContainerId:	config.containedAutocomplete.hiddenInputsContainerId,
				hiddenInputName:			config.containedAutocomplete.hiddenInputName,

				endpoint:	relationshipConfig.endpoint,
				nonce:		relationshipConfig.nonce || '',

				role: 'contained',

				currentEventId:		relationshipConfig.current_event_id,
				getEventTypeSlug:	getSelectedEventTypeSlug,
				selectedItems:		relationshipConfig.selected_contained_items,

				multiple: true,

				hiddenClass: config.hiddenClass,

				onSelectionChange: typeof config.onContainedSelectionChange === 'function'
					? config.onContainedSelectionChange
					: null,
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

		return {
			update: updateRelationshipFields,
			containerAutocomplete: containerAutocomplete,
			containedEventsAutocomplete: containedEventsAutocomplete
		};
	};

	/* -------- SPEAKER PRESENCE DATES -------- */

	/* Initialize validation rules for repeatable Speaker presence dates */
	api.initSpeakerPresenceDateRules = function (config) {
		const container = document.getElementById(config.containerId);

		if (!container) {
			return;
		}

		const startSelector = config.startSelector || 'input[name$="[presence_date_start]"]';
		const endSelector   = config.endSelector || 'input[name$="[presence_date_end]"]';
		const blockSelector = config.blockSelector || '.tmv-speaker-block';

		/* Update the valid presence-date range for one speaker */
		function updateDateRange(block) {
			if (!block) {
				return;
			}

			const startDate = block.querySelector(startSelector);
			const endDate = block.querySelector(endSelector);

			if (!startDate || !endDate) {
				return;
			}

			endDate.setCustomValidity('');

			if (!startDate.value) {
				endDate.removeAttribute('min');
				return;
			}

			endDate.min = startDate.value;

			if (endDate.value && endDate.value < startDate.value) {
				endDate.value = startDate.value;
			}
		}

		container.addEventListener('input', function (event) {
			if (!event.target.matches(startSelector) && !event.target.matches(endSelector)) {
				return;
			}

			updateDateRange(event.target.closest(blockSelector));
		});

		container.addEventListener('change', function (event) {
			if (!event.target.matches(startSelector) && !event.target.matches(endSelector)) {
				return;
			}

			updateDateRange(event.target.closest(blockSelector));
		});

		container.querySelectorAll(blockSelector).forEach(function (block) {
			updateDateRange(block);
		});
	};

})(window.TMVEventUI);
