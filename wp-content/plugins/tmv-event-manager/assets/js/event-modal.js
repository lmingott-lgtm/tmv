window.TMVEventModal = window.TMVEventModal || {};

(function (api) {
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

    function openHtml(html) {
        // Inserimento HTML + apertura
    }

    function close() {
        // Chiusura + ripristino focus
    }

    api.init = function (config = {}) {
        // Ricerca elementi e registrazione listener
    };

    api.openEvent = function (event, options = {}) {
        openHtml(getEventHtml(event, options));
    };

    api.openDay = function (date, events) {
        openHtml(getDayHtml(date, events));
    };

    api.getEventHtml = getEventHtml;
    api.close = close;

})(window.TMVEventModal);
