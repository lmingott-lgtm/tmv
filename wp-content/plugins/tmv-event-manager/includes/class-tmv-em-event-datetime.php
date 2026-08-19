<?php

if (!defined('ABSPATH')) {
	exit;
}

/* ================================================================================================
   TMV EM EVENT DATETIME
---------------------------------------------------------------------------------------------------
   Manages conversion, validation, saving, and comparison of dates, times, and event occurrences
================================================================================================ */

final class TMV_EM_Event_Datetime {

	/* Maximum number of occurrences accepted for one event */
	public const MAX_OCCURRENCES = 50;

	private const MYSQL_FORMAT = 'Y-m-d H:i:s';
	private const LOCAL_INPUT_FORMAT = 'Y-m-d\TH:i';
	private const DISPLAY_DATE_FORMAT = 'd/m/Y';
	private const FORM_DATE_FORMAT = 'Y-m-d';
	
	private static array $occurrence_cache = [];

	/* Parse a datetime only when it exactly matches the expected format */
	private static function create_from_exact_format(string $value, string $format, DateTimeZone $timezone): ?DateTimeImmutable {
		$value = trim($value);
	
		if ($value === '') {
			return null;
		}
	
		$datetime = DateTimeImmutable::createFromFormat('!' . $format, $value, $timezone);
		$errors   = DateTimeImmutable::getLastErrors();
	
		if (!$datetime instanceof DateTimeImmutable
			|| ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
			|| $datetime->format($format) !== $value
		) {
			return null;
		}
	
		return $datetime;
	}

	/* Return the UTC timezone used for every stored datetime */
	private static function utc_timezone(): DateTimeZone {
		return new DateTimeZone('UTC');
	}

	/* Convert an exact local form datetime to a UTC MySQL datetime */
	public static function local_to_utc_mysql(string $input): string {
		$datetime = self::create_from_exact_format($input, self::LOCAL_INPUT_FORMAT, wp_timezone());
	
		if (!$datetime instanceof DateTimeImmutable) {
			return '';
		}
	
		return $datetime
			->setTimezone(self::utc_timezone())
			->format(self::MYSQL_FORMAT);
	}

	/* Convert an ISO 8601 datetime, with or without offset, to a UTC MySQL datetime */
	public static function iso_to_utc_mysql(string $value): string {
		$value = trim($value);

		if ($value === '') {
			return '';
		}

		try {
			$datetime = new DateTimeImmutable($value, wp_timezone());
		} catch (Exception $exception) {
			return '';
		}

		return $datetime
			->setTimezone(self::utc_timezone())
			->format(self::MYSQL_FORMAT);
	}

	/* Sanitize an exact UTC MySQL datetime */
	public static function sanitize_utc_mysql(mixed $value): string {
		if (!is_string($value)) {
			return '';
		}
	
		$datetime = self::create_from_exact_format($value, self::MYSQL_FORMAT, self::utc_timezone());
	
		if (!$datetime instanceof DateTimeImmutable) {
			return '';
		}
	
		return $datetime->format(self::MYSQL_FORMAT);
	}

	/* Build an immutable DateTime in the WordPress local timezone from a UTC MySQL value */
	private static function to_local_datetime(string $input): ?DateTimeImmutable {
		$datetime = self::create_from_exact_format($input, self::MYSQL_FORMAT, self::utc_timezone());
		
		return $datetime instanceof DateTimeImmutable ? $datetime->setTimezone(wp_timezone()) : null;
	}

	/* Convert a UTC datetime to the WordPress local timezone */
	public static function utc_to_local(string $input, string $format = 'Y-m-d H:i'): string {
		$datetime = self::to_local_datetime($input);

		return $datetime instanceof DateTimeImmutable ? $datetime->format($format) : '';
	}

	/* Convert UTC storage format to a datetime-local input value */
	/* NOTE: This exact format is the contract with parseLocalDateTime() in the shared JavaScript
	   module, which reads the occurrences of related events. Writing it inline at the call sites
	   would let a typo disable the relationship date validation without any error */
	public static function utc_to_datetime_local(string $input): string {
		return self::utc_to_local($input, self::LOCAL_INPUT_FORMAT);
	}

