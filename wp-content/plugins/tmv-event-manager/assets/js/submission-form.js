document.addEventListener('DOMContentLoaded', function () {

	/* =============================
 * CHARACTER COUNTERS
 * ============================= */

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
	
		const currentLength = field.value.length;
	
		counter.textContent = currentLength + ' / ' + maxLength + ' characters';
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

	/* =============================
	 * FORMAT
	 * ============================= */

	const formatDataElement = document.getElementById('tmv_format_data');

	let formats = [];

	if (formatDataElement) {
		try {
			formats = JSON.parse(formatDataElement.textContent);
		} catch (error) {
			formats = [];
		}
	}

	const formatInput = document.getElementById('tmv_format_input');
	const formatChips = document.getElementById('tmv_format_chips');
	const formatSuggestions = document.getElementById('tmv_format_suggestions');
	const formatHiddenFields = document.getElementById('tmv_format_hidden_fields');
	const formatMessage = document.getElementById('tmv_format_message');

	const selectedFormats = [];

	function normalizeFormat(text) {
		return String(text || '').toLowerCase().trim();
	}

	function findExactFormatMatch(text) {
		const normalized = normalizeFormat(text);

		return formats.find(function (format) {
			return normalizeFormat(format.label) === normalized;
		});
	}

	function findFormatByValue(value) {
		return formats.find(function (format) {
			return String(format.value) === String(value);
		});
	}

	function getFormatSuggestions(text) {
		const normalized = normalizeFormat(text);

		if (!normalized) {
			return [];
		}

		return formats.filter(function (format) {
			return (
				normalizeFormat(format.label).includes(normalized) &&
				!selectedFormats.includes(format.value)
			);
		});
	}

	function levenshtein(a, b) {
		const matrix = [];

		for (let i = 0; i <= b.length; i++) {
			matrix[i] = [i];
		}

		for (let j = 0; j <= a.length; j++) {
			matrix[0][j] = j;
		}

		for (let i = 1; i <= b.length; i++) {
			for (let j = 1; j <= a.length; j++) {
				if (b.charAt(i - 1) === a.charAt(j - 1)) {
					matrix[i][j] = matrix[i - 1][j - 1];
				} else {
					matrix[i][j] = Math.min(
						matrix[i - 1][j - 1] + 1,
						matrix[i][j - 1] + 1,
						matrix[i - 1][j] + 1
					);
				}
			}
		}

		return matrix[b.length][a.length];
	}

	function getClosestFormatMatch(text) {
		const normalized = normalizeFormat(text);

		if (!normalized) {
			return null;
		}

		const availableFormats = formats.filter(function (format) {
			return !selectedFormats.includes(format.value);
		});

		let bestMatch = null;
		let bestDistance = Infinity;

		availableFormats.forEach(function (format) {
			const distance = levenshtein(
				normalized,
				normalizeFormat(format.label)
			);

			if (distance < bestDistance) {
				bestDistance = distance;
				bestMatch = format;
			}
		});

		return bestDistance <= 5 ? bestMatch : null;
	}

	function renderClosestFormatMessage(closest) {
		if (!formatMessage) {
			return;
		}

		formatMessage.textContent = '';

		const textBefore = document.createTextNode('No exact match. Did you mean ');
		const button = document.createElement('button');
		const textAfter = document.createTextNode('?');

		button.type = 'button';
		button.textContent = closest.label;

		button.addEventListener('click', function () {
			addFormat(closest);
		});

		formatMessage.appendChild(textBefore);
		formatMessage.appendChild(button);
		formatMessage.appendChild(textAfter);
	}

	function renderSelectedFormats() {
		if (!formatChips || !formatHiddenFields) {
			return;
		}

		formatChips.innerHTML = '';
		formatHiddenFields.innerHTML = '';

		selectedFormats.forEach(function (value) {
			const format = findFormatByValue(value);

			if (!format) {
				return;
			}

			const chip = document.createElement('span');
			chip.className = 'tmv-format-chip';

			const chipLabel = document.createElement('span');
			chipLabel.textContent = format.label;

			const removeButton = document.createElement('button');
			removeButton.type = 'button';
			removeButton.setAttribute('aria-label', 'Remove ' + format.label);
			removeButton.textContent = '×';

			removeButton.addEventListener('click', function () {
				removeFormat(value);
			});

			chip.appendChild(chipLabel);
			chip.appendChild(removeButton);

			formatChips.appendChild(chip);

			const hiddenInput = document.createElement('input');

			hiddenInput.type = 'hidden';
			hiddenInput.name = 'tmv_format[]';
			hiddenInput.value = value;

			formatHiddenFields.appendChild(hiddenInput);
		});
	}

	function addFormat(format) {
		if (!format || selectedFormats.includes(format.value)) {
			return;
		}

		selectedFormats.push(format.value);

		if (formatInput) {
			formatInput.value = '';
		}

		if (formatMessage) {
			formatMessage.textContent = '';
		}

		if (formatSuggestions) {
			formatSuggestions.innerHTML = '';
		}

		renderSelectedFormats();
	}

	function removeFormat(value) {
		const index = selectedFormats.indexOf(value);

		if (index !== -1) {
			selectedFormats.splice(index, 1);
		}

		renderSelectedFormats();
	}

	function renderFormatSuggestions() {
		const currentValue = formatInput.value;
		const matches = getFormatSuggestions(currentValue);

		formatSuggestions.innerHTML = '';
		formatMessage.textContent = '';

		matches.forEach(function (format) {
			const option = document.createElement('button');

			option.type = 'button';
			option.className = 'tmv-format-suggestion';
			option.textContent = format.label;

			option.addEventListener('click', function () {
				addFormat(format);
			});

			formatSuggestions.appendChild(option);
		});

		if (
			currentValue &&
			matches.length === 0 &&
			!findExactFormatMatch(currentValue)
		) {
			const closest = getClosestFormatMatch(currentValue);

			if (closest) {
				renderClosestFormatMessage(closest);
			} else {
				formatMessage.textContent = 'No matching predefined format found.';
			}
		}
	}

	function restoreFormatsFromHiddenFields() {
		if (!formatHiddenFields) {
			return;
		}

		const hiddenInputs = formatHiddenFields.querySelectorAll('input[name="tmv_format[]"]');

		hiddenInputs.forEach(function (input) {
			const format = findFormatByValue(input.value);

			if (format && !selectedFormats.includes(format.value)) {
				selectedFormats.push(format.value);
			}
		});

		renderSelectedFormats();
	}

	if (
		formatInput &&
		formatChips &&
		formatSuggestions &&
		formatHiddenFields &&
		formatMessage
	) {
		restoreFormatsFromHiddenFields();

		formatInput.addEventListener('input', renderFormatSuggestions);

		formatInput.addEventListener('keydown', function (event) {
			if (event.key !== 'Enter') {
				return;
			}

			event.preventDefault();

			const exactMatch = findExactFormatMatch(formatInput.value);

			if (exactMatch) {
				addFormat(exactMatch);
				return;
			}

			const closest = getClosestFormatMatch(formatInput.value);

			if (closest) {
				renderClosestFormatMessage(closest);
			}
		});

		const form = formatInput.closest('form');

		if (form) {
			form.addEventListener('submit', function (event) {
				const submittedFormats = formatHiddenFields.querySelectorAll('input[name="tmv_format[]"]');
				
				if (selectedFormats.length === 0 && submittedFormats.length === 0) {
					event.preventDefault();
					formatMessage.textContent = 'Please select at least one format.';
					formatInput.focus();
				}
			});
		}
	}


	/* =============================
	 * REQUIRED INSTITUTIONS
	 * ============================= */

	const institutionInputs = document.querySelectorAll('input[name="tmv_institutions[]"]');

	function validateInstitutions() {
		if (!institutionInputs.length) {
			return true;
		}

		const hasInstitution = Array.from(institutionInputs).some(function (input) {
			return input.checked;
		});

		institutionInputs.forEach(function (input) {
			input.setCustomValidity(
				hasInstitution ? '' : 'Please select at least one organizing institution.'
			);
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


	/* =============================
	 * MODALITY
	 * ============================= */

	const modalityFields = document.querySelectorAll('input[name="tmv_modality"]');
	const venueFields = document.getElementById('tmv_venue_fields');
	const onlineFields = document.getElementById('tmv_online_fields');
	const venueName = document.getElementById('tmv_venue_name');

	function getSelectedModality() {
		const selected = document.querySelector('input[name="tmv_modality"]:checked');

		if (!selected) {
			return '';
		}

		return selected.getAttribute('data-slug') || '';
	}

	function toggleModalityFields() {
		const selectedValue = getSelectedModality();

		const showVenue = ['in-person', 'hybrid'].includes(selectedValue);
		const showOnline = ['online', 'hybrid'].includes(selectedValue);

		if (venueFields) {
			venueFields.classList.toggle('tmv-hidden', !showVenue);
		}

		if (onlineFields) {
			onlineFields.classList.toggle('tmv-hidden', !showOnline);
		}

		if (venueName) {
			venueName.required = showVenue;
		}
	}

	modalityFields.forEach(function (field) {
		field.addEventListener('change', toggleModalityFields);
	});

	toggleModalityFields();


	/* =============================
	 * SPEAKERS AND ORGANIZERS
	 * ============================= */

	function initRepeatableGroup(config) {
		const container = document.getElementById(config.containerId);
		const addButton = document.getElementById(config.addButtonId);
		const template = document.getElementById(config.templateId);

		if (!container || !addButton || !template) {
			return;
		}

		function getCount() {
			return container.querySelectorAll(config.blockSelector).length;
		}

		function renumberBlocks() {
			const blocks = container.querySelectorAll(config.blockSelector);

			blocks.forEach(function (block, index) {
				block.querySelectorAll('[name]').forEach(function (field) {
					field.name = field.name.replace(
						/\[\d+\]/,
						'[' + index + ']'
					);
				});

				block.querySelectorAll('[id]').forEach(function (field) {
					field.id = field.id.replace(
						/_\d+_/,
						'_' + index + '_'
					);
				});

				block.querySelectorAll('label[for]').forEach(function (label) {
					label.htmlFor = label.htmlFor.replace(
						/_\d+_/,
						'_' + index + '_'
					);
				});
			});
		}

		function updateAddButtonState() {
			addButton.style.display =
				getCount() >= config.maxItems ? 'none' : '';
		}

		function addBlock() {
			const count = getCount();

			if (count >= config.maxItems) {
				return;
			}

			const html = template.innerHTML.replace(/__INDEX__/g, count);

			container.insertAdjacentHTML('beforeend', html);

			renumberBlocks();
			updateAddButtonState();
		}

		addButton.addEventListener('click', function (event) {
			event.preventDefault();
			addBlock();
		});

		container.addEventListener('click', function (event) {
			if (!event.target.matches(config.removeSelector)) {
				return;
			}

			event.preventDefault();

			const block = event.target.closest(config.blockSelector);

			if (block) {
				block.remove();
				renumberBlocks();
				updateAddButtonState();
			}
		});

		if (getCount() === 0) {
			addBlock();
		} else {
			renumberBlocks();
		}

		updateAddButtonState();
	}

	initRepeatableGroup({
		containerId: 'tmv-speakers-container',
		addButtonId: 'tmv-add-speaker',
		templateId: 'tmv-speaker-template',
		blockSelector: '.tmv-speaker-block',
		removeSelector: '.tmv-remove-speaker',
		maxItems: 5
	});

	initRepeatableGroup({
		containerId: 'tmv-organizers-container',
		addButtonId: 'tmv-add-organizer',
		templateId: 'tmv-organizer-template',
		blockSelector: '.tmv-organizer-block',
		removeSelector: '.tmv-remove-organizer',
		maxItems: 5
	});


	/* =============================
	 * DATE AND TIME
	 * ============================= */

	const startDate = document.getElementById('tmv_date_start');
	const endDate = document.getElementById('tmv_date_end');

	const multiDayCheckbox = document.getElementById('tmv_is_multi_day');
	const timeCheckbox = document.getElementById('tmv_has_time');

	const endDateBlock = document.getElementById('tmv_end_date_block');
	const timeBlock = document.getElementById('tmv_time_block');

	const startTime = document.getElementById('tmv_time_start');
	const endTime = document.getElementById('tmv_time_end');

	function getNextDate(dateString) {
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
	}

	function addOneMinute(timeString) {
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
	}

	function updateEndDateVisibility() {
		if (
			!startDate ||
			!endDate ||
			!multiDayCheckbox ||
			!endDateBlock
		) {
			return;
		}

		const isMultiDay = multiDayCheckbox.checked;

		endDateBlock.classList.toggle('tmv-hidden', !isMultiDay);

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

		const minEndDate = getNextDate(startDate.value);

		endDate.min = minEndDate;

		if (!endDate.value || endDate.value < minEndDate) {
			endDate.value = minEndDate;
		}
	}

	function updateTimeVisibility() {
		if (
			!timeCheckbox ||
			!timeBlock ||
			!startTime ||
			!endTime
		) {
			return;
		}

		const hasTime = timeCheckbox.checked;

		timeBlock.classList.toggle('tmv-hidden', !hasTime);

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
		if (
			!multiDayCheckbox ||
			!timeCheckbox ||
			!startTime ||
			!endTime
		) {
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

		const minEndTime = addOneMinute(startTime.value);

		if (minEndTime === '') {
			endTime.value = '';
			endTime.setCustomValidity('For a single-day event, start time cannot be 23:59.');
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


	/* =============================
	 * VENUE
	 * ============================= */

	const venueSelect = document.getElementById('tmv_venue_name');
	const knownVenueFields = document.getElementById('tmv_known_venue_fields');
	const otherVenueFields = document.getElementById('tmv_other_venue_fields');

	const buildingSelect = document.getElementById('tmv_venue_building');
	const roomSelect = document.getElementById('tmv_venue_room');

	const customVenueName = document.getElementById('tmv_venue_custom_name');

	const venueDataElement = document.getElementById('tmv_venue_data');

	let venueData = {};

	if (venueDataElement) {
		try {
			venueData = JSON.parse(venueDataElement.textContent);
		} catch (error) {
			venueData = {};
		}
	}

	let venueManuallyChanged = !!(venueSelect && venueSelect.value);

	function getFirstSelectedInstitution() {
		const selected = Array.from(institutionInputs).find(function (input) {
			return input.checked;
		});

		if (!selected) {
			return '';
		}

		return selected.getAttribute('data-slug') || selected.value || '';
	}

	function updateSelectPlaceholder(select) {
		if (!select) {
			return;
		}

		select.classList.toggle(
			'tmv-placeholder',
			!select.value && document.activeElement !== select
		);
	}

	function initPlaceholderSelect(select) {
		if (!select) {
			return;
		}

		updateSelectPlaceholder(select);

		select.addEventListener('focus', function () {
			select.classList.remove('tmv-placeholder');
		});

		select.addEventListener('blur', function () {
			updateSelectPlaceholder(select);
		});

		select.addEventListener('change', function () {
			updateSelectPlaceholder(select);
		});
	}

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

		select.appendChild(option);

		updateSelectPlaceholder(select);
	}

	function setSelectValueIfAvailable(select, value) {
		if (!select || !value) {
			return;
		}

		const optionExists = Array.from(select.options).some(function (option) {
			return option.value === value;
		});

		if (optionExists) {
			select.value = value;
		}

		updateSelectPlaceholder(select);
	}

	function getOldSelectValue(select) {
		if (!select) {
			return '';
		}

		return select.getAttribute('data-old-value') || '';
	}

	function populateBuildings(venue, restoreOldValue) {
		if (!buildingSelect || !roomSelect) {
			return;
		}

		resetSelect(buildingSelect, 'Select building');
		resetSelect(roomSelect, 'Select room');

		if (!venueData[venue] || !venueData[venue].buildings) {
			return;
		}

		Object.keys(venueData[venue].buildings).forEach(function (buildingName) {
			const option = document.createElement('option');

			option.value = buildingName;
			option.textContent = buildingName;

			buildingSelect.appendChild(option);
		});

		if (restoreOldValue) {
			setSelectValueIfAvailable(buildingSelect, getOldSelectValue(buildingSelect));

			if (buildingSelect.value) {
				populateRooms(venue, buildingSelect.value, true);
			}
		}

		updateSelectPlaceholder(buildingSelect);
		updateSelectPlaceholder(roomSelect);
	}

	function populateRooms(venue, building, restoreOldValue) {
		if (!roomSelect) {
			return;
		}

		resetSelect(roomSelect, 'Select room');

		if (
			!venueData[venue] ||
			!venueData[venue].buildings ||
			!venueData[venue].buildings[building]
		) {
			return;
		}

		venueData[venue].buildings[building].forEach(function (roomName) {
			const option = document.createElement('option');

			option.value = roomName;
			option.textContent = roomName;

			roomSelect.appendChild(option);
		});

		if (restoreOldValue) {
			setSelectValueIfAvailable(roomSelect, getOldSelectValue(roomSelect));
		}

		updateSelectPlaceholder(roomSelect);
	}

	function updateVenueFields(restoreOldValues) {
		if (
			!venueSelect ||
			!knownVenueFields ||
			!otherVenueFields ||
			!customVenueName
		) {
			return;
		}

		const venue = venueSelect.value;
		const isKnownVenue = Object.prototype.hasOwnProperty.call(venueData, venue);
		const isOtherVenue = venue === 'other';

		updateSelectPlaceholder(venueSelect);

		knownVenueFields.classList.toggle(
			'tmv-hidden',
			!isKnownVenue
		);

		otherVenueFields.classList.toggle(
			'tmv-hidden',
			!isOtherVenue
		);

		const shouldRequireCustomVenue = isOtherVenue && !venueFields.classList.contains('tmv-hidden');
		
		customVenueName.required = shouldRequireCustomVenue;
		customVenueName.disabled = !shouldRequireCustomVenue;
		
		if (!shouldRequireCustomVenue) {
			customVenueName.value = '';
			customVenueName.setCustomValidity('');
		}

		if (isKnownVenue) {
			populateBuildings(venue, !!restoreOldValues);
		}

		if (isOtherVenue) {
			resetSelect(buildingSelect, 'Select building');
			resetSelect(roomSelect, 'Select room');
		}

		if (!isKnownVenue && !isOtherVenue) {
			resetSelect(buildingSelect, 'Select building');
			resetSelect(roomSelect, 'Select room');
		}
	}

	function preselectVenueFromInstitution() {
		if (!venueSelect || venueManuallyChanged) {
			return;
		}

		const firstInstitution = getFirstSelectedInstitution();

		venueSelect.value = firstInstitution || '';

		updateVenueFields(false);
	}

	institutionInputs.forEach(function (input) {
		input.addEventListener('change', preselectVenueFromInstitution);
	});

	if (venueSelect) {
		venueSelect.addEventListener('change', function () {
			venueManuallyChanged = true;
			updateVenueFields(false);
		});

		initPlaceholderSelect(venueSelect);
	}

	if (buildingSelect) {
		buildingSelect.addEventListener('change', function () {
			populateRooms(
				venueSelect.value,
				buildingSelect.value,
				false
			);

			updateSelectPlaceholder(buildingSelect);
			updateSelectPlaceholder(roomSelect);
		});

		initPlaceholderSelect(buildingSelect);
	}

	if (roomSelect) {
		roomSelect.addEventListener('change', function () {
			updateSelectPlaceholder(roomSelect);
		});

		initPlaceholderSelect(roomSelect);
	}

	if (venueSelect && venueSelect.value) {
		updateVenueFields(true);
	} else {
		preselectVenueFromInstitution();
		updateVenueFields(false);
	}

});
