# TMV Event Manager – code overview

WordPress plugin for the Trieste Math Village. Logged-in users submit scientific events from the front end, Reviewers approve them in the admin, and published events are served to a public calendar and archive.

**Requirements:** PHP 8.0+ (`match`, `mixed`, `str_starts_with`), WordPress X.X+ <!-- set tested version -->

## Architecture

```
main plugin file ─► TMV_EM_Plugin (bootstrap)
                       │ calls each class's init(), which registers its hooks
     ┌─────────────────┴──────────────────┐
  Domain (event model and rules)     Entry points (users, admin, API, email)
  Event_Types   Event_Datetime        Submission_Form   My_Events
  Event_Data    Event_Relationships   Admin_Event_Editor   Admin_Columns
  Event_Search                        Public_Templates  REST_API
                                      Auth   Notifications
     └──────────── entry points call the domain ─────┘
templates/ (PHP/HTML)      assets/js, assets/css (front end)
```

- All classes are `final` with static methods only and are prefixed `TMV_EM_`. Each class exposes an `init()` method, and WordPress invokes everything else through hooks.
- Domain classes are the single source of truth for names (constants), data access and validation rules. Entry points never duplicate those rules.
- Custom actions named `tmv_em_*` decouple the editorial workflow from email delivery: `Notifications` listens to them.

## Classes

| Class | Responsibility |
| --- | --- |
| `Plugin` | Bootstrap, template loading (`ob_start`), access control for protected pages (`template_redirect`) |
| `Event_Types` | CPT `tmv_event` with dedicated capabilities, 4 taxonomies, meta registration, constants, status/flag labels, venue mapping |
| `Event_Datetime` | Occurrences: validation, UTC storage, conversions, summary start/end meta |
| `Event_Relationships` | Container/contained rules (type matrix, date fit, write permission), candidates, pruning |
| `Event_Data` | Normalized read access to an event, people sanitization, per-request cache, cache invalidation |
| `Event_Search` | Normalization and tiered ranking (exact > prefix > substring > Levenshtein ≤ 2) |
| `Submission_Form` | Front-end create/edit: validation, saving, PRG, critical-update detection |
| `My_Events` | User's own events list, trash/restore actions |
| `Admin_Event_Editor` | 4 meta boxes, ordered save, publication checks, editorial review |
| `Admin_Columns` | Admin list columns and filters |
| `Public_Templates` | Calendar/archive shortcodes, single-event template, script enqueueing |
| `REST_API` | 3 read endpoints, parameter validation, response caching |
| `Auth` | Dedicated Reviewer role `tmv_event_reviewer` (versioned capabilities, automatic migration from `reviewer`), event capabilities for Reviewer, Administrator and Contributor, login redirect, admin lockout for submitters |
| `Notifications` | Emails triggered by the `tmv_em_*` actions |

## Data model

- An **event** is a `tmv_event` post. Its taxonomies are event type, institution, format and research area. Every other field is stored as post meta, registered with `show_in_rest => false`.
- Events use **dedicated capabilities** (`capability_type` `tmv_event` / `tmv_events`, with `map_meta_cap`), separate from regular posts.
- **Status:** submitters always produce `pending`, and only Reviewers can publish. Editorial state is kept in a flag meta: `needs_correction`, `correction_submitted`, `critical_update` or `restored`.
- **Critical changes** to a published event send it back to review: title, dates, event type, institutions, format, venue, container, videoconference link, contact e-mail, speakers' e-mail and website.
- **Occurrences** are stored in UTC as `Y-m-d H:i:s`.
  - A time of 00:00–23:59 means the time is not yet known.
  - Summary meta `tmv_datetime_start` / `tmv_datetime_end` make date queries possible.
- **People:** speakers hold name, affiliation, e-mail and website; organizers hold name and affiliation only.
- **Relationships** are stored on the single event only (`tmv_container_event_id`).
  - Created only from the contained event. On the container side, only Reviewers link events, in the back-office.
  - Another user's container must be published.
  - Compatibility between event types comes from a type matrix.
  - Contained occurrences must fit within the container's dates.
  - A container holding events of other users cannot be trashed from the front end.

## Cross-cutting concerns

- **Security:**
  - Capability checks on every action, and on the event being written in `set_container_event()`.
  - Nonces on each form and on each meta box separately. The meta-box nonce also tells whether that box was submitted.
  - Inputs are sanitized after `wp_unslash`, and every output is escaped.
  - The submission form has a honeypot field.
- **REST:** the CPT and its meta are not exposed through the core REST API. Namespace `v1`:
  - `/events` and `/archive` are public and return published events only.
  - Strict parameters: RFC 3339 dates, start before end, existing taxonomy terms only, fixed archive page size.
  - Speakers are serialized from an explicit list of public fields (no e-mail).
  - `/event-relationship-candidates` requires `edit_tmv_events`; contained-event candidates are returned to Reviewers only.
- **Caching:**
  - Static per-request caches in Event_Data, Event_Datetime and Event_Relationships are cleared together by `Event_Data::invalidate_event()`.
  - REST responses are stored as transients for 15 minutes, with a version number in the key. Incrementing that version invalidates every entry at once.
  - Calendar ranges are snapped to whole months, so that few cache variants exist.
- **Recursion:** `save_post` handlers either use an in-progress guard (Admin_Event_Editor) or write through `$wpdb` (slug).

## Front end

- `templates/` holds the page templates and reusable partials.
  - Repeatable blocks use `<template>` elements with an `__INDEX__` placeholder.
  - Data reaches JavaScript through `wp_localize_script` or `<script type="application/json">`.
  - The markup follows ARIA conventions, for example the combobox/listbox pattern for autocomplete.
- **JS:**
  - `TMVEventUI` (shared utilities) and `TMVEventModal` are IIFE modules that expose a single global each.
  - Page scripts only wire these modules to their page.
- `fullcalendar.min.js` is FullCalendar 6.1.20 (MIT), unmodified: see `THIRD-PARTY.md` for its source and checksum.

## Further documentation

- `CHANGELOG.md`: changes in each version.
- `SECURITY.md`: supported versions and how to report a vulnerability.
- `THIRD-PARTY.md`: bundled third-party components.

## Known open points

- Relationship candidates are capped at 100 rows, other users' drafts included.
- `rememberSelection()` in the shared JS is unused.
- A container sent back to review by a critical change hides its contained events until it is approved again.