	/* Convert separate local date and time fields to a UTC MySQL datetime */
	public static function local_parts_to_utc_mysql(string $date, string $time): string {
		$date = trim($date);

		if ($date === '') {
			return '';
		}

		$time = trim($time);

		if ($time === '') {
			$time = '00:00';
		}

		return self::local_to_utc_mysql($date . 'T' . $time);
	}

	/* Split a UTC datetime into localized date and time strings */
	/* NOTE: The two date formats are not interchangeable. DISPLAY_DATE_FORMAT is the European
	   editorial convention for public pages; FORM_DATE_FORMAT is what <input type="date"> requires,
	   and changing it would silently stop the date fields from being prefilled */
	private static function split_local_datetime(string $input, string $date_format): array {
		$datetime = self::to_local_datetime($input);

		if (!$datetime instanceof DateTimeImmutable) {
			return ['date' => '', 'time' => ''];
		}

		return [
			'date' => $datetime->format($date_format),
			'time' => $datetime->format('H:i'),
		];
	}

	/* Return date and time formatted for public display */
	public static function for_display(string $input): array {
		return self::split_local_datetime($input, self::DISPLAY_DATE_FORMAT);
	}

	/* Return date and time formatted for date input fields */
	public static function for_form(string $input): array {
		return self::split_local_datetime($input, self::FORM_DATE_FORMAT);
	}

	/* Get separate date parts */
	public static function get_date_parts(string $input): ?array {
		$datetime = self::to_local_datetime($input);

		if (!$datetime instanceof DateTimeImmutable) {
			return null;
		}

		return [
			'day'   => $datetime->format('d'),
			'month' => $datetime->format('m'),
			'year'  => $datetime->format('Y'),
			'full'  => $datetime->format(self::DISPLAY_DATE_FORMAT),
		];
	}

	/* Determine whether the occurrence carries a real timetable */
	/* NOTE: A date-only occurrence is stored with the 00:00 / 23:59 sentinel times. Per the TMV
	   specification this means "no precise timetable has been provided yet", NOT that the event
	   occupies the whole day: the "all day" wording belongs to FullCalendar, not to the data layer */
	public static function has_time(string $start, string $end = ''): bool {
		if (trim($start) === '') {
			return false;
		}

		$start_time = self::utc_to_local($start, 'H:i:s');
		$end_time   = trim($end) !== '' ? self::utc_to_local($end, 'H:i:s') : '';

		$is_date_only = $start_time === '00:00:00'
			&& in_array($end_time, ['23:59:00', '23:59:59', ''], true);

		return !$is_date_only;
	}

	/* Determine whether the event spans multiple calendar days */
	public static function is_multi_day(string $start, string $end = ''): bool {
		$start_date = self::utc_to_local($start, 'Y-m-d');
		$end_date   = self::utc_to_local($end, 'Y-m-d');

		return $start_date !== '' && $end_date !== '' && $start_date !== $end_date;
	}

	/* Format the event start for FullCalendar */
	public static function for_calendar_start(string $value, bool $all_day): ?string {
		if (trim($value) === '') {
			return null;
		}

		$format = $all_day ? 'Y-m-d' : 'Y-m-d\TH:i:s';

		return self::utc_to_local($value, $format) ?: null;
	}

	/* Format the event end for FullCalendar */
	/* NOTE: FullCalendar treats the all-day end date as exclusive */
	public static function for_calendar_end(string $value, bool $all_day): ?string {
		if (!$all_day) {
			return self::utc_to_local($value, 'Y-m-d\TH:i:s') ?: null;
		}

		$datetime = self::to_local_datetime($value);

		if (!$datetime instanceof DateTimeImmutable) {
			return null;
		}

		return $datetime->modify('+1 day')->format('Y-m-d');
	}

	/* Check whether one complete event range is contained in another */
	/* NOTE: All values are expected to be already sanitized Y-m-d H:i:s UTC datetimes */
	public static function range_contains(string $container_start, string $container_end, string $single_start, string $single_end): bool {
		if ($container_start === '' || $container_end === '' || $single_start === '' || $single_end === '') {
			return false;
		}

		return $single_start >= $container_start && $single_end <= $container_end;
	}

