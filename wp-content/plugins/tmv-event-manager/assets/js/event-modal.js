/* ===============================================
   EVENT MODAL JAVASCRIPT
--------------------------------------------------
   Initializes the public event modal interface
=============================================== */

window.TMVEventModal = window.TMVEventModal || {};

(function (api) {

    /* -------- INITIALIZATION -------- */
    
    'use strict';

    let modalElement = null;
    let modalBodyElement = null;
    let modalCloseElement = null;
    let previouslyFocusedElement = null;

    function getEventHtml(event, options = {}) {
        // Attuale TMVEventUI.getEventSummaryHtml()
    }

    function getDayHtml(date, events) {
        // Attuale contenuto di openTmvDayModal()
    }

    /* -------- OPEN AND CLOSE -------- */

    /* Open the event modal (pop-up in public calendar) */
    function openHtml(html) {
        if (!modalEl) {
            return;
        }

        previouslyFocusedElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;

        modalEl.classList.add('is-open');
        modalEl.setAttribute('aria-hidden', 'false');

        document.body.classList.add('tmv-modal-open');

        if (modalCloseEl) {
            modalCloseEl.focus();
        }
    }

    /* Close the event modal */
    function close() {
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

    /* Open all events of one day in the modal */
    function openDay(date, events) {
        if (!modalEl || !modalBodyEl || !events.length) {
            return;
        }

        const formattedDate = TMVEventUI.formatDateOnly(date);

        const eventsHtml = events.map(function(event) {
                const props = event.extendedProps || {};
            
                const eventTypes = TMVEventUI.getTermNames(props.event_types);
                const format     = TMVEventUI.getTermNames(props.format);
                const venue      = TMVEventUI.getVenueText(props.venue);
                const eventUrl   = TMVEventUI.getSafeUrl(event.url);

                let timeLabel = 'All day';

                if (!event.allDay && event.start) {
                    timeLabel = TMVEventUI.formatTimeOnly(event.start);

                    if (event.end) {
                        timeLabel += `–${TMVEventUI.formatTimeOnly(event.end)}`;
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

        open();
    }

    /* Open the content of a single event in the modal */
    function openEvent(event) {
    	if (!modalEl || !modalBodyEl) {
    		return;
    	}
    
    	modalBodyEl.innerHTML = TMVEventUI.getEventSummaryHtml(event,
    		{
    			headingLevel: 'h2',
    			showAction: true
    		}
    	);
    
    	open();
    }

    api.getEventHtml = getEventHtml;
    api.close = close;

})(window.TMVEventModal);
