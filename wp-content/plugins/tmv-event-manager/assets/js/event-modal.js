/* =================================================
   EVENT MODAL JAVASCRIPT
----------------------------------------------------
   Renders and manages the public TMV event modal
================================================= */

window.TMVEventModal = window.TMVEventModal || {};

(function (api) {
	'use strict';

	/* -------- INITIALIZATION -------- */

	let modalElement       = null; /* Overlay covering the page */
	let modalDialogElement = null; /* Dialog box holding the content */
	let modalBodyElement   = null; /* Area the rendered content is written into */
	let modalCloseElement  = null; /* Close button */
	let configElement      = null; /* Element carrying the labels printed by PHP */

	let previouslyFocusedElement = null; /* Element to give the focus back to on closing */
	let initialized              = false;

	/* Localized labels printed by the PHP template */
	let labels = {
		from:         '',
		to:           '',
		until:        '',
		event:        '',
		eventDetails: ''
	};


	/* INITIALIZE THE MODAL ELEMENTS AND INTERACTIONS */
	function init() {
		if (initialized) {
			return true;
		}

		modalElement       = document.getElementById('tmv-event-modal');
		modalDialogElement = document.getElementById('tmv-event-modal-dialog');
		modalBodyElement   = document.getElementById('tmv-event-modal-body');
		modalCloseElement  = document.getElementById('tmv-event-modal-close');

		configElement = document.getElementById('tmv-event-modal-config');

		/* Without the shared module or the three core elements the modal cannot work */
		if (typeof TMVEventUI === 'undefined' || !modalElement || !modalDialogElement || !modalBodyElement) {
			return false;
		}

		/* NOTE: The modal is moved to the end of <body> so that everything else can be made inert
	   while it is open, whatever the theme happens to nest it inside. It is positioned fixed
	   and styled by class alone, so the move changes nothing visually */
		if (modalElement.parentElement !== document.body) {
			document.body.appendChild(modalElement);
		}

		if (configElement) {
			labels = {
				from:         configElement.dataset.from || '',
				to:           configElement.dataset.to || '',
				until:        configElement.dataset.until || '',
				event:        configElement.dataset.event || '',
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

			trapFocus(event); /* Any other key may be Tab, which must stay inside the modal */
		});

		initialized = true;

		return true;
	}

	/* -------- TEMPLATE UTILITIES -------- */

	/* LOCAL WRAPPERS FOR THE SHARED DOM UTILITIES */
	function cloneTemplate(templateId, wholeContent) {
		return TMVEventUI.cloneTemplate(templateId, wholeContent);
	}


	function setText(element, value) {
		return TMVEventUI.setText(element, value);
	}


	/* SHOW OR HIDE ONE ELEMENT */
	function setVisible(element, visible) {
		if (!element) {
			return;
		}

		element.hidden = !visible;
	}


	/* SET A SAFE URL ON ONE LINK, AND REPORT WHETHER THE LINK IS USABLE */
	function setLink(link, url) {
		if (!link) {
			return false;
		}

		const safeUrl = TMVEventUI.getSafeUrl(url);

		/* An unusable URL leaves the link without a destination */
		if (!safeUrl) {
			link.removeAttribute('href');
			return false;
		}

		link.href = safeUrl;

		return true;
	}


	/* RETURN A LOCAL YYYY-MM-DD KEY */
	/* NOTE: Built from the local date parts and not from toISOString(), which converts to UTC and
	   would move an occurrence to the previous or the following day depending on the timezone */
	function getLocalDateKey(date) {
		if (!(date instanceof Date)) {
			return '';
		}

		const year  = date.getFullYear();
		const month = String(date.getMonth() + 1).padStart(2, '0');
		const day   = String(date.getDate()).padStart(2, '0');

		return `${year}-${month}-${day}`;
	}

	/* -------- EVENT OCCURRENCES -------- */

	/* RENDER ONE EVENT OCCURRENCE */
	function createOccurrenceElement(occurrence) {
		if (!occurrence || typeof occurrence !== 'object') {
			return null;
		}

		const startDateObject = TMVEventUI.getEventDate(occurrence.start);

		/* An occurrence without a readable start date cannot be displayed */
		if (!startDateObject) {
			return null;
		}

		const element = cloneTemplate('tmv-event-occurrence-template');

		if (!element) {
			return null;
		}

		const endDateObject = TMVEventUI.getEventDate(occurrence.end);
		const allDay        = Boolean(occurrence.allDay);

		/* FullCalendar treats the all-day end date as exclusive, so the last visible day is the previous one */
		const displayEndDate = endDateObject ? new Date(endDateObject) : null;

		if (displayEndDate && allDay) {
			displayEndDate.setDate(displayEndDate.getDate() - 1);
		}

		setText(element?.querySelector('[data-tmv-occurrence-start-date]'), TMVEventUI.formatDateOnly(startDateObject));

		/* Render the end date only when the occurrence spans more than one day */
		if (displayEndDate && getLocalDateKey(startDateObject) !== getLocalDateKey(displayEndDate)) {
			const dateToLabel = element?.querySelector('[data-tmv-label-date-to]');

			if (dateToLabel) {
				dateToLabel.textContent = ` ${labels.to} `;
			}

			setText(element?.querySelector('[data-tmv-occurrence-end-date]'), TMVEventUI.formatDateOnly(displayEndDate));
			setVisible(element?.querySelector('[data-tmv-occurrence-end-date-group]'), true);
		}

		/* A date-only occurrence stops here: it carries no timetable */
		if (allDay) {
			return element;
		}

		/* Render the start time */
		const startTime = TMVEventUI.formatTimeOnly(startDateObject);

		if (!startTime) {
			return element;
		}

		const fromLabel = element?.querySelector('[data-tmv-label-from]');

		if (fromLabel) {
			fromLabel.textContent = `${labels.from} `;
		}

		setText(element?.querySelector('[data-tmv-occurrence-start-time]'), startTime);
		setVisible(element?.querySelector('[data-tmv-occurrence-time-group]'), true);

		/* Render the optional end time */
		const endTime = endDateObject ? TMVEventUI.formatTimeOnly(endDateObject) : '';

		if (!endTime) {
			return element;
		}

		const timeToLabel = element?.querySelector('[data-tmv-label-time-to]');

		if (timeToLabel) {
			timeToLabel.textContent = ` ${labels.to} `;
		}

		setText(element?.querySelector('[data-tmv-occurrence-end-time]'), endTime);
		setVisible(element?.querySelector('[data-tmv-occurrence-end-time-group]'), true);

		return element;
	}

	/* -------- SPEAKERS AND AREAS -------- */

	/* RENDER ONE SPEAKER */
	function createSpeakerElement(speaker) {
		if (!speaker || typeof speaker !== 'object') {
			return null;
		}

		const name = [speaker.first_name || '', speaker.last_name || ''].filter(Boolean).join(' ');

		/* A speaker with no name is not displayed at all */
		if (!name) {
			return null;
		}

		const element = cloneTemplate('tmv-event-speaker-template');

		if (!element) {
			return null;
		}

		const nameElement        = element?.querySelector('[data-tmv-speaker-name]');
		const lineBreakElement   = element?.querySelector('[data-tmv-speaker-line-break]');
		const affiliationElement = element?.querySelector('[data-tmv-speaker-affiliation]');

		setText(nameElement, name);

		/* The line break only appears when there is an affiliation below the name */
		if (speaker.affiliation) {
			setText(affiliationElement, speaker.affiliation);
			setVisible(lineBreakElement, true);
		}

		return element;
	}


	/* RENDER ONE RESEARCH-AREA BADGE */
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

	/* RETURN THE LOCAL DATE KEY OF THE LAST DAY COVERED BY ONE OCCURRENCE */
	function getOccurrenceLastDateKey(occurrence, startObject) {
		return getLocalDateKey(TMVEventUI.getOccurrenceLastDate(occurrence)) || getLocalDateKey(startObject);
	}


	/* GROUP CONTAINED-EVENT OCCURRENCES BY LOCAL DATE, WITH ONE ENTRY PER DAY COVERED */
	/* NOTE: This mirrors TMV_EM_Event_Datetime::group_contained_events_by_date() in PHP, which is
	   the source of truth for the same rules on single event pages. Any change to the grouping,
	   the ordering or the first/last-day flags must be applied to both.
	   The duplication is deliberate for now: removing it means having the REST layer return the
	   contained events already grouped, which changes the calendar payload and therefore the cache
	   key. That is a separate step, to be done on its own and verified on its own. */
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

				/* The cursor walks the occurrence one day at a time, starting at midnight */
				const currentDate = new Date(startObject);
				currentDate.setHours(0, 0, 0, 0);

				let dateKey   = firstDateKey;
				let dayNumber = 0;

				/* One entry per day covered by the occurrence */
				/* NOTE: The 366-day cap is a safety net: a corrupted end date would otherwise loop forever */
				while (dateKey <= lastDateKey && dayNumber < 366) {
					dayNumber++;

					if (!groups[dateKey]) {
						groups[dateKey] = [];
					}

					/* The first day sorts by its real start time, the following ones by midnight */
					groups[dateKey].push({
						event:      containedEvent,
						occurrence: occurrence,
						sortObject: dayNumber === 1 ? startObject : new Date(currentDate),
						isFirstDay: dayNumber === 1,
						isLastDay:  dateKey === lastDateKey
					});

					currentDate.setDate(currentDate.getDate() + 1);
					dateKey = getLocalDateKey(currentDate);
				}
			});
		});

		return groups;
	}


	/* RENDER ONE CONTAINED EVENT */
	function createContainedEventElement(dateEvent) {
		if (!dateEvent || typeof dateEvent !== 'object') {
			return null;
		}

		const containedEvent = dateEvent.event;
		const occurrence     = dateEvent.occurrence || {};
		const startObject    = TMVEventUI.getEventDate(occurrence.start);

		if (!containedEvent || !startObject || !containedEvent.title) {
			return null;
		}

		const element = cloneTemplate('tmv-contained-event-template');

		if (!element) {
			return null;
		}

		const endObject = TMVEventUI.getEventDate(occurrence.end);
		const hasTime   = !Boolean(occurrence.allDay);

		const startTime = hasTime ? TMVEventUI.formatTimeOnly(startObject) : '';
		const endTime   = hasTime && endObject ? TMVEventUI.formatTimeOnly(endObject) : '';

		const eventTypes = TMVEventUI.getTermNames(containedEvent.event_types);
		const format     = TMVEventUI.getTermNames(containedEvent.format);
		const venue      = TMVEventUI.getVenueText(containedEvent.venue);

		const timeElement     = element?.querySelector('[data-tmv-contained-time]');
		const titleElement    = element?.querySelector('[data-tmv-contained-title]');
		const typeElement     = element?.querySelector('[data-tmv-contained-type]');
		const locationElement = element?.querySelector('[data-tmv-contained-location]');
		const formatElement   = element?.querySelector('[data-tmv-contained-format]');
		const venueElement    = element?.querySelector('[data-tmv-contained-venue]');
		const actionElement   = element?.querySelector('[data-tmv-contained-action]');
		const linkElement     = element?.querySelector('[data-tmv-contained-link]');

		setText(titleElement, containedEvent.title);

		let timeText = '';

		/* A day in the middle of a multi-day occurrence carries no time at all */
		if (dateEvent.isFirstDay && dateEvent.isLastDay) {
			timeText = startTime && endTime && endTime !== startTime ? `${startTime}–${endTime}` : startTime;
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

		setVisible(locationElement, Boolean(format || venue)); /* The location line needs at least one of the two */

		const hasLink = setLink(linkElement, containedEvent.url);

		setVisible(actionElement, hasLink);

		return element;
	}


	/* RENDER ONE CONTAINED-EVENT DAY GROUP */
	function createContainedDayElement(dateEvents) {
		if (!Array.isArray(dateEvents) || !dateEvents.length) {
			return null;
		}

		/* Chronological order inside the day */
		dateEvents.sort(function (firstItem, secondItem) {
			return (firstItem.sortObject.getTime() - secondItem.sortObject.getTime());
		});

		const element = cloneTemplate('tmv-contained-day-template', true);

		if (!element) {
			return null;
		}

		const dateLabel = TMVEventUI.formatDateOnly(dateEvents[0].sortObject);

		const titleElement  = element?.querySelector('[data-tmv-contained-day-title]');
		const eventsElement = element?.querySelector('[data-tmv-contained-day-events]');

		setText(titleElement, dateLabel);

		dateEvents.forEach(function (dateEvent) {
			const eventElement = createContainedEventElement(dateEvent);

			if (eventElement && eventsElement) {
				eventsElement.appendChild(eventElement);
			}
		});

		/* A group whose events could all not be rendered is discarded entirely */
		if (!eventsElement || !eventsElement.children.length) {
			return null;
		}

		return element;
	}

	/* -------- SHARED EVENT RENDERING -------- */

	/* RETURN THE DISPLAY DATA SHARED BY EVERY EVENT RENDERING */
	/* NOTE: The same function serves both FullCalendar events, whose data live under extendedProps,
	   and the plain event objects the single event page works with */
	function getEventDisplayData(event) {
		const props = event.extendedProps && typeof event.extendedProps === 'object' ? event.extendedProps : event;

		return {
			props:      props,
			title:      event.title || props.title || '',
			eventTypes: TMVEventUI.getTermNames(props.event_types),
			format:     TMVEventUI.getTermNames(props.format),
			venue:      TMVEventUI.getVenueText(props.venue),
			url:        event.url || props.url || props.link || ''
		};
	}


	/* FILL ONE SECTION WITH RENDERED ITEMS AND SHOW IT ONLY WHEN IT HAS CONTENT */
	function renderCollection(container, section, items, createItemElement) {
		if (container && Array.isArray(items)) {
			items.forEach(function (item) {
				const itemElement = createItemElement(item);

				/* Items that could not be rendered are simply skipped */
				if (itemElement) {
					container.appendChild(itemElement);
				}
			});
		}

		setVisible(section, Boolean(container && container.children.length));
	}


	/* RENDER THE FORMAT BADGE AND THE VENUE TEXT INTO ONE SECTION */
	/* NOTE: The prefix selects the template being filled, so the same function serves the event
	   summary and the mobile day summary, which use the same markup with different attribute names */
	function renderFormatAndVenue(element, prefix, format, venue) {
		if (format) {
			setText(element?.querySelector(`[data-tmv-${prefix}-format]`), `${format} ${labels.event}`);
		}

		if (venue) {
			setText(element?.querySelector(`[data-tmv-${prefix}-venue]`), venue);
		}

		setVisible(element?.querySelector(`[data-tmv-${prefix}-format-section]`), Boolean(format || venue));
	}


	/* RENDER THE LINK TO THE EVENT PAGE INTO ONE SECTION */
	function renderEventAction(element, prefix, url, showAction) {
		const hasAction = showAction !== false && setLink(element?.querySelector(`[data-tmv-${prefix}-link]`), url);

		setVisible(element?.querySelector(`[data-tmv-${prefix}-actions]`), hasAction);
	}

	/* -------- COMPLETE EVENT RENDERING -------- */

	/* RETURN THE RENDERED DOM ELEMENT FOR A SINGLE EVENT */
	function getEventElement(event, options = {}) {
		if (typeof TMVEventUI === 'undefined' || !event || typeof event !== 'object') {
			return null;
		}

		const element = cloneTemplate('tmv-event-summary-template');

		if (!element) {
			return null;
		}

		const data = getEventDisplayData(event);

		setText(element?.querySelector('[data-tmv-event-title]'), data.title);
		setText(element?.querySelector('[data-tmv-event-type]'), data.eventTypes);

		/* Render occurrences */
		renderCollection(
			element?.querySelector('[data-tmv-event-datetime]'),
			element?.querySelector('[data-tmv-event-datetime-section]'),
			TMVEventUI.getEventOccurrences(event),
			function (occurrence) {
				return createOccurrenceElement(occurrence);
			}
		);

		renderFormatAndVenue(element, 'event', data.format, data.venue);

		/* Render speakers */
		renderCollection(
			element?.querySelector('[data-tmv-event-speakers]'),
			element?.querySelector('[data-tmv-event-speakers-section]'),
			data.props.speakers,
			createSpeakerElement
		);

		/* Render research areas */
		renderCollection(
			element?.querySelector('[data-tmv-event-areas]'),
			element?.querySelector('[data-tmv-event-areas-section]'),
			data.props.research_areas,
			createAreaElement
		);

		/* Render contained events, grouped by day */
		const relationships   = data.props.event_relationships && typeof data.props.event_relationships === 'object' ? data.props.event_relationships : {};
		const containedGroups = groupContainedEventsByDate(Array.isArray(relationships.contained_events) ? relationships.contained_events : []);

		/* The keys are YYYY-MM-DD, so sorting them alphabetically sorts them chronologically */
		renderCollection(
			element?.querySelector('[data-tmv-contained-events]'),
			element?.querySelector('[data-tmv-contained-events-section]'),
			Object.keys(containedGroups).sort(),
			function (dateKey) {
				return createContainedDayElement(containedGroups[dateKey]);
			}
		);

		renderEventAction(element, 'event', data.url, options.showAction);

		return element;
	}


	/* RENDER ONE EVENT INSIDE THE MOBILE DAY SUMMARY */
	function createDayEventElement(event) {
		if (!event || typeof event !== 'object') {
			return null;
		}

		const element = cloneTemplate('tmv-day-event-template');

		if (!element) {
			return null;
		}

		const data = getEventDisplayData(event);

		/* NOTE: An occurrence with no timetable leaves its time cell empty, exactly as the List View
		   does: a date-only occurrence means the time is not known yet, not that it lasts all day */
		let timeLabel = '';

		/* A timed event shows its start, and its end when it has one */
		if (!event.allDay && event.start) {
			timeLabel = TMVEventUI.formatTimeOnly(event.start);

			if (event.end) {
				timeLabel += `–${TMVEventUI.formatTimeOnly(event.end)}`;
			}
		}

		setText(element?.querySelector('[data-tmv-day-event-time]'), timeLabel);
		setText(element?.querySelector('[data-tmv-day-event-title]'), data.title);
		setText(element?.querySelector('[data-tmv-day-event-type]'), data.eventTypes);

		renderFormatAndVenue(element, 'day-event', data.format, data.venue);
		renderEventAction(element, 'day-event', data.url, true);

		return element;
	}


	/* RENDER ALL EVENTS OCCURRING ON ONE DAY */
	function getDayElement(date, events) {
		if (!(date instanceof Date) || !Array.isArray(events) || !events.length) {
			return null;
		}

		const element = cloneTemplate('tmv-day-summary-template');

		if (!element) {
			return null;
		}

		const titleElement  = element?.querySelector('[data-tmv-day-title]');
		const eventsElement = element?.querySelector('[data-tmv-day-events]');

		setText(titleElement, TMVEventUI.formatDateOnly(date));

		events.forEach(function (event) {
			const eventElement = createDayEventElement(event);

			if (eventElement && eventsElement) {
				eventsElement.appendChild(eventElement);
			}
		});

		/* A day whose events could all not be rendered opens no modal at all */
		if (!eventsElement || !eventsElement.children.length) {
			return null;
		}

		return element;
	}


	/* RETURN ALL CURRENTLY FOCUSABLE ELEMENTS INSIDE THE MODAL */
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
			/* An element that is hidden or not laid out cannot receive the focus */
			return (element instanceof HTMLElement && !element.hidden && element.offsetParent !== null);
		});
	}


	/* KEEP KEYBOARD FOCUS INSIDE THE OPEN MODAL */
	/* NOTE: Without this, Tab would walk out of the modal and into the page behind it, which is
	   still visible: the dialog is an overlay, not a separate document */
	function trapFocus(event) {
		if (event.key !== 'Tab' || !modalElement || !modalElement.classList.contains('is-open')) {
			return;
		}

		const focusableElements = getFocusableElements();

		/* With nothing focusable inside, the focus stays on the dialog itself */
		if (!focusableElements.length) {
			event.preventDefault();

			if (modalDialogElement) {
				modalDialogElement.focus();
			}

			return;
		}

		const firstElement = focusableElements[0];
		const lastElement  = focusableElements[focusableElements.length - 1];

		/* Both ends of the list wrap around to the other one */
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

	/* INSERT DOM CONTENT AND OPEN THE MODAL */
	function openContent(content) {
		if (!(content instanceof Node)) {
			return;
		}

		if (!initialized && !init()) {
			return;
		}

		modalBodyElement.replaceChildren(content);

		const modalTitle = modalBodyElement.querySelector('h1, h2, h3, h4, h5, h6');

		/* NOTE: Screen readers announce the dialog through its heading when there is one, and
		   through the generic label otherwise: the two attributes must never be set together */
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

		document.body.classList.add('tmv-modal-open'); /* Blocks the scrolling of the page behind */

		setBackgroundInert(true);

		/* The focus moves into the modal, on the close button when there is one */
		if (modalCloseElement) {
			modalCloseElement.focus();
		} else if (modalDialogElement) {
			modalDialogElement.focus();
		}
	}


	/* CLOSE THE MODAL AND RESTORE THE PREVIOUS FOCUS */
	function close() {
		if (!modalElement) {
			return;
		}

		modalElement.classList.remove('is-open');
		modalElement.setAttribute('aria-hidden', 'true');

		document.body.classList.remove('tmv-modal-open');

		setBackgroundInert(false);

		/* The element is only refocused when it is still in the page */
		if (previouslyFocusedElement && document.contains(previouslyFocusedElement)) {
			previouslyFocusedElement.focus();
		}

		previouslyFocusedElement = null;
	}


	/* MAKE EVERYTHING OUTSIDE THE MODAL INERT, OR BRING IT BACK */
	/* NOTE: The focus trap already kept the keyboard inside the modal, but the page behind stayed
	   readable to assistive technology, which could still navigate it by headings. inert removes a
	   branch from every means of access at once: focus, screen readers and pointer */
	function setBackgroundInert(inert) {
		Array.from(document.body.children).forEach(function (child) {
			if (child !== modalElement) {
				child.toggleAttribute('inert', inert);
			}
		});
	}


	/* OPEN A SINGLE EVENT IN THE MODAL */
	function openEvent(event, options = {}) {
		const eventElement = getEventElement(event, options);

		if (!eventElement) {
			return;
		}

		openContent(eventElement);
	}


	/* OPEN ALL EVENTS OCCURRING ON ONE DAY */
	function openDay(date, events) {
		const dayElement = getDayElement(date, events);

		if (!dayElement) {
			return;
		}

		openContent(dayElement);
	}

	/* -------- PUBLIC API -------- */

	api.init      = init;
	api.openEvent = openEvent;
	api.openDay   = openDay;
	api.close     = close;

})(window.TMVEventModal);
