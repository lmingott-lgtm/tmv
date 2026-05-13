document.addEventListener('DOMContentLoaded', function () {

	/* =============================
	 * MODALITY
	 * ============================= */

	const modalityFields = document.querySelectorAll('input[name="tmv_modality"]');
	const venueFields = document.getElementById('tmv_venue_fields');
	const onlineFields = document.getElementById('tmv_online_fields');
	const venueName = document.getElementById('tmv_venue_name');

	function getSelectedModality() {
		const selected = document.querySelector('input[name="tmv_modality"]:checked');
		return selected ? selected.value : '';
	}

	function toggleModalityFields() {

		if (!venueFields || !onlineFields || !venueName) {
			return;
		}

		const selectedValue = getSelectedModality();

		const showVenue =
			selectedValue === 'in-person' ||
			selectedValue === 'hybrid';

		const showOnline =
			selectedValue === 'online' ||
			selectedValue === 'hybrid';

		venueFields.classList.toggle('tmv-hidden', !showVenue);
		onlineFields.classList.toggle('tmv-hidden', !showOnline);

		venueName.required = showVenue;
	}

	modalityFields.forEach(function (field) {
		field.addEventListener('change', toggleModalityFields);
	});

	toggleModalityFields();


	/* =============================
	 * REPEATABLE GROUPS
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

		addBlock();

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
			endDate.value = '';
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
		}
	}

	function validateEndTime() {

		if (
			!timeCheckbox.checked ||
			!startTime.value ||
			!endTime.value
		) {
			return;
		}

		if (
			!multiDayCheckbox.checked &&
			endTime.value < startTime.value
		) {
			endTime.value = startTime.value;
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
	}

	if (endTime) {
		endTime.addEventListener('change', validateEndTime);
	}

	updateAllDateTimeRules();


	/* =============================
	 * VENUE
	 * ============================= */

	const institutionInputs = document.querySelectorAll('input[name="tmv_institutions[]"]');

	const venueSelect = document.getElementById('tmv_venue_name');
	const knownVenueFields = document.getElementById('tmv_known_venue_fields');
	const otherVenueFields = document.getElementById('tmv_other_venue_fields');

	const buildingSelect = document.getElementById('tmv_venue_building');
	const roomSelect = document.getElementById('tmv_venue_room');

	const customVenueName = document.getElementById('tmv_venue_custom_name');

	let venueManuallyChanged = false;

	const venueData = {
		sissa: {
			buildings: {
				'SISSA Main Building – A': [
					'003',
					'004',
					'005',
					'128-129',
					'133',
					'134',
					'135',
					'136',
					'Aula Magna P. Budinich',
					'Big Meeting Room',
				],
			}
		},
		ictp: {
			buildings: {
				'Leonardo Building': [
					'Budinich Lecture Hall',
					'Euler Lecture Hall',
					'Lecture Room B',
					'Lecture Room D',
					'Lecture Room H',
					'Luigi Stasi Seminar Room',
					'Oppenheimer Meeting Room'
				],
				'Adriatico Guesthouse': [
					'Giambiagi Lecture Hall',
					'Kastler Lecture Hall',
					'Lundqvist Lecture Hall'
				]
			}
		},
		units: {
			buildings: {
				'H2': [
					'2A'
				],
				'H3': [
					'0B',
					'1C',
					'2B',
					'3A',
					'Aula Magna'
				],
			}
		}
	};

	function getFirstSelectedInstitution() {

		const selected = Array.from(institutionInputs).find(function (input) {
			return input.checked;
		});

		return selected ? selected.value : '';
	}

	function preselectVenueFromInstitution() {

		if (venueManuallyChanged) {
			return;
		}

		const firstInstitution = getFirstSelectedInstitution();

		venueSelect.value = firstInstitution || '';

		updateVenueFields();
	}

	function resetSelect(select, placeholder) {

		select.innerHTML = '';

		const option = document.createElement('option');

		option.value = '';
		option.textContent = placeholder;
		option.disabled = true;
		option.selected = true;

		select.appendChild(option);

		updateSelectPlaceholder(select);
	}

	function updateSelectPlaceholder(select) {
		select.classList.toggle(
			'tmv-placeholder',
			!select.value && document.activeElement !== select
		);
	}

	function initPlaceholderSelect(select) {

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

	function populateBuildings(venue) {

		resetSelect(buildingSelect, 'Select building');
		resetSelect(roomSelect, 'Select room');

		if (!venueData[venue]) {
			return;
		}

		Object.keys(venueData[venue].buildings).forEach(function (buildingName) {

			const option = document.createElement('option');

			option.value = buildingName;
			option.textContent = buildingName;

			buildingSelect.appendChild(option);
		});

		updateSelectPlaceholder(buildingSelect);
		updateSelectPlaceholder(roomSelect);
	}

	function populateRooms(venue, building) {

		resetSelect(roomSelect, 'Select room');

		if (
			!venueData[venue] ||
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

		updateSelectPlaceholder(roomSelect);
	}

	function updateVenueFields() {

		if (
			!venueSelect ||
			!knownVenueFields ||
			!otherVenueFields ||
			!customVenueName
		) {
			return;
		}

		const venue = venueSelect.value;

		const isKnownVenue =
			['sissa', 'ictp', 'units'].includes(venue);

		const isOtherVenue =
			venue === 'other';

		updateSelectPlaceholder(venueSelect);

		knownVenueFields.classList.toggle(
			'tmv-hidden',
			!isKnownVenue
		);

		otherVenueFields.classList.toggle(
			'tmv-hidden',
			!isOtherVenue
		);

		customVenueName.required = isOtherVenue;

		if (isKnownVenue) {
			populateBuildings(venue);
			customVenueName.value = '';
		}

		if (isOtherVenue) {
			resetSelect(buildingSelect, 'Select building');
			resetSelect(roomSelect, 'Select room');
		}
	}

	institutionInputs.forEach(function (input) {
		input.addEventListener('change', preselectVenueFromInstitution);
	});

	if (venueSelect) {

		venueSelect.addEventListener('change', function () {
			venueManuallyChanged = true;
			updateVenueFields();
		});

		initPlaceholderSelect(venueSelect);
	}

	if (buildingSelect) {

		buildingSelect.addEventListener('change', function () {

			populateRooms(
				venueSelect.value,
				buildingSelect.value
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

	preselectVenueFromInstitution();
	updateVenueFields();

});
