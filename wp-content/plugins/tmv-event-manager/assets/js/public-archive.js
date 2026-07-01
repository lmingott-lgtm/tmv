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

	let currentPage = 1;
	let totalPages = 1;

	function getDateRange(event) {
		const start = TMVEventUI.parseUtcDatetime(
			event.start
		);
	
		const end = TMVEventUI.parseUtcDatetime(
			event.end
		);
	
		if (!start) {
			return '';
		}
	
		const startText =
			TMVEventUI.formatDateOnly(start);
	
		if (!end) {
			return startText;
		}
	
		if (event.allDay) {
			end.setDate(end.getDate() - 1);
		}
	
		const endText =
			TMVEventUI.formatDateOnly(end);
	
		return startText === endText
			? startText
			: `${startText} – ${endText}`;
	}

	function getSpeakerNames(speakers) {
		if (!Array.isArray(speakers)) {
			return '';
		}

		return speakers
			.map(function (speaker) {
				return [
					speaker.first_name || '',
					speaker.last_name || ''
				]
					.filter(Boolean)
					.join(' ');
			})
			.filter(Boolean)
			.join(', ');
	}

	function addMetadata(article, label, value) {
		if (!value) {
			return;
		}

		const paragraph = document.createElement('p');
		const strong = document.createElement('strong');

		strong.textContent = `${label}: `;

		paragraph.appendChild(strong);
		paragraph.appendChild(
			document.createTextNode(value)
		);

		article.appendChild(paragraph);
	}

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

			article.className = 'tmv-archive-event';

			const title = document.createElement('h2');
			const link = document.createElement('a');
			const eventUrl = TMVEventUI.getSafeUrl(event.url);

			link.textContent = event.title;
			
			if (eventUrl) {
				link.href = eventUrl;
			}

			title.appendChild(link);
			article.appendChild(title);

			const dateRange = getDateRange(event);

			if (dateRange) {
				const date = document.createElement('p');
				date.textContent = dateRange;
				article.appendChild(date);
			}

			addMetadata(
				article,
				TMVEventArchive.labels.eventTypes,
				TMVEventUI.getTermNames(
					event.event_types
				)
			);

			addMetadata(
				article,
				TMVEventArchive.labels.institutions,
				TMVEventUI.getTermNames(
					event.institutions
				)
			);

			addMetadata(
				article,
				TMVEventArchive.labels.formats,
				TMVEventUI.getTermNames(
					event.format
				)
			);

			addMetadata(
				article,
				TMVEventArchive.labels.venue,
				TMVEventUI.getVenueText(
					event.venue
				)
			);

			addMetadata(
				article,
				TMVEventArchive.labels.speakers,
				getSpeakerNames(event.speakers)
			);

			list.appendChild(article);
		});
	}

	function renderPagination(data) {
		currentPage = Number(data.page || 1);
		totalPages = Number(
			data.total_pages || 1
		);

		pagination.hidden = totalPages <= 1;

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

	async function loadEvents() {
		status.textContent =
			TMVEventArchive.labels.loading;

		list.replaceChildren();
		pagination.hidden = true;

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

			renderEvents(data.events);
			renderPagination(data.pagination);
		} catch (error) {
			console.error(
				'TMV archive request failed:',
				error
			);

			status.textContent =
				TMVEventArchive.labels.error;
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
