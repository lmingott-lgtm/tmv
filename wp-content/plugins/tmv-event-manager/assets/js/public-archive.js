/* ======================================================================
   PUBLIC ARCHIVE JAVASCRIPT
-------------------------------------------------------------------------
   Loads, filters, paginates, and renders the public TMV event archive
====================================================================== */

document.addEventListener('DOMContentLoaded', function () {

	/* -------- INITIALIZATION -------- */

	const archive = document.querySelector('.tmv-archive');

	/* Nothing to do outside the archive page, or without the data and the shared module */
	if (!archive || typeof tmvPublicArchive === 'undefined' || typeof TMVEventUI === 'undefined') {
		return;
	}

	const form   = document.getElementById('tmv-archive-filters');
	const status = document.getElementById('tmv-archive-status'); /* Loading, error, and empty-result messages */
	const list   = document.getElementById('tmv-archive-list');

	const pagination     = document.getElementById('tmv-archive-pagination');
	const previousButton = document.getElementById('tmv-archive-previous');
	const nextButton     = document.getElementById('tmv-archive-next');
	const pageInfo       = document.getElementById('tmv-archive-page-info');

	/* A single missing element makes the whole interface unusable */
	if (!form || !status || !list || !pagination || !previousButton || !nextButton || !pageInfo) {
		return;
	}

	/* The page number is read back from the URL, so a shared link reopens the same page */
	let currentPage = Math.max(1, parseInt(new URLSearchParams(window.location.search).get('tmv_page'), 10) || 1);
	let totalPages  = 1;

	/* Keep the active filters reflected in the URL */
	const urlSyncedFilters = TMVEventUI.initUrlSyncedFilters({
		form: form
	});

	/* -------- TEMPLATE UTILITIES -------- */

	/* Local aliases for the shared DOM utilities */
	const cloneTemplate = TMVEventUI.cloneTemplate;
	const setText       = TMVEventUI.setText;

	/* -------- DATE UTILITIES -------- */

	const dayFormatter      = new Intl.DateTimeFormat('en-GB', {day: '2-digit'});             /* 12 */
	const dayMonthFormatter = new Intl.DateTimeFormat('en-GB', {day: '2-digit', month: 'long'}); /* 12 March */


	/* RETURN THE FIRST DATE, THE LAST DATE AND THE NUMBER OF OCCURRENCES OF ONE EVENT */
	function getEventRange(event) {
		const occurrences = TMVEventUI.getEventOccurrences(event);

		let firstDate = null;
		let lastDate  = null;

		occurrences.forEach(function (occurrence) {
			const startDate = TMVEventUI.getEventDate(occurrence.start);

			/* An occurrence without a readable start date is ignored */
			if (!startDate) {
				return;
			}

			const endDate = TMVEventUI.getOccurrenceLastDate(occurrence) || startDate;

			/* The overall range is the widest one across every occurrence */
			if (!firstDate || startDate < firstDate) {
				firstDate = startDate;
			}

			if (!lastDate || endDate > lastDate) {
				lastDate = endDate;
			}
		});

		return {
			firstDate: firstDate,
			lastDate:  lastDate,
			count:     occurrences.length
		};
	}


	/* RETURN ONE COMPACT DATE RANGE, REPEATING ONLY THE PARTS THAT ACTUALLY CHANGE */
	function formatDateRange(firstDate, lastDate) {
		if (!firstDate) {
			return '';
		}

		const firstText = TMVEventUI.formatDateOnly(firstDate, false);

		/* One single day */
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

	/* RENDER THE CONTAINED EVENTS OF ONE EVENT AS A LIST OF TITLES */
	function renderContainedEvents(listElement, event) {
		if (!listElement) {
			return;
		}

		const relationships   = event.event_relationships && typeof event.event_relationships === 'object' ? event.event_relationships : {};
		const containedEvents = Array.isArray(relationships.contained_events) ? relationships.contained_events : [];

		containedEvents.forEach(function (containedEvent) {
			/* An entry with no title would produce an empty list item */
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

		listElement.hidden = !listElement.children.length; /* An empty list is not displayed at all */
	}


	/* RENDER ONE ARCHIVE ENTRY */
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

		/* A multi-occurrence event also states how many occurrences it has */
		if (dateText && range.count > 1) {
			dateText += ` · ${range.count} ${tmvPublicArchive.labels.occurrences}`;
		}

		setText(element.querySelector('[data-tmv-archive-event-dates]'), dateText);

		/* Contained events */
		renderContainedEvents(element.querySelector('[data-tmv-archive-contained]'), event);

		/* Link to the event page */
		const linkElement = element.querySelector('[data-tmv-archive-event-link]');

		if (linkElement) {
			const safeUrl = TMVEventUI.getSafeUrl(event.url);

			/* An unusable URL hides the link instead of producing a broken one */
			if (safeUrl) {
				linkElement.href = safeUrl;

				linkElement.setAttribute('aria-label', `${tmvPublicArchive.labels.view}: ${title}`);
				linkElement.setAttribute('data-tooltip', tmvPublicArchive.labels.view);
			} else {
				linkElement.hidden = true;
			}
		}

		return element;
	}


	/* RENDER THE CURRENT ARCHIVE EVENT PAGE, GROUPED BY YEAR */
	function renderEvents(events) {
		list.replaceChildren();

		if (!events.length) {
			status.textContent = tmvPublicArchive.labels.empty;

			return;
		}

		status.textContent = '';

		let currentYear        = null;
		let currentYearElement = null;

		events.forEach(function (event) {
			const range        = getEventRange(event);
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

				/* Undated events are grouped under their own heading */
				setText(
					groupElement.querySelector('[data-tmv-archive-year]'),
					year !== null ? String(year) : tmvPublicArchive.labels.undated
				);

				currentYear        = year;
				currentYearElement = groupElement.querySelector('[data-tmv-archive-events]');

				list.appendChild(groupElement);
			}

			currentYearElement.appendChild(eventElement);
		});
	}


	/* UPDATE THE ARCHIVE PAGINATION CONTROLS */
	function renderPagination(data) {
		currentPage = Number(data.page || 1);
		totalPages  = Number(data.total_pages || 1);

		/* A single page needs no controls, and the arrows disappear at the two ends */
		pagination.hidden     = totalPages <= 1;
		previousButton.hidden = currentPage <= 1;
		nextButton.hidden     = currentPage >= totalPages;

		pageInfo.textContent = `${tmvPublicArchive.labels.page} ${currentPage} ` + `${tmvPublicArchive.labels.of} ${totalPages}`;
	}

	/* -------- REQUEST PARAMETERS -------- */

	/* RETURN THE REST REQUEST PARAMETERS FOR THE CURRENT FILTERS AND PAGE */
	function getParameters() {
		const parameters = new URLSearchParams();

		/* Only the filters actually set are sent */
		Object.entries(TMVEventUI.getFilterParameters(form)).forEach(function ([parameter, value]) {
			if (value) {
				parameters.set(parameter, value);
			}
		});

		parameters.set('page', currentPage);
		parameters.set('per_page', tmvPublicArchive.perPage || 20);

		return parameters;
	}

	/* -------- DATA LOADING -------- */

	/* LOAD AND RENDER THE CURRENT ARCHIVE PAGE */
	async function loadEvents() {
		/* The first page is the default one, and leaves no parameter in the URL */
		if (urlSyncedFilters) {
			urlSyncedFilters.update({
				tmv_page: currentPage > 1 ? currentPage : null
			});
		}

		/* Reset the interface while the request is in flight */
		status.textContent = tmvPublicArchive.labels.loading;

		list.replaceChildren();

		pagination.hidden     = true;
		previousButton.hidden = true;
		nextButton.hidden     = true;

		try {
			const response = await fetch(`${tmvPublicArchive.endpoint}?${getParameters()}`);

			if (!response.ok) {
				throw new Error(`HTTP ${response.status}`);
			}

			const data = await response.json();

			renderEvents(Array.isArray(data.events) ? data.events : []);
			renderPagination(data.pagination || {});
		} catch (error) {
			console.error('TMV archive request failed:', error);

			status.textContent = tmvPublicArchive.labels.error;
			pagination.hidden  = true;
		}
	}

	/* -------- USER INTERACTIONS -------- */

	/* Any change of the filters restarts from the first page */
	form.addEventListener('submit', function (event) {
		event.preventDefault();

		currentPage = 1;

		loadEvents();
	});

	/* NOTE: The reload is deferred by one frame, so that the browser has already cleared the fields */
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

	loadEvents(); /* First load when the page opens */
});
