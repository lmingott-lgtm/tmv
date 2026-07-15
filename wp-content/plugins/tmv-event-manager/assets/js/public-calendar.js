document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('tmv-calendar');
    const modalEl = document.getElementById('tmv-event-modal');
    const modalBodyEl = document.getElementById('tmv-event-modal-body');
    const modalCloseEl = document.getElementById('tmv-event-modal-close');
    const filtersForm = document.getElementById('tmv-calendar-filters');
    const filtersResetButton = document.getElementById('tmv-calendar-filters-reset');

    if (!calendarEl || typeof FullCalendar === 'undefined') {
        return;
    }

    const mobileMediaQuery = window.matchMedia(
        '(max-width: 640px)'
    );

    const viewMap = {
        month: 'dayGridMonth',
        week: mobileMediaQuery.matches
            ? 'timeGridDay'
            : 'timeGridWeek',
        list: 'listMonth'
    };

    const urlParams = new URLSearchParams(
        window.location.search
    );

    const requestedView = urlParams.get('view');

    /*
     * When no view is specified:
     * - desktop/tablet: Month View
     * - mobile: List View
     */
    function getResponsiveDefaultView() {
        return mobileMediaQuery.matches
            ? 'listMonth'
            : 'dayGridMonth';
    }

    const initialView = viewMap[requestedView]
        || getResponsiveDefaultView();

    let isAutomaticView = !viewMap[requestedView];

    let previouslyFocusedElement = null;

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

        window.history.replaceState(
            {},
            '',
            url.pathname + url.search + url.hash
        );
    }

    /* Get a local YYYY-MM-DD key */
    function getLocalDateKey(date) {
        if (!(date instanceof Date)) {
            return '';
        }

        const year = date.getFullYear();

        const month = String(
            date.getMonth() + 1
        ).padStart(2, '0');

        const day = String(
            date.getDate()
        ).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    // Open the shared event modal
    function openTmvModal() {
        if (!modalEl) {
            return;
        }

        previouslyFocusedElement =
            document.activeElement instanceof HTMLElement
                ? document.activeElement
                : null;

        modalEl.classList.add('is-open');
        modalEl.setAttribute('aria-hidden', 'false');

        document.body.classList.add('tmv-modal-open');

        if (modalCloseEl) {
            modalCloseEl.focus();
        }
    }

    // Close the shared event modal
    function closeTmvModal() {
        if (!modalEl) {
            return;
        }

        modalEl.classList.remove('is-open');
        modalEl.setAttribute('aria-hidden', 'true');

        document.body.classList.remove('tmv-modal-open');

        if (previouslyFocusedElement) {
            previouslyFocusedElement.focus();
        }

        previouslyFocusedElement = null;
    }

    /*
     * Apply cascading widths to overlapping events
     * in TimeGrid views.
     */
    function applyCascadingEventWidths() {
        const calendarView = calendarEl.querySelector(
            '.fc-timegrid'
        );

        if (!calendarView) {
            return;
        }

        const harnesses = Array.from(
            calendarView.querySelectorAll(
                '.fc-timegrid-event-harness[data-tmv-start]'
            )
        );

        /*
         * Save FullCalendar's original horizontal positioning
         * once, then restore it before recalculating widths.
         */
        harnesses.forEach(function(harness) {
            if (!harness.dataset.tmvOriginalPositionSaved) {
                harness.dataset.tmvOriginalLeft =
                    harness.style.getPropertyValue('left');

                harness.dataset.tmvOriginalRight =
                    harness.style.getPropertyValue('right');

                harness.dataset.tmvOriginalWidth =
                    harness.style.getPropertyValue('width');

                harness.dataset.tmvOriginalZIndex =
                    harness.style.getPropertyValue('z-index');

                harness.dataset.tmvOriginalPositionSaved = 'true';
            }

            harness.style.setProperty(
                'left',
                harness.dataset.tmvOriginalLeft || ''
            );

            harness.style.setProperty(
                'right',
                harness.dataset.tmvOriginalRight || ''
            );

            harness.style.setProperty(
                'width',
                harness.dataset.tmvOriginalWidth || ''
            );

            harness.style.setProperty(
                'z-index',
                harness.dataset.tmvOriginalZIndex || ''
            );
        });

        const eventsByDay = {};

        harnesses.forEach(function(harness) {
            const day = harness.dataset.tmvDay;
            const start = Number(harness.dataset.tmvStart);
            const end = Number(harness.dataset.tmvEnd);

            if (
                !day ||
                !Number.isFinite(start) ||
                !Number.isFinite(end)
            ) {
                return;
            }

            if (!eventsByDay[day]) {
                eventsByDay[day] = [];
            }

            eventsByDay[day].push({
                element: harness,
                start: start,
                end: end
            });
        });

        Object.values(eventsByDay).forEach(function(dayEvents) {
            dayEvents.sort(function(a, b) {
                if (a.start !== b.start) {
                    return a.start - b.start;
                }

                return a.end - b.end;
            });

            const overlapGroups = [];

            let currentGroup = [];
            let currentGroupEnd = 0;

            dayEvents.forEach(function(eventData) {
                if (
                    currentGroup.length === 0 ||
                    eventData.start < currentGroupEnd
                ) {
                    currentGroup.push(eventData);

                    currentGroupEnd = Math.max(
                        currentGroupEnd,
                        eventData.end
                    );

                    return;
                }

                overlapGroups.push(currentGroup);

                currentGroup = [eventData];
                currentGroupEnd = eventData.end;
            });

            if (currentGroup.length) {
                overlapGroups.push(currentGroup);
            }

            overlapGroups.forEach(function(group) {
                if (group.length < 2) {
                    return;
                }

                group.forEach(function(eventData, index) {
                    const cascadeLevel = index % 6;
                    const offset = cascadeLevel * 8;

                    eventData.element.style.setProperty(
                        'left',
                        `${offset}%`,
                        'important'
                    );

                    eventData.element.style.setProperty(
                        'right',
                        '0',
                        'important'
                    );

                    eventData.element.style.setProperty(
                        'width',
                        'auto',
                        'important'
                    );

                    eventData.element.style.setProperty(
                        'z-index',
                        String(cascadeLevel + 1),
                        'important'
                    );
                });
            });
        });
    }

    function scheduleCascadingEventWidths() {
        window.requestAnimationFrame(function() {
            window.requestAnimationFrame(function() {
                applyCascadingEventWidths();
            });
        });
    }

    // Check whether the current view is the mobile Month View
    function isMobileMonthView(viewType) {
        return (
            mobileMediaQuery.matches &&
            viewType === 'dayGridMonth'
        );
    }

    // Return all calendar events occurring during a given day
    function getEventsForDay(date) {
        const dayStart = new Date(date);
        dayStart.setHours(0, 0, 0, 0);

        const dayEnd = new Date(dayStart);
        dayEnd.setDate(dayEnd.getDate() + 1);

        return calendar.getEvents()
            .filter(function(event) {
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
                    eventEnd = new Date(
                        eventStart.getTime() + 1
                    );
                }

                return (
                    eventStart < dayEnd &&
                    eventEnd > dayStart
                );
            })
            .sort(function(a, b) {
                return a.start - b.start;
            });
    }

    // Open a modal containing all events of one day
    function openTmvDayModal(date, events) {
        if (
            !modalEl ||
            !modalBodyEl ||
            !events.length
        ) {
            return;
        }

        const formattedDate = TMVEventUI.formatDateOnly(date);

        const eventsHtml = events
            .map(function(event) {
                const props = event.extendedProps || {};

                const eventTypes = TMVEventUI.getTermNames(
                    props.event_types
                );

                const format = TMVEventUI.getTermNames(
                    props.format
                );

                const venue = TMVEventUI.getVenueText(
                    props.venue
                );

                const eventUrl = TMVEventUI.getSafeUrl(
                    event.url
                );

                let timeLabel = 'All day';

                if (!event.allDay && event.start) {
                    timeLabel = TMVEventUI.formatTimeOnly(
                        event.start
                    );

                    if (event.end) {
                        timeLabel +=
                            `–${TMVEventUI.formatTimeOnly(event.end)}`;
                    }
                }

                return `
                    <article class="tmv-modal-day-event">
                        <div class="tmv-modal-section">
                            <div class="tmv-modal-day-event-time">
                                ${TMVEventUI.escapeHtml(timeLabel)}
                            </div>
                        </div>

                        <div class="tmv-modal-section">
                            <h3 class="tmv-modal-day-event-title">
                                ${TMVEventUI.escapeHtml(event.title)}
                            </h3>
                        </div>

                        ${eventTypes ? `
                            <div class="tmv-modal-section">
                                <div class="tmv-modal-badge-type">
                                    ${TMVEventUI.escapeHtml(eventTypes)}
                                </div>
                            </div>
                        ` : ''}

                        ${format || venue ? `
                            <div class="tmv-modal-section">
                                ${format ? `
                                    <div class="tmv-modal-day-event-format">
                                        ${TMVEventUI.escapeHtml(format)} event
                                    </div>
                                ` : ''}

                                ${venue ? `
                                    <div class="tmv-modal-venue">
                                        ${TMVEventUI.escapeHtml(venue)}
                                    </div>
                                ` : ''}
                            </div>
                        ` : ''}

                        ${eventUrl ? `
                            <div class="tmv-modal-day-event-actions">
                                <a
                                    href="${TMVEventUI.escapeHtml(eventUrl)}"
                                    class="tmv-modal-button"
                                >
                                    Go to event page
                                </a>
                            </div>
                        ` : ''}
                    </article>
                `;
            })
            .join('');

        modalBodyEl.innerHTML = `
            <h2>${TMVEventUI.escapeHtml(formattedDate)}</h2>

            <div class="tmv-modal-day-events">
                ${eventsHtml}
            </div>
        `;

        openTmvModal();
    }

    // Show or hide Month View events according to the mobile layout
    function updateMonthEventVisibility() {
        const shouldHideEvents = isMobileMonthView(
            calendar.view.type
        );
    
        const eventHarnesses = calendarEl.querySelectorAll(
            '.fc-dayGridMonth-view .fc-daygrid-event-harness'
        );
    
        eventHarnesses.forEach(function(harness) {
            harness.hidden = shouldHideEvents;
        });
    }

    // Add one event dot to every occupied day in mobile Month View
    function updateMobileMonthDots() {
        const currentView = calendar.view;
    
        if (!currentView) {
            return;
        }
    
        updateMonthEventVisibility();
    
        if (!isMobileMonthView(currentView.type)) {
            return;
        }

        const dayCells = calendarEl.querySelectorAll(
            '.fc-dayGridMonth-view .fc-daygrid-day[data-date]'
        );

        dayCells.forEach(function(dayCell) {
            const oldDot = dayCell.querySelector(
                '.tmv-mobile-month-event-dot'
            );

            if (oldDot) {
                oldDot.remove();
            }

            const dateValue = dayCell.dataset.date;

            if (!dateValue) {
                return;
            }

            /*
             * Adding T00:00:00 prevents YYYY-MM-DD from being
             * interpreted as UTC in some browsers.
             */
            const date = new Date(
                `${dateValue}T00:00:00`
            );

            const dayEvents = getEventsForDay(date);

            if (!dayEvents.length) {
                return;
            }

            const eventsContainer = dayCell.querySelector(
                '.fc-daygrid-day-events'
            );

            if (!eventsContainer) {
                return;
            }

            const dotButton = document.createElement(
                'button'
            );

            dotButton.type = 'button';
            dotButton.className =
                'tmv-mobile-month-event-dot';

            dotButton.setAttribute(
                'aria-label',
                dayEvents.length === 1
                    ? `Open 1 event on ${dateValue}`
                    : `Open ${dayEvents.length} events on ${dateValue}`
            );

            dotButton.addEventListener(
                'click',
                function(event) {
                    event.preventDefault();
                    event.stopPropagation();

                    openTmvDayModal(
                        date,
                        dayEvents
                    );
                }
            );

            eventsContainer.appendChild(dotButton);
        });
    }

    function scheduleMobileMonthDots() {
        window.requestAnimationFrame(function() {
            window.requestAnimationFrame(function() {
                updateMobileMonthDots();
            });
        });
    }

    // Open modal when clicking an event
    function openTmvEventModal(event) {
    	if (!modalEl || !modalBodyEl) {
    		return;
    	}
    
    	modalBodyEl.innerHTML =
    		TMVEventUI.getEventSummaryHtml(
    			event,
    			{
    				headingLevel: 'h2',
    				showAction: true
    			}
    		);
    
    	openTmvModal();
    }

    // Create FullCalendar
    const calendar = new FullCalendar.Calendar(
        calendarEl,
        {
            initialView: initialView,
            locale: 'en-gb',
            firstDay: 1,

            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: mobileMediaQuery.matches
                    ? 'dayGridMonth,timeGridDay,listMonth'
                    : 'dayGridMonth,timeGridWeek,listMonth'
            },

            buttonText: {
                today: 'Today',
                month: 'Month',
                week: 'Week',
                day: 'Day',
                list: 'List'
            },

            datesSet: function(info) {
                updateViewUrl(info.view.type);
                scheduleCascadingEventWidths();
                scheduleMobileMonthDots();
            },

            eventsSet: function() {
                scheduleMobileMonthDots();
            },

            dayHeaderContent: function(arg) {
                if (
                    mobileMediaQuery.matches &&
                    arg.view.type === 'dayGridMonth'
                ) {
                    return {
                        html: arg.date.toLocaleDateString(
                            'en-GB',
                            {
                                weekday: 'narrow'
                            }
                        )
                    };
                }

                const weekday =
                    arg.date.toLocaleDateString(
                        'en-GB',
                        {
                            weekday: 'short'
                        }
                    );

                if (arg.view.type === 'dayGridMonth') {
                    return {
                        html: weekday
                    };
                }

                const date =
                    arg.date.toLocaleDateString(
                        'en-GB',
                        {
                            day: '2-digit',
                            month: '2-digit'
                        }
                    );

                return {
                    html: `
                        <span class="tmv-calendar-weekday">
                            ${TMVEventUI.escapeHtml(weekday)}
                        </span>
                        <span class="tmv-calendar-header-date">
                            ${TMVEventUI.escapeHtml(date)}
                        </span>
                    `
                };
            },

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

            events:
                typeof tmvPublicCalendar !== 'undefined'
                    ? function(
                        fetchInfo,
                        successCallback,
                        failureCallback
                    ) {
                        const requestUrl = new URL(
                            tmvPublicCalendar.eventsEndpoint,
                            window.location.origin
                        );
            
                        requestUrl.searchParams.set(
                            'start',
                            fetchInfo.startStr
                        );
            
                        requestUrl.searchParams.set(
                            'end',
                            fetchInfo.endStr
                        );
            
                        const filterParameters = {
                            institution:
                                TMVEventUI.getSelectedValues(
                                    filtersForm,
                                    'institution'
                                ),
            
                            format:
                                TMVEventUI.getSelectedValues(
                                    filtersForm,
                                    'format'
                                ),
            
                            research_area:
                                TMVEventUI.getSelectedValues(
                                    filtersForm,
                                    'research_area'
                                ),
            
                            event_type:
                                TMVEventUI.getSelectedValues(
                                    filtersForm,
                                    'event_type'
                                )
                        };
            
                        Object.entries(filterParameters).forEach(
                            function([parameter, value]) {
                                if (value) {
                                    requestUrl.searchParams.set(
                                        parameter,
                                        value
                                    );
                                }
                            }
                        );
            
                        fetch(requestUrl.toString(), {
                            method: 'GET',
                            headers: {
                                Accept: 'application/json'
                            }
                        })
                            .then(function(response) {
                                if (!response.ok) {
                                    throw new Error(
                                        'Events could not be loaded.'
                                    );
                                }
            
                                return response.json();
                            })
                            .then(function(responseData) {
                                const commonEvents =
                                    responseData.event_data || {};
            
                                const occurrences =
                                    Array.isArray(
                                        responseData.occurrences
                                    )
                                        ? responseData.occurrences
                                        : [];
            
                                const calendarEvents =
                                    occurrences.map(
                                        function(occurrence) {
                                            const eventId =
                                                occurrence.event_id;
            
                                            const commonData =
                                                commonEvents[eventId]
                                                || commonEvents[
                                                    String(eventId)
                                                ]
                                                || {};
            
                                            const commonRelationships =
                                                commonData
                                                    .event_relationships
                                                || {};
            
                                            return {
                                                id: occurrence.id,
            
                                                title:
                                                    commonData.title
                                                    || '',
            
                                                start:
                                                    occurrence.start,
            
                                                end:
                                                    occurrence.end,
            
                                                allDay:
                                                    Boolean(
                                                        occurrence.allDay
                                                    ),
            
                                                url:
                                                    commonData.url
                                                    || '',
            
                                                extendedProps: {
                                                    event_id:
                                                        eventId,
            
                                                    occurrence_index:
                                                        occurrence
                                                            .occurrence_index,
            
                                                    slug:
                                                        commonData.slug
                                                        || '',
            
                                                    institutions:
                                                        commonData
                                                            .institutions
                                                        || [],
            
                                                    event_types:
                                                        commonData
                                                            .event_types
                                                        || [],
            
                                                    event_relationships: {
                                                        container:
                                                            commonRelationships
                                                                .container
                                                            || [],
            
                                                        contained_events:
                                                            occurrence
                                                                .contained_events
                                                            || []
                                                    },
            
                                                    format:
                                                        commonData.format
                                                        || [],
            
                                                    research_areas:
                                                        commonData
                                                            .research_areas
                                                        || [],
            
                                                    speakers:
                                                        commonData.speakers
                                                        || [],
            
                                                    organizers:
                                                        commonData.organizers
                                                        || [],
            
                                                    venue:
                                                        commonData.venue
                                                        || {},
            
                                                    online:
                                                        commonData.online
                                                        || {},
            
                                                    contact_email:
                                                        commonData
                                                            .contact_email
                                                        || '',
            
                                                    notes:
                                                        commonData.notes
                                                        || ''
                                                }
                                            };
                                        }
                                    );
            
                                successCallback(calendarEvents);
                            })
                            .catch(function(error) {
                                failureCallback(error);
                            });
                    }
                    : [],

            eventContent: function(arg) {
                const props =
                    arg.event.extendedProps || {};

                const eventTypes = TMVEventUI.getTermNames(
                    props.event_types
                );

                const format = TMVEventUI.getTermNames(
                    props.format
                );

                const venue = TMVEventUI.getVenueText(
                    props.venue
                );

                const isListView =
                    arg.view.type.startsWith('list');

                const metaParts = isListView
                    ? [
                        eventTypes,
                        format,
                        venue
                    ].filter(Boolean)
                    : [];

                return {
                    html: `
                        <div class="tmv-calendar-event">
                            <div class="tmv-calendar-event-title">
                                ${TMVEventUI.escapeHtml(arg.event.title)}
                            </div>

                            ${metaParts.length ? `
                                <div class="tmv-calendar-event-meta">
                                    ${TMVEventUI.escapeHtml(
                                        metaParts.join(' · ')
                                    )}
                                </div>
                            ` : ''}
                        </div>
                    `
                };
            },

            eventDidMount: function(info) {
                info.el.addEventListener(
                    'click',
                    function(event) {
                        event.preventDefault();
                        event.stopPropagation();
                        event.stopImmediatePropagation();
            
                        openTmvEventModal(info.event);
                    },
                    true
                );
            
                if (info.view.type === 'dayGridMonth') {
                    const dayGridHarness = info.el.closest(
                        '.fc-daygrid-event-harness'
                    );
                
                    if (dayGridHarness) {
                        dayGridHarness.hidden =
                            isMobileMonthView(info.view.type);
                    }
                
                    if (isMobileMonthView(info.view.type)) {
                        scheduleMobileMonthDots();
                        return;
                    }
                }
            
                const harness = info.el.closest(
                    '.fc-timegrid-event-harness'
                );
            
                if (harness && info.event.start) {
                    const fallbackEnd = new Date(
                        info.event.start.getTime() +
                        60 * 60 * 1000
                    );
            
                    harness.dataset.tmvDay =
                        getLocalDateKey(
                            info.event.start
                        );
            
                    harness.dataset.tmvStart = String(
                        info.event.start.getTime()
                    );
            
                    harness.dataset.tmvEnd = String(
                        (
                            info.event.end ||
                            fallbackEnd
                        ).getTime()
                    );
            
                    scheduleCascadingEventWidths();
                }
            }
        }
    );

    /*
     * Capture toolbar clicks before FullCalendar changes view,
     * so they are recognised as explicit user selections.
     */
    calendarEl.addEventListener(
        'click',
        function(event) {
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
        },
        true
    );

    calendar.render();

    // Reload events when filters are applied
    if (filtersForm) {
        filtersForm.addEventListener(
            'submit',
            function(event) {
                event.preventDefault();
                calendar.refetchEvents();
            }
        );
    }

    // Reset calendar and filters
    if (filtersForm && filtersResetButton) {
        filtersResetButton.addEventListener(
            'click',
            function() {
                filtersForm.reset();
                calendar.refetchEvents();
            }
        );
    }

    /*
     * Update the toolbar and convert Week/Day when crossing
     * the mobile breakpoint.
     */
    mobileMediaQuery.addEventListener(
        'change',
        function(event) {
            const currentView = calendar.view.type;

            calendar.setOption('headerToolbar', {
                left: 'prev,next today',
                center: 'title',
                right: event.matches
                    ? 'dayGridMonth,timeGridDay,listMonth'
                    : 'dayGridMonth,timeGridWeek,listMonth'
            });

            if (
                event.matches &&
                currentView === 'timeGridWeek'
            ) {
                calendar.changeView('timeGridDay');
                return;
            }

            if (
                !event.matches &&
                currentView === 'timeGridDay'
            ) {
                calendar.changeView('timeGridWeek');
                return;
            }

            if (isAutomaticView) {
                calendar.changeView(
                    event.matches
                        ? 'listMonth'
                        : 'dayGridMonth'
                );

                return;
            }

            calendar.rerenderEvents();
            scheduleMobileMonthDots();
        }
    );

    // Close modal with close button
    if (modalCloseEl && modalEl) {
        modalCloseEl.addEventListener(
            'click',
            closeTmvModal
        );
    }

    // Close modal by clicking outside its content
    if (modalEl) {
        modalEl.addEventListener(
            'click',
            function(event) {
                if (event.target === modalEl) {
                    closeTmvModal();
                }
            }
        );
    }

    // Close modal by pressing Escape
    document.addEventListener(
        'keydown',
        function(event) {
            if (
                event.key === 'Escape' &&
                modalEl &&
                modalEl.classList.contains('is-open')
            ) {
                closeTmvModal();
            }
        }
    );
});