	/* Check whether two half-open datetime ranges overlap */
	public static function ranges_overlap(string $first_start, string $first_end, string $second_start, string $second_end): bool {
		if ($first_start === '' || $first_end === '' || $second_start === '' || $second_end === '') {
			return false;
		}
	
		return $first_start < $second_end && $first_end > $second_start;
	}

	/* Return one empty occurrence row for the submission and admin forms */
	public static function get_empty_occurrence_row(): array {
		return [
			'date_start'   => '',
			'date_end'     => '',
			'time_start'   => '',
			'time_end'     => '',
			'is_multi_day' => '',
			'has_time'     => '',
		];
	}

	/* Return the first pair of overlapping occurrences of the same event */
	private static function find_overlapping_occurrence_pair(array $occurrences): ?array {
		$occurrences = array_values($occurrences);
		$total = count($occurrences);

		for ($first_index = 0; $first_index < $total; $first_index++) {
			for ($second_index = $first_index + 1; $second_index < $total; $second_index++) {
				if (self::ranges_overlap(
					(string) ($occurrences[$first_index]['start'] ?? ''),
					(string) ($occurrences[$first_index]['end'] ?? ''),
					(string) ($occurrences[$second_index]['start'] ?? ''),
					(string) ($occurrences[$second_index]['end'] ?? '')
				)) {
					return [$first_index + 1, $second_index + 1];
				}
			}
		}

		return null;
	}

	/* Check whether a normalized occurrence collection is internally consistent */
	private static function occurrences_are_valid(array $occurrences): bool {
		if ($occurrences === []) {
			return false;
		}

		foreach ($occurrences as $occurrence) {
			$start = (string) $occurrence['start'];
			$end   = (string) $occurrence['end'];

			if ($start === '' || $end === '' || $end <= $start) {
				return false;
			}

			if (!$occurrence['is_multi_day'] && self::get_local_date($start) !== self::get_local_date($end)) {
				return false;
			}

			if (!$occurrence['has_time'] && !self::matches_date_only_sentinels($start, $end)) {
				return false;
			}
		}

		return true;
	}

	/* Return the local calendar date of a stored UTC datetime */
	private static function get_local_date(string $utc_datetime): string {
		return self::utc_to_local($utc_datetime, 'Y-m-d');
	}

	/* Check whether a date-only occurrence uses the expected local sentinel times */
	private static function matches_date_only_sentinels(string $start, string $end): bool {
		return self::utc_to_local($start, 'H:i') === '00:00' && self::utc_to_local($end, 'H:i') === '23:59';
	}

	/* Sanitize, sort and deduplicate event occurrences */
	public static function sanitize_occurrences(mixed $value): array {
		if (!is_array($value) || $value === []) {
			return [];
		}

		$normalized = [];

		foreach ($value as $occurrence) {
			if (!is_array($occurrence)) {
				return [];
			}

			$start	= self::sanitize_utc_mysql($occurrence['start'] ?? '');
			$end	= self::sanitize_utc_mysql($occurrence['end'] ?? '');

			if ($start === '' || $end === '') {
				return [];
			}

			$is_multi_day	= array_key_exists('is_multi_day', $occurrence) ? (bool) $occurrence['is_multi_day'] : self::is_multi_day($start, $end);
			$has_time		= array_key_exists('has_time', $occurrence) ? (bool) $occurrence['has_time'] : self::has_time($start, $end);

			$key = $start . '|' . $end . '|' . ($is_multi_day ? '1' : '0') . '|' . ($has_time ? '1' : '0');

			$normalized[$key] = [
				'start'        => $start,
				'end'          => $end,
				'is_multi_day' => $is_multi_day,
				'has_time'     => $has_time,
			];
		}

		if (!self::occurrences_are_valid($normalized)) {
			return [];
		}

		usort(
			$normalized,
			static function (array $first, array $second): int {
				return [$first['start'], $first['end']] <=> [$second['start'], $second['end']];
			}
		);

		return $normalized;
	}

