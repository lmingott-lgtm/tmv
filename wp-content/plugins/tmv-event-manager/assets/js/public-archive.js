/* ======================================================================
   PUBLIC ARCHIVE JAVASCRIPT
-------------------------------------------------------------------------
   Loads, filters, paginates, and renders the public TMV event archive
====================================================================== */

document.addEventListener('DOMContentLoaded', function () {
	
	/* -------- INITIALIZATION -------- */

	const archive = document.querySelector('.tmv-archive');

	if (!archive || typeof TMVEventArchive === 'undefined' || typeof TMVEventUI === 'undefined') {
		return;
	}

	const form		= document.getElementById('tmv-archive-filters');
	const status	= document.getElementById('tmv-archive-status');
	const list		= document.getElementById('tmv-archive-list');

	const pagination		= document.getElementById('tmv-archive-pagination');
	const previousButton	= document.getElementById('tmv-archive-previous');
	const nextButton		= document.getElementById('tmv-archive-next');
	const pageInfo			= document.getElementById('tmv-archive-page-info');

	if (!form || !status || !list || !pagination || !previousButton || !nextButton || !pageInfo) {
		return;
	}
	
	let currentPage = Math.max(1, parseInt(new URLSearchParams(window.location.search).get('tmv_page'), 10) || 1);
	let totalPages = 1;

	/* Initialize filter synchronization */
	const urlSyncedFilters = TMVEventUI.initUrlSyncedFilters({
		form: form,
		filters: [
			{
				field: 'institution',
				parameter: 'institution'
			},
			{
				field: 'format',
				parameter: 'format'
			},
			{
				field: 'research_area',
				parameter: 'research_area'
			},
			{
				field: 'event_type',
				parameter: 'event_type'
			}
		]
	});

	/* -------- TEMPLATE UTILITIES -------- */

	/* Clone the first root element of one template */
	function cloneTemplate(templateId) {
		const template = document.getElementById(templateId);

		if (!(template instanceof HTMLTemplateElement) || !template.content.firstElementChild) {
			return null;
		}

		return template.content.firstElementChild.cloneNode(true);
	}

	/* Set one element's text and visibility */
	function setText(element, value) {
		if (!element) {
			return;
		}

		const text = String(value || '');

		element.textContent = text;
		element.hidden = !text;
	}

	/* -------- DATE UTILITIES -------- */

	const dayFormatter		= new Intl.DateTimeFormat('en-GB', {day: '2-digit'});
	const dayMonthFormatter	= new Intl.DateTimeFormat('en-GB', {day: '2-digit', month: 'long'});

	/* Return the last visible date of one occurrence */
	function getOccurrenceEndDate(occurrence) {
		const startDate	= TMVEventUI.getEventDate(occurrence.start);
		const endDate	= TMVEventUI.getEventDate(occurrence.end);

		if (!endDate) {
			return startDate;
		}

		const lastDate = new Date(endDate);

		/* All-day end dates are exclusive, so the last visible day is the previous one */
		if (occurrence.allDay) {
			lastDate.setDate(lastDate.getDate() - 1);
		}

		return (startDate && lastDate < startDate) ? startDate : lastDate;
	}

	/* Return the first date, the last date and the number of occurrences of one event */
	function getEventRange(event) {
		const occurrences = TMVEventUI.getEventOccurrences(event);

		let firstDate	= null;
		let lastDate	= null;

		occurrences.forEach(function (occurrence) {
			const startDate = TMVEventUI.getEventDate(occurrence.start);

			if (!startDate) {
				return;
			}

			const endDate = getOccurrenceEndDate(occurrence) || startDate;

			if (!firstDate || startDate < firstDate) {
				firstDate = startDate;
			}

			if (!lastDate || endDate > lastDate) {
				lastDate = endDate;
			}
		});

		return {
			firstDate: firstDate,
			lastDate: lastDate,
			count: occurrences.length
		};
	}

	/* Return one compact date range */
	function formatDateRange(firstDate, lastDate) {
		if (!firstDate) {
			return '';
		}

		const firstText = TMVEventUI.formatDateOnly(firstDate, false);

		if (!lastDate || firstDate.toDateString() === lastDate.toDateString()) {
			return firstText;
		}

		const lastText = TMVEventUI.formatDateOnly(lastDate, false);

		/* 28 December 2024 – 3 January 2025 */
		if (firstDate.getFullYear() !== lastDate.getFullYear()) {
			return `${firstText} – ${lastText}`;
		}

		/* 28 March – 3 April 2024 */
		if (firstDate.getMonth() !== lastDate.getMonth()) {
			return `${dayMonthFormatter.format(firstDate)} – ${lastText}`;
		}

		/* 12–15 March 2024 */
		return `${dayFormatter.format(firstDate)}–${lastText}`;
	}

	/* -------- EVENT RENDERING -------- */

/* Render the contained events of one event as a list of titles */
	function renderContainedEvents(listElement, event) {
		if (!listElement) {
			return;
		}

		const relationships = event.event_relationships && typeof event.event_relationships === 'object' ? event.event_relationships : {};
		const containedEvents = Array.isArray(relationships.contained_events) ? relationships.contained_events : [];

		containedEvents.forEach(function (containedEvent) {
			if (!containedEvent || typeof containedEvent !== 'object' || !containedEvent.title) {
				return;
			}

			const itemElement = cloneTemplate('tmv-archive-contained-template');

			if (!itemElement) {
				return;
			}

			setText(itemElement, containedEvent.title);

			listElement.appendChild(itemElement);
		});

		listElement.hidden = !listElement.children.length;
	}

	/* Render one archive entry */
	/* NOTE: The archive endpoint returns plain event objects, so their fields are read directly;
	   the calendar instead wraps the same data into FullCalendar events */
	function createEventElement(event, range) {
		const element = cloneTemplate('tmv-archive-event-template');

		if (!element) {
			return null;
		}

		const title = String(event.title || '');

		setText(element.querySelector('[data-tmv-archive-event-title]'), title);
		setText(element.querySelector('[data-tmv-archive-event-type]'), TMVEventUI.getTermNames(event.event_types));

		/* Occurrence dates */
		let dateText = formatDateRange(range.firstDate, range.lastDate);

		if (dateText && range.count > 1) {
			dateText += ` · ${range.count} ${TMVEventArchive.labels.occurrences}`;
		}

		setText(element.querySelector('[data-tmv-archive-event-dates]'), dateText);

		/* Contained events */
		renderContainedEvents(element.querySelector('[data-tmv-archive-contained]'), event);

		/* Link to the event page */
		const linkElement = element.querySelector('[data-tmv-archive-event-link]');

		if (linkElement) {
			const safeUrl = TMVEventUI.getSafeUrl(event.url);

			if (safeUrl) {
				linkElement.href = safeUrl;

				linkElement.setAttribute('aria-label', `${TMVEventArchive.labels.view}: ${title}`);
				linkElement.setAttribute('data-tooltip', TMVEventArchive.labels.view);
			} else {
				linkElement.hidden = true;
			}
		}

		return element;
	}

	/* Render the current archive event page, grouped by year */
	function renderEvents(events) {
		list.replaceChildren();

		if (!events.length) {
			status.textContent = TMVEventArchive.labels.empty;

			return;
		}

		status.textContent = '';

		let currentYear			= null;
		let currentYearElement	= null;

		events.forEach(function (event) {
			const range = getEventRange(event);
			const eventElement = createEventElement(event, range);

			if (!eventElement) {
				return;
			}

			const year = range.firstDate ? range.firstDate.getFullYear() : null;

			/* NOTE: Events arrive already ordered by the REST endpoint, so a new year group is
			   opened whenever the year changes */
			if (!currentYearElement || year !== currentYear) {
				const groupElement = cloneTemplate('tmv-archive-year-template');

				if (!groupElement) {
					return;
				}

				setText(
					groupElement.querySelector('[data-tmv-archive-year]'),
					year !== null ? String(year) : TMVEventArchive.labels.undated
				);

				currentYear			= year;
				currentYearElement	= groupElement.querySelector('[data-tmv-archive-events]');

				list.appendChild(groupElement);
			}

			currentYearElement.appendChild(eventElement);
		});
	}

	/* Update the archive pagination controls */
	function renderPagination(data) {
		currentPage = Number(data.page || 1);
		totalPages = Number(data.total_pages || 1);
	
		pagination.hidden = totalPages <= 1;
		previousButton.hidden = currentPage <= 1;
		nextButton.hidden = currentPage >= totalPages;
	
		pageInfo.textContent =
			`${TMVEventArchive.labels.page} ${currentPage} `
			+ `${TMVEventArchive.labels.of} ${totalPages}`;
	}

	/* -------- REQUEST PARAMETERS -------- */

	/* Return the REST request parameters for the current filters and page */
	function getParameters() {
		const parameters = new URLSearchParams();

		Object.entries(TMVEventUI.getFilterParameters(form)).forEach(function ([parameter, value]) {
			if (value) {
				parameters.set(parameter, value);
			}
		});

		parameters.set('page', currentPage);
		parameters.set('per_page', TMVEventArchive.perPage || 10);

		return parameters;
	}

	/* -------- DATA LOADING -------- */

	/* Load and render the current archive page */
	async function loadEvents() {
		if (urlSyncedFilters) {
			urlSyncedFilters.update({
				tmv_page: currentPage > 1 ? currentPage : null
			});
		}

		status.textContent = TMVEventArchive.labels.loading;

		list.replaceChildren();

		pagination.hidden		= true;
		previousButton.hidden	= true;
		nextButton.hidden		= true;

		try {
			const response = await fetch(`${TMVEventArchive.endpoint}?${getParameters()}`);

			if (!response.ok) {
				throw new Error(`HTTP ${response.status}`);
			}

			const data = await response.json();

			renderEvents(Array.isArray(data.events) ? data.events : []);
			renderPagination(data.pagination || {});
		} catch (error) {
			console.error('TMV archive request failed:', error);

			status.textContent = TMVEventArchive.labels.error;
			pagination.hidden = true;
		}
	}

	/* -------- USER INTERACTIONS -------- */

	form.addEventListener('submit', function (event) {
		event.preventDefault();

		currentPage = 1;

		loadEvents();
	});

	form.addEventListener('reset', function () {
		window.requestAnimationFrame(function () {
			currentPage = 1;

			loadEvents();
		});
	});

	previousButton.addEventListener('click', function () {
		if (currentPage <= 1) {
			return;
		}

		currentPage--;
		loadEvents();
	});

	nextButton.addEventListener('click', function () {
		if (currentPage >= totalPages) {
			return;
		}

		currentPage++;
		loadEvents();
	});

	loadEvents();
});
