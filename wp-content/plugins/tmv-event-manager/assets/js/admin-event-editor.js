document.addEventListener('DOMContentLoaded', function () {
	const modalityInputs = document.querySelectorAll('input[name="tmv_tax_modality"]');
	const venueFields = document.getElementById('tmv-admin-venue-fields');
	const onlineFields = document.getElementById('tmv-admin-online-fields');

	const startDate = document.getElementById('tmv_date_start_admin');
	const endDate = document.getElementById('tmv_date_end_admin');
	const multiDayCheckbox = document.getElementById('tmv_is_multi_day_admin');
	const timeCheckbox = document.getElementById('tmv_has_time_admin');
	const endDateBlock = document.getElementById('tmv-admin-end-date-block');
	const timeBlock = document.getElementById('tmv-admin-time-block');
	const startTime = document.getElementById('tmv_time_start_admin');
	const endTime = document.getElementById('tmv_time_end_admin');

	// Calculate next date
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

	// Display End Date according to Multi-day event checkbox
	function updateEndDateVisibility() {
		if (!startDate || !endDate || !multiDayCheckbox || !endDateBlock) {
			return;
		}
	
		const isMultiDay = multiDayCheckbox.checked;
	
		endDateBlock.classList.toggle('tmv-admin-hidden', !isMultiDay);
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

	// Display Start / End Time according to Specify time checkbox
	function updateTimeVisibility() {
		if (!timeCheckbox || !timeBlock || !startTime || !endTime) {
			return;
		}
	
		const hasTime = timeCheckbox.checked;
	
		timeBlock.classList.toggle('tmv-admin-hidden', !hasTime);
	
		startTime.required = hasTime;
		endTime.required = hasTime;
	
		if (!hasTime) {
			startTime.value = '';
			endTime.value = '';
		}
	}

	// Set End Time > Start Time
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

	// Get the slug of the selected modality
	function getSelectedModalitySlug() {
		const selected = document.querySelector('input[name="tmv_tax_modality"]:checked');
		return selected ? (selected.getAttribute('data-slug') || '') : '';
	}

	// Set visible fields
	function setVisible(element, visible) {
		if (!element) {
			return;
		}

		element.classList.toggle('tmv-admin-hidden', !visible);
	}

	// Display Venue or Online fields depending on Modality
	function toggleModalityDependentFields() {
		const modality = getSelectedModalitySlug();

		setVisible(venueFields, modality === 'in-person' || modality === 'hybrid');
		setVisible(onlineFields, modality === 'online' || modality === 'hybrid');
	}

	modalityInputs.forEach(function (input) {
		input.addEventListener('change', toggleModalityDependentFields);
	});

	toggleModalityDependentFields();
});
