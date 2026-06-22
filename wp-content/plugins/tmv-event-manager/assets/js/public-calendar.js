document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('tmv-calendar');
    const modalEl = document.getElementById('tmv-event-modal');
    const modalBodyEl = document.getElementById('tmv-event-modal-body');
    const modalCloseEl = document.getElementById('tmv-event-modal-close');

    if (!calendarEl || typeof FullCalendar === 'undefined') {
        return;
    }

    const mobileMediaQuery = window.matchMedia('(max-width: 767px)');
    
    const viewMap = {
        month: 'dayGridMonth',
        week: 'timeGridWeek',
        list: 'listMonth'
    };
    
    const urlParams = new URLSearchParams(window.location.search);
    const requestedView = urlParams.get('view');
    
    function getDefaultView() {
        return mobileMediaQuery.matches
            ? 'listMonth'
            : 'dayGridMonth';
    }
    
    const initialView = viewMap[requestedView] || getDefaultView();

    // Escape HTML text safely
    function escapeHtml(value) {
        return String(value || '')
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

    // Get term names from an array
    function getTermNames(terms) {
        if (!Array.isArray(terms)) {
            return '';
        }

        return terms
            .map(function(term) {
                return term && term.name ? term.name : '';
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
                    ? `<span class="tmv-modal-badge-area">${escapeHtml(term.name)}</span>`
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
        if (!date) {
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
        if (!date) {
            return '';
        }

        return date.toLocaleTimeString('en-GB', {
            hour: '2-digit',
            minute: '2-digit',
            hour12: false
        });
    }

    // Update URL according to the current calendar view
    function updateViewUrl(viewType) {
        const url = new URL(window.location.href);

        switch (viewType) {
            case 'timeGridWeek':
                url.searchParams.set('view', 'week');
                break;

            case 'listMonth':
                url.searchParams.set('view', 'list');
                break;

            case 'dayGridMonth':
            default:
                url.searchParams.delete('view');
                break;
        }

        window.history.replaceState(
            {},
            '',
            url.pathname + url.search + url.hash
        );
    }

    // Apply cascading widths to overlapping events in TimeGrid views
    function applyCascadingEventWidths() {
        const calendarView = calendarEl.querySelector('.fc-timegrid');
    
        if (!calendarView) {
            return;
        }
    
        const harnesses = Array.from(
            calendarView.querySelectorAll(
                '.fc-timegrid-event-harness[data-tmv-start]'
            )
        );
    
        /*
         * Restore the original horizontal positioning assigned by FullCalendar.
         * The original values are saved only once for each rendered element.
         */
        harnesses.forEach(function(harness) {
            if (!harness.dataset.tmvOriginalPositionSaved) {
                harness.dataset.tmvOriginalLeft = harness.style.left || '';
                harness.dataset.tmvOriginalRight = harness.style.right || '';
                harness.dataset.tmvOriginalWidth = harness.style.width || '';
                harness.dataset.tmvOriginalZIndex = harness.style.zIndex || '';
                harness.dataset.tmvOriginalPositionSaved = 'true';
            }
    
            harness.style.left = harness.dataset.tmvOriginalLeft;
            harness.style.right = harness.dataset.tmvOriginalRight;
            harness.style.width = harness.dataset.tmvOriginalWidth;
            harness.style.zIndex = harness.dataset.tmvOriginalZIndex;
        });
    
        const eventsByDay = {};
    
        harnesses.forEach(function(harness) {
            const day = harness.dataset.tmvDay;
            const start = Number(harness.dataset.tmvStart);
            const end = Number(harness.dataset.tmvEnd);
    
            if (!day || !Number.isFinite(start) || !Number.isFinite(end)) {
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
                    /*
                     * 8% per event:
                     * 100%, 92%, 84%, 76%...
                     *
                     * The maximum offset prevents very narrow events.
                     */
                    const offset = Math.min(index * 8, 40);
    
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
                        String(index + 1),
                        'important'
                    );
                });
            });
        });
    }
    
    function scheduleCascadingEventWidths() {
        window.requestAnimationFrame(function() {
            window.requestAnimationFrame(
                applyCascadingEventWidths
            );
        });
    }
    
    function getLocalDateKey(date) {
        if (!(date instanceof Date)) {
            return '';
        }
    
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
    
        return `${year}-${month}-${day}`;
    }

    // Open modal when clicking an event
    function openTmvEventModal(event) {
        if (!modalEl || !modalBodyEl) {
            return;
        }

        const props = event.extendedProps || {};

        const eventTypes = getTermNames(props.event_types);
        const format = getTermNames(props.format);
        const venue = getVenueText(props.venue);
        const researchAreaBadges = getResearchAreaBadges(
            props.research_areas
        );

        const startDate = formatDateOnly(event.start);
        const startTime = event.allDay
            ? ''
            : formatTimeOnly(event.start);

        const endDate = event.end
            ? formatDateOnly(event.end)
            : '';

        const endTime = event.end && !event.allDay
            ? formatTimeOnly(event.end)
            : '';

        const speakers = Array.isArray(props.speakers)
            ? props.speakers
                .map(function(speaker) {
                    const name = [
                        speaker.first_name || '',
                        speaker.last_name || ''
                    ]
                        .filter(Boolean)
                        .join(' ');

                    const affiliation = speaker.affiliation || '';

                    if (!name) {
                        return '';
                    }

                    return `
                        <div class="tmv-modal-person">
                            <p>
                                ${escapeHtml(name)}
                                ${affiliation
                                    ? ' (' + escapeHtml(affiliation) + ')'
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
                        ${startDate}
                        ${endDate ? ' to ' + endDate : ''}
                        ${startTime ? '<br>from ' + startTime : ''}
                        ${endTime ? ' to ' + endTime : ''}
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

            ${event.url ? `
                <div class="tmv-modal-actions">
                    <a
                        href="${escapeAttr(event.url)}"
                        class="tmv-modal-button"
                    >
                        Go to event page
                    </a>
                </div>
            ` : ''}
        `;

        modalEl.classList.add('is-open');
    }

    // Create FullCalendar
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: initialView,
        locale: 'en-gb',
        firstDay: 1,

        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listMonth'
        },

        viewDidMount: function(info) {
            updateViewUrl(info.view.type);
        },

        dayHeaderContent: function(arg) {
            const weekday = arg.date.toLocaleDateString('en-GB', {
                weekday: 'short'
            });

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
                html: `${weekday} ${date}`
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

        height: 'auto',
        contentHeight: 'auto',
        expandRows: false,
        dayMaxEventRows: false,

        events: typeof tmvPublicCalendar !== 'undefined'
            ? tmvPublicCalendar.eventsEndpoint
            : [],

        eventContent: function(arg) {
            const props = arg.event.extendedProps || {};

            const eventTypes = getTermNames(props.event_types);
            const format = getTermNames(props.format);
            const venue = getVenueText(props.venue);

            const metaParts = [
                eventTypes,
                format,
                venue
            ].filter(Boolean);

            return {
                html: `
                    <div class="tmv-calendar-event">
                        <div class="tmv-calendar-event-title">
                            ${escapeHtml(arg.event.title)}
                        </div>

                        ${metaParts.length ? `
                            <div class="tmv-calendar-event-meta">
                                ${escapeHtml(metaParts.join(' · '))}
                            </div>
                        ` : ''}
                    </div>
                `
            };
        },

        eventClick: function(info) {
            info.jsEvent.preventDefault();
            openTmvEventModal(info.event);
        },

        eventDidMount: function(info) {
            const harness = info.el.closest(
                '.fc-timegrid-event-harness'
            );
        
            if (harness && info.event.start) {
                const fallbackEnd = new Date(
                    info.event.start.getTime() + 60 * 60 * 1000
                );
        
                harness.dataset.tmvDay = getLocalDateKey(
                    info.event.start
                );
        
                harness.dataset.tmvStart = String(
                    info.event.start.getTime()
                );
        
                harness.dataset.tmvEnd = String(
                    (info.event.end || fallbackEnd).getTime()
                );
        
                scheduleCascadingEventWidths();
            }
        
            if (!info.view.type.startsWith('list')) {
                return;
            }
        
            info.el.style.cursor = 'pointer';
        
            info.el.addEventListener('click', function(event) {
                event.preventDefault();
                openTmvEventModal(info.event);
            });
        },

        datesSet: function(info) {
            updateViewUrl(info.view.type);
            scheduleCascadingEventWidths();
        },
    });

    calendar.render();

    mobileMediaQuery.addEventListener('change', function(event) {
        const currentViewParam = new URLSearchParams(
            window.location.search
        ).get('view');
    
        // Change view automatically only when the URL does not contain an explicitly selected view
        if (currentViewParam) {
            return;
        }
    
        calendar.changeView(
            event.matches
                ? 'listMonth'
                : 'dayGridMonth'
        );
    });

    // Close modal with close button
    if (modalCloseEl && modalEl) {
        modalCloseEl.addEventListener('click', function() {
            modalEl.classList.remove('is-open');
        });
    }

    // Close modal by clicking outside its content
    if (modalEl) {
        modalEl.addEventListener('click', function(event) {
            if (event.target === modalEl) {
                modalEl.classList.remove('is-open');
            }
        });
    }
});
