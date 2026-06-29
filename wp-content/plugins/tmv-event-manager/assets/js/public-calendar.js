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

    // Return the selected Institution slugs
    function getSelectedInstitutions() {
        if (!filtersForm) {
            return '';
        }
    
        return Array.from(
            filtersForm.querySelectorAll(
                'input[name="institution[]"]:checked'
            )
        )
            .map(function(input) {
                return input.value;
            })
            .filter(Boolean)
            .join(',');
    }

    // Return the selected Format slugs
    function getSelectedFormats() {
        if (!filtersForm) {
            return '';
        }
    
        return Array.from(
            filtersForm.querySelectorAll(
                'input[name="format[]"]:checked'
            )
        )
            .map(function(input) {
                return input.value;
            })
            .filter(Boolean)
            .join(',');
    }

    // Return the selected Research Area slugs
    function getSelectedResearchAreas() {
        if (!filtersForm) {
            return '';
        }
    
        return Array.from(
            filtersForm.querySelectorAll(
                'input[name="research_area[]"]:checked'
            )
        )
            .map(function(input) {
                return input.value;
            })
            .filter(Boolean)
            .join(',');
    }

    // Return the selected Event Type slugs
    function getSelectedEventTypes() {
        if (!filtersForm) {
            return '';
        }
    
        return Array.from(
            filtersForm.querySelectorAll(
                'input[name="event_type[]"]:checked'
            )
        )
            .map(function(input) {
                return input.value;
            })
            .filter(Boolean)
            .join(',');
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

    /*
     * True while the view has been selected automatically according
     * to screen width rather than explicitly selected by the user.
     */
    let isAutomaticView = !viewMap[requestedView];

    /*
     * Element focused before opening the modal.
     * It is focused again when the modal is closed.
     */
    let previouslyFocusedElement = null;

    // Escape HTML text safely
    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Escape HTML attributes safely
    function escapeAttr(value) {
        return escapeHtml(value);
    }

    /*
     * Accept only HTTP and HTTPS URLs.
     * Relative URLs are resolved against the current site.
     */
    function getSafeUrl(value) {
        if (!value) {
            return '';
        }

        try {
            const url = new URL(
                value,
                window.location.origin
            );

            if (
                url.protocol !== 'http:' &&
                url.protocol !== 'https:'
            ) {
                return '';
            }

            return url.href;
        } catch (error) {
            return '';
        }
    }

    // Get term names from an array
    function getTermNames(terms) {
        if (!Array.isArray(terms)) {
            return '';
        }

        return terms
            .map(function(term) {
                return term && term.name
                    ? term.name
                    : '';
            })
            .filter(Boolean)
            .join(', ');
    }

    // Create badges for Research Areas
    function getResearchAreaBadges(terms) {
        if (!Array.isArray(terms)) {
            return '';
        }

        return terms
            .map(function(term) {
                return term && term.name
                    ? `
                        <span class="tmv-modal-badge-area">
                            ${escapeHtml(term.name)}
                        </span>
                    `
                    : '';
            })
            .filter(Boolean)
            .join('');
    }

    // Create text string with Venue, Building, Room and Address
    function getVenueText(venue) {
        if (!venue || typeof venue !== 'object') {
            return '';
        }

        return [
            venue.name || '',
            venue.building || '',
            venue.room || '',
            venue.address || ''
        ]
            .filter(Boolean)
            .join(', ');
    }

    // Format dates as WEEKDAY, DD MONTH YYYY
    function formatDateOnly(date) {
        if (!(date instanceof Date)) {
            return '';
        }

        return date.toLocaleDateString('en-GB', {
            weekday: 'long',
            day: '2-digit',
            month: 'long',
            year: 'numeric'
        });
    }

    // Format times as HH:MM
    function formatTimeOnly(date) {
        if (!(date instanceof Date)) {
            return '';
        }

        return date.toLocaleTimeString('en-GB', {
            hour: '2-digit',
            minute: '2-digit',
            hour12: false
        });
    }

    /*
     * FullCalendar stores the end date of all-day events as exclusive.
     * Subtract one day before displaying it to the user.
     */
    function getDisplayEndDate(event) {
        if (!event.end) {
            return null;
        }

        const displayEndDate = new Date(event.end);

        if (event.allDay) {
            displayEndDate.setDate(
                displayEndDate.getDate() - 1
            );
        }

        return displayEndDate;
    }

    /*
     * Update the URL according to the current view.
     *
     * Automatically selected responsive views keep /events/ clean.
     * Explicit selections use:
     * ?view=month
     * ?view=week
     * ?view=list
     */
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

    // Get a local YYYY-MM-DD key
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

        const formattedDate = formatDateOnly(date);

        const eventsHtml = events
            .map(function(event) {
                const props = event.extendedProps || {};

                const eventTypes = getTermNames(
                    props.event_types
                );

                const format = getTermNames(
                    props.format
                );

                const venue = getVenueText(
                    props.venue
                );

                const eventUrl = getSafeUrl(
                    event.url
                );

                let timeLabel = 'All day';

                if (!event.allDay && event.start) {
                    timeLabel = formatTimeOnly(
                        event.start
                    );

                    if (event.end) {
                        timeLabel +=
                            `–${formatTimeOnly(event.end)}`;
                    }
                }

                return `
                    <article class="tmv-modal-day-event">
                        <div class="tmv-modal-section">
                            <div class="tmv-modal-day-event-time">
                                ${escapeHtml(timeLabel)}
                            </div>
                        </div>

                        <div class="tmv-modal-section">
                            <h3 class="tmv-modal-day-event-title">
                                ${escapeHtml(event.title)}
                            </h3>
                        </div>

                        ${eventTypes ? `
                            <div class="tmv-modal-section">
                                <div class="tmv-modal-badge-type">
                                    ${escapeHtml(eventTypes)}
                                </div>
                            </div>
                        ` : ''}

                        ${format || venue ? `
                            <div class="tmv-modal-section">
                                ${format ? `
                                    <div class="tmv-modal-day-event-format">
                                        ${escapeHtml(format)} event
                                    </div>
                                ` : ''}

                                ${venue ? `
                                    <div class="tmv-modal-venue">
                                        ${escapeHtml(venue)}
                                    </div>
                                ` : ''}
                            </div>
                        ` : ''}

                        ${eventUrl ? `
                            <div class="tmv-modal-day-event-actions">
                                <a
                                    href="${escapeAttr(eventUrl)}"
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
            <h2>${escapeHtml(formattedDate)}</h2>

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

        const props = event.extendedProps || {};

        const eventTypes = getTermNames(
            props.event_types
        );

        const format = getTermNames(
            props.format
        );

        const venue = getVenueText(
            props.venue
        );

        const researchAreaBadges =
            getResearchAreaBadges(
                props.research_areas
            );

        const startDate = formatDateOnly(
            event.start
        );

        const startTime = event.allDay
            ? ''
            : formatTimeOnly(event.start);

        const displayEndDate =
            getDisplayEndDate(event);

        const endDate = displayEndDate
            ? formatDateOnly(displayEndDate)
            : '';

        const showEndDate = Boolean(
            displayEndDate &&
            getLocalDateKey(event.start) !==
                getLocalDateKey(displayEndDate)
        );

        const endTime =
            event.end && !event.allDay
                ? formatTimeOnly(event.end)
                : '';

        const eventUrl = getSafeUrl(
            event.url
        );

        const speakers = Array.isArray(props.speakers)
            ? props.speakers
                .map(function(speaker) {
                    const name = [
                        speaker.first_name || '',
                        speaker.last_name || ''
                    ]
                        .filter(Boolean)
                        .join(' ');

                    const affiliation =
                        speaker.affiliation || '';

                    if (!name) {
                        return '';
                    }

                    return `
                        <div class="tmv-modal-person">
                            <p>
                                ${escapeHtml(name)}
                                ${affiliation
                                    ? ' (' +
                                        escapeHtml(affiliation) +
                                        ')'
                                    : ''}
                            </p>
                        </div>
                    `;
                })
                .filter(Boolean)
                .join('')
            : '';

        modalBodyEl.innerHTML = `
            <h2>${escapeHtml(event.title)}</h2>

            ${eventTypes ? `
                <div class="tmv-modal-section">
                    <div class="tmv-modal-badge-type">
                        ${escapeHtml(eventTypes)}
                    </div>
                </div>
            ` : ''}

            ${startDate ? `
                <div class="tmv-modal-section">
                    <div class="tmv-modal-datetime">
                        ${escapeHtml(startDate)}
                        ${showEndDate
                            ? ' to ' + escapeHtml(endDate)
                            : ''}
                        ${startTime
                            ? '<br>from ' +
                                escapeHtml(startTime)
                            : ''}
                        ${endTime
                            ? ' to ' +
                                escapeHtml(endTime)
                            : ''}
                    </div>
                </div>
            ` : ''}

            ${format || venue ? `
                <div class="tmv-modal-section">
                    <div class="tmv-modal-format-line">
                        ${format ? `
                            <span class="tmv-modal-badge-format">
                                ${escapeHtml(format)} event
                            </span>
                        ` : ''}

                        ${venue ? `
                            <span class="tmv-modal-venue">
                                ${escapeHtml(venue)}
                            </span>
                        ` : ''}
                    </div>
                </div>
            ` : ''}

            ${speakers ? `
                <div class="tmv-modal-section">
                    <h3>Speakers</h3>

                    <div class="tmv-modal-people">
                        ${speakers}
                    </div>
                </div>
            ` : ''}

            ${researchAreaBadges ? `
                <div class="tmv-modal-section">
                    <div class="tmv-modal-badges">
                        ${researchAreaBadges}
                    </div>
                </div>
            ` : ''}

            ${eventUrl ? `
                <div class="tmv-modal-actions">
                    <a
                        href="${escapeAttr(eventUrl)}"
                        class="tmv-modal-button"
                    >
                        Go to event page
                    </a>
                </div>
            ` : ''}
        `;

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
                            ${escapeHtml(weekday)}
                        </span>
                        <span class="tmv-calendar-header-date">
                            ${escapeHtml(date)}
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
                    ? {
                        url: tmvPublicCalendar.eventsEndpoint,
            
                        extraParams: function() {
                            return {
                                institution:
                                    getSelectedInstitutions(),
                        
                                format:
                                    getSelectedFormats(),

                                research_area:
                                    getSelectedResearchAreas(),

                                event_type:
                                    getSelectedEventTypes(),
                            };
                        }
                    }
                    : [],

            eventContent: function(arg) {
                const props =
                    arg.event.extendedProps || {};

                const eventTypes = getTermNames(
                    props.event_types
                );

                const format = getTermNames(
                    props.format
                );

                const venue = getVenueText(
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
                                ${escapeHtml(arg.event.title)}
                            </div>

                            ${metaParts.length ? `
                                <div class="tmv-calendar-event-meta">
                                    ${escapeHtml(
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