	/* Build and validate occurrences submitted through a form */
	public static function build_occurrences_from_form(mixed $raw_occurrences): array {
		$result = [
			'occurrences' => [],
			'errors'      => [],
			'missing'     => [],
		];
	
		if (!is_array($raw_occurrences)) {
			$result['errors'][] = __('The submitted occurrence data are invalid.', 'tmv-event-manager');
	
			return $result;
		}
	
		if ($raw_occurrences === []) {
			$result['missing'][] = __('At least one occurrence is required.', 'tmv-event-manager');
	
			return $result;
		}

		if (count($raw_occurrences) > self::MAX_OCCURRENCES) {
			$result['errors'][] = sprintf(__('An event cannot have more than %d occurrences.', 'tmv-event-manager'), self::MAX_OCCURRENCES);

			return $result;
		}
	
		$occurrences = [];
	
		foreach ($raw_occurrences as $index => $raw_occurrence) {
			$occurrence_number = $index + 1;
	
			if (!is_array($raw_occurrence)) {
				$result['errors'][] = sprintf(
					__('Occurrence %d is invalid.', 'tmv-event-manager'), $occurrence_number);
	
				continue;
			}
	
			$date_start = sanitize_text_field((string) ($raw_occurrence['date_start'] ?? ''));
			$date_end	= sanitize_text_field((string) ($raw_occurrence['date_end'] ?? ''));
			$time_start	= sanitize_text_field((string) ($raw_occurrence['time_start'] ?? ''));
			$time_end	= sanitize_text_field((string) ($raw_occurrence['time_end'] ?? ''));
			
			$is_multi_day 	= !empty($raw_occurrence['is_multi_day']);
			$has_time 		= !empty($raw_occurrence['has_time']);
	
			if ($date_start === '') {
				$result['missing'][] = sprintf(
					__('Occurrence %d requires a start date.', 'tmv-event-manager'), $occurrence_number);
	
				continue;
			}
	
			$start_time_value = $has_time ? $time_start : '00:00';
			$start_utc = self::local_parts_to_utc_mysql($date_start, $start_time_value);

			if ($start_utc === '') {
				$result['errors'][] = sprintf(
					__('Occurrence %d contains an invalid start date or time.', 'tmv-event-manager'), $occurrence_number);

				continue;
			}
	
			if ($is_multi_day) {
				if ($date_end === '') {
					$result['missing'][] = sprintf(__('Occurrence %d requires an end date.', 'tmv-event-manager'), $occurrence_number);
	
					continue;
				}
	
				if (self::local_parts_to_utc_mysql($date_end, '00:00') === '') {
					$result['errors'][] = sprintf(__('Occurrence %d contains an invalid end date.', 'tmv-event-manager'), $occurrence_number);
	
					continue;
				}
	
				if ($date_end <= $date_start) {
					$result['errors'][] = sprintf(
						__('Occurrence %d must end on a date later than its start date.', 'tmv-event-manager'), $occurrence_number);
	
					continue;
				}
			}
	
			if ($has_time && ($time_start === '' || $time_end === '')) {
				$result['missing'][] = sprintf(
					__('Occurrence %d requires both a start time and an end time.', 'tmv-event-manager'), $occurrence_number);
	
				continue;
			}
	
			$final_end_date = $is_multi_day ? $date_end : $date_start;
			$end_time_value = $has_time ? $time_end : '23:59';
			
			$end_utc = self::local_parts_to_utc_mysql($final_end_date, $end_time_value);

			if ($end_utc === '') {
				$result['errors'][] = sprintf(
					__('Occurrence %d contains an invalid end date or time.', 'tmv-event-manager'), $occurrence_number);

				continue;
			}
	
			if ($end_utc <= $start_utc) {
				$result['errors'][] = sprintf(__('Occurrence %d must end after it starts.', 'tmv-event-manager'), $occurrence_number);
	
				continue;
			}
	
			$occurrences[] = [
				'start'        => $start_utc,
				'end'          => $end_utc,
				'is_multi_day' => $is_multi_day,
				'has_time'     => $has_time,
			];
		}
	
		if ($result['errors'] !== [] || $result['missing'] !== []) {
			return $result;
		}

		$overlapping_pair = self::find_overlapping_occurrence_pair($occurrences);

		if ($overlapping_pair !== null) {
			$result['errors'][] = sprintf(
				__('Occurrences %1$d and %2$d overlap. Each occurrence of the same event must take place in a distinct time interval.', 'tmv-event-manager'),
				$overlapping_pair[0],
				$overlapping_pair[1]
			);

			return $result;
		}
	
		$result['occurrences'] = self::sanitize_occurrences($occurrences);

		if ($result['occurrences'] === []) {
			$result['errors'][] = __('One or more occurrences could not be normalized.', 'tmv-event-manager');
		}
	
		return $result;
	}
	
