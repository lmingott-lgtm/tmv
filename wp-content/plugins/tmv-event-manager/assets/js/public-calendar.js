document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('tmv-calendar');
    const modalEl = document.getElementById('tmv-event-modal');
    const modalBodyEl = document.getElementById('tmv-event-modal-body');
    const modalCloseEl = document.getElementById('tmv-event-modal-close');

    if (!calendarEl || typeof FullCalendar === 'undefined') {
        return;
    }

    const viewMap = {
    	month: 'dayGridMonth',
    	week: 'timeGridWeek',
    	list: 'listMonth',
    };
    
    const viewParamMap = {
    	dayGridMonth: 'month',
    	timeGridWeek: 'week',
    	listMonth: 'list',
    };
    
    const urlParams = new URLSearchParams(window.location.search);
    const requestedView = urlParams.get('view');
    
    const initialView = viewMap[requestedView] || 'dayGridMonth';

    // Escape HTML text safely
    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
    
    function escapeAttr(value) {
        return escapeHtml(value);
    }

    // Get single terms from an array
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

    // Create text string with Venue, Building, Room, Address
    function getVenueText(venue) {
        if (!venue || typeof venue !== 'object') {
            return '';
        }

        const parts = [
            venue.name || '',
            venue.building || '',
            venue.room || '',
            venue.address || ''
        ].filter(Boolean);

        return parts.join(', ');
    }

    // Format dates as WEEKDAY, DD MONTH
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

    // Format times as HH:MM (24-hour format)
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

    // Open pop-up window when clicking on an event
    function openTmvEventModal(event) {
        if (!modalEl || !modalBodyEl) {
            return;
        }

        const props = event.extendedProps || {};

        const eventTypes = getTermNames(props.event_types);
        const format = getTermNames(props.format);
        const venue = getVenueText(props.venue);
        const researchAreaBadges = getResearchAreaBadges(props.research_areas);

        const startDate = formatDateOnly(event.start);
        const startTime = event.allDay ? '' : formatTimeOnly(event.start);
        
        const endDate = event.end ? formatDateOnly(event.end) : '';
        const endTime = event.end && !event.allDay ? formatTimeOnly(event.end) : '';

        const speakers = Array.isArray(props.speakers)
            ? props.speakers
                .map(function(speaker) {
                    const name = [
                        speaker.first_name || '',
                        speaker.last_name || ''
                    ].filter(Boolean).join(' ');
        
                    const affiliation = speaker.affiliation || '';
        
                    if (!name) {
                        return '';
                    }
        
                    return `
                        <div class="tmv-modal-person">
                            <p>${escapeHtml(name)}${affiliation ? ' (' + escapeHtml(affiliation) + ')' : ''}</p>                            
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
                    <div class="tmv-modal-badge-type">${escapeHtml(eventTypes) || ''}</div>
                </div>
            ` : ''}

            ${startDate ? `
                <div class="tmv-modal-section">
                    <div class="tmv-modal-datetime">${startDate}${endDate ? ' to ' + endDate : ''}
                    ${startTime ? '<br>' + 'from ' + startTime : ''}${endTime ? ' to ' + endTime : ''}</div>
                </div>
            ` : ''}

            ${format || venue ? `
                <div class="tmv-modal-section">
                    <div class="tmv-modal-format-line">
                        ${format ? `<span class="tmv-modal-badge-format">${escapeHtml(format)} event</span>` : ''}
                        ${venue ? `<span class="tmv-modal-venue">${escapeHtml(venue)}</span>` : ''}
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
                    <a href="${escapeAttr(event.url)}" class="tmv-modal-button">
                        Go to event page
                    </a>
                </div>
            ` : ''}
        `;

        modalEl.classList.add('is-open');
    }

    // Create event calendar with FullCalendar
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: initialView,
        locale: 'en-gb',
        firstDay: 1,

    	headerToolbar: {
    		left: 'prev,next today',
    		center: 'title',
    		right: 'dayGridMonth,timeGridWeek,listMonth',
    	},
    
    	datesSet(info) {
    		const viewParam = viewParamMap[info.view.type];
    
    		if (!viewParam) {
    			return;
    		}
    
    		const url = new URL(window.location.href);
    		url.searchParams.set('view', viewParam);
    
    		window.history.replaceState({}, '', url);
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

        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listMonth'
        },

        events: typeof tmvPublicCalendar !== 'undefined'
            ? tmvPublicCalendar.eventsEndpoint
            : [],

        eventContent: function(arg) {
            const props = arg.event.extendedProps || {};
            const eventTypes = getTermNames(props.event_types);
            const format = getTermNames(props.format);
            const venue = getVenueText(props.venue);

            return {
                html: `
                    <div class="tmv-calendar-event">
                        <div class="tmv-calendar-event-title">${escapeHtml(arg.event.title)}</div>
                        <div class="tmv-calendar-event-meta">
                            ${escapeHtml(eventTypes) || ''}${eventTypes && format ? ' · ' : ''}${escapeHtml(format) || ''}${format && venue ? ' · ' : ''}${escapeHtml(venue) || ''}
                        </div>
                    </div>
                `
            };
        },

        eventClick: function(info) {
            info.jsEvent.preventDefault();
            openTmvEventModal(info.event);
        },

        eventDidMount: function(info) {
            if (!info.view.type.startsWith('list')) {
                return;
            }

            info.el.style.cursor = 'pointer';

            info.el.addEventListener('click', function(e) {
                e.preventDefault();
                openTmvEventModal(info.event);
            });
        }
    });

    calendar.render();

    if (modalCloseEl && modalEl) {
        modalCloseEl.addEventListener('click', function() {
            modalEl.classList.remove('is-open');
        });
    }

    if (modalEl) {
        modalEl.addEventListener('click', function(e) {
            if (e.target === modalEl) {
                modalEl.classList.remove('is-open');
            }
        });
    }
});
