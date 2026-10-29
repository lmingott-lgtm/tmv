/* ===============================================================================
   PUBLIC CALENDAR JAVASCRIPT
----------------------------------------------------------------------------------
   Initializes the public FullCalendar interface, filters, and responsive views
=============================================================================== */

document.addEventListener('DOMContentLoaded', function () {

	/* -------- INITIALIZATION -------- */

	const calendarEl  = document.getElementById('tmv-calendar');
	const filtersForm = document.getElementById('tmv-calendar-filters');

	/* Nothing to do outside the calendar page, or without the data and every required library */
	if (!calendarEl
		|| typeof tmvPublicCalendar === 'undefined'
		|| typeof FullCalendar === 'undefined'
		|| typeof TMVEventUI === 'undefined'
		|| typeof TMVEventModal === 'undefined'
	) {
		return;
	}

	/* Initialize the shared event modal */
	if (!TMVEventModal.init()) {
		return;
	}

	const mobileMediaQuery = window.matchMedia('(max-width: 640px)'); /* Breakpoint of the mobile layout */

	/* View requested in the URL => FullCalendar view, with Week becoming Day on mobile */
	const viewMap = {
		month: 'dayGridMonth',
		week:  mobileMediaQuery.matches ? 'timeGridDay' : 'timeGridWeek',
		list:  'listMonth'
	};

	const urlParams     = new URLSearchParams(window.location.search);
	const requestedView = urlParams.get('view');

	/* Keep the active filters reflected in the URL */
	const urlSyncedFilters = TMVEventUI.initUrlSyncedFilters({
		form: filtersForm
	});

	/* -------- RESPONSIVE VIEW MANAGEMENT -------- */

	/* When no view is specified:
	   - desktop/tablet: Month View
	   - mobile: List View */
	const initialView = viewMap[requestedView] || (mobileMediaQuery.matches ? 'listMonth' : 'dayGridMonth');

	let isAutomaticView = !viewMap[requestedView]; /* True until the user picks a view explicitly */


	/* UPDATE THE URL ACCORDING TO THE CURRENT VIEW */
	function updateViewUrl(viewType) {
		const url = new URL(window.location.href);

		/* An automatically chosen view leaves no trace in the URL */
		if (isAutomaticView) {
			url.searchParams.delete('view');
		} else {
			switch (viewType) {
				case 'timeGridWeek':
				case 'timeGridDay':
					url.searchParams.set('view', 'week');
					break;

				case 'listMonth':
					url.searchParams.set('view', 'list');
					break;

				case 'dayGridMonth':
					url.searchParams.set('view', 'month');
					break;

				default:
					url.searchParams.delete('view');
					break;
			}
		}

		/* replaceState rewrites the URL without adding an entry to the browser history */
		window.history.replaceState({}, '', url.pathname + url.search + url.hash);
	}

	/* -------- MOBILE MONTH VIEW -------- */

	/* CHECK WHETHER THE CURRENT VIEW IS THE MOBILE MONTH VIEW */
	function isMobileMonthView(viewType) {
		return (mobileMediaQuery.matches && viewType === 'dayGridMonth');
	}


	/* RETURN THE EVENTS OF A GIVEN LIST OCCURRING DURING A GIVEN DAY */
	function filterEventsForDay(events, date) {
		/* Boundaries of the day, from midnight to the following midnight */
		const dayStart = new Date(date);
		dayStart.setHours(0, 0, 0, 0);

		const dayEnd = new Date(dayStart);
		dayEnd.setDate(dayEnd.getDate() + 1);

		return events.filter(function (event) {
			if (!event.start) {
				return false;
			}

			const eventStart = event.start;
			let eventEnd;

			/* An event with no end covers its whole day, or one single instant */
			if (event.end) {
				eventEnd = event.end;
			} else if (event.allDay) {
				eventEnd = new Date(eventStart);
				eventEnd.setDate(eventEnd.getDate() + 1);
			} else {
				eventEnd = new Date(eventStart.getTime() + 1);
			}

			return (eventStart < dayEnd && eventEnd > dayStart); /* The two intervals overlap */
		}).sort(function (a, b) {
			return a.start - b.start;
		});
	}


	/* SHOW OR HIDE MONTH VIEW EVENTS ACCORDING TO THE MOBILE LAYOUT */
	function updateMonthEventVisibility() {
		const shouldHideEvents = isMobileMonthView(calendar.view.type);

		calendarEl.querySelectorAll('.fc-dayGridMonth-view .fc-daygrid-event-harness').forEach(function (harness) {
			harness.hidden = shouldHideEvents;
		});
	}


	/* CREATE ONE DAY DOT FOR A SET OF EVENTS */
	function createMonthEventDot(dateValue, date, eventCount) {
		const dotButton = document.createElement('button');

		dotButton.type      = 'button';
		dotButton.className = 'tmv-mobile-month-event-dot';
		dotButton.dataset.date = dateValue; /* Read back when the dot is clicked */

		const formattedDate = date.toLocaleDateString('en-GB', {
			day:   '2-digit',
			month: 'long',
			year:  'numeric'
		});

		/* The label states the date and, beyond one event, how many there are */
		dotButton.setAttribute(
			'aria-label',
			eventCount === 1
				? `${tmvPublicCalendar.labels.openEvent} ${formattedDate}`
				: `${tmvPublicCalendar.labels.openEvents} ${formattedDate}: ${eventCount}`
		);

		return dotButton;
	}


	/* ADD ONE EVENT DOT TO EVERY OCCUPIED DAY IN MOBILE MONTH VIEW */
	/* NOTE: Every dot is removed and rebuilt on each pass. FullCalendar rerenders the whole grid on
	   navigation, so tracking which dots survive would cost more than recreating them */
	function updateMobileMonthDots() {
		if (!calendar.view) {
			return;
		}

		updateMonthEventVisibility();

		calendarEl.querySelectorAll('.tmv-mobile-month-event-dot').forEach(function (dot) {
			dot.remove();
		});

		/* Outside the mobile Month View the dots are simply not rebuilt */
		if (!isMobileMonthView(calendar.view.type)) {
			return;
		}

		const events = calendar.getEvents();

		calendarEl.querySelectorAll('.fc-dayGridMonth-view .fc-daygrid-day[data-date]').forEach(function (dayCell) {
			const dateValue       = dayCell.dataset.date;
			const eventsContainer = dayCell.querySelector('.fc-daygrid-day-events');

			if (!dateValue || !eventsContainer) {
				return;
			}

			/* Adding T00:00:00 prevents YYYY-MM-DD from being interpreted as UTC in some browsers */
			const date      = new Date(`${dateValue}T00:00:00`);
			const dayEvents = filterEventsForDay(events, date);

			if (dayEvents.length) {
				eventsContainer.appendChild(createMonthEventDot(dateValue, date, dayEvents.length));
			}
		});
	}


	let mobileMonthDotsScheduled = false; /* Prevents several rebuilds from being queued at once */


	/* SCHEDULE MOBILE MONTH VIEW INDICATOR RENDERING */
	/* NOTE: Two nested frames: the first lets FullCalendar finish rendering, the second runs when
	   the grid is already in the page and its day cells can be read */
	function scheduleMobileMonthDots() {
		if (mobileMonthDotsScheduled) {
			return;
		}

		mobileMonthDotsScheduled = true;

		window.requestAnimationFrame(function () {
			window.requestAnimationFrame(function () {
				mobileMonthDotsScheduled = false;

				updateMobileMonthDots();
			});
		});
	}

	/* -------- EVENT MOUNTING -------- */

	/* OPEN THE SHARED MODAL INSTEAD OF FOLLOWING THE EVENT LINK */
	/* NOTE: Registered in the capture phase, so it runs before the FullCalendar handler */
	function attachEventClickHandler(info) {
		info.el.addEventListener('click', function (event) {
			event.preventDefault();
			event.stopPropagation();
			event.stopImmediatePropagation();

			TMVEventModal.openEvent(info.event);
		}, true);
	}


	/* HIDE MONTH VIEW EVENTS AS SOON AS THEY ARE MOUNTED ON MOBILE */
	function hideMountedMonthEvent(info) {
		if (info.view.type !== 'dayGridMonth') {
			return;
		}

		const hideEventBox   = isMobileMonthView(info.view.type);
		const dayGridHarness = info.el.closest('.fc-daygrid-event-harness');

		if (dayGridHarness) {
			dayGridHarness.hidden = hideEventBox;
		}

		/* A hidden event must be replaced by its day dot */
		if (hideEventBox) {
			scheduleMobileMonthDots();
		}
	}

	
	/* REMOVE ARIA REFERENCES POINTING AT IDS THAT DO NOT EXIST */
	/* NOTE: In List View FullCalendar labels each day heading through aria-labelledby, pointing at
	   ids it does not always emit. A reference to a missing id leaves the cell with no accessible
	   name at all; removing the attribute lets the cell be named by its own text instead */
	function cleanBrokenAriaReferences() {
		calendarEl.querySelectorAll('[aria-labelledby]').forEach(function (element) {
			const ids = element.getAttribute('aria-labelledby').split(/\s+/).filter(Boolean);

			if (ids.some(function (id) { return !document.getElementById(id); })) {
				element.removeAttribute('aria-labelledby');
			}
		});
	}


	let ariaCleanupScheduled = false; /* Prevents several passes from being queued at once */


	/* SCHEDULE THE ARIA CLEANUP ONCE THE VIEW HAS FINISHED RENDERING */
	function scheduleAriaCleanup() {
		if (ariaCleanupScheduled) {
			return;
		}

		ariaCleanupScheduled = true;

		window.requestAnimationFrame(function () {
			window.requestAnimationFrame(function () {
				ariaCleanupScheduled = false;

				cleanBrokenAriaReferences();
			});
		});
	}
	

	/* -------- FULLCALENDAR CONFIGURATION -------- */

	/* Create FullCalendar */
	const calendar = new FullCalendar.Calendar(calendarEl, {
		initialView: initialView,
		locale:      'en-gb',
		firstDay:    1, /* The week starts on Monday */

		/* NOTE: Makes every event reachable and activatable from the keyboard in every view.
		   FullCalendar only does this when it considers the events interactive, which it decides
		   by looking for an eventClick handler among its own options */
		eventInteractive: true,

		headerToolbar: {
			left:   'prev,next today',
			center: 'title',
			right:  'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
		},

		buttonText: {
			today: tmvPublicCalendar.labels.today,
			month: tmvPublicCalendar.labels.month,
			week:  tmvPublicCalendar.labels.week,
			day:   tmvPublicCalendar.labels.day,
			list:  tmvPublicCalendar.labels.list
		},

		/* Fired on every navigation and on every view change */
		datesSet: function (info) {
			updateViewUrl(info.view.type);
			scheduleMobileMonthDots();
			scheduleAriaCleanup();
		},

		/* Fired whenever the event set changes */
		eventsSet: function () {
			scheduleMobileMonthDots();
			scheduleAriaCleanup();
		},

		/* Build the column headers: full weekday and date, narrow weekday in Month View */
		dayHeaderContent: function (arg) {
			function createHeaderSpan(text, className) {
				const span = document.createElement('span');

				span.textContent = text;

				if (className) {
					span.className = className;
				}

				return span;
			}

			const weekday = arg.date.toLocaleDateString('en-GB', {weekday: 'short'});

			/* NOTE: Month View emits both spellings, and the stylesheet shows the one that fits */
			if (arg.view.type === 'dayGridMonth') {
				const narrowWeekday = arg.date.toLocaleDateString('en-GB', {weekday: 'narrow'});

				return {
					domNodes: [
						createHeaderSpan(weekday, 'tmv-weekday-short'),
						createHeaderSpan(narrowWeekday, 'tmv-weekday-narrow')
					]
				};
			}

			const date = arg.date.toLocaleDateString('en-GB', {
				day:   '2-digit',
				month: '2-digit'
			});

			return {
				domNodes: [
					createHeaderSpan(weekday + ' ' + date)
				]
			};
		},

		defaultRangeSeparator: ' – ',

		/* 24-hour times, both on the events and on the hour scale */
		eventTimeFormat: {
			hour:   '2-digit',
			minute: '2-digit',
			hour12: false
		},

		slotLabelFormat: {
			hour:   '2-digit',
			minute: '2-digit',
			hour12: false
		},

		views: {
			/* Day View shows the hour only, since its column is narrower */
			timeGridDay: {
				slotLabelFormat: {
					hour:   '2-digit',
					hour12: false
				}
			},

			/* NOTE: A date-only occurrence carries no timetable, so the List View leaves its time
			   cell empty instead of labelling it. The label is kept in the Week and Day Views,
			   where it names the row holding the events with no time */
			list: {
				allDayText: ''
			}
		},

		/* The calendar grows with its content instead of scrolling internally */
		height:           'auto',
		contentHeight:    'auto',
		expandRows:       false,
		dayMaxEventRows:  false, /* Every event is shown, with no truncation link */

		/* Overlapping events stay side by side, up to six per slot */
		defaultTimedEventDuration: '01:00:00',
		forceEventDuration:        true,
		slotEventOverlap:          true,
		eventMaxStack:             6,

		/* Load the events of the displayed window from the REST endpoint */
		events: function (fetchInfo, successCallback, failureCallback) {
			const requestUrl = new URL(tmvPublicCalendar.eventsEndpoint, window.location.origin);

			requestUrl.searchParams.set('start', fetchInfo.startStr);
			requestUrl.searchParams.set('end', fetchInfo.endStr);

			/* Only the filters actually set are sent */
			const filterParameters = TMVEventUI.getFilterParameters(filtersForm);

			Object.entries(filterParameters).forEach(function ([parameter, value]) {
				if (value) {
					requestUrl.searchParams.set(parameter, value);
				}
			});

			fetch(requestUrl.toString(), {
				method: 'GET',
				headers: {
					Accept: 'application/json'
				}
			})
				.then(function (response) {
					if (!response.ok) {
						throw new Error(tmvPublicCalendar.labels.eventsLoadError);
					}

					return response.json();
				})
				.then(function (responseData) {
					/* NOTE: The endpoint returns two parallel structures: the data of each event,
					   stored once, and the occurrences, which reference them by event ID */
					const commonEvents = responseData.event_data || {};
					const occurrences  = Array.isArray(responseData.occurrences) ? responseData.occurrences : [];

					/* Every occurrence becomes one FullCalendar entry */
					const calendarEvents = occurrences.map(function (occurrence) {
						const eventId    = occurrence.event_id;
						const commonData = commonEvents[eventId] || {};

						return {
							id:     occurrence.id,
							title:  commonData.title || '',

							start:  occurrence.start,
							end:    occurrence.end,
							allDay: Boolean(occurrence.allDay),

							url:    commonData.url || '',

							/* Everything the modal and the list view need to render the entry */
							extendedProps: {
								event_id:         eventId,
								occurrence_index: occurrence.occurrence_index,

								event_types:      commonData.event_types || [],
								format:           commonData.format || [],
								research_areas:   commonData.research_areas || [],

								speakers:         commonData.speakers || [],
								venue:            commonData.venue || {},

								/* Contained events are per occurrence, not per event */
								event_relationships: {
									contained_events: occurrence.contained_events || []
								}
							}
						};
					});

					successCallback(calendarEvents);
				})
				.catch(function (error) {
					failureCallback(error);
				});
		},

		/* Build the content of one event box */
		eventContent: function (arg) {
			const wrapper = document.createElement('div');
			wrapper.className = 'tmv-calendar-event';

			const title = document.createElement('div');

			title.className   = 'tmv-calendar-event-title';
			title.textContent = arg.event.title;

			wrapper.appendChild(title);

			/* Only the list view shows the event metadata */
			if (!arg.view.type.startsWith('list')) {
				return {domNodes: [wrapper]};
			}

			const props = arg.event.extendedProps || {};

			/* CSS class => value to display */
			const metaValues = [
				['tmv-badge tmv-badge--event-type', TMVEventUI.getTermNames(props.event_types)],
				['tmv-badge tmv-badge--format', TMVEventUI.getTermNames(props.format)],
				['tmv-description', TMVEventUI.getVenueText(props.venue)]
			];

			const meta = document.createElement('div');

			meta.className = 'tmv-calendar-event-meta';

			/* Empty values produce no element at all */
			metaValues.forEach(function ([className, value]) {
				if (!value) {
					return;
				}

				const span = document.createElement('span');

				span.className   = className;
				span.textContent = value;

				meta.appendChild(span);
			});

			if (meta.children.length) {
				wrapper.appendChild(meta);
			}

			/* NOTE: In the list view FullCalendar puts tabindex and the keyboard handler inside its
		   own content generator, which this custom eventContent replaces: without them the
		   entry cannot be reached from the keyboard. The grid views are unaffected, because
		   there the same attributes sit on the outer event element */
			wrapper.setAttribute('tabindex', '0');
			wrapper.setAttribute('role', 'button');

			wrapper.addEventListener('keydown', function (event) {
				if (event.key !== 'Enter' && event.key !== ' ') {
					return;
				}

				event.preventDefault(); /* Space would otherwise scroll the page */

				TMVEventModal.openEvent(arg.event);
			});

			return {domNodes: [wrapper]};
		},

		/* Fired by a click and by Enter or Space on a focused event */
		/* NOTE: The click path is normally intercepted by attachEventClickHandler() before reaching
		   here; this handler is what the keyboard activation runs */
		eventClick: function (info) {
			info.jsEvent.preventDefault();

			TMVEventModal.openEvent(info.event);
		},

		/* Fired as soon as one event is added to the page */
		eventDidMount: function (info) {
			attachEventClickHandler(info);

			hideMountedMonthEvent(info);
		}
	});

	/* -------- CALENDAR INTERACTIONS -------- */

	/* Capture toolbar clicks before FullCalendar changes view, so they are recognized as explicit user selections */
	calendarEl.addEventListener('click', function (event) {
		const viewButton = event.target.closest(
			[
				'.fc-dayGridMonth-button',
				'.fc-timeGridWeek-button',
				'.fc-timeGridDay-button',
				'.fc-listMonth-button'
			].join(', ')
		);

		if (viewButton) {
			isAutomaticView = false;
		}
	}, true);

	calendar.render();

	/* Open the mobile day modal from Month View dots */
	calendarEl.addEventListener('click', function (event) {
		const dotButton = event.target.closest('.tmv-mobile-month-event-dot');

		if (!dotButton) {
			return;
		}

		event.preventDefault();
		event.stopPropagation();
		event.stopImmediatePropagation();

		const dateValue = dotButton.dataset.date;

		if (!dateValue) {
			return;
		}

		const date      = new Date(`${dateValue}T00:00:00`);
		const dayEvents = filterEventsForDay(calendar.getEvents(), date);

		if (!dayEvents.length) {
			return;
		}

		TMVEventModal.openDay(date, dayEvents);
	}, true);


	/* SYNCHRONIZE THE URL WITH THE ACTIVE FILTERS AND RELOAD THE CALENDAR */
	function refreshFilteredEvents() {
		if (urlSyncedFilters) {
			urlSyncedFilters.update();
		}

		calendar.refetchEvents();
	}


	if (filtersForm) {
		filtersForm.addEventListener('submit', function (event) {
			event.preventDefault();

			refreshFilteredEvents();
		});

		/* NOTE: The reload is deferred by one frame, so that the browser has already cleared the fields */
		filtersForm.addEventListener('reset', function () {
			window.requestAnimationFrame(refreshFilteredEvents);
		});
	}

	/* Update the toolbar and convert Week/Day when crossing the mobile breakpoint */
	mobileMediaQuery.addEventListener('change', function (event) {
		const currentView = calendar.view.type;

		/* Week and Day are the same view at two different sizes */
		if (event.matches && currentView === 'timeGridWeek') {
			calendar.changeView('timeGridDay');
			return;
		}

		if (!event.matches && currentView === 'timeGridDay') {
			calendar.changeView('timeGridWeek');
			return;
		}

		/* A view the user never chose follows the layout */
		if (isAutomaticView) {
			calendar.changeView(event.matches ? 'listMonth' : 'dayGridMonth');
			return;
		}

		calendar.updateSize();

		scheduleMobileMonthDots();
	});
});