	/* Return all normalized occurrences of one event */
	public static function get_event_occurrences(int $event_id): array {
		if (isset(self::$occurrence_cache[$event_id])) {
			return self::$occurrence_cache[$event_id];
		}
		
		if ($event_id <= 0 || get_post_type($event_id) !== TMV_EM_Event_Types::CPT) {
			self::$occurrence_cache[$event_id] = [];
			
			return [];
		}
	
		$stored_occurrences = get_post_meta($event_id, TMV_EM_Event_Types::META_OCCURRENCES, true);
		$occurrences = self::sanitize_occurrences($stored_occurrences);

		self::$occurrence_cache[$event_id] = $occurrences;

		return $occurrences;
	}

	/* Return occurrences split into local form fields */
	public static function get_occurrences_for_form(int $event_id): array {
		$rows = [];
	
		foreach (self::get_event_occurrences($event_id) as $occurrence) {
			$start = self::for_form((string) $occurrence['start']);
			$end = self::for_form((string) $occurrence['end']);
			
			$is_multi_day = array_key_exists('is_multi_day', $occurrence) ? (bool) $occurrence['is_multi_day'] : self::is_multi_day((string) $occurrence['start'], (string) $occurrence['end']);
			$has_time = array_key_exists('has_time', $occurrence) ? (bool) $occurrence['has_time'] : self::has_time((string) $occurrence['start'], (string) $occurrence['end']);
	
			$rows[] = [
				'date_start'   => $start['date'],
				'date_end'     => $is_multi_day ? $end['date'] : '',
				'time_start'   => $has_time ? $start['time'] : '',
				'time_end'     => $has_time ? $end['time'] : '',
				'is_multi_day' => $is_multi_day,
				'has_time'     => $has_time,
			];
		}
	
		return $rows;
	}

	/* Clear the cached occurrences of one event */
	private static function clear_occurrence_cache(int $event_id): void {
		unset(self::$occurrence_cache[$event_id]);
	}

	/* Save occurrences and synchronize legacy datetime meta */
	public static function save_event_occurrences(int $event_id, array $occurrences): void {
		self::clear_occurrence_cache($event_id);
		TMV_EM_Event_Data::clear_cache($event_id);
		
		$occurrences = self::sanitize_occurrences($occurrences);
	
		if (empty($occurrences)) {
			delete_post_meta($event_id, TMV_EM_Event_Types::META_OCCURRENCES);
			delete_post_meta($event_id, TMV_EM_Event_Types::META_DATETIME_START);
			delete_post_meta($event_id, TMV_EM_Event_Types::META_DATETIME_END);
	
			return;
		}
	
		update_post_meta($event_id, TMV_EM_Event_Types::META_OCCURRENCES, $occurrences);
	
		$first_occurrence = $occurrences[0];
		$last_occurrence = $occurrences[count($occurrences) - 1];
	
		update_post_meta($event_id, TMV_EM_Event_Types::META_DATETIME_START, $first_occurrence['start']);
		update_post_meta($event_id, TMV_EM_Event_Types::META_DATETIME_END, $last_occurrence['end']);
	}

	/* Compare two occurrence collections after normalization */
	public static function occurrences_are_equal(array $first, array $second): bool {
		return self::sanitize_occurrences($first) === self::sanitize_occurrences($second);
	}

