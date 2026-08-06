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
	
		$first_characters  = preg_split('//u', $first, -1, PREG_SPLIT_NO_EMPTY);
		$second_characters = preg_split('//u', $second, -1, PREG_SPLIT_NO_EMPTY);
	
		if (!is_array($first_characters) || !is_array($second_characters)) {
			return max(mb_strlen($first), mb_strlen($second));
		}
	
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

	/* Return the closest multibyte Levenshtein distance for a title */
	public static function get_closest_distance(string $title, string $search): int {
		$normalized_title  = self::normalize_text($title);
		$normalized_search = self::normalize_text($search);
	
		if ($normalized_search === '') {
			return 0;
		}
	
		if ($normalized_title === '') {
			return mb_strlen($normalized_search);
		}
	
		$closest_distance = self::multibyte_levenshtein($normalized_title, $normalized_search);
	
		$title_words = preg_split('/\s+/u', $normalized_title, -1, PREG_SPLIT_NO_EMPTY);
	
		if (!is_array($title_words)) {
			return $closest_distance;
		}
	
		foreach ($title_words as $word) {
			$word_distance = self::multibyte_levenshtein($word, $normalized_search);
	
			if ($word_distance < $closest_distance) {
				$closest_distance = $word_distance;
			}
	
			if ($closest_distance === 0) {
				break;
			}
		}
	
		return $closest_distance;
	}

	/* Rank a title by exact, initial, partial and Levenshtein similarity */
	public static function get_match_score(string $title, string $search): int {
		$normalized_title = self::normalize_text($title);
		$normalized_search = self::normalize_text($search);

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

		return (self::get_closest_distance($normalized_title, $normalized_search) * 100) + mb_strlen($normalized_title);
	}

	/* Sort event candidates by fuzzy title relevance */
	public static function rank_candidates(array $candidates, string $search, int $limit = 20): array {
		$limit = max(1, $limit);

		foreach ($candidates as &$candidate) {
			$candidate['_match_score'] = self::get_match_score((string) ($candidate['title'] ?? ''), $search);
		}

		unset($candidate);

		usort($candidates,
			  static function (array $first, array $second): int {
				$score_comparison = ($first['_match_score'] ?? 0) <=> ($second['_match_score'] ?? 0);

				if ($score_comparison !== 0) {
					return $score_comparison;
				}

				return strcasecmp((string) ($first['title'] ?? ''), (string) ($second['title'] ?? ''));
			}
		);

		$candidates = array_slice($candidates, 0, $limit);

		return array_map(
			static function (array $candidate): array {
				unset($candidate['_match_score']);

				return $candidate;
			},
			$candidates
		);
	}
}
