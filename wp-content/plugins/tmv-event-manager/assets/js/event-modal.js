/* =================================================
   EVENT MODAL JAVASCRIPT
----------------------------------------------------
   Renders and manages the public TMV event modal
================================================= */

window.TMVEventModal = window.TMVEventModal || {};

(function (api) {
	'use strict';

	/* -------- INITIALIZATION -------- */

	let modalElement = null;
	let modalDialogElement = null;
	let modalBodyElement = null;
	let modalCloseElement = null;
	let configElement = null;

	let previouslyFocusedElement = null;
	let initialized = false;

	/* Localized labels printed by the PHP template */
	let labels = {
		allDay: '',
		from: '',
		to: '',
		until: '',
		event: '',
		eventDetails: ''
	};

	/* Initialize the modal elements and interactions */
	function init() {
		if (initialized) {
			return true;
		}

		modalElement		= document.getElementById('tmv-event-modal');
		modalDialogElement	= document.getElementById('tmv-event-modal-dialog');
		modalBodyElement	= document.getElementById('tmv-event-modal-body');
		modalCloseElement	= document.getElementById('tmv-event-modal-close');
		
		configElement = document.getElementById('tmv-event-modal-config');

		if (typeof TMVEventUI === 'undefined' || !modalElement || !modalDialogElement || !modalBodyElement) {
			return false;
		}

		if (configElement) {
			labels = {
				allDay: configElement.dataset.allDay || '',
				from: configElement.dataset.from || '',
				to: configElement.dataset.to || '',
				until: configElement.dataset.until || '',
				event: configElement.dataset.event || '',
				eventDetails: configElement.dataset.eventDetails || ''
			};
		}

		/* Close the modal through its close button */
		if (modalCloseElement) {
			modalCloseElement.addEventListener('click', close);
		}

		/* Close the modal when the overlay is clicked */
		modalElement.addEventListener('click', function (event) {
			if (event.target === modalElement) {
				close();
			}
		});

		/* Close the modal when Escape is pressed */
		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && modalElement.classList.contains('is-open')) {
				close();
				return;
			}
		
			trapFocus(event);
		});

		initialized = true;

		return true;
	}

	/* -------- TEMPLATE UTILITIES -------- */

	/* Clone the first element contained in a template */
	function cloneTemplate(templateId) {
		const template = document.getElementById(templateId);

		if (!(template instanceof HTMLTemplateElement) || !template.content.firstElementChild) {
			return null;
		}

		return template.content.firstElementChild.cloneNode(true);
	}

	/* Clone every root element of a template, for templates with more than one */
	function cloneTemplateContent(templateId) {
		const template = document.getElementById(templateId);

		if (!(template instanceof HTMLTemplateElement) || !template.content.firstElementChild) {
			return null;
		}

		return template.content.cloneNode(true);
	}

	/* Return one descendant matching a selector */
	function getElement(container, selector) {
		if (!container) {
			return null;
		}

		return container.querySelector(selector);
	}

	/* Set one element's text and visibility */
	function setText(element, value) {
		if (!element) {
			return;
		}

		const normalizedValue = String(value || '');

		element.textContent = normalizedValue;
		element.hidden = !normalizedValue;
	}

	/* Show or hide one element */
	function setVisible(element, visible) {
		if (!element) {
			return;
		}

		element.hidden = !visible;
	}

	/* Set a safe URL on one link */
	function setLink(link, url) {
		if (!link) {
			return false;
		}

		const safeUrl = TMVEventUI.getSafeUrl(url);

		if (!safeUrl) {
			link.removeAttribute('href');
			return false;
		}

		link.href = safeUrl;

		return true;
	}

	/* Return a local YYYY-MM-DD key */
	function getLocalDateKey(date) {
		if (!(date instanceof Date)) {
			return '';
		}

		const year = date.getFullYear();
		const month = String(date.getMonth() + 1).padStart(2, '0');
		const day = String(date.getDate()).padStart(2, '0');

		return `${year}-${month}-${day}`;
	}

	/* -------- EVENT OCCURRENCES -------- */

	/* Render one event occurrence */
	function createOccurrenceElement(occurrence, variant = 'standard') {
		if (!occurrence || typeof occurrence !== 'object') {
			return null;
		}

		const startDateObject = TMVEventUI.getEventDate(occurrence.start);

		if (!startDateObject) {
			return null;
		}

		const element = cloneTemplate('tmv-event-occurrence-template');

		if (!element) {
			return null;
		}

		const endDateObject = TMVEventUI.getEventDate(occurrence.end);
		const allDay = Boolean(occurrence.allDay);

		/* FullCalendar treats the all-day end date as exclusive, so the last visible day is the previous one */
		const displayEndDate = endDateObject ? new Date(endDateObject) : null;

		if (displayEndDate && allDay) {
			displayEndDate.setDate(displayEndDate.getDate() - 1);
		}

		const showWeekday = variant !== 'short';

		setText(getElement(element, '[data-tmv-occurrence-start-date]'), TMVEventUI.formatDateOnly(startDateObject, showWeekday));

		/* Render the end date only when the occurrence spans more than one day */
		if (displayEndDate && getLocalDateKey(startDateObject) !== getLocalDateKey(displayEndDate)) {
			const dateToLabel = getElement(element, '[data-tmv-label-date-to]');

			if (dateToLabel) {
				dateToLabel.textContent = ` ${labels.to} `;
			}

			setText(getElement(element, '[data-tmv-occurrence-end-date]'), TMVEventUI.formatDateOnly(displayEndDate, showWeekday));
			setVisible(getElement(element, '[data-tmv-occurrence-end-date-group]'), true);
		}

		if (allDay) {
			return element;
		}

		/* Render the start time */
		const startTime = TMVEventUI.formatTimeOnly(startDateObject);

		if (!startTime) {
			return element;
		}

		const fromLabel = getElement(element, '[data-tmv-label-from]');

		if (fromLabel) {
			fromLabel.textContent = `${labels.from} `;
		}

		setText(getElement(element, '[data-tmv-occurrence-start-time]'), startTime);
		setVisible(getElement(element, '[data-tmv-occurrence-time-group]'), true);

		/* Render the optional end time */
		const endTime = endDateObject ? TMVEventUI.formatTimeOnly(endDateObject) : '';

		if (!endTime) {
			return element;
		}

		const timeToLabel = getElement(element, '[data-tmv-label-time-to]');

		if (timeToLabel) {
			timeToLabel.textContent = ` ${labels.to} `;
		}

		setText(getElement(element, '[data-tmv-occurrence-end-time]'), endTime);
		setVisible(getElement(element, '[data-tmv-occurrence-end-time-group]'), true);

		return element;
	}

	/* -------- SPEAKERS AND AREAS -------- */

	/* Render one speaker */
	function createSpeakerElement(speaker) {
		if (!speaker || typeof speaker !== 'object') {
			return null;
		}

		const name = [speaker.first_name || '', speaker.last_name || ''].filter(Boolean).join(' ');

		if (!name) {
			return null;
		}

		const element = cloneTemplate('tmv-event-speaker-template');

		if (!element) {
			return null;
		}

		const nameElement = getElement(element, '[data-tmv-speaker-name]');
		const lineBreakElement = getElement(element, '[data-tmv-speaker-line-break]');
		const affiliationElement = getElement(element, '[data-tmv-speaker-affiliation]');

		setText(nameElement, name);

		if (speaker.affiliation) {
			setText(affiliationElement, speaker.affiliation);
			setVisible(lineBreakElement, true);
		}

		return element;
	}

	/* Render one research-area badge */
	function createAreaElement(term) {
		if (!term || typeof term !== 'object' || !term.name) {
			return null;
		}

		const element = cloneTemplate('tmv-event-area-template');

		if (!element) {
			return null;
		}

		setText(element, term.name);

		return element;
	}

	/* -------- CONTAINED EVENTS -------- */

	/* Return the local date key of the last day covered by one occurrence */
	function getOccurrenceLastDateKey(occurrence, startObject) {
		const startDateKey = getLocalDateKey(startObject);
		const endObject = TMVEventUI.getEventDate(occurrence.end);

		if (!endObject) {
			return startDateKey;
		}

		const lastDate = new Date(endObject);

		if (occurrence.allDay) {
			lastDate.setDate(lastDate.getDate() - 1);
		}

		const lastDateKey = getLocalDateKey(lastDate);

		return (!lastDateKey || lastDateKey < startDateKey) ? startDateKey : lastDateKey;
	}

	/* Group contained-event occurrences by local date, with one entry per day covered */
	/* NOTE: Mirrors the day-by-day expansion in templates/single-event.php: keep both in sync */
	function groupContainedEventsByDate(containedEvents) {
		const groups = {};

		containedEvents.forEach(function (containedEvent) {
			if (!containedEvent || typeof containedEvent !== 'object' || !containedEvent.title) {
				return;
			}

			TMVEventUI.getEventOccurrences(containedEvent).forEach(function (occurrence) {
				const startObject = TMVEventUI.getEventDate(occurrence.start);

				if (!startObject) {
					return;
				}

				const firstDateKey = getLocalDateKey(startObject);

				if (!firstDateKey) {
					return;
				}

				const lastDateKey = getOccurrenceLastDateKey(occurrence, startObject);

				const currentDate = new Date(startObject);
				currentDate.setHours(0, 0, 0, 0);

				let dateKey = firstDateKey;
				let dayNumber = 0;

				/* One entry per day covered by the occurrence */
				while (dateKey <= lastDateKey && dayNumber < 366) {
					dayNumber++;

					if (!groups[dateKey]) {
						groups[dateKey] = [];
					}

					groups[dateKey].push({
						event: containedEvent,
						occurrence: occurrence,
						sortObject: dayNumber === 1 ? startObject : new Date(currentDate),
						isFirstDay: dayNumber === 1,
						isLastDay: dateKey === lastDateKey
					});

					currentDate.setDate(currentDate.getDate() + 1);
					dateKey = getLocalDateKey(currentDate);
				}
			});
		});

		return groups;
	}

	/* Render one contained event */
	function createContainedEventElement(dateEvent, variant = 'standard') {
		if (!dateEvent || typeof dateEvent !== 'object') {
			return null;
		}

		const containedEvent = dateEvent.event;
		const occurrence = dateEvent.occurrence || {};
		const startObject = TMVEventUI.getEventDate(occurrence.start);

		if (!containedEvent || !startObject || !containedEvent.title) {
			return null;
		}

		const containedTemplateId = variant === 'short' ? 'tmv-contained-event-short-template' : 'tmv-contained-event-template';
		const element = cloneTemplate(containedTemplateId);

		if (!element) {
			return null;
		}

		const endObject = TMVEventUI.getEventDate(occurrence.end);
		const hasTime   = !Boolean(occurrence.allDay);

		const startTime = hasTime ? TMVEventUI.formatTimeOnly(startObject) : '';
		const endTime   = hasTime && endObject ? TMVEventUI.formatTimeOnly(endObject) : '';

		const eventTypes	= TMVEventUI.getTermNames(containedEvent.event_types);
		const format		= TMVEventUI.getTermNames(containedEvent.format);
		const venue			= TMVEventUI.getVenueText(containedEvent.venue);

		const timeElement		= getElement(element, '[data-tmv-contained-time]');
		const titleElement		= getElement(element, '[data-tmv-contained-title]');
		const typeElement		= getElement(element, '[data-tmv-contained-type]');
		const locationElement	= getElement(element, '[data-tmv-contained-location]');
		const formatElement		= getElement(element, '[data-tmv-contained-format]');
		const venueElement		= getElement(element, '[data-tmv-contained-venue]');
		const actionElement		= getElement(element, '[data-tmv-contained-action]');
		const linkElement		= getElement(element, '[data-tmv-contained-link]');

		setText(titleElement, containedEvent.title);

		let timeText = '';

		if (dateEvent.isFirstDay && dateEvent.isLastDay) {
			timeText = startTime && endTime && endTime !== startTime
				? `${startTime}–${endTime}`
				: startTime;
		} else if (dateEvent.isFirstDay && startTime) {
			timeText = `${labels.from} ${startTime}`;
		} else if (dateEvent.isLastDay && endTime) {
			timeText = `${labels.until} ${endTime}`;
		}

		/* NOTE: The time column stays in the layout even when empty, so that the contained-event
		   grid keeps its alignment for date-only occurrences */
		setText(timeElement, timeText);
		setVisible(timeElement, true);

		setText(typeElement, eventTypes);

		if (format) {
			setText(formatElement, format);
		}

		if (venue) {
			setText(venueElement, venue);
		}

		setVisible(locationElement, Boolean(format || venue));

		const hasLink = setLink(linkElement, containedEvent.url);

		setVisible(actionElement, hasLink);

		return element;
	}

	/* Render one contained-event day group */
	function createContainedDayElement(dateEvents, variant = 'standard') {
		if (!Array.isArray(dateEvents) || !dateEvents.length) {
			return null;
		}

		dateEvents.sort(function (firstItem, secondItem) {
			return (firstItem.sortObject.getTime() - secondItem.sortObject.getTime());
		});

		const element = cloneTemplateContent('tmv-contained-day-template');

		if (!element) {
			return null;
		}

		const dateLabel = TMVEventUI.formatDateOnly(dateEvents[0].sortObject, variant !== 'short');
		
		const titleElement  = getElement(element, '[data-tmv-contained-day-title]');
		const eventsElement = getElement(element,'[data-tmv-contained-day-events]');

		setText(titleElement, dateLabel);

		dateEvents.forEach(function (dateEvent) {
			const eventElement = createContainedEventElement(dateEvent, variant);

			if (eventElement && eventsElement) {
				eventsElement.appendChild(eventElement);
			}
		});

		if (!eventsElement || !eventsElement.children.length) {
			return null;
		}

		return element;
	}

	/* -------- SHARED EVENT RENDERING -------- */

	/* Return the display data shared by every event rendering */
	function getEventDisplayData(event) {
		const props = event.extendedProps && typeof event.extendedProps === 'object' ? event.extendedProps : event;

		return {
			props: props,
			title: event.title || props.title || '',
			eventTypes: TMVEventUI.getTermNames(props.event_types),
			format: TMVEventUI.getTermNames(props.format),
			venue: TMVEventUI.getVenueText(props.venue),
			url: event.url || props.url || props.link || ''
		};
	}

	/* Fill one section with rendered items and show it only when it has content */
	function renderCollection(container, section, items, createItemElement) {
		if (container && Array.isArray(items)) {
			items.forEach(function (item) {
				const itemElement = createItemElement(item);

				if (itemElement) {
					container.appendChild(itemElement);
				}
			});
		}

		setVisible(section, Boolean(container && container.children.length));
	}

	/* Render the format badge and the venue text into one section */
	function renderFormatAndVenue(element, prefix, format, venue) {
		if (format) {
			setText(getElement(element, `[data-tmv-${prefix}-format]`), `${format} ${labels.event}`);
		}

		if (venue) {
			setText(getElement(element, `[data-tmv-${prefix}-venue]`), venue);
		}

		setVisible(getElement(element, `[data-tmv-${prefix}-format-section]`), Boolean(format || venue));
	}

	/* Render the link to the event page into one section */
	function renderEventAction(element, prefix, url, showAction) {
		const hasAction = showAction !== false && setLink(getElement(element, `[data-tmv-${prefix}-link]`), url);

		setVisible(getElement(element, `[data-tmv-${prefix}-actions]`), hasAction);
	}

	/* -------- COMPLETE EVENT RENDERING -------- */

	/* Return the rendered DOM element for a single event */
	function getEventElement(event, options = {}) {
		if (typeof TMVEventUI === 'undefined' || !event || typeof event !== 'object') {
			return null;
		}

		const variant = options.variant === 'short' ? 'short' : 'standard';
		const element = cloneTemplate(variant === 'short' ? 'tmv-event-summary-short-template' : 'tmv-event-summary-template');

		if (!element) {
			return null;
		}

		const data = getEventDisplayData(event);

		setText(getElement(element, '[data-tmv-event-title]'), data.title);
		setText(getElement(element, '[data-tmv-event-type]'), data.eventTypes);

		/* Render occurrences */
		renderCollection(
			getElement(element, '[data-tmv-event-datetime]'),
			getElement(element, '[data-tmv-event-datetime-section]'),
			TMVEventUI.getEventOccurrences(event),
			function (occurrence) {
				return createOccurrenceElement(occurrence, variant);
			}
		);

		renderFormatAndVenue(element, 'event', data.format, data.venue);

		/* Render speakers */
		renderCollection(
			getElement(element, '[data-tmv-event-speakers]'),
			getElement(element, '[data-tmv-event-speakers-section]'),
			data.props.speakers,
			createSpeakerElement
		);

		/* Render research areas */
		renderCollection(
			getElement(element, '[data-tmv-event-areas]'),
			getElement(element, '[data-tmv-event-areas-section]'),
			data.props.research_areas,
			createAreaElement
		);

		/* Render contained events, grouped by day */
		const relationships = data.props.event_relationships && typeof data.props.event_relationships === 'object' ? data.props.event_relationships : {};
		const containedGroups = groupContainedEventsByDate(Array.isArray(relationships.contained_events) ? relationships.contained_events : []);

		renderCollection(
			getElement(element, '[data-tmv-contained-events]'),
			getElement(element, '[data-tmv-contained-events-section]'),
			Object.keys(containedGroups).sort(),
			function (dateKey) {
				return createContainedDayElement(containedGroups[dateKey], variant);
			}
		);

		renderEventAction(element, 'event', data.url, options.showAction);

		return element;
	}

	/* Render one event inside the mobile day summary */
	function createDayEventElement(event) {
		if (!event || typeof event !== 'object') {
			return null;
		}

		const element = cloneTemplate('tmv-day-event-template');

		if (!element) {
			return null;
		}

		const data = getEventDisplayData(event);

		let timeLabel = labels.allDay;

		if (!event.allDay && event.start) {
			timeLabel = TMVEventUI.formatTimeOnly(event.start);

			if (event.end) {
				timeLabel += `–${TMVEventUI.formatTimeOnly(event.end)}`;
			}
		}

		setText(getElement(element, '[data-tmv-day-event-time]'), timeLabel);
		setText(getElement(element, '[data-tmv-day-event-title]'), data.title);
		setText(getElement(element, '[data-tmv-day-event-type]'), data.eventTypes);

		renderFormatAndVenue(element, 'day-event', data.format, data.venue);
		renderEventAction(element, 'day-event', data.url, true);

		return element;
	}

	/* Render all events occurring on one day */
	function getDayElement(date, events) {
		if (!(date instanceof Date) || !Array.isArray(events) || !events.length) {
			return null;
		}

		const element = cloneTemplate('tmv-day-summary-template');

		if (!element) {
			return null;
		}

		const titleElement  = getElement(element, '[data-tmv-day-title]');
		const eventsElement = getElement(element, '[data-tmv-day-events]');

		setText(titleElement, TMVEventUI.formatDateOnly(date));

		events.forEach(function (event) {
			const eventElement = createDayEventElement(event);

			if (eventElement && eventsElement) {
				eventsElement.appendChild(eventElement);
			}
		});

		if (!eventsElement || !eventsElement.children.length
		) {
			return null;
		}

		return element;
	}

	/* Return all currently focusable elements inside the modal */
	function getFocusableElements() {
		if (!modalDialogElement) {
			return [];
		}
	
		return Array.from(modalDialogElement.querySelectorAll(
			[
				'a[href]',
				'button:not([disabled])',
				'input:not([disabled])',
				'select:not([disabled])',
				'textarea:not([disabled])',
				'[tabindex]:not([tabindex="-1"])'
			].join(', ')
		)).filter(function (element) {
			return (element instanceof HTMLElement && !element.hidden && element.offsetParent !== null);
		});
	}
	
	/* Keep keyboard focus inside the open modal */
	function trapFocus(event) {
		if (event.key !== 'Tab' || !modalElement || !modalElement.classList.contains('is-open')) {
			return;
		}
	
		const focusableElements = getFocusableElements();
	
		if (!focusableElements.length) {
			event.preventDefault();
	
			if (modalDialogElement) {
				modalDialogElement.focus();
			}
	
			return;
		}
	
		const firstElement = focusableElements[0];
		const lastElement = focusableElements[focusableElements.length - 1];
	
		if (event.shiftKey && document.activeElement === firstElement) {
			event.preventDefault();
			lastElement.focus();
			return;
		}
	
		if (!event.shiftKey && document.activeElement === lastElement) {
			event.preventDefault();
			firstElement.focus();
		}
	}

	/* -------- OPEN AND CLOSE -------- */

	/* Insert DOM content and open the modal */
	function openContent(content) {
		if (!(content instanceof Node)) {
			return;
		}

		if (!initialized && !init()) {
			return;
		}

		modalBodyElement.replaceChildren(content);

		const modalTitle = modalBodyElement.querySelector('h1, h2, h3, h4, h5, h6');

		if (modalTitle) {
			modalTitle.id = 'tmv-event-modal-title';
			modalDialogElement.setAttribute('aria-labelledby', modalTitle.id);
			modalDialogElement.removeAttribute('aria-label');
		} else {
			modalDialogElement.removeAttribute('aria-labelledby');
			modalDialogElement.setAttribute('aria-label', labels.eventDetails);
		}

		previouslyFocusedElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;

		modalElement.classList.add('is-open');
		modalElement.setAttribute('aria-hidden', 'false');

		document.body.classList.add('tmv-modal-open');

		if (modalCloseElement) {
			modalCloseElement.focus();
		} else if (modalDialogElement) {
			modalDialogElement.focus();
		}
	}

	/* Close the modal and restore the previous focus */
	function close() {
		if (!modalElement) {
			return;
		}

		modalElement.classList.remove('is-open');
		modalElement.setAttribute('aria-hidden', 'true');

		document.body.classList.remove('tmv-modal-open');

		if (previouslyFocusedElement && document.contains(previouslyFocusedElement)) {
			previouslyFocusedElement.focus();
		}

		previouslyFocusedElement = null;
	}

	/* Open a single event in the modal */
	function openEvent(event, options = {}) {
		const eventElement = getEventElement(event, options);

		if (!eventElement) {
			return;
		}

		openContent(eventElement);
	}

	/* Open all events occurring on one day */
	function openDay(date, events) {
		const dayElement = getDayElement(date, events);

		if (!dayElement) {
			return;
		}

		openContent(dayElement);
	}

	/* -------- PUBLIC API -------- */

	api.init = init;
	api.getEventElement = getEventElement;
	api.openEvent = openEvent;
	api.openDay = openDay;
	api.close = close;

})(window.TMVEventModal);
