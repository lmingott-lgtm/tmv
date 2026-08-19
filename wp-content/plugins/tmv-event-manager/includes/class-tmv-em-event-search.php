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
	private const MIN_FUZZY_LENGTH = 3;

	/* Maximum number of typos still considered a match */
	private const MAX_FUZZY_DISTANCE = 2;

	/* Strings longer than this are never fuzzy-matched */
	private const MAX_FUZZY_LENGTH = 255;

	/* Score tiers: lower is better */
	/* NOTE: The gap between tiers must stay wider than any title length, otherwise a long
	   substring match could score better than a short prefix match and the tiers would blur */
	private const SCORE_EXACT     = -100000;
	private const SCORE_PREFIX    = -80000;
	private const SCORE_SUBSTRING = -60000;

	/* Weight applied to each typo when scoring a fuzzy match */
	private const SCORE_FUZZY_PER_EDIT = 100;

	/* Normalize text before fuzzy comparison */
	public static function normalize_text(string $value): string {
		$value = remove_accents($value);
		$value = mb_strtolower($value);

		$value = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $value);
		$value = preg_replace('/\s+/u', ' ', (string) $value);

		return trim((string) $value);
	}

	/* Calculate the edit distance between two normalized strings */
	/* NOTE: normalize_text() has already stripped Latin accents, so the input is ASCII for every
	   title the TMV will realistically hold, and the native function is exact there.
	   On non-Latin scripts (Greek, Cyrillic) it counts bytes rather than characters, which inflates
	   the distance and therefore rejects a few near-matches that a character-wise count would have
	   accepted. That is the safe direction to fail: fuzzy matching is the last scoring tier and only
	   ever adds results, so a stricter count costs a suggestion, never a wrong one. */
	private static function edit_distance(string $first, string $second): int {
		if ($first === $second) {
			return 0;
		}

		if ($first === '' || $second === '') {
			return mb_strlen($first === '' ? $second : $first);
		}

		/* Long titles are not worth the quadratic cost of an edit distance */
		if (strlen($first) > self::MAX_FUZZY_LENGTH || strlen($second) > self::MAX_FUZZY_LENGTH) {
			return self::MAX_FUZZY_DISTANCE + 1;
		}

		return levenshtein($first, $second);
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

			$distance = self::edit_distance($comparison_target, $normalized_search);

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
			return self::SCORE_EXACT;
		}

		if (str_starts_with($normalized_title, $normalized_search)) {
			return self::SCORE_PREFIX + mb_strlen($normalized_title);
		}

		$substring_position = mb_strpos($normalized_title, $normalized_search);

		if ($substring_position !== false) {
			return self::SCORE_SUBSTRING + (int) $substring_position + mb_strlen($normalized_title);
		}

		if (mb_strlen($normalized_search) < self::MIN_FUZZY_LENGTH) {
			return self::NO_MATCH;
		}

		$closest_distance = self::get_closest_distance($normalized_title, $normalized_search);

		if ($closest_distance > self::MAX_FUZZY_DISTANCE) {
			return self::NO_MATCH;
		}

		return ($closest_distance * self::SCORE_FUZZY_PER_EDIT) + mb_strlen($normalized_title);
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

		/* NOTE: Score first, normalized title as tie-breaker, so that equally scored candidates
		   always come back in a stable and predictable order */
		usort(
			$scored_candidates,
			static function (array $first, array $second): int {
				return ($first[0] <=> $second[0]) ?: strcmp($first[1], $second[1]);
			}
		);

		return array_column(array_slice($scored_candidates, 0, $limit), 2);
	}
}
