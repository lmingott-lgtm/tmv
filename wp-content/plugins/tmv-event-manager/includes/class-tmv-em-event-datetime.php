<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_EM_Event_Datetime {

	private const MYSQL_FORMAT = 'Y-m-d H:i:s';

	/* Convert a datetime expressed in the WordPress local timezone to a UTC MySQL datetime */
	public static function local_to_utc_mysql(string $input): string {
		$input = trim($input);

		if ($input === '') {
			return '';
		}

		try {
			$datetime = new DateTime($input, wp_timezone());
			$datetime->setTimezone(new DateTimeZone('UTC'));

			return $datetime->format(self::MYSQL_FORMAT);
		} catch (Exception $exception) {
			return '';
		}
	}

	/* Sanitize an already-UTC MySQL datetime */
	public static function sanitize_utc_mysql(mixed $value): string {
		$value = is_string($value) ? trim($value) : '';

		if ($value === '') {
			return '';
		}

		try {
			$utc_timezone = new DateTimeZone('UTC');
			$datetime     = new DateTime($value, $utc_timezone);

			$datetime->setTimezone($utc_timezone);

			return $datetime->format(self::MYSQL_FORMAT);
		} catch (Exception $exception) {
			return '';
		}
	}

	/* Convert a UTC datetime to the WordPress local timezone */
	public static function utc_to_local(
		string $input,
		string $format = 'Y-m-d H:i'
	): string {
		$datetime = self::create_utc_datetime($input);

		if (!$datetime instanceof DateTime) {
			return '';
		}

		$datetime->setTimezone(wp_timezone());

		return $datetime->format($format);
	}

	/* Convert UTC storage format to a datetime-local input value */
	public static function utc_to_datetime_local(string $input): string {
		return self::utc_to_local($input, 'Y-m-d\TH:i');
	}

	/* Return date and time formatted for public display */
	public static function for_display(string $input): array {
		return [
			'date' => self::utc_to_local($input, 'd/m/Y'),
			'time' => self::utc_to_local($input, 'H:i'),
		];
	}

	/* Return date and time formatted for submission form display */
	public static function for_form(string $input): array {
		return [
			'date' => self::utc_to_local($input, 'Y-m-d'),
			'time' => self::utc_to_local($input, 'H:i'),
		];
	}

	/* Get separate date parts */
	public static function get_date_parts(
		string $input
	): ?array {
		$full = self::utc_to_local($input, 'd/m/Y');
	
		if ($full === '') {
			return null;
		}
	
		return [
			'day'   => self::utc_to_local($input, 'd'),
			'month' => self::utc_to_local($input, 'm'),
			'year'  => self::utc_to_local($input, 'Y'),
			'full'  => $full,
		];
	}

	/* Determine whether the event is all-day */
	public static function is_all_day(
		string $start,
		string $end = ''
	): bool {
		if (trim($start) === '') {
			return false;
		}

		$start_time = self::utc_to_local($start, 'H:i:s');
		$end_time   = trim($end) !== ''
			? self::utc_to_local($end, 'H:i:s')
			: '';

		return $start_time === '00:00:00'
			&& in_array(
				$end_time,
				['23:59:00', '23:59:59', ''],
				true
			);
	}

	/* Determine whether the event spans multiple calendar days */
	public static function is_multi_day(
		string $start,
		string $end = ''
	): bool {
		$start_date = self::utc_to_local($start, 'Y-m-d');
		$end_date   = self::utc_to_local($end, 'Y-m-d');

		return $start_date !== ''
			&& $end_date !== ''
			&& $start_date !== $end_date;
	}

	/* Determine whether times should be displayed */
	public static function has_time(
		string $start,
		string $end = ''
	): bool {
		return trim($start) !== ''
			&& !self::is_all_day($start, $end);
	}

	/* Format the event start for FullCalendar */
	public static function for_calendar_start(
		string $value,
		bool $all_day
	): ?string {
		if (trim($value) === '') {
			return null;
		}

		$format = $all_day
			? 'Y-m-d'
			: 'Y-m-d\TH:i:s';

		return self::utc_to_local($value, $format) ?: null;
	}

	/* Format the event end for FullCalendar */
	public static function for_calendar_end(
		string $value,
		bool $all_day
	): ?string {
		if (trim($value) === '') {
			return null;
		}

		if (!$all_day) {
			return self::utc_to_local(
				$value,
				'Y-m-d\TH:i:s'
			) ?: null;
		}

		$local_date = self::utc_to_local($value, 'Y-m-d');

		if ($local_date === '') {
			return null;
		}

		try {
			$datetime = new DateTime(
				$local_date,
				wp_timezone()
			);

			$datetime->modify('+1 day');

			return $datetime->format('Y-m-d');
		} catch (Exception $exception) {
			return $local_date;
		}
	}

	/* Return the stored UTC range of one event */
	public static function get_event_range(
		int $event_id
	): array {
		if (
			$event_id <= 0
			|| get_post_type($event_id)
				!== TMV_EM_Event_Types::CPT
		) {
			return [
				'start' => '',
				'end'   => '',
			];
		}

		$start = self::sanitize_utc_mysql(
			get_post_meta(
				$event_id,
				TMV_EM_Event_Types::META_DATETIME_START,
				true
			)
		);

		$end = self::sanitize_utc_mysql(
			get_post_meta(
				$event_id,
				TMV_EM_Event_Types::META_DATETIME_END,
				true
			)
		);

		return [
			'start' => $start,
			'end'   => $end,
		];
	}

	/* Check whether one complete event range is contained in another */
	public static function range_contains(
		string $container_start,
		string $container_end,
		string $single_start,
		string $single_end
	): bool {
		$container_start = self::sanitize_utc_mysql(
			$container_start
		);

		$container_end = self::sanitize_utc_mysql(
			$container_end
		);

		$single_start = self::sanitize_utc_mysql(
			$single_start
		);

		$single_end = self::sanitize_utc_mysql(
			$single_end
		);

		if (
			$container_start === ''
			|| $container_end === ''
			|| $single_start === ''
			|| $single_end === ''
		) {
			return false;
		}

		$container_start_timestamp =
			strtotime($container_start);

		$container_end_timestamp =
			strtotime($container_end);

		$single_start_timestamp =
			strtotime($single_start);

		$single_end_timestamp =
			strtotime($single_end);

		if (
			$container_start_timestamp === false
			|| $container_end_timestamp === false
			|| $single_start_timestamp === false
			|| $single_end_timestamp === false
		) {
			return false;
		}

		return (
			$single_start_timestamp
				>= $container_start_timestamp
			&&
			$single_end_timestamp
				<= $container_end_timestamp
		);
	}

	/* Check a submitted single range against one existing container */
	public static function single_fits_container(
		string $single_start,
		string $single_end,
		int $container_event_id
	): bool {
		$container_range = self::get_event_range(
			$container_event_id
		);

		return self::range_contains(
			$container_range['start'],
			$container_range['end'],
			$single_start,
			$single_end
		);
	}

	/* Return contained events that do not fit the submitted container range */
	public static function get_incompatible_contained_events(
		string $container_start,
		string $container_end,
		array $single_event_ids
	): array {
		$incompatible_events = [];

		$single_event_ids = array_values(
			array_unique(
				array_filter(
					array_map(
						'absint',
						$single_event_ids
					)
				)
			)
		);

		foreach ($single_event_ids as $single_event_id) {
			$single_range = self::get_event_range(
				$single_event_id
			);

			if (
				self::range_contains(
					$container_start,
					$container_end,
					$single_range['start'],
					$single_range['end']
				)
			) {
				continue;
			}

			$incompatible_events[] = [
				'id'    => $single_event_id,
				'title' => get_the_title(
					$single_event_id
				),
			];
		}

		return $incompatible_events;
	}

	/* Sanitize, sort and deduplicate event occurrences */
	public static function sanitize_occurrences(
		mixed $raw_occurrences
	): array {
		if (!is_array($raw_occurrences)) {
			return [];
		}
	
		$occurrences = [];
	
		foreach ($raw_occurrences as $raw_occurrence) {
			if (!is_array($raw_occurrence)) {
				continue;
			}
	
			$start = self::sanitize_utc_mysql(
				$raw_occurrence['start'] ?? ''
			);
	
			$end = self::sanitize_utc_mysql(
				$raw_occurrence['end'] ?? ''
			);
	
			if (
				$start === ''
				|| $end === ''
				|| strtotime($end) <= strtotime($start)
			) {
				continue;
			}
	
			$key = $start . '|' . $end;
	
			$occurrences[$key] = [
				'start' => $start,
				'end'   => $end,
			];
		}
	
		$occurrences = array_values($occurrences);
	
		usort(
			$occurrences,
			static function (
				array $first,
				array $second
			): int {
				$start_comparison = strcmp(
					(string) $first['start'],
					(string) $second['start']
				);
	
				if ($start_comparison !== 0) {
					return $start_comparison;
				}
	
				return strcmp(
					(string) $first['end'],
					(string) $second['end']
				);
			}
		);
	
		return $occurrences;
	}

	/* Build and validate occurrences submitted through a form */
	public static function build_occurrences_from_form(
		mixed $raw_occurrences
	): array {
		if (!is_array($raw_occurrences)) {
			return [];
		}
	
		$occurrences = [];
	
		foreach ($raw_occurrences as $raw_occurrence) {
			if (!is_array($raw_occurrence)) {
				return [];
			}
	
			$date_start = sanitize_text_field(
				(string) ($raw_occurrence['date_start'] ?? '')
			);
	
			$date_end = sanitize_text_field(
				(string) ($raw_occurrence['date_end'] ?? '')
			);
	
			$time_start = sanitize_text_field(
				(string) ($raw_occurrence['time_start'] ?? '')
			);
	
			$time_end = sanitize_text_field(
				(string) ($raw_occurrence['time_end'] ?? '')
			);
	
			$is_multi_day = !empty(
				$raw_occurrence['is_multi_day']
			);
	
			$has_time = !empty(
				$raw_occurrence['has_time']
			);
	
			$is_completely_empty = (
				$date_start === ''
				&& $date_end === ''
				&& $time_start === ''
				&& $time_end === ''
			);
	
			if ($is_completely_empty) {
				continue;
			}
	
			if ($date_start === '') {
				return [];
			}
	
			if (
				$is_multi_day
				&& (
					$date_end === ''
					|| $date_end <= $date_start
				)
			) {
				return [];
			}
	
			if (
				$has_time
				&& (
					$time_start === ''
					|| $time_end === ''
				)
			) {
				return [];
			}
	
			$start_local =
				TMV_EM_Submission_Form::build_datetime_local_input(
					$date_start,
					$has_time ? $time_start : '00:00'
				);
	
			$end_local =
				TMV_EM_Submission_Form::build_datetime_local_input(
					$is_multi_day ? $date_end : $date_start,
					$has_time ? $time_end : '23:59'
				);
	
			if ($start_local === '' || $end_local === '') {
				return [];
			}
	
			$start_utc = self::local_to_utc_mysql(
				$start_local
			);
	
			$end_utc = self::local_to_utc_mysql(
				$end_local
			);
	
			if (
				$start_utc === ''
				|| $end_utc === ''
				|| strtotime($end_utc)
					<= strtotime($start_utc)
			) {
				return [];
			}
	
			$occurrences[] = [
				'start' => $start_utc,
				'end'   => $end_utc,
			];
		}
	
		return self::sanitize_occurrences($occurrences);
	}

	/* Return all normalized occurrences of one event */
	public static function get_event_occurrences(
		int $event_id
	): array {
		if (
			$event_id <= 0
			|| get_post_type($event_id)
				!== TMV_EM_Event_Types::CPT
		) {
			return [];
		}
	
		$stored_occurrences = get_post_meta(
			$event_id,
			TMV_EM_Event_Types::META_OCCURRENCES,
			true
		);
	
		$occurrences = self::sanitize_occurrences(
			$stored_occurrences
		);
	
		if (!empty($occurrences)) {
			return $occurrences;
		}
	
		$legacy_range = self::get_event_range($event_id);
	
		if (
			$legacy_range['start'] === ''
			|| $legacy_range['end'] === ''
		) {
			return [];
		}
	
		return [
			[
				'start' => $legacy_range['start'],
				'end'   => $legacy_range['end'],
			],
		];
	}

	/* Return occurrences split into local form fields */
	public static function get_occurrences_for_form(
		int $event_id
	): array {
		$rows = [];
	
		foreach (
			self::get_event_occurrences($event_id)
			as $occurrence
		) {
			$start = self::for_form(
				(string) $occurrence['start']
			);
	
			$end = self::for_form(
				(string) $occurrence['end']
			);
	
			$is_multi_day = self::is_multi_day(
				(string) $occurrence['start'],
				(string) $occurrence['end']
			);
	
			$has_time = self::has_time(
				(string) $occurrence['start'],
				(string) $occurrence['end']
			);
	
			$rows[] = [
				'date_start'   => $start['date'],
				'date_end'     => $is_multi_day
					? $end['date']
					: '',
				'time_start'   => $has_time
					? $start['time']
					: '',
				'time_end'     => $has_time
					? $end['time']
					: '',
				'is_multi_day' => $is_multi_day
					? '1'
					: '',
				'has_time'     => $has_time
					? '1'
					: '',
			];
		}
	
		return $rows;
	}

	/* Save occurrences and synchronize legacy datetime meta */
	public static function save_event_occurrences(
		int $event_id,
		array $occurrences
	): void {
		$occurrences = self::sanitize_occurrences(
			$occurrences
		);
	
		if (empty($occurrences)) {
			delete_post_meta(
				$event_id,
				TMV_EM_Event_Types::META_OCCURRENCES
			);
	
			delete_post_meta(
				$event_id,
				TMV_EM_Event_Types::META_DATETIME_START
			);
	
			delete_post_meta(
				$event_id,
				TMV_EM_Event_Types::META_DATETIME_END
			);
	
			return;
		}
	
		update_post_meta(
			$event_id,
			TMV_EM_Event_Types::META_OCCURRENCES,
			$occurrences
		);
	
		$first_occurrence = $occurrences[0];
		$last_occurrence = $occurrences[
			count($occurrences) - 1
		];
	
		update_post_meta(
			$event_id,
			TMV_EM_Event_Types::META_DATETIME_START,
			$first_occurrence['start']
		);
	
		update_post_meta(
			$event_id,
			TMV_EM_Event_Types::META_DATETIME_END,
			$last_occurrence['end']
		);
	}

	/* Compare two occurrence collections after normalization */
	public static function occurrences_are_equal(
		array $first,
		array $second
	): bool {
		return self::sanitize_occurrences($first)
			=== self::sanitize_occurrences($second);
	}

	/* Check whether one occurrence fits at least one container occurrence */
	public static function occurrence_fits_occurrences(
		array $occurrence,
		array $container_occurrences
	): bool {
		$start = (string) ($occurrence['start'] ?? '');
		$end = (string) ($occurrence['end'] ?? '');
	
		foreach ($container_occurrences as $container_occurrence) {
			if (
				self::range_contains(
					(string) ($container_occurrence['start'] ?? ''),
					(string) ($container_occurrence['end'] ?? ''),
					$start,
					$end
				)
			) {
				return true;
			}
		}
	
		return false;
	}
	
	/* Check whether every single occurrence fits one container occurrence */
	public static function occurrences_fit_container(
		array $single_occurrences,
		int $container_event_id
	): bool {
		$container_occurrences =
			self::get_event_occurrences($container_event_id);
	
		if (
			empty($single_occurrences)
			|| empty($container_occurrences)
		) {
			return false;
		}
	
		foreach ($single_occurrences as $single_occurrence) {
			if (
				!self::occurrence_fits_occurrences(
					$single_occurrence,
					$container_occurrences
				)
			) {
				return false;
			}
		}
	
		return true;
	}

	/* Return contained events with at least one incompatible occurrence */
	public static function get_occurrence_incompatible_contained_events(
		array $container_occurrences,
		array $single_event_ids
	): array {
		$incompatible_events = [];
	
		foreach ($single_event_ids as $single_event_id) {
			$single_event_id = absint($single_event_id);
	
			if ($single_event_id <= 0) {
				continue;
			}
	
			$single_occurrences =
				self::get_event_occurrences($single_event_id);
	
			$is_compatible = !empty($single_occurrences);
	
			foreach ($single_occurrences as $single_occurrence) {
				if (
					!self::occurrence_fits_occurrences(
						$single_occurrence,
						$container_occurrences
					)
				) {
					$is_compatible = false;
					break;
				}
			}
	
			if ($is_compatible) {
				continue;
			}
	
			$incompatible_events[] = [
				'id'    => $single_event_id,
				'title' => get_the_title($single_event_id),
			];
		}
	
		return $incompatible_events;
	}

	/* Build a DateTime object from a UTC value */
	private static function create_utc_datetime(
		string $input
	): ?DateTime {
		$input = trim($input);

		if ($input === '') {
			return null;
		}

		try {
			return new DateTime(
				$input,
				new DateTimeZone('UTC')
			);
		} catch (Exception $exception) {
			return null;
		}
	}
}
