/* =================================================
   EVENT MODAL JAVASCRIPT
----------------------------------------------------
   Renders and manages the public TMV event modal
================================================= */

window.TMVEventModal = window.TMVEventModal || {};

(function (api) {
   'use strict';

    /* -------- INITIALIZATION -------- */

    let modalElement = null;
    let modalBodyElement = null;
    let modalCloseElement = null;
    let previouslyFocusedElement = null;
    let initialized = false;

    /* Initialize the modal elements and interactions */
    function init() {
        if (initialized) {
    		return true;
    	}
        
        modalElement = document.getElementById('tmv-event-modal');
        modalBodyElement = document.getElementById('tmv-event-modal-body');
        modalCloseElement = document.getElementById('tmv-event-modal-close');

        /* Close the modal through its close button */
        if (modalCloseElement) {
            modalCloseElement.addEventListener('click', close);
        }
        
        /* Close modal by clicking outside its content */
        if (modalElement) {
            modalElement.addEventListener('click', function(event) {
                if (event.target === modalElement) {
                    close();
                }
            });
        }
     
        /* Close modal by pressing Escape */
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && modalElement && modalElement.classList.contains('is-open')) {
                close();
            }
        });

        initialized = true;
        
        return true;
    }

    /* -------- RENDERING -------- */

    /* Return the rendered HTML for a single event */
    function getEventHtml(event, options = {}) {
        if (typeof TMVEventUI === 'undefined' || typeof TMVEventUI.getEventSummaryHtml !== 'function') {
    		return '';
    	}
        
    	return TMVEventUI.getEventSummaryHtml(event, {
    		headingLevel: options.headingLevel || 'h2',
    		showAction: options.showAction !== false
    	});
    }

    /* -------- OPEN AND CLOSE -------- */

    /* Insert HTML content and open the modal */
    function openHtml(html) {
        if (typeof html !== 'string' || !html.trim()) {
        	return;
        }
        
        if (!initialized && !init()) {
        	return;
        }

        modalBodyElement.innerHTML = html;

        previouslyFocusedElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;

        modalElement.classList.add('is-open');
        modalElement.setAttribute('aria-hidden', 'false');

        document.body.classList.add('tmv-modal-open');

        if (modalCloseElement) {
            modalCloseElement.focus();
        }
    }

    /* Close the event modal */
    function close() {
        if (!modalElement) {
            return;
        }

        modalElement.classList.remove('is-open');
        modalElement.setAttribute('aria-hidden', 'true');

        document.body.classList.remove('tmv-modal-open');

        if (previouslyFocusedElement && document.contains(previouslyFocusedElement)) {
        	previouslyFocusedElement.focus();
        }

        previouslyFocusedElement = null;
    }

    /* Open all events of one day in the modal */
    function openDay(date, events) {
        if (!(date instanceof Date) || !Array.isArray(events) || !events.length) {
        	return;
        }

        const formattedDate = TMVEventUI.formatDateOnly(date);

        const eventsHtml = events.map(function (event) {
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

        openHtml(`
            <h2>${TMVEventUI.escapeHtml(formattedDate)}</h2>
            <div class="tmv-modal-day-events">
                ${eventsHtml}
            </div>
        `);
    }

    /* Open a single event in the modal */
    function openEvent(event, options = {}) {
        if (!event || typeof event !== 'object') {
        	return;
        }

        const html = getEventHtml(event, options);
        
        openHtml(html);
    }

    /* -------- PUBLIC API -------- */

    api.init = init;
    api.openEvent = openEvent;
    api.openDay = openDay;
    api.close = close;

})(window.TMVEventModal);
