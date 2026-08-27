/* ==============================================================
   MY EVENTS JAVASCRIPT
-----------------------------------------------------------------
   Confirms destructive actions in the My Events tables
============================================================== */

document.addEventListener('DOMContentLoaded', function () {

	/* NOTE: Delegated on the document so that it covers every table without re-binding, and so that
	   no inline event handler is needed (inline handlers break under a strict Content-Security-Policy) */
	document.addEventListener('click', function (event) {
		const deleteLink = event.target.closest('.tmv-me-action--delete');

		/* Only the delete links are intercepted */
		if (!deleteLink) {
			return;
		}

		/* A refused confirmation cancels the navigation, leaving the event untouched */
		if (!window.confirm(tmvMyEventsL10n.deleteConfirmation)) {
			event.preventDefault();
		}
	});
});
