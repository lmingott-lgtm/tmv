document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('tmv-calendar');
    const modalEl = document.getElementById('tmv-event-modal');
    const modalBodyEl = document.getElementById('tmv-event-modal-body');
    const modalCloseEl = document.getElementById('tmv-event-modal-close');

    if (!calendarEl || typeof FullCalendar === 'undefined') {
        return;
    }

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

    function formatEventDate(event) {
        if (!event.start) {
            return '';
        }

        if (event.allDay) {
            return event.start.toLocaleDateString('en-GB', {
                dateStyle: 'full'
            });
        }

        return event.start.toLocaleString('en-GB', {
            dateStyle: 'full',
            timeStyle: 'short',
            hour12: false
        });
    }

    function formatEventEndDate(event) {
        if (!event.end || event.allDay) {
            return '';
        }

        return event.end.toLocaleString('en-GB', {
            dateStyle: 'full',
            timeStyle: 'short',
            hour12: false
        });
    }

    function openTmvEventModal(event) {
        if (!modalEl || !modalBodyEl) {
            return;
        }

        const props = event.extendedProps || {};

        const institutions = getTermNames(props.institutions);
        const eventTypes = getTermNames(props.event_types);
        const format = getTermNames(props.format);
        const researchAreas = getTermNames(props.research_areas);
        const venue = getVenueText(props.venue);

        const start = formatEventDate(event);
        const end = formatEventEndDate(event);

        modalBodyEl.innerHTML = `
            <h2>${event.title}</h2>

            ${institutions ? `
                <div class="tmv-modal-section">
                    <strong>Institution</strong>
                    <p>${institutions}</p>
                </div>
            ` : ''}

            ${eventTypes ? `
                <div class="tmv-modal-section">
                    <strong>Event type</strong>
                    <p>${eventTypes}</p>
                </div>
            ` : ''}

            ${start ? `
                <div class="tmv-modal-section">
                    <strong>Date and time</strong>
                    <p>${start}${end ? '<br>' + end : ''}</p>
                </div>
            ` : ''}

            ${formats || venue ? `
                <div class="tmv-modal-section">
                    <strong>Format and venue</strong>
                    <p>${format || ''}${format && venue ? ' · ' : ''}${venue || ''}</p>
                </div>
            ` : ''}

            ${researchAreas ? `
                <div class="tmv-modal-section">
                    <strong>Research areas</strong>
                    <p>${researchAreas}</p>
                </div>
            ` : ''}

            ${props.abstract ? `
                <div class="tmv-modal-section">
                    <strong>Abstract</strong>
                    <p>${props.abstract}</p>
                </div>
            ` : ''}

            ${event.url ? `
                <div class="tmv-modal-actions">
                    <a href="${event.url}" class="tmv-modal-button">
                        Go to event page
                    </a>
                </div>
            ` : ''}
        `;

        modalEl.classList.add('is-open');
    }

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'en',
        firstDay: 1,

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
                        <div class="tmv-calendar-event-title">${arg.event.title}</div>
                        <div class="tmv-calendar-event-meta">
                            ${eventTypes || ''}${eventTypes && format ? ' · ' : ''}${format || ''}${format && venue ? ' · ' : ''}${venue || ''}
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
