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

	/* Return localized labels printed by the PHP template */
	function getLabels() {
		const dataset = configElement ? configElement.dataset : {};

		return {
			allDay: dataset.allDay || 'Not specified',
			from: dataset.from || 'from',
			to: dataset.to || 'to',
			event: dataset.event || 'event',
			eventDetails: dataset.eventDetails || 'Event details'
		};
	}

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

	/* Return the requested event-summary variant */
	function getTemplateVariant(options = {}) {
		return options.variant === 'short' ? 'short' : 'standard';
	}

	/* Clone the first element contained in a template */
	function cloneTemplate(templateId) {
		const template = document.getElementById(templateId);

		if (!(template instanceof HTMLTemplateElement) || !template.content.firstElementChild) {
			return null;
		}

		return template.content.firstElementChild.cloneNode(true);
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

	/* Replace a template heading with the requested heading level */
	function setHeading(container, selector, level, text) {
		const currentHeading = getElement(container, selector);

		if (!currentHeading) {
			return null;
		}

		const allowedLevels	= ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];
		const headingLevel	= allowedLevels.includes(level) ? level : 'h2';
		const heading		= document.createElement(headingLevel);

		heading.className = currentHeading.className;

		Array.from(currentHeading.attributes).forEach(function (attribute) {
			if (attribute.name !== 'class') {
				heading.setAttribute(attribute.name, attribute.value);
			}
		});

		heading.textContent = String(text || '');

		currentHeading.replaceWith(heading);

		return heading;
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

	/* Format a date without the weekday name */
	function formatShortDate(date) {
		if (!(date instanceof Date)) {
			return '';
		}
	
		return date.toLocaleDateString('en-GB', {
			day: '2-digit',
			month: 'long',
			year: 'numeric'
		});
	}

	/* -------- EVENT OCCURRENCES -------- */

	/* Render one event occurrence */
	function createOccurrenceElement(occurrence, variant = 'standard') {
		if (!occurrence || typeof occurrence !== 'object') {
			return null;
		}

		const element = cloneTemplate(
			'tmv-event-occurrence-template'
		);

		if (!element) {
			return null;
		}

		const labels = getLabels();

		const startDateObject = TMVEventUI.getEventDate(occurrence.start);
		const endDateObject   = TMVEventUI.getEventDate(occurrence.end);

		if (!startDateObject) {
			return null;
		}

		const allDay = Boolean(occurrence.allDay);

		let displayEndDate = endDateObject ? new Date(endDateObject) : null;

		if (displayEndDate && allDay) {
			displayEndDate.setDate(displayEndDate.getDate() - 1);
		}

		const formatDate = variant === 'short' ? formatShortDate : TMVEventUI.formatDateOnly;
		const startDate = formatDate(startDateObject);
		const endDate = displayEndDate ? formatDate(displayEndDate) : '';

		const startDateKey = getLocalDateKey(startDateObject);
		const endDateKey   = displayEndDate ? getLocalDateKey(displayEndDate) : '';

		const showEndDate = Boolean(startDateKey && endDateKey && startDateKey !== endDateKey);

		const startDateElement	= getElement(element, '[data-tmv-occurrence-start-date]');
		const endDateGroup		= getElement(element, '[data-tmv-occurrence-end-date-group]');
		const endDateElement	= getElement(element, '[data-tmv-occurrence-end-date]');
		const dateToLabel		= getElement(element, '[data-tmv-label-date-to]');
				
		const timeGroup			= getElement(element, '[data-tmv-occurrence-time-group]');
		const fromLabel			= getElement(element, '[data-tmv-label-from]');
		const startTimeElement	= getElement(element, '[data-tmv-occurrence-start-time]');
		const endTimeGroup		= getElement(element, '[data-tmv-occurrence-end-time-group]');
		const timeToLabel		= getElement(element, '[data-tmv-label-time-to]');
		const endTimeElement	= getElement(element, '[data-tmv-occurrence-end-time]');

		setText(startDateElement, startDate);
		
		/* Render the optional end date */
		if (showEndDate) {
			if (dateToLabel) {
				dateToLabel.textContent = ` ${labels.to} `;
			}
		
			setText(endDateElement, endDate);
			setVisible(endDateGroup, true);
		}
		
		/* Render the optional event times */
		if (!allDay) {
			const startTime = TMVEventUI.formatTimeOnly(
				startDateObject
			);
		
			const endTime = endDateObject ? TMVEventUI.formatTimeOnly(endDateObject) : '';
		
			if (startTime) {
				if (fromLabel) {
					fromLabel.textContent = `${labels.from} `;
				}
		
				setText(startTimeElement, startTime);
				setVisible(timeGroup, true);
			}
		
			if (startTime && endTime) {
				if (timeToLabel) {
					timeToLabel.textContent = ` ${labels.to} `;
				}
		
				setText(endTimeElement, endTime);
				setVisible(endTimeGroup, true);
			}
		}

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

	/* Group contained-event occurrences by local date */
	function groupContainedEventsByDate(containedEvents) {
		const groups = {};

		containedEvents.forEach(function (containedEvent) {
			if (!containedEvent || typeof containedEvent !== 'object' || !containedEvent.title) {
				return;
			}

			const occurrences = TMVEventUI.getEventOccurrences(containedEvent);

			occurrences.forEach(function (occurrence) {
				const startObject = TMVEventUI.getEventDate(occurrence.start);

				if (!startObject) {
					return;
				}

				const dateKey = getLocalDateKey(startObject);

				if (!dateKey) {
					return;
				}

				if (!groups[dateKey]) {
					groups[dateKey] = [];
				}

				groups[dateKey].push({
					event: containedEvent,
					occurrence: occurrence,
					startObject: startObject
				});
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
		const startObject = dateEvent.startObject;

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
		const typeWrapper		= getElement(element, '[data-tmv-contained-type-wrapper]');
		const typeElement		= getElement(element, '[data-tmv-contained-type]');
		const locationElement	= getElement(element, '[data-tmv-contained-location]');
		const formatElement		= getElement(element, '[data-tmv-contained-format]');
		const venueElement		= getElement(element, '[data-tmv-contained-venue]');
		const actionElement		= getElement(element, '[data-tmv-contained-action]');
		const linkElement		= getElement(element, '[data-tmv-contained-link]');

		setText(titleElement, containedEvent.title);

		if (startTime) {
			const timeText = endTime && endTime !== startTime ? `${startTime}–${endTime}` : startTime;

			setText(timeElement, timeText);
		}

		if (eventTypes) {
			setText(typeElement, eventTypes);
			setVisible(typeWrapper, true);
		}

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
			return (firstItem.startObject.getTime() - secondItem.startObject.getTime());
		});

		const element = cloneTemplate('tmv-contained-day-template');

		if (!element) {
			return null;
		}

		const dateLabel = variant === 'short' ? formatShortDate(dateEvents[0].startObject) : TMVEventUI.formatDateOnly(dateEvents[0].startObject);
		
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

	/* -------- COMPLETE EVENT RENDERING -------- */

	/* Return the rendered DOM element for a single event */
	function getEventElement(event, options = {}) {
		if (typeof TMVEventUI === 'undefined' || !event || typeof event !== 'object') {
			return null;
		}

		const variant = getTemplateVariant(options);
		const eventTemplateId = variant === 'short' ? 'tmv-event-summary-short-template' : 'tmv-event-summary-template';
		const element = cloneTemplate(eventTemplateId);

		if (!element) {
			return null;
		}

		const props = event.extendedProps && typeof event.extendedProps === 'object' ? event.extendedProps : event;

		const eventTitle = event.title || props.title || '';
		const eventTypes = TMVEventUI.getTermNames(props.event_types);
		const format	 = TMVEventUI.getTermNames(props.format);
		const venue		 = TMVEventUI.getVenueText(props.venue);

		const showAction = options.showAction !== false;

		setHeading(element, '[data-tmv-event-title]', options.headingLevel, eventTitle);

		/* Render Event Type */
		const eventTypeElement = getElement(element, '[data-tmv-event-type]');

		setText(eventTypeElement, eventTypes);

		/* Render occurrences */
		const datetimeSection = getElement(element, '[data-tmv-event-datetime-section]');
		const datetimeElement = getElement(element, '[data-tmv-event-datetime]');

		TMVEventUI.getEventOccurrences(event).forEach(
			function (occurrence) {
				const occurrenceElement = createOccurrenceElement(occurrence, variant);

				if (occurrenceElement && datetimeElement) {
					datetimeElement.appendChild(occurrenceElement);
				}
			}
		);

		setVisible(datetimeSection, Boolean(datetimeElement && datetimeElement.children.length)
		);

		/* Render format and venue */
		const formatSection	= getElement(element, '[data-tmv-event-format-section]');
		const formatElement		= getElement(element, '[data-tmv-event-format]');
		const venueElement		= getElement(element, '[data-tmv-event-venue]');

		if (format) {
			setText(formatElement, `${format} ${getLabels().event}`);
		}

		if (venue) {
			setText(venueElement, venue);
		}

		setVisible(formatSection, Boolean(format || venue));

		/* Render speakers */
		const speakersSection = getElement(element, '[data-tmv-event-speakers-section]');
		const speakersElement = getElement(element, '[data-tmv-event-speakers]');

		if (Array.isArray(props.speakers)) {
			props.speakers.forEach(function (speaker) {
				const speakerElement = createSpeakerElement(speaker);

				if (speakerElement && speakersElement) {
					speakersElement.appendChild(speakerElement);
				}
			});
		}

		setVisible(speakersSection, Boolean(speakersElement && speakersElement.children.length));

		/* Render research areas */
		const areasSection = getElement(element, '[data-tmv-event-areas-section]');
		const areasElement = getElement(element, '[data-tmv-event-areas]');

		if (Array.isArray(props.research_areas)) {
			props.research_areas.forEach(function (term) {
				const areaElement = createAreaElement(term);

				if (areaElement && areasElement) {
					areasElement.appendChild(areaElement);
				}
			});
		}

		setVisible(areasSection, Boolean(areasElement && areasElement.children.length));

		/* Render contained events */
		const relationships = props.event_relationships && typeof props.event_relationships === 'object' ? props.event_relationships : {};
		const containedEvents = Array.isArray(relationships.contained_events) ? relationships.contained_events : [];
		
		const containedSection = getElement(element, '[data-tmv-contained-events-section]');
		const containedElement = getElement(element, '[data-tmv-contained-events]');

		const containedGroups =groupContainedEventsByDate(containedEvents);

		Object.keys(containedGroups).sort().forEach(function (dateKey) {
				const dayElement = createContainedDayElement(containedGroups[dateKey], variant);
		
				if (dayElement && containedElement) {
					containedElement.appendChild(dayElement);
				}
			});

		setVisible(containedSection, Boolean(containedElement && containedElement.children.length));

		/* Render action */
		const actionsElement	= getElement(element, '[data-tmv-event-actions]');
		const linkElement		= getElement(element, '[data-tmv-event-link]');
		
		const eventUrl = event.url || props.url || props.link || '';

		const hasAction = showAction && setLink(linkElement, eventUrl);

		setVisible(actionsElement, hasAction);

		return element;
	}

	/* Return serialized event HTML */
	function getEventHtml(event, options = {}) {
		const element = getEventElement(event, options);

		return element ? element.outerHTML : '';
	}

	/* -------- MOBILE DAY RENDERING -------- */

	/* Render one event inside the mobile day summary */
	function createDayEventElement(event) {
		if (!event || typeof event !== 'object') {
			return null;
		}

		const element = cloneTemplate('tmv-day-event-template');

		if (!element) {
			return null;
		}

		const labels = getLabels();

		const props = event.extendedProps && typeof event.extendedProps === 'object' ? event.extendedProps : event;

		const eventTitle = event.title || props.title || '';
		const eventTypes = TMVEventUI.getTermNames(props.event_types);
		const format	 = TMVEventUI.getTermNames(props.format);
		const venue		 = TMVEventUI.getVenueText(props.venue);

		let timeLabel = labels.timeNotSpecified;

		if (!event.allDay && event.start) {
			timeLabel = TMVEventUI.formatTimeOnly(event.start);

			if (event.end) {
				timeLabel += `–${TMVEventUI.formatTimeOnly(event.end)}`;
			}
		}

		setText(getElement(element, '[data-tmv-day-event-time]'), timeLabel);
		setText(getElement(element, '[data-tmv-day-event-title]'), eventTitle);

		const typeSection = getElement(element, '[data-tmv-day-event-type-section]');
		const typeElement = getElement(element, '[data-tmv-day-event-type]');

		if (eventTypes) {
			setText(typeElement, eventTypes);
			setVisible(typeSection, true);
		}

		const formatSection	= getElement(element, '[data-tmv-day-event-location-section]');
		const formatElement		= getElement(element, '[data-tmv-day-event-format]');
		const venueElement		= getElement(element, '[data-tmv-day-event-venue]');

		if (format) {
			setText(formatElement, `${format} ${labels.event}`);
		}

		if (venue) {
			setText(venueElement, venue);
		}

		setVisible(formatSection, Boolean(format || venue)
		);

		const actionsElement	= getElement(element, '[data-tmv-day-event-actions]');
		const linkElement		= getElement(element, '[data-tmv-day-event-link]');
		
		const eventUrl = event.url || props.url || props.link || '';

		const hasLink = setLink(linkElement, eventUrl);

		setVisible(actionsElement, hasLink);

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
			modalDialogElement.setAttribute('aria-label', getLabels().eventDetails);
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
	api.getEventHtml = getEventHtml;
	api.getDayElement = getDayElement;

	api.openEvent = openEvent;
	api.openDay = openDay;
	api.close = close;

})(window.TMVEventModal);
