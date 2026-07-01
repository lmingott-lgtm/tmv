window.TMVEventUI = window.TMVEventUI || {};

(function (api) {
	'use strict';

	// Return the day after a YYYY-MM-DD date string
	api.getNextDate = function (dateString) {
		if (!/^\d{4}-\d{2}-\d{2}$/.test(dateString)) {
		    return '';
		}
		
		const parts = dateString.split('-');

		const year = parseInt(parts[0], 10);
		const month = parseInt(parts[1], 10) - 1;
		const day = parseInt(parts[2], 10);

		const date = new Date(year, month, day);
		date.setDate(date.getDate() + 1);

		const nextYear = date.getFullYear();
		const nextMonth = String(date.getMonth() + 1).padStart(2, '0');
		const nextDay = String(date.getDate()).padStart(2, '0');

		return `${nextYear}-${nextMonth}-${nextDay}`;
	};

	// Return the time immediately after a HH:MM time string
	api.addOneMinute = function (timeString) {
		if (!/^\d{2}:\d{2}$/.test(timeString)) {
		    return '';
		}
		
		const parts = timeString.split(':');

		const hours = parseInt(parts[0], 10);
		const minutes = parseInt(parts[1], 10);

		const totalMinutes = (hours * 60) + minutes + 1;

		if (totalMinutes >= 24 * 60) {
			return '';
		}

		const nextHours = String(Math.floor(totalMinutes / 60)).padStart(2, '0');
		const nextMinutes = String(totalMinutes % 60).padStart(2, '0');

		return `${nextHours}:${nextMinutes}`;
	};

	// Initialise shared date/time visibility and validation rules
	api.initDateTimeRules = function (config) {
		const startDate = document.getElementById(config.startDateId);
		const endDate = document.getElementById(config.endDateId);
		const multiDayCheckbox = document.getElementById(config.multiDayCheckboxId);
		const timeCheckbox = document.getElementById(config.timeCheckboxId);
		const endDateBlock = document.getElementById(config.endDateBlockId);
		const timeBlock = document.getElementById(config.timeBlockId);
		const startTime = document.getElementById(config.startTimeId);
		const endTime = document.getElementById(config.endTimeId);

		const hiddenClass = config.hiddenClass || 'tmv-hidden';
		const singleDayEndTimeError = config.singleDayEndTimeError || 'For a single-day event, start time cannot be 23:59.';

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

		function validateEndTime() {
			if (!multiDayCheckbox || !timeCheckbox || !startTime || !endTime) {
				return;
			}

			endTime.setCustomValidity('');
			endTime.removeAttribute('min');

			if (
				!timeCheckbox.checked ||
				multiDayCheckbox.checked ||
				!startTime.value
			) {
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

	// Initialise shared format-dependent Venue/Online field visibility
	api.initFormatToggle = function (config) {
		const formatInputs = document.querySelectorAll(config.inputSelector);
		const venueFields = document.getElementById(config.venueFieldsId);
		const onlineFields = document.getElementById(config.onlineFieldsId);
		const venueRequiredField = config.venueRequiredFieldId
			? document.getElementById(config.venueRequiredFieldId)
			: null;

		const hiddenClass = config.hiddenClass || 'tmv-hidden';

		function getSelectedFormatSlug() {
			const selected = document.querySelector(config.inputSelector + ':checked');

			return selected ? (selected.getAttribute('data-slug') || '') : '';
		}

		function setVisible(element, visible) {
			if (!element) {
				return;
			}

			element.classList.toggle(hiddenClass, !visible);
		}

		function toggleFormatDependentFields() {
			const format = getSelectedFormatSlug();

			const showVenue = format === 'in-person' || format === 'hybrid';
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

	// Initialise placeholder styling for date and time inputs
	api.initDateTimePlaceholders = function (container = document) {
		function updateField(field) {
			field.classList.toggle(
				'tmv-placeholder',
				!field.value
			);
		}
	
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
	
		container
			.querySelectorAll('input[type="date"], input[type="time"]')
			.forEach(initialiseField);
	
		const observer = new MutationObserver(function (mutations) {
			mutations.forEach(function (mutation) {
				mutation.addedNodes.forEach(function (node) {
					if (!(node instanceof Element)) {
						return;
					}
	
					if (node.matches('input[type="date"], input[type="time"]')) {
						initialiseField(node);
					}
	
					node
						.querySelectorAll('input[type="date"], input[type="time"]')
						.forEach(initialiseField);
				});
			});
		});
	
		observer.observe(container, {
			childList: true,
			subtree: true
		});
	};
	
	// Initialise a repeatable group with add/remove buttons and automatic reindexing
	api.initRepeatableGroup = function (config) {
		const container = document.getElementById(config.containerId);
		const addButton = document.getElementById(config.addButtonId);
		const template = document.getElementById(config.templateId);

		const insertPosition = config.insertPosition || 'beforeend';
		const ensureOne = Boolean(config.ensureOne);

		if (!container || !addButton || !template) {
			return;
		}

		function getBlocks() {
			return container.querySelectorAll(config.blockSelector);
		}

		function getCount() {
			return getBlocks().length;
		}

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
			});
		}

		function updateAddButtonState() {
			if (!config.maxItems) {
			    return;
			}
			
			addButton.style.display = getCount() >= config.maxItems ? 'none' : '';
		}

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

	// Initialise all character counters using data-tmv-counter-for attributes
	api.initCharacterCounters = function () {
		const characterCounters = document.querySelectorAll('[data-tmv-counter-for]');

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

	// Initialise validation rules for repeatable Speaker presence dates
	api.initSpeakerPresenceDateRules = function (config) {
		const container = document.getElementById(config.containerId);
	
		if (!container) {
			return;
		}
	
		const startSelector =
			config.startSelector || '.tmv-speaker-presence-date-start';
	
		const endSelector =
			config.endSelector || '.tmv-speaker-presence-date-end';
	
		const blockSelector =
			config.blockSelector || '.tmv-speaker-block';
	
		const errorMessage =
			config.errorMessage ||
			'The final presence date cannot be earlier than the initial presence date.';
	
		function validateBlock(block) {
			if (!block) {
				return true;
			}
	
			const startDate = block.querySelector(startSelector);
			const endDate = block.querySelector(endSelector);
	
			if (!startDate || !endDate) {
				return true;
			}
	
			endDate.setCustomValidity('');
	
			if (startDate.value) {
				endDate.min = startDate.value;
			} else {
				endDate.removeAttribute('min');
			}
	
			if (
				startDate.value &&
				endDate.value &&
				endDate.value < startDate.value
			) {
				endDate.setCustomValidity(errorMessage);
				return false;
			}
	
			return true;
		}
	
		function validateAllBlocks() {
			let firstInvalidField = null;
	
			container.querySelectorAll(blockSelector).forEach(function (block) {
				const isValid = validateBlock(block);
	
				if (!isValid && !firstInvalidField) {
					firstInvalidField = block.querySelector(endSelector);
				}
			});
	
			return firstInvalidField;
		}
	
		container.addEventListener('input', function (event) {
			if (
				!event.target.matches(startSelector) &&
				!event.target.matches(endSelector)
			) {
				return;
			}
	
			validateBlock(event.target.closest(blockSelector));
		});
	
		container.addEventListener('change', function (event) {
			if (
				!event.target.matches(startSelector) &&
				!event.target.matches(endSelector)
			) {
				return;
			}
	
			validateBlock(event.target.closest(blockSelector));
		});
	
		const form = container.closest('form');
	
		if (form) {
			form.addEventListener('submit', function (event) {
				const firstInvalidField = validateAllBlocks();
	
				if (!firstInvalidField) {
					return;
				}
	
				event.preventDefault();
				event.stopImmediatePropagation();
	
				firstInvalidField.reportValidity();
				firstInvalidField.focus();
			}, true);
		}
	
		validateAllBlocks();
	};

})(window.TMVEventUI);
