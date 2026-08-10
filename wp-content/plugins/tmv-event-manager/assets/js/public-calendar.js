/* ===============================================================================
   PUBLIC CALENDAR JAVASCRIPT
----------------------------------------------------------------------------------
   Initializes the public FullCalendar interface, filters, and responsive views
=============================================================================== */

document.addEventListener('DOMContentLoaded', function() {
    
	/* -------- INITIALIZATION -------- */

	const calendarEl	= document.getElementById('tmv-calendar');
	const filtersForm	= document.getElementById('tmv-calendar-filters');

	if (!calendarEl || typeof FullCalendar === 'undefined' || typeof TMVEventUI === 'undefined' || typeof TMVEventModal === 'undefined') {
		return;
	}

	/* Initialize the shared event modal */
	if (!TMVEventModal.init()) {
		return;
	}

	const mobileMediaQuery = window.matchMedia('(max-width: 640px)');

	const viewMap = {
		month: 'dayGridMonth',
		week: mobileMediaQuery.matches ? 'timeGridDay' : 'timeGridWeek',
		list: 'listMonth'
	};

	const urlParams = new URLSearchParams(window.location.search);
	const requestedView = urlParams.get('view');

	/* Initialize filter synchronization */
	const urlSyncedFilters = TMVEventUI.initUrlSyncedFilters({
		form: filtersForm,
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
	
	/* -------- RESPONSIVE VIEW MANAGEMENT -------- */
    
	/* When no view is specified:
	   - desktop/tablet: Month View
	   - mobile: List View */

	function getResponsiveDefaultView() {
		return mobileMediaQuery.matches ? 'listMonth' : 'dayGridMonth';
	}
	
	const initialView = viewMap[requestedView] || getResponsiveDefaultView();

	let isAutomaticView = !viewMap[requestedView];

	/* Update the URL according to the current view */
	function updateViewUrl(viewType) {
		const url = new URL(window.location.href);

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

		window.history.replaceState({}, '', url.pathname + url.search + url.hash);
	}
    
	/* -------- MOBILE MONTH VIEW -------- */

	/* Check whether the current view is the mobile Month View */
	function isMobileMonthView(viewType) {
		return (mobileMediaQuery.matches && viewType === 'dayGridMonth');
	}

/* Return the events of a given list occurring during a given day */
	function filterEventsForDay(events, date) {
		const dayStart = new Date(date);
		dayStart.setHours(0, 0, 0, 0);

		const dayEnd = new Date(dayStart);
		dayEnd.setDate(dayEnd.getDate() + 1);

		return events.filter(function(event) {
			if (!event.start) {
				return false;
			}

			const eventStart = event.start;
			let eventEnd;

			if (event.end) {
				eventEnd = event.end;
			} else if (event.allDay) {
				eventEnd = new Date(eventStart);
				eventEnd.setDate(eventEnd.getDate() + 1);
			} else {
				eventEnd = new Date(eventStart.getTime() + 1);
			}

			return (eventStart < dayEnd && eventEnd > dayStart);
		}).sort(function(a, b) {
			return a.start - b.start;
		});
	}

	/* Return all calendar events occurring during a given day */
	function getEventsForDay(date) {
		return filterEventsForDay(calendar.getEvents(), date);
	}

	/* Show or hide Month View events according to the mobile layout */
	function updateMonthEventVisibility() {
		const shouldHideEvents = isMobileMonthView(calendar.view.type);
		const eventHarnesses = calendarEl.querySelectorAll('.fc-dayGridMonth-view .fc-daygrid-event-harness');
		
		eventHarnesses.forEach(function(harness) {
			harness.hidden = shouldHideEvents;
		});
	}

	/* Add one event dot to every occupied day in mobile Month View */
	function updateMobileMonthDots() {
		const currentView = calendar.view;
		
		if (!currentView) {
			return;
		}
		
		updateMonthEventVisibility();
		
		if (!isMobileMonthView(currentView.type)) {
			return;
		}
		
		const events = calendar.getEvents();
		const dayCells = calendarEl.querySelectorAll('.fc-dayGridMonth-view .fc-daygrid-day[data-date]');

		dayCells.forEach(function(dayCell) {
			const oldDot = dayCell.querySelector('.tmv-mobile-month-event-dot');
			
			if (oldDot) {
				oldDot.remove();
			}
			
			const dateValue = dayCell.dataset.date;
			
			if (!dateValue) {
				return;
			}
		
			/* Adding T00:00:00 prevents YYYY-MM-DD from being interpreted as UTC in some browsers */
			const date = new Date(`${dateValue}T00:00:00`);
			const dayEvents = filterEventsForDay(events, date);
			
			if (!dayEvents.length) {
				return;
			}
		
			const eventsContainer = dayCell.querySelector('.fc-daygrid-day-events');
	
			if (!eventsContainer) {
				return;
			}
	
			const dotButton = document.createElement('button');
			
			dotButton.type = 'button';
			dotButton.className = 'tmv-mobile-month-event-dot';
			dotButton.dataset.date = dateValue;
	
			const formattedDate = date.toLocaleDateString('en-GB', {
				day: '2-digit',
				month: 'long',
				year: 'numeric'
			});
		
			dotButton.setAttribute(
				'aria-label',
				dayEvents.length === 1 ? `${tmvPublicCalendar.labels.openEvent} ${formattedDate}` : `${tmvPublicCalendar.labels.openEvents} ${formattedDate}: ${dayEvents.length}`);
			
			eventsContainer.appendChild(dotButton);
		});
	}

	let mobileMonthDotsScheduled = false;

	/* Schedule mobile Month View indicator rendering */
	function scheduleMobileMonthDots() {
		if (mobileMonthDotsScheduled) {
			return;
		}

		mobileMonthDotsScheduled = true;

		window.requestAnimationFrame(function() {
			window.requestAnimationFrame(function() {
				mobileMonthDotsScheduled = false;

				updateMobileMonthDots();
			});
		});
	}

	/* -------- EVENT MOUNTING -------- */

	/* Open the shared modal instead of following the event link */
	function attachEventClickHandler(info) {
		info.el.addEventListener('click', function(event) {
			event.preventDefault();
			event.stopPropagation();
			event.stopImmediatePropagation();

			TMVEventModal.openEvent(info.event);
		}, true);
	}

	/* Hide Month View events as soon as they are mounted on mobile */
	function hideMountedMonthEvent(info) {
		if (info.view.type !== 'dayGridMonth') {
			return false;
		}

		const dayGridHarness = info.el.closest('.fc-daygrid-event-harness');

		if (dayGridHarness) {
			dayGridHarness.hidden = isMobileMonthView(info.view.type);
		}

		if (!isMobileMonthView(info.view.type)) {
			return false;
		}

		scheduleMobileMonthDots();

		return true;
	}

	/* Store the day segment of one TimeGrid event, used to compute cascading widths */
	function storeEventDaySegment(info) {
		const harness = info.el.closest('.fc-timegrid-event-harness');

		if (!harness || !info.event.start) {
			return;
		}

		const dayColumn = harness.closest('.fc-timegrid-col[data-date]');
		const dayValue = dayColumn ? dayColumn.dataset.date : '';

		if (!dayValue) {
			return;
		}

		const dayStart = new Date(`${dayValue}T00:00:00`);

		const dayEnd = new Date(dayStart);
		dayEnd.setDate(dayEnd.getDate() + 1);

		const eventEnd = info.event.end || new Date(info.event.start.getTime() + 60 * 60 * 1000);

		harness.dataset.tmvDay = dayValue;
		harness.dataset.tmvStart = String(Math.max(info.event.start.getTime(), dayStart.getTime()));
		harness.dataset.tmvEnd = String(Math.min(eventEnd.getTime(), dayEnd.getTime()));

		scheduleCascadingEventWidths();
	}
    
	/* -------- FULLCALENDAR CONFIGURATION -------- */

	/* Create FullCalendar */
	const calendar = new FullCalendar.Calendar(calendarEl,
		{
			initialView: initialView,
			locale: 'en-gb',
			firstDay: 1,
			
			headerToolbar: {
			left: 'prev,next today',
			center: 'title',
			right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth'
		},
		
		buttonText: {
			today: tmvPublicCalendar.labels.today,
			month: tmvPublicCalendar.labels.month,
			week: tmvPublicCalendar.labels.week,
			day: tmvPublicCalendar.labels.day,
			list: tmvPublicCalendar.labels.list
		},
		
		datesSet: function(info) {
			updateViewUrl(info.view.type);
			scheduleMobileMonthDots();
		},
		
		eventsSet: function() {
			scheduleMobileMonthDots();
		},
		
		dayHeaderContent: function(arg) {
			if (mobileMediaQuery.matches && arg.view.type === 'dayGridMonth') {
				return {
					html: arg.date.toLocaleDateString('en-GB', {weekday: 'narrow'})
				};
			}
			
			const weekday = arg.date.toLocaleDateString('en-GB', {weekday: 'short'});
			
			if (arg.view.type === 'dayGridMonth') {
				return {
					html: weekday
				};
			}
		
			const date = arg.date.toLocaleDateString('en-GB', {
				day: '2-digit',
				month: '2-digit'
			});
		
			return {
				html: `
					<span>${TMVEventUI.escapeHtml(weekday)}</span>
					<span>${TMVEventUI.escapeHtml(date)}</span>
					`
			};
		},

		defaultRangeSeparator: ' – ',
		
		eventTimeFormat: {
			hour: '2-digit',
			minute: '2-digit',
			hour12: false
		},
		
		slotLabelFormat: {
			hour: '2-digit',
			minute: '2-digit',
			hour12: false
		},
		
		views: {
			timeGridDay: {
				slotLabelFormat: {
					hour: '2-digit',
					hour12: false
				}
			}
		},
		
		height: 'auto',
		contentHeight: 'auto',
		expandRows: false,
		dayMaxEventRows: false,
		
		defaultTimedEventDuration: '01:00:00',
		forceEventDuration: true,
		slotEventOverlap: true,
		eventMaxStack: 6,
		
		events: typeof tmvPublicCalendar !== 'undefined' ? function(fetchInfo, successCallback, failureCallback) {
			const requestUrl = new URL(tmvPublicCalendar.eventsEndpoint, window.location.origin);
			
			requestUrl.searchParams.set('start', fetchInfo.startStr);
			requestUrl.searchParams.set('end', fetchInfo.endStr);
			
			const filterParameters = {
				institution: TMVEventUI.getSelectedValues(filtersForm, 'institution'),
				format: TMVEventUI.getSelectedValues(filtersForm, 'format'),
				research_area: TMVEventUI.getSelectedValues(filtersForm, 'research_area'),
				event_type: TMVEventUI.getSelectedValues(filtersForm, 'event_type')
			};
		
			Object.entries(filterParameters).forEach(function([parameter, value]) {
				if (value) {
					requestUrl.searchParams.set(parameter, value);
				}
			});
		
			fetch(requestUrl.toString(),
				{
					method: 'GET',
					headers: {
						Accept: 'application/json'
					}
				}
			)
				
			.then(function(response) {
				if (!response.ok) {
					throw new Error(tmvPublicCalendar.labels.eventsLoadError);
				}
				
				return response.json();
			})
					
			.then(function(responseData) {
				const commonEvents = responseData.event_data || {};
				const occurrences = Array.isArray(responseData.occurrences) ? responseData.occurrences : [];
				
				const calendarEvents = occurrences.map(function(occurrence) {
					const eventId = occurrence.event_id;
					const commonData = commonEvents[eventId] || commonEvents[String(eventId)] || {};
				
					return {
						id: occurrence.id,
						title: commonData.title || '',

						start: occurrence.start,
						end: occurrence.end,
						allDay: Boolean(occurrence.allDay),

						url: commonData.url || '',

						extendedProps: {
							event_id: eventId,
							occurrence_index: occurrence.occurrence_index,

							event_types: commonData.event_types || [],
							format: commonData.format || [],
							research_areas: commonData.research_areas || [],

							speakers: commonData.speakers || [],
							venue: commonData.venue || {},

							event_relationships: {
								contained_events: occurrence.contained_events || []
							}
						}
					};
				});
			
				successCallback(calendarEvents);
			})
				
			.catch(function(error) {
				failureCallback(error);
			});
			
		} : [],
		
		eventContent: function(arg) {
			const wrapper = document.createElement('div');
			wrapper.className = 'tmv-calendar-event';

			const title = document.createElement('div');

			title.className = 'tmv-calendar-event-title';
			title.textContent = arg.event.title;

			wrapper.appendChild(title);

			/* Only the list view shows the event metadata */
			if (!arg.view.type.startsWith('list')) {
				return {domNodes: [wrapper]};
			}

			const props = arg.event.extendedProps || {};

			const metaValues = [
				['tmv-badge tmv-badge--event-type', TMVEventUI.getTermNames(props.event_types)],
				['tmv-badge tmv-badge--format', TMVEventUI.getTermNames(props.format)],
				['tmv-description', TMVEventUI.getVenueText(props.venue)]
			];

			const meta = document.createElement('div');

			meta.className = 'tmv-calendar-event-meta';

			metaValues.forEach(function([className, value]) {
				if (!value) {
					return;
				}

				const span = document.createElement('span');

				span.className = className;
				span.textContent = value;

				meta.appendChild(span);
			});

			if (meta.children.length) {
				wrapper.appendChild(meta);
			}

			return {domNodes: [wrapper]};
		},
		
		eventDidMount: function(info) {
			attachEventClickHandler(info);

			if (hideMountedMonthEvent(info)) {
				return;
			}

			storeEventDaySegment(info);
		}
	});

	/* -------- CALENDAR INTERACTIONS -------- */
	
	/* Capture toolbar clicks before FullCalendar changes view, so they are recognized as explicit user selections */
	calendarEl.addEventListener('click', function(event) {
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
	calendarEl.addEventListener('click', function(event) {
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
		
		const date = new Date(`${dateValue}T00:00:00`);
		const dayEvents = getEventsForDay(date);
		
		if (!dayEvents.length) {
			return;
		}
	
		TMVEventModal.openDay(date, dayEvents);
	}, true);
	
	/* Reload events when filters are applied */
	if (filtersForm) {
		filtersForm.addEventListener('submit', function (event) {
			event.preventDefault();
		
			if (urlSyncedFilters) {
				urlSyncedFilters.update();
			}
		
			calendar.refetchEvents();
		});
	}
	
	/* Reset calendar and filters */
	if (filtersForm) {
		filtersForm.addEventListener('reset', function () {
			window.requestAnimationFrame(function () {
				if (urlSyncedFilters) {
					urlSyncedFilters.update();
				}
				
				calendar.refetchEvents();
			});
		});
	}
	
	/* Update the toolbar and convert Week/Day when crossing the mobile breakpoint */
	mobileMediaQuery.addEventListener('change', function(event) {
		const currentView = calendar.view.type;
		
		if (event.matches && currentView === 'timeGridWeek') {
			calendar.changeView('timeGridDay');
			return;
		}
		
		if (!event.matches && currentView === 'timeGridDay') {
			calendar.changeView('timeGridWeek');
			return;
		}
		
		if (isAutomaticView) {
			calendar.changeView(event.matches ? 'listMonth' : 'dayGridMonth');
			return;
		}
		
		if (!currentView.startsWith('list')) {
			calendar.rerenderEvents();
		}
		
		scheduleMobileMonthDots();
	});
});
