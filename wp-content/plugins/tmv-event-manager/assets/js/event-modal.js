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

        if (typeof TMVEventUI === 'undefined' || !modalElement || !modalBodyElement) {
        	return false;
        }

        /* Close the modal through its close button */
        if (modalCloseElement) {
            modalCloseElement.addEventListener('click', close);
        }
        
        /* Close the modal when the overlay is clicked */
        modalElement.addEventListener('click', function (event) {
        	if (event.target === modalElement) {
        		close();
        	}
        });
     
        /* Close the modal when Escape is pressed */
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && modalElement.classList.contains('is-open')) {
                close();
            }
        });

        initialized = true;
        
        return true;
    }

    /* -------- RENDERING -------- */

    /* Return the rendered HTML for a single event */
    function getEventHtml(event, options = {}) {
		if (typeof TMVEventUI === 'undefined' || !event || typeof event !== 'object') {
			return '';
		}

		const props		   = event.extendedProps && typeof event.extendedProps === 'object' ? event.extendedProps : event;
        
		const allowedHeadingLevels = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];
		const headingLevel = allowedHeadingLevels.includes(options.headingLevel) ? options.headingLevel : 'h2';
		const showAction   = options.showAction !== false;
		
		const eventTitle = event.title || props.title || '';
		const eventTypes = TMVEventUI.getTermNames(props.event_types);
		const format	 = TMVEventUI.getTermNames(props.format);
		const venue		 = TMVEventUI.getVenueText(props.venue);
		
		const occurrences = TMVEventUI.getEventOccurrences(event);
		
		const occurrencesHtml = occurrences.map(function (occurrence) {
			const startDateObject = TMVEventUI.getEventDate(occurrence.start);
			const endDateObject   = TMVEventUI.getEventDate(occurrence.end);
		
			if (!startDateObject) {
				return '';
			}
		
			const allDay = Boolean(occurrence.allDay);
		
			let displayEndDate = endDateObject ? new Date(endDateObject) : null;
		
			if (displayEndDate && allDay) {
				displayEndDate.setDate(displayEndDate.getDate() - 1);
			}
		
			const startDate = TMVEventUI.formatDateOnly(startDateObject);
			const endDate = displayEndDate ? TMVEventUI.formatDateOnly(displayEndDate) : '';
		
			const startDateKey = [
                startDateObject.getFullYear(),
                String(startDateObject.getMonth() + 1).padStart(2, '0'),
                String(startDateObject.getDate()).padStart(2, '0')
            ].join('-');
		
            const endDateKey = displayEndDate ? [
                displayEndDate.getFullYear(),
                String(displayEndDate.getMonth() + 1).padStart(2, '0'),
                String(displayEndDate.getDate()).padStart(2, '0')
            ].join('-') : '';
    
            const showEndDate = Boolean(startDateKey && endDateKey && startDateKey !== endDateKey);
    
            const startTime = !allDay ? TMVEventUI.formatTimeOnly(startDateObject) : '';
            const endTime   = !allDay && endDateObject ? TMVEventUI.formatTimeOnly(endDateObject) : '';
    
            return `
                <div class="tmv-modal-datetime-occurrence">
                    ${TMVEventUI.escapeHtml(startDate)}
    
                    ${showEndDate ? ' to ' + TMVEventUI.escapeHtml(endDate) : ''}
    
                    ${startTime ? '<br>from ' + TMVEventUI.escapeHtml(startTime) : ''}
                    ${endTime ? ' to ' + TMVEventUI.escapeHtml(endTime) : ''}
                </div>
            `;
        })
        .filter(Boolean)
        .join('');
		
		const speakers = Array.isArray(props.speakers)
			? props.speakers.map(function (speaker) {
				const name = [speaker.first_name || '', speaker.last_name || ''].filter(Boolean).join(' ');
				const affiliation = speaker.affiliation || '';

				if (!name) {
					return '';
				}

				return `
					<div class="tmv-modal-person">
						<p>
							${TMVEventUI.escapeHtml(name)}

							${affiliation ? ' (' + TMVEventUI.escapeHtml(affiliation) + ')' : ''}
						</p>
					</div>
				`;
			}).filter(Boolean).join('')
			: '';

		const researchAreas = Array.isArray(props.research_areas)
			? props.research_areas.map(function (term) {
				return term && term.name
					? `
						<span class="tmv-modal-badge-area">
							${TMVEventUI.escapeHtml(term.name)}
						</span>
					`
					: '';
			}).filter(Boolean).join('')
			: '';

		const eventRelationships = props.event_relationships && typeof props.event_relationships === 'object' ? props.event_relationships : {};
		const containedEvents = Array.isArray(eventRelationships.contained_events) ? eventRelationships.contained_events : [];
		const containedEventsByDate = {};

		containedEvents.forEach(function (containedEvent) {
			if (!containedEvent || typeof containedEvent !== 'object' || !containedEvent.title) {
				return;
			}
		
			const containedOccurrences = TMVEventUI.getEventOccurrences(containedEvent);
		
			containedOccurrences.forEach(function (containedOccurrence) {
				const containedStartObject = TMVEventUI.getEventDate(containedOccurrence.start);
		
				if (!containedStartObject) {
					return;
				}
		
				const dateKey = [
					containedStartObject.getFullYear(),
					String(containedStartObject.getMonth() + 1).padStart(2, '0'),
					String(containedStartObject.getDate()).padStart(2, '0')
				].join('-');
		
				if (!containedEventsByDate[dateKey]) {
					containedEventsByDate[dateKey] = [];
				}
		
				containedEventsByDate[dateKey].push({
					event: containedEvent,
					occurrence: containedOccurrence,
					startObject: containedStartObject
				});
			});
		});
		
		const containedEventsHtml = Object.keys(containedEventsByDate).sort().map(function (dateKey) {
			const dateEvents = containedEventsByDate[dateKey];

			if (!dateEvents.length) {
				return '';
			}

			dateEvents.sort(function (firstItem, secondItem) {
				return (firstItem.startObject.getTime() - secondItem.startObject.getTime());
			});

			const dateObject = dateEvents[0].startObject;
			const dateLabel = TMVEventUI.formatDateOnly(dateObject);

			const eventsHtml = dateEvents.map(function (dateEvent) {
				const containedEvent = dateEvent.event;
				const containedOccurrence = dateEvent.occurrence || {};
				
				const containedStartObject = dateEvent.startObject;
				const containedEndObject = TMVEventUI.getEventDate(containedOccurrence.end);
								
				const containedHasTime = !Boolean(containedOccurrence.allDay);

				const containedStartTime = containedHasTime ? TMVEventUI.formatTimeOnly(containedStartObject) : '';
				const containedEndTime = containedHasTime && containedEndObject ? TMVEventUI.formatTimeOnly(containedEndObject) : '';

				const containedEventTypes = TMVEventUI.getTermNames(containedEvent.event_types);
				const containedFormat = TMVEventUI.getTermNames(containedEvent.format);

				const containedVenue = TMVEventUI.getVenueText(containedEvent.venue);

				const containedUrl = TMVEventUI.getSafeUrl(containedEvent.url);

				return `
					<article class="tmv-se-contained-event tmv-modal-contained-event">
						<div class="tmv-se-contained-event-datetime tmv-modal-contained-event-datetime">
							${containedHasTime && containedStartTime
								? `
									<div class="tmv-bold">
										${TMVEventUI.escapeHtml(containedStartTime)}${containedEndTime && containedEndTime !== containedStartTime
											? '–' + TMVEventUI.escapeHtml(containedEndTime)
											: ''}
									</div>
								` : ''
							}
						</div>

						<div class="tmv-se-contained-event-content tmv-modal-contained-event-content">
							<h4 class="tmv-se-contained-event-title tmv-modal-contained-event-title">
								${TMVEventUI.escapeHtml(containedEvent.title)}
							</h4>

							${containedEventTypes
								? `
									<div class="tmv-se-contained-event-type tmv-modal-contained-event-type">
										<span class="tmv-se-badge tmv-se-badge--type">
											${TMVEventUI.escapeHtml(containedEventTypes)}
										</span>
									</div>
								` : ''
							}

							${containedFormat || containedVenue
								? `
									<div class="tmv-se-contained-event-location tmv-modal-contained-event-location">
										${containedFormat
											? `
												<span class="tmv-se-card-label tmv-modal-contained-event-format">
													${TMVEventUI.escapeHtml(containedFormat)}
												</span>
											` : ''
										}

										${containedVenue
											? `
												<span class="tmv-se-contained-event-venue tmv-modal-contained-event-venue">
													${TMVEventUI.escapeHtml(containedVenue)}
												</span>
											` : ''
										}
									</div>
								` : ''
							}

							${containedUrl
								? `
									<div class="tmv-se-contained-event-action tmv-modal-contained-event-action">
										<a
											class="tmv-se-contained-event-link tmv-modal-contained-event-link"
											href="${TMVEventUI.escapeHtml(containedUrl)}"
											aria-label="View event"
										></a>
									</div>
								` : ''
							}
						</div>
					</article>
				`;
			}).join('');

			return `
				<section class="tmv-se-contained-day tmv-modal-contained-day">
					<div class="tmv-se-contained-day-title tmv-modal-contained-day-title">
						${TMVEventUI.escapeHtml(dateLabel)}
					</div>

					<div class="tmv-se-contained-day-events tmv-modal-contained-day-events">
						${eventsHtml}
					</div>
				</section>
			`;
		}).filter(Boolean).join('');
		
		const eventUrl = TMVEventUI.getSafeUrl(event.url || props.url || props.link);

		return `
			<${headingLevel}>
				${TMVEventUI.escapeHtml(eventTitle)}
			</${headingLevel}>

			${eventTypes ? `
				<div class="tmv-modal-section">
					<div class="tmv-modal-badge-type">
						${TMVEventUI.escapeHtml(eventTypes)}
					</div>
				</div>
			` : ''}

			${occurrencesHtml ? `
				<div class="tmv-modal-section">
					<div class="tmv-modal-datetime">
						${occurrencesHtml}
					</div>
				</div>
			` : ''}

			${format || venue ? `
				<div class="tmv-modal-section">
					<div class="tmv-modal-format-line">
						${format ? `
							<span class="tmv-modal-badge-format">
								${TMVEventUI.escapeHtml(format)} event
							</span>
						` : ''}

						${venue ? `
							<span class="tmv-modal-venue">
								${TMVEventUI.escapeHtml(venue)}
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

			${researchAreas ? `
				<div class="tmv-modal-section">
					<div class="tmv-modal-badges">
						${researchAreas}
					</div>
				</div>
			` : ''}

			${containedEventsHtml ? `
				<div class="tmv-modal-section tmv-modal-contained-events-section tmv-se-contained-events">
					<h3>Events</h3>
					<div class="tmv-se-contained-events-list tmv-modal-contained-events">
						${containedEventsHtml}
					</div>
				</div>
			` : ''}

			${showAction && eventUrl ? `
				<div class="tmv-modal-actions">
					<a
						href="${TMVEventUI.escapeHtml(eventUrl)}"
						class="tmv-modal-button"
					>
						Go to event page
					</a>
				</div>
			` : ''}
		`;
	};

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

    /* Close the modal and restore the previous focus */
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

    /* Render and open all events occurring on one day */
    function openDay(date, events) {
        if (!(date instanceof Date) || !Array.isArray(events) || !events.length) {
        	return;
        }

        const formattedDate = TMVEventUI.formatDateOnly(date);

        const eventsHtml = events.map(function (event) {
			if (!event || typeof event !== 'object') {
				return '';
			}

			const props = event.extendedProps && typeof event.extendedProps === 'object' ? event.extendedProps : event;

			const eventTitle = event.title || props.title || '';
            const eventTypes = TMVEventUI.getTermNames(props.event_types);
            const format     = TMVEventUI.getTermNames(props.format);
            const venue      = TMVEventUI.getVenueText(props.venue);
            const eventUrl   = TMVEventUI.getSafeUrl(event.url || props.url || props.link);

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
                            ${TMVEventUI.escapeHtml(eventTitle)}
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
		.filter(Boolean)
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
    api.getEventHtml = getEventHtml;
    api.openEvent = openEvent;
    api.openDay = openDay;
    api.close = close;

})(window.TMVEventModal);