	/* Check whether every occurrence fits at least one of the given container occurrences */
	public static function occurrences_fit_occurrence_set(array $single_occurrences, array $container_occurrences): bool {
		if (empty($single_occurrences) || empty($container_occurrences)) {
			return false;
		}

		foreach ($single_occurrences as $single_occurrence) {
			$start = (string) ($single_occurrence['start'] ?? '');
			$end = (string) ($single_occurrence['end'] ?? '');

			$fits = false;

			foreach ($container_occurrences as $container_occurrence) {
				if (self::range_contains((string) ($container_occurrence['start'] ?? ''), (string) ($container_occurrence['end'] ?? ''), $start, $end)) {
					$fits = true;

					break;
				}
			}

			if (!$fits) {
				return false;
			}
		}

		return true;
	}

	/* Check whether every single occurrence fits one occurrence of a stored container event */
	public static function occurrences_fit_container(array $single_occurrences, int $container_event_id): bool {
		return self::occurrences_fit_occurrence_set($single_occurrences, self::get_event_occurrences($container_event_id));
	}

	/* Return contained events with at least one incompatible occurrence */
	public static function get_occurrence_incompatible_contained_events(array $container_occurrences, array $single_event_ids): array {
		$incompatible_events = [];
	
		foreach ($single_event_ids as $single_event_id) {
			$single_event_id = absint($single_event_id);
	
			if ($single_event_id <= 0) {
				continue;
			}
	
			$single_occurrences = self::get_event_occurrences($single_event_id);
	
			if (self::occurrences_fit_occurrence_set($single_occurrences, $container_occurrences)) {
				continue;
			}
	
			$incompatible_events[] = [
				'id'    => $single_event_id,
				'title' => get_the_title($single_event_id),
			];
		}
	
		return $incompatible_events;
	}

	/* Expand contained events into one entry per calendar day covered by each occurrence */
	/* NOTE: This is the single source of truth for the day-by-day expansion. The REST layer exposes
	   its output so that the front-end renders it instead of recomputing it */
	public static function group_contained_events_by_date(array $contained_events): array {
		$grouped = [];

		foreach ($contained_events as $contained_event) {
			$occurrences = is_array($contained_event['occurrences'] ?? null) ? $contained_event['occurrences'] : [];

			foreach ($occurrences as $occurrence) {
				$start_raw = (string) ($occurrence['start'] ?? '');

				if ($start_raw === '') {
					continue;
				}

				$first_date_key = self::utc_to_local($start_raw, 'Y-m-d');

				if ($first_date_key === '') {
					continue;
				}

				$end_raw = (string) ($occurrence['end'] ?? '');
				$last_date_key = $end_raw !== '' ? self::utc_to_local($end_raw, 'Y-m-d') : $first_date_key;

				if ($last_date_key === '' || $last_date_key < $first_date_key) {
					$last_date_key = $first_date_key;
				}

				$current_date = DateTimeImmutable::createFromFormat('!Y-m-d', $first_date_key);
				$last_date = DateTimeImmutable::createFromFormat('!Y-m-d', $last_date_key);

				if (!$current_date instanceof DateTimeImmutable || !$last_date instanceof DateTimeImmutable) {
					continue;
				}

				while ($current_date <= $last_date) {
					$date_key = $current_date->format('Y-m-d');

					$grouped[$date_key][] = [
						'event'        => $contained_event,
						'occurrence'   => $occurrence,
						'is_first_day' => $date_key === $first_date_key,
						'is_last_day'  => $date_key === $last_date_key,
						'sort_key'     => $date_key === $first_date_key ? $start_raw : $date_key . ' 00:00:00',
					];

					$current_date = $current_date->modify('+1 day');
				}
			}
		}

		foreach ($grouped as $date_key => $date_events) {
			usort($date_events, static function (array $first, array $second): int {
				return strcmp((string) $first['sort_key'], (string) $second['sort_key']);
			});

			$grouped[$date_key] = $date_events;
		}

		ksort($grouped);

		return $grouped;
	}
}
