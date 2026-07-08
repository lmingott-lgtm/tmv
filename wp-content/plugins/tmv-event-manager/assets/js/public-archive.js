document.addEventListener('DOMContentLoaded', function () {
	const archive = document.querySelector(
		'.tmv-public-archive'
	);

	if (
		!archive ||
		typeof TMVEventArchive === 'undefined' ||
		typeof TMVEventUI === 'undefined'
	) {
		return;
	}

	const form = document.getElementById(
		'tmv-archive-filters'
	);

	const status = document.getElementById(
		'tmv-archive-status'
	);

	const list = document.getElementById(
		'tmv-archive-list'
	);

	const pagination = document.getElementById(
		'tmv-archive-pagination'
	);

	const previousButton = document.getElementById(
		'tmv-archive-previous'
	);

	const nextButton = document.getElementById(
		'tmv-archive-next'
	);

	const pageInfo = document.getElementById(
		'tmv-archive-page-info'
	);

	if (
		!form ||
		!status ||
		!list ||
		!pagination ||
		!previousButton ||
		!nextButton ||
		!pageInfo
	) {
		return;
	}

	const initialParameters = new URLSearchParams(
		window.location.search
	);
	
	let currentPage = Math.max(
		1,
		parseInt(
			initialParameters.get('page'),
			10
		) || 1
	);
	
	let totalPages = 1;

	function renderEvents(events) {
		list.replaceChildren();

		if (!events.length) {
			status.textContent =
				TMVEventArchive.labels.empty;

			return;
		}

		status.textContent = '';

		events.forEach(function (event) {
			const article = document.createElement(
				'article'
			);
		
			article.className = [
				'tmv-archive-event',
				'tmv-modal',
				'tmv-modal-content'
			].join(' ');
		
			article.innerHTML =
				TMVEventUI.getEventSummaryHtml(
					event,
					{
						headingLevel: 'h2',
						showAction: true
					}
				);
		
			list.appendChild(article);
		});
	}

	function renderPagination(data) {
		currentPage = Number(data.page || 1);
		totalPages = Number(data.total_pages || 1);
	
		pagination.hidden = totalPages <= 1;
	
		previousButton.hidden =
			currentPage <= 1;
	
		nextButton.hidden =
			currentPage >= totalPages;
	
		previousButton.disabled =
			currentPage <= 1;
	
		nextButton.disabled =
			currentPage >= totalPages;
	
		pageInfo.textContent =
			`${TMVEventArchive.labels.page} ` +
			`${currentPage} ` +
			`${TMVEventArchive.labels.of} ` +
			`${totalPages}`;
	}

	function getParameters() {
		const parameters = new URLSearchParams();
	
		parameters.set(
			'institution',
			TMVEventUI.getSelectedValues(
				form,
				'institution'
			)
		);
	
		parameters.set(
			'format',
			TMVEventUI.getSelectedValues(
				form,
				'format'
			)
		);
	
		parameters.set(
			'research_area',
			TMVEventUI.getSelectedValues(
				form,
				'research_area'
			)
		);
	
		parameters.set(
			'event_type',
			TMVEventUI.getSelectedValues(
				form,
				'event_type'
			)
		);
	
		parameters.set(
			'page',
			currentPage
		);
	
		parameters.set(
			'per_page',
			TMVEventArchive.perPage || 20
		);
	
		return parameters;
	}

	function updatePageUrl() {
		const url = new URL(window.location.href);
	
		if (currentPage > 1) {
			url.searchParams.set(
				'page',
				currentPage
			);
		} else {
			url.searchParams.delete(
				'page'
			);
		}
	
		window.history.replaceState(
			{},
			'',
			url.pathname + url.search + url.hash
		);
	}

	async function loadEvents() {
		status.textContent =
			TMVEventArchive.labels.loading;
	
		list.replaceChildren();
	
		pagination.hidden = true;
		previousButton.hidden = true;
		nextButton.hidden = true;
	
		try {
			const response = await fetch(
				`${TMVEventArchive.endpoint}?${getParameters()}`
			);
	
			if (!response.ok) {
				throw new Error(
					`HTTP ${response.status}`
				);
			}
	
			const data = await response.json();
	
			renderEvents(
				Array.isArray(data.events)
					? data.events
					: []
			);
	
			renderPagination(
				data.pagination || {}
			);
	
			updatePageUrl();
	
			status.textContent = '';
		} catch (error) {
			console.error(
				'TMV archive request failed:',
				error
			);
	
			status.textContent =
				TMVEventArchive.labels.error;
	
			pagination.hidden = true;
		}
	}

	form.addEventListener('submit', function (event) {
		event.preventDefault();

		currentPage = 1;
		loadEvents();
	});

	form.addEventListener('reset', function () {
		window.requestAnimationFrame(function () {
			currentPage = 1;
			loadEvents();
		});
	});

	previousButton.addEventListener(
		'click',
		function () {
			if (currentPage <= 1) {
				return;
			}

			currentPage--;
			loadEvents();
		}
	);

	nextButton.addEventListener(
		'click',
		function () {
			if (currentPage >= totalPages) {
				return;
			}

			currentPage++;
			loadEvents();
		}
	);

	loadEvents();
});
