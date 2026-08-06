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

	private const MYSQL_FORMAT = 'Y-m-d H:i:s';
	private const LOCAL_INPUT_FORMAT = 'Y-m-d\TH:i';
	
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

	/* Convert an exact local form datetime to a UTC MySQL datetime */
	public static function local_to_utc_mysql(string $input): string {
		$datetime = self::create_from_exact_format($input, self::LOCAL_INPUT_FORMAT, wp_timezone());
	
		if (!$datetime instanceof DateTimeImmutable) {
			return '';
		}
	
		return $datetime
			->setTimezone(new DateTimeZone('UTC'))
			->format(self::MYSQL_FORMAT);
	}

	/* Sanitize an exact UTC MySQL datetime */
	public static function sanitize_utc_mysql(mixed $value): string {
		if (!is_string($value)) {
			return '';
		}
	
		$datetime = self::create_from_exact_format($value, self::MYSQL_FORMAT, new DateTimeZone('UTC'));
	
		if (!$datetime instanceof DateTimeImmutable) {
			return '';
		}
	
		return $datetime->format(self::MYSQL_FORMAT);
	}

	/* Build an immutable DateTime in the WordPress local timezone from a UTC MySQL value */
	private static function to_local_datetime(string $input): ?DateTimeImmutable {
		$datetime = self::create_utc_datetime($input);

		return $datetime instanceof DateTimeImmutable ? $datetime->setTimezone(wp_timezone()) : null;
	}

	/* Convert a UTC datetime to the WordPress local timezone */
	public static function utc_to_local(string $input, string $format = 'Y-m-d H:i'): string {
		$datetime = self::to_local_datetime($input);

		return $datetime instanceof DateTimeImmutable ? $datetime->format($format) : '';
	}

	/* Convert UTC storage format to a datetime-local input value */
	public static function utc_to_datetime_local(string $input): string {
		return self::utc_to_local($input, 'Y-m-d\TH:i');
	}

	/* Build an exact local datetime from separate date and time fields */
	public static function build_datetime_local_input(string $date, string $time): string {
		$date = trim($date);
		$time = trim($time);
	
		if ($date === '') {
			return '';
		}
	
		if ($time === '') {
			$time = '00:00';
		}
	
		$value = $date . 'T' . $time;
	
		$datetime = self::create_from_exact_format($value, self::LOCAL_INPUT_FORMAT, wp_timezone());
	
		if (!$datetime instanceof DateTimeImmutable) {
			return '';
		}
	
		return $value;
	}

	/* Return date and time formatted for public display */
	public static function for_display(string $input): array {
		$datetime = self::to_local_datetime($input);

		if (!$datetime instanceof DateTimeImmutable) {
			return ['date' => '', 'time' => ''];
		}

		return [
			'date' => $datetime->format('d/m/Y'),
			'time' => $datetime->format('H:i'),
		];
	}

	/* Return date and time formatted for submission form display */
	public static function for_form(string $input): array {
		$datetime = self::to_local_datetime($input);

		if (!$datetime instanceof DateTimeImmutable) {
			return ['date' => '', 'time' => ''];
		}

		return [
			'date' => $datetime->format('Y-m-d'),
			'time' => $datetime->format('H:i'),
		];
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
			'full'  => $datetime->format('d/m/Y'),
		];
	}

	/* Determine whether the event is all-day */
	public static function is_all_day(string $start, string $end = ''): bool {
		if (trim($start) === '') {
			return false;
		}

		$start_time = self::utc_to_local($start, 'H:i:s');
		$end_time   = trim($end) !== '' ? self::utc_to_local($end, 'H:i:s') : '';

		return $start_time === '00:00:00' && in_array($end_time, ['23:59:00', '23:59:59', ''], true);
	}

	/* Determine whether the event spans multiple calendar days */
	public static function is_multi_day(string $start, string $end = ''): bool {
		$start_date = self::utc_to_local($start, 'Y-m-d');
		$end_date   = self::utc_to_local($end, 'Y-m-d');

		return $start_date !== '' && $end_date !== '' && $start_date !== $end_date;
	}

	/* Determine whether times should be displayed */
	public static function has_time(string $start, string $end = ''): bool {
		return trim($start) !== '' && !self::is_all_day($start, $end);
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
	public static function for_calendar_end(string $value, bool $all_day): ?string {
		if (trim($value) === '') {
			return null;
		}

		if (!$all_day) {
			return self::utc_to_local($value, 'Y-m-d\TH:i:s') ?: null;
		}

		$local_date = self::utc_to_local($value, 'Y-m-d');

		if ($local_date === '') {
			return null;
		}

		try {
			$datetime = new DateTime($local_date, wp_timezone());

			$datetime->modify('+1 day');

			return $datetime->format('Y-m-d');
		} catch (Exception $exception) {
			return $local_date;
		}
	}

	/* Return the stored UTC range of one event */
	public static function get_event_range(int $event_id): array {
		if ($event_id <= 0 || get_post_type($event_id) !== TMV_EM_Event_Types::CPT) {
			return [
				'start' => '',
				'end'   => '',
			];
		}

		$start = self::sanitize_utc_mysql(get_post_meta($event_id, TMV_EM_Event_Types::META_DATETIME_START, true));
		$end = self::sanitize_utc_mysql(get_post_meta($event_id, TMV_EM_Event_Types::META_DATETIME_END, true));

		return [
			'start' => $start,
			'end'   => $end,
		];
	}

	/* Check whether one complete event range is contained in another */
	/* Check whether one complete event range is contained in another */
	public static function range_contains(string $container_start, string $container_end, string $single_start, string $single_end): bool {
		$container_start = self::sanitize_utc_mysql($container_start);
		$container_end   = self::sanitize_utc_mysql($container_end);
		$single_start    = self::sanitize_utc_mysql($single_start);
		$single_end		 = self::sanitize_utc_mysql($single_end);
	
		if ($container_start === '' || $container_end === '' || $single_start === '' || $single_end === '') {
			return false;
		}
	
		$container_start_timestamp = strtotime($container_start);
		$container_end_timestamp   = strtotime($container_end);
		$single_start_timestamp	   = strtotime($single_start);
		$single_end_timestamp	   = strtotime($single_end);
	
		if ($container_start_timestamp === false || $container_end_timestamp === false || $single_start_timestamp === false || $single_end_timestamp === false) {
			return false;
		}
	
		return ($single_start_timestamp >= $container_start_timestamp && $single_end_timestamp <= $container_end_timestamp);
	}

	/* Check whether two half-open datetime ranges overlap */
	public static function ranges_overlap(string $first_start, string $first_end, string $second_start, string $second_end): bool {
		if ($first_start === '' || $first_end === '' || $second_start === '' || $second_end === '') {
			return false;
		}
	
		return $first_start < $second_end && $first_end > $second_start;
	}

	/* Validate an occurrence collection */
	private static function validate_occurrences(array $occurrences): array {
		$errors = [];
	
		if ($occurrences === []) {
			return [
				0 => __('At least one occurrence is required.', 'tmv-event-manager'),
			];
		}
	
		foreach ($occurrences as $index => $occurrence) {
			$number = $index + 1;
	
			if (!is_array($occurrence)) {
				$errors[$index] = sprintf(__('Occurrence %d is invalid.', 'tmv-event-manager'), $number);
	
				continue;
			}
	
			$start = (string) ($occurrence['start'] ?? '');
			$end   = (string) ($occurrence['end'] ?? '');
	
			if ($start === '' || $end === '') {
				$errors[$index] = sprintf(__('Occurrence %d contains an invalid start or end date.', 'tmv-event-manager'), $number);
	
				continue;
			}
	
			if ($end <= $start) {
				$errors[$index] = sprintf(__('Occurrence %d must end after it starts.', 'tmv-event-manager'), $number);
	
				continue;
			}
	
			$is_multi_day	= array_key_exists('is_multi_day', $occurrence) ? (bool) $occurrence['is_multi_day'] : self::is_multi_day($start, $end);
			$has_time		= array_key_exists('has_time', $occurrence) ? (bool) $occurrence['has_time'] : self::has_time($start, $end);
	
			if (!$is_multi_day && self::get_local_date($start) !== self::get_local_date($end)) {
				$errors[$index] = sprintf(__('Occurrence %d is marked as single-day but spans multiple dates.', 'tmv-event-manager'), $number);
			
				continue;
			}

			if (!$has_time && !self::matches_date_only_sentinels($start, $end)) {
				$errors[$index] = sprintf(__('Occurrence %d is marked as having no specified time but contains an explicit time range.', 'tmv-event-manager'), $number);
			}
		}
	
		return $errors;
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
	
			$normalized[] = [
				'start'        => $start,
				'end'          => $end,
				'is_multi_day' => $is_multi_day,
				'has_time'     => $has_time,
			];
		}
	
		if (self::validate_occurrences($normalized) !== []) {
			return [];
		}
	
		usort(
			$normalized,
			static function (
				array $first,
				array $second
			): int {
				$start_comparison = strcmp(
					$first['start'],
					$second['start']
				);
	
				if ($start_comparison !== 0) {
					return $start_comparison;
				}
	
				return strcmp(
					$first['end'],
					$second['end']
				);
			}
		);
	
		$deduplicated = [];
	
		foreach ($normalized as $occurrence) {
			$key = implode(
				'|',
				[
					$occurrence['start'],
					$occurrence['end'],
					$occurrence['is_multi_day'] ? '1' : '0',
					$occurrence['has_time'] ? '1' : '0',
				]
			);
	
			$deduplicated[$key] = $occurrence;
		}
	
		return array_values($deduplicated);
	}

	/* Build and validate occurrences submitted through a form */
	public static function build_occurrences_from_form(mixed $raw_occurrences): array {
		$result = [
			'occurrences' => [],
			'errors'      => [],
		];
	
		if (!is_array($raw_occurrences)) {
			$result['errors'][] = __('The submitted occurrence data are invalid.', 'tmv-event-manager');
	
			return $result;
		}
	
		if ($raw_occurrences === []) {
			$result['errors'][] = __('At least one occurrence is required.', 'tmv-event-manager');
	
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
				$result['errors'][] = sprintf(
					__('Occurrence %d requires a start date.', 'tmv-event-manager'), $occurrence_number);
	
				continue;
			}
	
			$start_time_value = $has_time ? $time_start : '00:00';
			$start_local = self::build_datetime_local_input($date_start, $start_time_value);
	
			if ($start_local === '') {
				$result['errors'][] = sprintf(
					__('Occurrence %d contains an invalid start date or time.', 'tmv-event-manager'), $occurrence_number);
	
				continue;
			}
	
			if ($is_multi_day) {
				if ($date_end === '') {
					$result['errors'][] = sprintf(__('Occurrence %d requires an end date.', 'tmv-event-manager'), $occurrence_number);
	
					continue;
				}
	
				$validated_end_date = self::build_datetime_local_input($date_end, '00:00');
	
				if ($validated_end_date === '') {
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
				$result['errors'][] = sprintf(
					__('Occurrence %d requires both a start time and an end time.', 'tmv-event-manager'), $occurrence_number);
	
				continue;
			}
	
			$final_end_date = $is_multi_day ? $date_end : $date_start;
			$end_time_value = $has_time ? $time_end : '23:59';
			
			$end_local = self::build_datetime_local_input($final_end_date, $end_time_value);
	
			if ($end_local === '') {
				$result['errors'][] = sprintf(
					__('Occurrence %d contains an invalid end date or time.', 'tmv-event-manager'), $occurrence_number);
	
				continue;
			}
	
			$start_utc = self::local_to_utc_mysql($start_local);
			$end_utc   = self::local_to_utc_mysql($end_local);
	
			if ($start_utc === '' || $end_utc === '') {
				$result['errors'][] = sprintf(__('Occurrence %d could not be converted to a valid date and time.', 'tmv-event-manager'), $occurrence_number);
	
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
	
		if ($result['errors'] !== []) {
			return $result;
		}
	
		if ($occurrences === []) {
			$result['errors'][] = __('At least one complete and valid occurrence is required.', 'tmv-event-manager');
	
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
		$cache = self::$occurrence_cache;

		if (isset($cache[$event_id])) {
			return $cache[$event_id];
		}
		
		if ($event_id <= 0 || get_post_type($event_id) !== TMV_EM_Event_Types::CPT) {
			return [];
		}
	
		$stored_occurrences = get_post_meta($event_id, TMV_EM_Event_Types::META_OCCURRENCES, true);
		$occurrences = self::sanitize_occurrences($stored_occurrences);
	
		if (empty($occurrences)) {
			$legacy_range = self::get_event_range($event_id);

			if ($legacy_range['start'] !== '' && $legacy_range['end'] !== '') {
				$occurrences = [
					[
						'start'        => $legacy_range['start'],
						'end'          => $legacy_range['end'],
						'is_multi_day' => self::is_multi_day($legacy_range['start'], $legacy_range['end']),
						'has_time'     => self::has_time($legacy_range['start'], $legacy_range['end']),
					],
				];
			}
		}

		$cache[$event_id] = $occurrences;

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
	public static function clear_occurrence_cache(int $event_id): void {
		unset(self::$occurrence_cache[$event_id]);
	}

	/* Save occurrences and synchronize legacy datetime meta */
	public static function save_event_occurrences(int $event_id, array $occurrences): void {
		self::clear_occurrence_cache($event_id);
		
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

	/* Check whether one occurrence fits at least one container occurrence */
	public static function occurrence_fits_occurrences(array $occurrence, array $container_occurrences): bool {
		$start = (string) ($occurrence['start'] ?? '');
		$end = (string) ($occurrence['end'] ?? '');
	
		foreach ($container_occurrences as $container_occurrence) {
			if (self::range_contains((string) ($container_occurrence['start'] ?? ''), (string) ($container_occurrence['end'] ?? ''), $start, $end)) {
				return true;
			}
		}
	
		return false;
	}
	
	/* Check whether every occurrence fits at least one of the given container occurrences */
	public static function occurrences_fit_occurrence_set(array $single_occurrences, array $container_occurrences): bool {
		if (empty($single_occurrences) || empty($container_occurrences)) {
			return false;
		}

		foreach ($single_occurrences as $single_occurrence) {
			if (!self::occurrence_fits_occurrences($single_occurrence, $container_occurrences)) {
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
			$is_compatible = !empty($single_occurrences);
	
			if (self::occurrences_fit_occurrence_set(self::get_event_occurrences($single_event_id), $container_occurrences)) {
				continue;
			}
	
			$incompatible_events[] = [
				'id'    => $single_event_id,
				'title' => get_the_title($single_event_id),
			];
		}
	
		return $incompatible_events;
	}

	/* Build an immutable DateTime from an exact UTC MySQL value */
	private static function create_utc_datetime(string $input): ?DateTimeImmutable {
		return self::create_from_exact_format($input, self::MYSQL_FORMAT, new DateTimeZone('UTC'));
	}
}
