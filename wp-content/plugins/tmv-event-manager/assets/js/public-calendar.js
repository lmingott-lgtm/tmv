document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('tmv-calendar');
    const modalEl = document.getElementById('tmv-event-modal');
    const modalBodyEl = document.getElementById('tmv-event-modal-body');
    const modalCloseEl = document.getElementById('tmv-event-modal-close');

    if (!calendarEl || typeof FullCalendar === 'undefined') {
        return;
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

            return {
                html: `
                    <div class="tmv-calendar-event">
                        <div class="tmv-calendar-event-title">${arg.event.title}</div>
                        <div class="tmv-calendar-event-meta">
                            ${props.institution || ''}${props.eventType ? ' · ' + props.eventType : ''}
                        </div>
                    </div>
                `
            };
        },

        eventClick: function(info) {
            info.jsEvent.preventDefault();

            if (!modalEl || !modalBodyEl) {
                return;
            }

            const event = info.event;
            const props = event.extendedProps || {};

            const start = event.start
                ? event.start.toLocaleString('en-EN', {
                    dateStyle: 'full',
                    timeStyle: 'short'
                })
                : '';

            const end = event.end
                ? event.end.toLocaleString('en-EN', {
                    dateStyle: 'full',
                    timeStyle: 'short'
                })
                : '';

            modalBodyEl.innerHTML = `
                <h2>${event.title}</h2>

                ${props.institution ? `
                    <div class="tmv-modal-section">
                        <strong>Institution</strong>
                        <p>${props.institution}</p>
                    </div>
                ` : ''}

                ${props.eventType ? `
                    <div class="tmv-modal-section">
                        <strong>Event type</strong>
                        <p>${props.eventType}</p>
                    </div>
                ` : ''}

                ${start ? `
                    <div class="tmv-modal-section">
                        <strong>Date and time</strong>
                        <p>${start}${end ? '<br>' + end : ''}</p>
                    </div>
                ` : ''}

                ${props.format || props.venue ? `
                    <div class="tmv-modal-section">
                        <strong>Format and venue</strong>
                        <p>${props.format || ''}${props.format && props.venue ? ' · ' : ''}${props.venue || ''}</p>
                    </div>
                ` : ''}

                ${Array.isArray(props.topics) && props.topics.length ? `
                    <div class="tmv-modal-section">
                        <strong>Topics</strong>
                        <p>${props.topics.join(', ')}</p>
                    </div>
                ` : ''}

                ${props.description ? `
                    <div class="tmv-modal-section">
                        <strong>Description</strong>
                        <p>${props.description}</p>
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
