<?php

if (!defined('ABSPATH')) {
	exit;
}

/* =========================================================================
   TMV EM EVENT SEARCH
----------------------------------------------------------------------------
   Provides functions for normalization and fuzzy sort for event research
========================================================================= */

final class TMV_EM_Event_Search {

	/* Score returned when a candidate does not match the search at all */
	private const NO_MATCH = PHP_INT_MAX;

	/* Fuzzy matching is only attempted from this search length on */
	private const MIN_FUZZY_SEARCH_LENGTH = 3;

	/* Maximum number of typos still considered a match */
	private const MAX_FUZZY_DISTANCE = 2;

	/* Normalize text before fuzzy comparison */
	public static function normalize_text(string $value): string {
		$value = remove_accents($value);
		$value = mb_strtolower($value);

		$value = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $value);
		$value = preg_replace('/\s+/u', ' ', (string) $value);

		return trim((string) $value);
	}

	/* Calculate the Levenshtein distance between two UTF-8 strings */
	private static function multibyte_levenshtein(string $first, string $second): int {
		if ($first === $second) {
			return 0;
		}

		if ($first === '') {
			return mb_strlen($second);
		}

		if ($second === '') {
			return mb_strlen($first);
		}

		if (strlen($first) === mb_strlen($first)
			&& strlen($second) === mb_strlen($second)
			&& strlen($first) < 256
			&& strlen($second) < 256
		) {
			return levenshtein($first, $second);
		}

		$first_characters  = mb_str_split($first);
		$second_characters = mb_str_split($second);

		if (count($first_characters) > count($second_characters)) {
			[$first_characters, $second_characters] = [$second_characters, $first_characters];
		}
	
		$first_length  = count($first_characters);
		$second_length = count($second_characters);
	
		$previous_row = range(0, $first_length);
	
		for ($second_index = 1; $second_index <= $second_length; $second_index++) {
			$current_row = [$second_index];
	
			for ($first_index = 1; $first_index <= $first_length; $first_index++) {
				$substitution_cost = $first_characters[$first_index - 1] === $second_characters[$second_index - 1] ? 0 : 1;
	
				$current_row[$first_index] = min($current_row[$first_index - 1] + 1, $previous_row[$first_index] + 1, $previous_row[$first_index - 1] + $substitution_cost);
			}
	
			$previous_row = $current_row;
		}
	
		return $previous_row[$first_length];
	}

	/* Return the closest Levenshtein distance between a normalized title and a normalized search */
	private static function get_closest_distance(string $normalized_title, string $normalized_search): int {
		$search_length = mb_strlen($normalized_search);
		$closest_distance = self::MAX_FUZZY_DISTANCE + 1;

		$comparison_targets = preg_split('/\s+/u', $normalized_title, -1, PREG_SPLIT_NO_EMPTY);
		$comparison_targets = is_array($comparison_targets) ? $comparison_targets : [];
		$comparison_targets[] = $normalized_title;

		foreach ($comparison_targets as $comparison_target) {
			if (abs(mb_strlen($comparison_target) - $search_length) >= $closest_distance) {
				continue;
			}

			$distance = self::multibyte_levenshtein($comparison_target, $normalized_search);

			if ($distance < $closest_distance) {
				$closest_distance = $distance;
			}

			if ($closest_distance === 0) {
				break;
			}
		}

		return $closest_distance;
	}

	/* Rank a normalized title against a normalized search: lower is better */
	/* NOTE: Tiers: exact match, prefix match, substring match, fuzzy match, no match */
	private static function get_match_score(string $normalized_title, string $normalized_search): int {
		if ($normalized_search === '') {
			return 0;
		}

		if ($normalized_title === $normalized_search) {
			return -100000;
		}

		if (str_starts_with($normalized_title, $normalized_search)) {
			return -80000 + mb_strlen($normalized_title);
		}

		$substring_position = mb_strpos($normalized_title, $normalized_search);

		if ($substring_position !== false) {
			return -60000 + (int) $substring_position + mb_strlen($normalized_title);
		}

		if (mb_strlen($normalized_search) < self::MIN_FUZZY_SEARCH_LENGTH) {
			return self::NO_MATCH;
		}

		$closest_distance = self::get_closest_distance($normalized_title, $normalized_search);

		if ($closest_distance > self::MAX_FUZZY_DISTANCE) {
			return self::NO_MATCH;
		}

		return ($closest_distance * 100) + mb_strlen($normalized_title);
	}

	/* Sort and filter event candidates by fuzzy title relevance */
	public static function rank_candidates(array $candidates, string $search, int $limit = 20): array {
		$limit = max(1, $limit);

		$normalized_search = self::normalize_text($search);

		$scored_candidates = [];

		foreach ($candidates as $candidate) {
			$normalized_title = self::normalize_text((string) ($candidate['title'] ?? ''));
			$match_score = self::get_match_score($normalized_title, $normalized_search);

			if ($match_score === self::NO_MATCH) {
				continue;
			}

			$scored_candidates[] = [$match_score, $normalized_title, $candidate];
		}

		usort(
			$scored_candidates,
			static function (array $first, array $second): int {
				return [$first[0], $first[1]] <=> [$second[0], $second[1]];
			}
		);

		return array_column(array_slice($scored_candidates, 0, $limit), 2);
	}
}
