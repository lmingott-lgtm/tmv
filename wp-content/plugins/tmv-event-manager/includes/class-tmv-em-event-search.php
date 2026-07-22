<?php

if (!defined('ABSPATH')) {
	exit;
}

/* =========================================================================
   TMV EM EVENT SEARCH
----------------------------------------------------------------------------
   Provides functions for normalization and fuzzy sort for event research
========================================================================= */

class TMV_EM_Event_Search {

	/* Normalize text before fuzzy comparison */
	public static function normalize_text(string $value): string {
		$value = remove_accents($value);
		$value = mb_strtolower($value);

		$value = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $value);
		$value = preg_replace('/\s+/u', ' ', (string) $value);

		return trim((string) $value);
	}

	/* Return the closest Levenshtein distance between the search text and the title or one of its words */
	public static function get_closest_distance(string $title, string $search): int {
		$normalized_title = self::normalize_text($title);
		$normalized_search = self::normalize_text($search);

		if ($normalized_search === '') {
			return 0;
		}

		$distances = [
			levenshtein($normalized_title, $normalized_search),
		];

		$title_words = preg_split('/\s+/u', $normalized_title, -1, PREG_SPLIT_NO_EMPTY);

		if (!is_array($title_words)) {
			$title_words = [];
		}

		foreach ($title_words as $word) {
			$distances[] = levenshtein($word, $normalized_search);
		}

		$search_length = mb_strlen($normalized_search);
		$title_length = mb_strlen($normalized_title);

		if ($search_length > 0 && $title_length > $search_length) {
			for ($offset = 0; $offset <= $title_length - $search_length; $offset++) {
				$title_fragment = mb_substr($normalized_title, $offset, $search_length);
				$distances[] = levenshtein($title_fragment, $normalized_search);
			}
		}

		return min($distances);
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
