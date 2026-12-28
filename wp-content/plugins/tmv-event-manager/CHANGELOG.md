# Changelog

## 1.1.0

### Maintenance
- Removed the unused `rememberSelection()` function from the shared JavaScript.
- Relationship suggestions: the typed text filters the database query, and drafts of other users are no longer read.
- Added `uninstall.php`: deleting the plugin removes its role, capabilities, options and transients, and keeps the events.
- Declared the license (GPL-2.0-or-later) and added the `LICENSE` file.
- Removed leftover code of the former contained-events field of the public form.

### Fixed
- A Reviewer can save a container whose contained events are not published yet.
- A malformed occurrence list sent outside the form is rejected instead of causing a fatal error.

### Security
- Relationships between events are created only from the contained event: the public form no longer lets a container pick events, and contained events sent with the form are ignored.
- A relationship is written only on an event the current user may edit (checked in `set_container_event()`).
- Another user's container can be selected only when it is published.
- Joining or changing the container of a published event sends that event back to review.
- A container holding events of other users cannot be trashed from My Events.
- Contained-event candidates are returned by the REST API to Reviewers only.
- Dedicated event capabilities (`tmv_event` / `tmv_events`) and a dedicated Reviewer role (`tmv_event_reviewer`), with no capability on regular posts. Users of the former `reviewer` role are migrated automatically.
- Changes to the videoconference link, the contact e-mail, or a speaker's e-mail or website send a published event back to review.
- Stricter REST parameters (RFC 3339 dates, start before end, existing filters only, fixed archive page size) and fewer cache variants.

### Privacy
- Speaker presence dates ("In Trieste from / until") removed.
- Speaker e-mails removed from the public REST API, which now exposes an explicit list of public speaker fields.
- Organizers no longer have an e-mail field.

### Dependencies
- FullCalendar updated to 6.1.22.

## 1.0.0
- First version.
