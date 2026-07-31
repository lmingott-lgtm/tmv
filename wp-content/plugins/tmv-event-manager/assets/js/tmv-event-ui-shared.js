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

	/* Return the day after a YYYY-MM-DD date string */
	api.getNextDate = function (dateString) {
		if (!/^\d{4}-\d{2}-\d{2}$/.test(dateString)) {
		    return '';
		}
		
		const parts = dateString.split('-');

		const year  = parseInt(parts[0], 10);
		const month = parseInt(parts[1], 10) - 1;
		const day   = parseInt(parts[2], 10);

		const date = new Date(year, month, day);
		date.setDate(date.getDate() + 1);

		const nextYear  = date.getFullYear();
		const nextMonth = String(date.getMonth() + 1).padStart(2, '0');
		const nextDay   = String(date.getDate()).padStart(2, '0');

		return `${nextYear}-${nextMonth}-${nextDay}`;
	};

	/* Return the time immediately after a HH:MM time string */
	api.addOneMinute = function (timeString) {
		if (!/^\d{2}:\d{2}$/.test(timeString)) {
		    return '';
		}
		
		const parts = timeString.split(':');

		const hours   = parseInt(parts[0], 10);
		const minutes = parseInt(parts[1], 10);

		const totalMinutes = (hours * 60) + minutes + 1;

		if (totalMinutes >= 24 * 60) {
			return '';
		}

		const nextHours   = String(Math.floor(totalMinutes / 60)).padStart(2, '0');
		const nextMinutes = String(totalMinutes % 60).padStart(2, '0');

		return `${nextHours}:${nextMinutes}`;
	};

	/* Initialize shared date/time visibility and validation rules */
	api.initDateTimeRules = function (config) {
		const startDate			= document.getElementById(config.startDateId);
		const endDate			= document.getElementById(config.endDateId);
		const multiDayCheckbox	= document.getElementById(config.multiDayCheckboxId);
		const timeCheckbox		= document.getElementById(config.timeCheckboxId);
		const endDateBlock		= document.getElementById(config.endDateBlockId);
		const timeBlock			= document.getElementById(config.timeBlockId);
		const startTime			= document.getElementById(config.startTimeId);
		const endTime			= document.getElementById(config.endTimeId);

		const hiddenClass = config.hiddenClass || 'tmv-hidden';
		const singleDayEndTimeError = config.singleDayEndTimeError || 'For a single-day event, start time cannot be 23:59.';

		/* Update end-date visibility and minimum value */
		function updateEndDateVisibility() {
			if (!startDate || !endDate || !multiDayCheckbox || !endDateBlock) {
				return;
			}

			const isMultiDay = multiDayCheckbox.checked;

			endDateBlock.classList.toggle(hiddenClass, !isMultiDay);
			endDate.required = isMultiDay;

			if (!isMultiDay) {
				endDate.value = '';
				endDate.min = '';
				return;
			}

			if (!startDate.value) {
				endDate.min = '';
				return;
			}

			const minEndDate = api.getNextDate(startDate.value);

			endDate.min = minEndDate;

			if (!endDate.value || endDate.value < minEndDate) {
				endDate.value = minEndDate;
			}
		}

		/* Update time-field visibility and requirements */
		function updateTimeVisibility() {
			if (!timeCheckbox || !timeBlock || !startTime || !endTime) {
				return;
			}

			const hasTime = timeCheckbox.checked;

			timeBlock.classList.toggle(hiddenClass, !hasTime);

			startTime.required = hasTime;
			endTime.required = hasTime;

			if (!hasTime) {
				startTime.value = '';
				endTime.value = '';
				endTime.removeAttribute('min');
				endTime.setCustomValidity('');
			}
		}

		/* Validate the end time for a single-day event */
		function validateEndTime() {
			if (!multiDayCheckbox || !timeCheckbox || !startTime || !endTime) {
				return;
			}

			endTime.setCustomValidity('');
			endTime.removeAttribute('min');

			if (!timeCheckbox.checked || multiDayCheckbox.checked || !startTime.value) {
				return;
			}

			const minEndTime = api.addOneMinute(startTime.value);

			if (minEndTime === '') {
				endTime.value = '';
				endTime.setCustomValidity(singleDayEndTimeError);
				return;
			}

			endTime.min = minEndTime;

			if (!endTime.value || endTime.value < minEndTime) {
				endTime.value = minEndTime;
			}
		}

		/* Apply all date and time visibility and validation rules */
		function updateAllDateTimeRules() {
			updateEndDateVisibility();
			updateTimeVisibility();
			validateEndTime();
		}

		if (multiDayCheckbox) {
			multiDayCheckbox.addEventListener('change', updateAllDateTimeRules);
		}

		if (timeCheckbox) {
			timeCheckbox.addEventListener('change', updateAllDateTimeRules);
		}

		if (startDate) {
			startDate.addEventListener('change', updateAllDateTimeRules);
		}

		if (endDate) {
			endDate.addEventListener('change', updateAllDateTimeRules);
		}

		if (startTime) {
			startTime.addEventListener('change', updateAllDateTimeRules);
			startTime.addEventListener('input', updateAllDateTimeRules);
		}

		if (endTime) {
			endTime.addEventListener('change', validateEndTime);
			endTime.addEventListener('input', validateEndTime);
		}

		updateAllDateTimeRules();
	};

	/* -------- RELATIONSHIP DATE AND TIME VALIDATION -------- */

	/* Restrict an event date/time range using selected related events */
	api.initRelationshipDateTimeRestrictions = function (config) {
		const startDate			= document.getElementById(config.startDateId);
		const endDate			= document.getElementById(config.endDateId);
		const startTime			= document.getElementById(config.startTimeId);
		const endTime			= document.getElementById(config.endTimeId);
		const multiDayCheckbox	= document.getElementById(config.multiDayCheckboxId);
		const timeCheckbox		= document.getElementById(config.timeCheckboxId);

		if (!startDate || !endDate || !startTime || !endTime || !multiDayCheckbox || !timeCheckbox) {
			return null;
		}

		const singleErrorMessage = config.singleErrorMessage || 'The single event must take place entirely within the selected container event.';
		const containerErrorMessage = config.containerErrorMessage || 'The container event must include the complete date and time range of all selected contained events.';

		let selectedContainerItems = [];
		let selectedContainedItems = [];

		/* Return YYYY-MM-DD from YYYY-MM-DDTHH:MM */
		function getDatePart(datetime) {
			return typeof datetime === 'string'
				&& datetime.length >= 10 ? datetime.substring(0, 10) : '';
		}

		/* Return HH:MM from YYYY-MM-DDTHH:MM */
		function getTimePart(datetime) {
			return typeof datetime === 'string'
				&& datetime.length >= 16 ? datetime.substring(11, 16) : '';
		}

		/* Return one complete local datetime from current form fields */
		function getCurrentRange() {
			const currentStartDate = startDate.value;

			if (!currentStartDate) {
				return {
					start: '',
					end: '',
				};
			}

			const currentEndDate = multiDayCheckbox.checked ? endDate.value : currentStartDate;

			if (!currentEndDate) {
				return {
					start: '',
					end: '',
				};
			}

			const currentStartTime = timeCheckbox.checked ? startTime.value : '00:00';
			const currentEndTime   = timeCheckbox.checked ? endTime.value : '23:59';

			if (!currentStartTime || !currentEndTime) {
				return {
					start: '',
					end: '',
				};
			}

			return {
				start: currentStartDate + 'T' + currentStartTime,
				end: currentEndDate + 'T' + currentEndTime,
			};
		}

		/* Return the date and time range stored on a related event */
		function getItemRange(item) {
			if (!item || !item.datetime || typeof item.datetime !== 'object') {
				return {
					start: '',
					end: '',
				};
			}

			return {
				start: typeof item.datetime.start === 'string' ? item.datetime.start : '',
				end: typeof item.datetime.end === 'string' ? item.datetime.end : '',
			};
		}

		/* Clear relationship-based field limits and validation messages */
		function clearLimits() {
			startDate.removeAttribute('min');
			startDate.removeAttribute('max');

			endDate.removeAttribute('max');

			startTime.removeAttribute('min');
			startTime.removeAttribute('max');

			endTime.removeAttribute('max');

			startDate.setCustomValidity('');
			endDate.setCustomValidity('');
			startTime.setCustomValidity('');
			endTime.setCustomValidity('');
		}

		/* Apply the selected container limits to a single event */
		function applySingleLimits(containerRange) {
			const containerStartDate = getDatePart(containerRange.start);
			const containerEndDate = getDatePart(containerRange.end);
			const containerStartTime = getTimePart(containerRange.start);
			const containerEndTime = getTimePart(containerRange.end);

			if (!containerStartDate || !containerEndDate) {
				return;
			}

			startDate.min = containerStartDate;
			startDate.max = containerEndDate;
			endDate.max = containerEndDate;

			if (timeCheckbox.checked && startDate.value === containerStartDate && containerStartTime) {
				startTime.min = containerStartTime;
			}

			if (timeCheckbox.checked
				&& (multiDayCheckbox.checked ? endDate.value : startDate.value) === containerEndDate
				&& containerEndTime
			) {
				endTime.max = containerEndTime;
			}
		}

		/* Apply contained-event limits to a container event */
		function applyContainerLimits(containedRanges) {
			const validRanges = containedRanges.filter(function (range) {
				return range.start && range.end;
			});

			if (!validRanges.length) {
				return;
			}

			const earliestStart =
				validRanges.map(function (range) {
					return range.start;
				})
				.sort()[0];

			const latestEnd =
				validRanges.map(function (range) {
					return range.end;
				})
				.sort()
				.slice(-1)[0];

			const earliestStartDate = getDatePart(earliestStart);
			const latestEndDate = getDatePart(latestEnd);

			if (earliestStartDate) {
				startDate.max = earliestStartDate;
			}

			if (timeCheckbox.checked && startDate.value === earliestStartDate) {
				const earliestStartTime = getTimePart(earliestStart);

				if (earliestStartTime) {
					startTime.max = earliestStartTime;
				}
			}

			const currentEndDate = multiDayCheckbox.checked ? endDate.value : startDate.value;

			if (timeCheckbox.checked && currentEndDate === latestEndDate) {
				const latestEndTime = getTimePart(latestEnd);

				if (latestEndTime) {
					endTime.min = latestEndTime;
				}
			}
		}

		/* Check whether the current event fits its selected container */
		function validateSingleRelationship(currentRange) {
			if (!selectedContainerItems.length) {
				return true;
			}

			const containerRange = getItemRange(selectedContainerItems[0]);

			if (!currentRange.start || !currentRange.end || !containerRange.start || !containerRange.end) {
				return true;
			}

			return (currentRange.start >= containerRange.start && currentRange.end <= containerRange.end);
		}

		/* Apply field-level messages for an invalid single/container range */
		function applySingleValidationMessages(currentRange, containerRange) {
			if (!currentRange.start || !currentRange.end || !containerRange.start || !containerRange.end) {
				return;
			}

			const currentStartDate   = getDatePart(currentRange.start);
			const currentEndDate     = getDatePart(currentRange.end);
			const containerStartDate = getDatePart(containerRange.start);
			const containerEndDate   = getDatePart(containerRange.end);

			const currentStartTime   = getTimePart(currentRange.start);
			const currentEndTime     = getTimePart(currentRange.end);
			const containerStartTime = getTimePart(containerRange.start);
			const containerEndTime   = getTimePart(containerRange.end);

			if (currentStartDate < containerStartDate || currentStartDate > containerEndDate) {
				startDate.setCustomValidity(singleErrorMessage);
			}

			if (currentEndDate < containerStartDate || currentEndDate > containerEndDate) {
				endDate.setCustomValidity(singleErrorMessage);
			}
					
			if (timeCheckbox.checked && currentStartDate === containerStartDate && containerStartTime && currentStartTime < containerStartTime) {
				startTime.min = containerStartTime;
			}

			if (timeCheckbox.checked && currentEndDate === containerEndDate && containerEndTime && currentEndTime > containerEndTime) {
				endTime.max = containerEndTime;
			}
		}

		/* Check whether all selected contained events fit the current range */
		function validateContainerRelationship(currentRange) {
			if (!selectedContainedItems.length) {
				return true;
			}

			if (!currentRange.start || !currentRange.end) {
				return true;
			}

			return selectedContainedItems.every(
				function (item) {
					const range = getItemRange(item);

					if (!range.start || !range.end) {
						return true;
					}

					return (range.start >= currentRange.start && range.end <= currentRange.end);
				}
			);
		}

		/* Recalculate relationship-based limits and validation */
		function updateRestrictions() {
			clearLimits();

			const currentRange = getCurrentRange();

			if (selectedContainerItems.length) {
				const containerRange = getItemRange(selectedContainerItems[0]);

				applySingleLimits(containerRange);

				if (!validateSingleRelationship(currentRange)) {
					applySingleValidationMessages(currentRange, containerRange);
				}

				return;
			}

			if (selectedContainedItems.length) {
				const containedRanges = selectedContainedItems.map(getItemRange);

				applyContainerLimits(containedRanges);

				if (!validateContainerRelationship(currentRange)) {
					startDate.setCustomValidity(containerErrorMessage);
					endDate.setCustomValidity(containerErrorMessage);
				}
			}
		}

		[
			startDate,
			endDate,
			startTime,
			endTime,
			multiDayCheckbox,
			timeCheckbox
		].forEach(function (field) {
			field.addEventListener('change', updateRestrictions);

			if (field === startTime || field === endTime) {
				field.addEventListener('input', updateRestrictions);
			}
		});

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

	/* Validate multiple current occurrences against selected related events */
	api.initMultipleOccurrenceRelationshipRestrictions = function (config) {
		const container = document.getElementById(config.containerId);
	
		if (!container) {
			return null;
		}
	
		const blockSelector = config.blockSelector;
		const singleErrorMessage = config.singleErrorMessage || 'Every occurrence of the single event must take place entirely within one occurrence of the selected container event.';
		const containerErrorMessage = config.containerErrorMessage || 'Every occurrence of each contained event must take place entirely within one occurrence of the container event.';
	
		let selectedContainerItems = [];
		let selectedContainedItems = [];
	
		/* Return the complete range represented by one occurrence block. */
		function getBlockRange(block) {
			const startDate = block.querySelector('input[name$="[date_start]"]');
			const endDate   = block.querySelector('input[name$="[date_end]"]');
			const startTime = block.querySelector('input[name$="[time_start]"]');
			const endTime = block.querySelector('input[name$="[time_end]"]');
			const multiDayCheckbox = block.querySelector('input[name$="[is_multi_day]"]');
			const timeCheckbox = block.querySelector('input[name$="[has_time]"]');
	
			if (!startDate || !endDate || !startTime || !endTime || !multiDayCheckbox || !timeCheckbox || !startDate.value) {
				return null;
			}
	
			const finalEndDate = multiDayCheckbox.checked ? endDate.value : startDate.value;
	
			if (!finalEndDate) {
				return null;
			}
	
			const finalStartTime = timeCheckbox.checked ? startTime.value : '00:00';
			const finalEndTime = timeCheckbox.checked ? endTime.value : '23:59';
	
			if (!finalStartTime || !finalEndTime) {
				return null;
			}
	
			return {
				start: startDate.value + 'T' + finalStartTime,
				end: finalEndDate + 'T' + finalEndTime,
				fields: [startDate, endDate, startTime, endTime]
			};
		}
	
		/* Return all valid occurrences currently entered in the form */
		function getCurrentOccurrences() {
			return Array.from(
				container.querySelectorAll(blockSelector)
			)
				.map(getBlockRange)
				.filter(Boolean);
		}
	
		/* Return normalized occurrences from one related event */
		function getItemOccurrences(item) {
			if (item && Array.isArray(item.occurrences) && item.occurrences.length) {
				return item.occurrences.filter(function (occurrence) {
					return occurrence && occurrence.start && occurrence.end;
				});
			}
	
			if (item && item.datetime && item.datetime.start && item.datetime.end) {
				return [
					{
						start: item.datetime.start,
						end: item.datetime.end
					}
				];
			}
	
			return [];
		}
	
		/* Check whether one range fully contains another */
		function rangeContains(containerRange, childRange) {
			return Boolean(
				containerRange
				&& childRange
				&& containerRange.start
				&& containerRange.end
				&& childRange.start
				&& childRange.end
				&& containerRange.start <= childRange.start
				&& containerRange.end >= childRange.end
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
			container.querySelectorAll(blockSelector).forEach(function (block) {
				[
					'input[name$="[date_start]"]',
					'input[name$="[date_end]"]',
					'input[name$="[time_start]"]',
					'input[name$="[time_end]"]'
				].forEach(function (selector) {
					const field = block.querySelector(selector);
	
					if (field) {
						field.setCustomValidity('');
					}
				});
			});
		}
	
		/* Apply one validation message to all fields of an occurrence */
		function setOccurrenceError(occurrence, message) {
			occurrence.fields.forEach(function (field) {
				if (field) {
					field.setCustomValidity(message);
				}
			});
		}
	
		/* Recalculate relationship-based limits and validation */
		function updateRestrictions() {
			clearValidation();
	
			const currentOccurrences = getCurrentOccurrences();
	
			if (!currentOccurrences.length) {
				return;
			}
	
			if (selectedContainerItems.length) {
				const containerOccurrences = getItemOccurrences(selectedContainerItems[0]);
	
				currentOccurrences.forEach(function (occurrence) {
					if (!occurrenceFitsRanges(occurrence, containerOccurrences)) {
						setOccurrenceError(occurrence, singleErrorMessage);
					}
				});
	
				return;
			}
	
			if (!selectedContainedItems.length) {
				return;
			}
	
			const containedOccurrences = selectedContainedItems.flatMap(getItemOccurrences);
			const allContainedOccurrencesFit = containedOccurrences.every(function (occurrence) {
				return occurrenceFitsRanges(occurrence, currentOccurrences);
			});
	
			if (!allContainedOccurrencesFit) {
				currentOccurrences.forEach(function (occurrence) {
					setOccurrenceError(occurrence, containerErrorMessage);
				});
			}
		}
	
		/* Initialize listeners that refresh occurrence restrictions */
		function initializeFieldListeners() {
			container.addEventListener('input', function (event) {
				if (event.target.matches('input[type="date"], input[type="time"]')) {
					updateRestrictions();
				}
			});
	
			container.addEventListener('change', function (event) {
				if (event.target.matches('input[type="date"], input[type="time"], input[type="checkbox"]')) {
					updateRestrictions();
				}
			});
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
	
		/* Return the repeatable blocks currently present */
		function getBlocks() {
			return Array.from(container.querySelectorAll(config.blockSelector));
		}
	
		/* Reindex repeatable fields and labels after structural changes */
		function renumberBlocks() {
			getBlocks().forEach(function (block, index) {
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
	
			block.dataset.tmvOccurrenceInitialised = 'true';
	
			const startDate = block.querySelector('input[name$="[date_start]"]');
			const endDate	= block.querySelector('input[name$="[date_end]"]');
			const startTime	= block.querySelector('input[name$="[time_start]"]');
			const endTime	= block.querySelector('input[name$="[time_end]"]');
			const multiDay	= block.querySelector('input[name$="[is_multi_day]"]');
			const hasTime	= block.querySelector('input[name$="[has_time]"]');
		
			const endDateBlock 	= block.querySelector('[data-tmv-occurrence-end-date]');
			const timeBlock		= block.querySelector('[data-tmv-occurrence-time-block]');
	
			if (!startDate || !endDate || !startTime || !endTime || !multiDay || !hasTime || !endDateBlock || !timeBlock) {
				return;
			}
	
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
	
				if (!isMultiDay && startTime.value) {
					const minimumEndTime = api.addOneMinute(startTime.value);
	
					if (!minimumEndTime) {
						endTime.value = '';
						startTime.setCustomValidity('For a single-day occurrence, start time cannot be 23:59.');
						return;
					}
	
					endTime.min = minimumEndTime;
	
					if (!endTime.value || endTime.value < minimumEndTime) {
						endTime.value = minimumEndTime;
					}
				}
			}
	
			[
				startDate,
				endDate,
				startTime,
				endTime,
				multiDay,
				hasTime
			].forEach(function (field) {
				field.addEventListener('change', updateRules);
			});
	
			startTime.addEventListener('input', updateRules);
			endTime.addEventListener('input', updateRules);
	
			updateRules();
		}
	
		/* Refresh numbering, listeners and controls for all occurrence blocks */
		function refresh() {
			renumberBlocks();
			getBlocks().forEach(initialiseBlock);
			updateRemoveButtons();
			updateAddButton();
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
			refresh();
		}
	
		return {
			refresh: refresh,
			getBlocks: getBlocks
		};
	};
	
	/* Initialise a repeatable group with add/remove buttons and automatic reindexing */
	api.initRepeatableGroup = function (config) {
		const container = document.getElementById(config.containerId);
		const addButton = document.getElementById(config.addButtonId);
		const template = document.getElementById(config.templateId);

		const insertPosition = config.insertPosition || 'beforeend';
		const ensureOne = Boolean(config.ensureOne);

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

		/* Reindex repeatable fields and labels after structural changes */
		function renumberBlocks() {
			getBlocks().forEach(function (block, index) {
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

		/* Update repeatable-group add-button availability */
		function updateAddButtonState() {
			if (!config.maxItems) {
			    return;
			}
			
			addButton.style.display = getCount() >= config.maxItems ? 'none' : '';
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
			renumberBlocks();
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
			renumberBlocks();
			updateAddButtonState();
		});

		if (ensureOne && getCount() === 0) {
			addBlock();
		} else {
			renumberBlocks();
		}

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

			counter.textContent = field.value.length + ' / ' + maxLength + ' characters';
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

		/* Return the visible label of one event */
		function getItemLabel(item) {
			const title = item.title || '';
			const eventTypeName = item.event_type_name || '';

			return eventTypeName ? title + ' – ' + eventTypeName : title;
		}

		/* Close and clear the result list */
		function closeResults() {
			visibleItems = [];

			results.innerHTML = '';
			results.classList.add(hiddenClass);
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
				removeButton.setAttribute('aria-label', 'Remove event');
		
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

			visibleItems.forEach(function (item) {
				const button = document.createElement('button');

				button.type = 'button';
				button.className = 'tmv-autocomplete-result';
				button.textContent = getItemLabel(item);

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
					throw new Error('Event suggestions could not be loaded.');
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
			if (event.key === 'Enter') {
				event.preventDefault();
				if (visibleItems.length > 0) {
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
