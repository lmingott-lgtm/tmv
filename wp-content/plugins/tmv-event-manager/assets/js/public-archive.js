/* ======================================================================
   PUBLIC ARCHIVE JAVASCRIPT
-------------------------------------------------------------------------
   Loads, filters, paginates, and renders the public TMV event archive
====================================================================== */

document.addEventListener('DOMContentLoaded', function () {
	
	/* -------- INITIALIZATION -------- */

	const archive = document.querySelector('.tmv-archive');

	if (!archive || typeof TMVEventArchive === 'undefined' || typeof TMVEventUI === 'undefined' || typeof TMVEventModal === 'undefined') {
		return;
	}

	const form		= document.getElementById('tmv-archive-filters');
	const status	= document.getElementById('tmv-archive-status');
	const list		= document.getElementById('tmv-archive-list');

	const pagination		= document.getElementById('tmv-archive-pagination');
	const previousButton	= document.getElementById('tmv-archive-previous');
	const nextButton		= document.getElementById('tmv-archive-next');
	const pageInfo			= document.getElementById('tmv-archive-page-info');

	if (!form || !status || !list || !pagination || !previousButton || !nextButton || !pageInfo) {
		return;
	}

	const initialParameters = new URLSearchParams(
		window.location.search
	);
	
	let currentPage = Math.max(1, parseInt(initialParameters.get('page'), 10) || 1);
	let totalPages = 1;

	/* Initialize filter synchronization */
	const urlSyncedFilters = TMVEventUI.initUrlSyncedFilters({
		form: filtersForm,
		filters: [
			{
				field: 'institution',
				parameter: 'institution'
			},
			{
				field: 'format',
				parameter: 'format'
			},
			{
				field: 'research_area',
				parameter: 'research_area'
			},
			{
				field: 'event_type',
				parameter: 'event_type'
			}
		]
	});

	/* -------- EVENT RENDERING -------- */

	/* Render the current archive event page */
	function renderEvents(events) {
		list.replaceChildren();

		if (!events.length) {
			status.textContent = TMVEventArchive.labels.empty;

			return;
		}

		status.textContent = '';

		events.forEach(function (event) {
			const article = document.createElement('article');
		
			article.className = 'tmv-archive-event tmv-modal-content';

			const eventElement = TMVEventModal.getEventElement(event, {
				variant: 'short',
				headingLevel: 'h3',
				showAction: true
			});
			
			if (!eventElement) {
				return;
			}
			
			article.appendChild(eventElement);
		
			list.appendChild(article);
		});
	}

	/* Update the archive pagination controls */
	function renderPagination(data) {
		currentPage = Number(data.page || 1);
		totalPages = Number(data.total_pages || 1);
	
		pagination.hidden = totalPages <= 1;
		previousButton.hidden = currentPage <= 1;
		nextButton.hidden = currentPage >= totalPages;
	
		pageInfo.textContent =
			`${TMVEventArchive.labels.page} ${currentPage} `
			+ `${TMVEventArchive.labels.of} ${totalPages}`;
	}

	/* -------- REQUEST PARAMETERS -------- */

	/* Return the REST request parameters for the current filters and page */
	function getParameters() {
		const parameters = new URLSearchParams();
	
		parameters.set('institution', TMVEventUI.getSelectedValues(form, 'institution'));	
		parameters.set('format', TMVEventUI.getSelectedValues(form, 'format'));
		parameters.set('research_area', TMVEventUI.getSelectedValues(form, 'research_area'));
		parameters.set('event_type', TMVEventUI.getSelectedValues(form, 'event_type'));
	
		parameters.set('page', currentPage);
		parameters.set('per_page', TMVEventArchive.perPage || 20);
	
		return parameters;
	}

	/* Synchronize the current archive page with the URL */
	function updatePageUrl() {
		const url = new URL(window.location.href);
	
		if (currentPage > 1) {
			url.searchParams.set('page', currentPage);
		} else {
			url.searchParams.delete('page');
		}
	
		window.history.replaceState({}, '', url.pathname + url.search + url.hash);

		if (urlSyncedFilters) {
			urlSyncedFilters.update({
				page: currentPage > 1 ? currentPage : null
			});
		}
	}

	/* -------- DATA LOADING -------- */

	/* Load and render the current archive page */
	async function loadEvents() {
		status.textContent = TMVEventArchive.labels.loading;
	
		list.replaceChildren();
	
		pagination.hidden		= true;
		previousButton.hidden	= true;
		nextButton.hidden		= true;
	
		try {
			const response = await fetch(`${TMVEventArchive.endpoint}?${getParameters()}`);
	
			if (!response.ok) {
				throw new Error(`HTTP ${response.status}`);
			}
	
			const data = await response.json();
	
			renderEvents(Array.isArray(data.events) ? data.events : []);
			renderPagination(data.pagination || {});
			updatePageUrl();			
		} catch (error) {
			console.error('TMV archive request failed:', error);
			status.textContent = TMVEventArchive.labels.error;
			pagination.hidden = true;
		}
	}

	/* -------- USER INTERACTIONS -------- */

	form.addEventListener('submit', function (event) {
		event.preventDefault();

		currentPage = 1;

		if (urlSyncedFilters) {
			urlSyncedFilters.update({
				page: null
			});
		}

		loadEvents();
	});

	form.addEventListener('reset', function () {
		window.requestAnimationFrame( function () {
			currentPage = 1;

			if (urlSyncedFilters) {
				urlSyncedFilters.clear([
					'page'
				]);
			}

			loadEvents();
		});
	});

	previousButton.addEventListener('click', function () {
		if (currentPage <= 1) {
			return;
		}

		currentPage--;
		loadEvents();
	});

	nextButton.addEventListener('click', function () {
		if (currentPage >= totalPages) {
			return;
		}

		currentPage++;
		loadEvents();
	});

	loadEvents();
});
