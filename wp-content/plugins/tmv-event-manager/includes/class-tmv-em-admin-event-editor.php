<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_EM_Admin_Event_Editor {
	public static function init(): void {
		add_action('add_meta_boxes', [__CLASS__, 'add_meta_boxes']);
		add_action(
			'save_post_' . TMV_EM_Event_Types::CPT,
			[__CLASS__, 'save_admin_meta_boxes'],
			10,
			2
		);
	}

	public static function add_meta_boxes(): void {
		add_meta_box(
			'tmv_taxonomies_box',
			'Taxonomies',
			[__CLASS__, 'render_taxonomies_meta_box'],
			TMV_EM_Event_Types::CPT,
			'side',
			'default'
		);

		add_meta_box(
			'tmv_event_details_box',
			'Event Details',
			[__CLASS__, 'render_event_details_meta_box'],
			TMV_EM_Event_Types::CPT,
			'normal',
			'default'
		);
	}

	public static function render_taxonomies_meta_box(\WP_Post $post): void {
		wp_nonce_field('tmv_save_admin_event_meta', 'tmv_admin_event_meta_nonce');

		$taxonomy_configs = [
			TMV_EM_Event_Types::TAX_FORMAT => [
				'label'    => 'Format',
				'multiple' => false,
				'input'    => 'radio',
				'name'     => 'tmv_tax_format',
			],
			TMV_EM_Event_Types::TAX_INSTITUTION => [
				'label'    => 'Institutions',
				'multiple' => true,
				'input'    => 'checkbox',
				'name'     => 'tmv_tax_institutions[]',
			],
			TMV_EM_Event_Types::TAX_LANGUAGE => [
				'label'    => 'Language',
				'multiple' => false,
				'input'    => 'radio',
				'name'     => 'tmv_tax_language',
			],
			TMV_EM_Event_Types::TAX_MODALITY => [
				'label'    => 'Modality',
				'multiple' => false,
				'input'    => 'radio',
				'name'     => 'tmv_tax_modality',
			],
		];

		foreach ($taxonomy_configs as $taxonomy => $config) {
			$terms = get_terms([
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			]);

			$current_terms = wp_get_post_terms($post->ID, $taxonomy, ['fields' => 'ids']);
			$current_terms = is_wp_error($current_terms) ? [] : array_map('intval', $current_terms);

			echo '<p><strong>' . esc_html($config['label']) . '</strong></p>';

			if (is_wp_error($terms) || empty($terms)) {
				echo '<p>—</p>';
				continue;
			}

			foreach ($terms as $term) {
				$checked = in_array((int) $term->term_id, $current_terms, true);
				$input_type = $config['input'];
				$name = $config['name'];

				echo '<label style="display:block; margin-bottom:0.35em;">';
				echo '<input type="' . esc_attr($input_type) . '" name="' . esc_attr($name) . '" value="' . esc_attr($term->term_id) . '" ' . checked($checked, true, false) . '> ';
				echo esc_html($term->name);
				echo '</label>';
			}
		}

		self::render_topic_hierarchy_meta_box($post->ID);
		self::render_topic_hierarchy_script();
	}

	public static function render_event_details_meta_box(\WP_Post $post): void {
		wp_nonce_field('tmv_save_admin_event_meta', 'tmv_admin_event_meta_nonce');

		$datetime_start = (string) get_post_meta($post->ID, TMV_EM_Event_Types::META_DATETIME_START, true);
		$datetime_end = (string) get_post_meta($post->ID, TMV_EM_Event_Types::META_DATETIME_END, true);

		$description = (string) get_post_meta($post->ID, TMV_EM_Event_Types::META_DESCRIPTION, true);
		$contact_email = (string) get_post_meta($post->ID, TMV_EM_Event_Types::META_CONTACT_EMAIL, true);

		$venue_name = (string) get_post_meta($post->ID, TMV_EM_Event_Types::META_VENUE_NAME, true);
		$venue_building = (string) get_post_meta($post->ID, TMV_EM_Event_Types::META_VENUE_BUILDING, true);
		$venue_room = (string) get_post_meta($post->ID, TMV_EM_Event_Types::META_VENUE_ROOM, true);
		$venue_address = (string) get_post_meta($post->ID, TMV_EM_Event_Types::META_VENUE_ADDRESS, true);
		$venue_url = (string) get_post_meta($post->ID, TMV_EM_Event_Types::META_VENUE_URL, true);

		$online_platform = (string) get_post_meta($post->ID, TMV_EM_Event_Types::META_ONLINE_PLATFORM, true);
		$online_url = (string) get_post_meta($post->ID, TMV_EM_Event_Types::META_ONLINE_URL, true);
		$online_notes = (string) get_post_meta($post->ID, TMV_EM_Event_Types::META_ONLINE_NOTES, true);

		$speakers = get_post_meta($post->ID, TMV_EM_Event_Types::META_SPEAKERS, true);
		$organizers = get_post_meta($post->ID, TMV_EM_Event_Types::META_ORGANIZERS, true);

		$datetime_start_for_input = $datetime_start !== ''
			? TMV_EM_Event_Types::convert_utc_mysql_to_trieste_datetime_local($datetime_start)
			: '';

		$datetime_end_for_input = $datetime_end !== ''
			? TMV_EM_Event_Types::convert_utc_mysql_to_trieste_datetime_local($datetime_end)
			: '';

		?>
		<p>
			<label for="tmv_datetime_start_admin"><strong>Start date and time (Trieste time)</strong></label><br>
			<input
				type="datetime-local"
				id="tmv_datetime_start_admin"
				name="tmv_datetime_start_admin"
				value="<?php echo esc_attr($datetime_start_for_input); ?>"
				style="width:100%;"
			>
		</p>

		<p>
			<label for="tmv_datetime_end_admin"><strong>End date and time (Trieste time)</strong></label><br>
			<input
				type="datetime-local"
				id="tmv_datetime_end_admin"
				name="tmv_datetime_end_admin"
				value="<?php echo esc_attr($datetime_end_for_input); ?>"
				style="width:100%;"
			>
		</p>

		<p>
			<label for="tmv_description_admin"><strong>Description</strong></label><br>
			<textarea id="tmv_description_admin" name="tmv_description_admin" rows="6" style="width:100%;"><?php echo esc_textarea($description); ?></textarea>
		</p>

		<p>
			<label for="tmv_contact_email_admin"><strong>Contact email</strong></label><br>
			<input type="email" id="tmv_contact_email_admin" name="tmv_contact_email_admin" value="<?php echo esc_attr($contact_email); ?>" style="width:100%;">
		</p>

		<hr>

		<p><strong>Venue</strong></p>

		<p><label for="tmv_venue_name_admin">Venue name</label><br>
			<input type="text" id="tmv_venue_name_admin" name="tmv_venue_name_admin" value="<?php echo esc_attr($venue_name); ?>" style="width:100%;"></p>

		<p><label for="tmv_venue_building_admin">Building</label><br>
			<input type="text" id="tmv_venue_building_admin" name="tmv_venue_building_admin" value="<?php echo esc_attr($venue_building); ?>" style="width:100%;"></p>

		<p><label for="tmv_venue_room_admin">Room</label><br>
			<input type="text" id="tmv_venue_room_admin" name="tmv_venue_room_admin" value="<?php echo esc_attr($venue_room); ?>" style="width:100%;"></p>

		<p><label for="tmv_venue_address_admin">Address</label><br>
			<input type="text" id="tmv_venue_address_admin" name="tmv_venue_address_admin" value="<?php echo esc_attr($venue_address); ?>" style="width:100%;"></p>

		<p><label for="tmv_venue_url_admin">Google Maps URL</label><br>
			<input type="url" id="tmv_venue_url_admin" name="tmv_venue_url_admin" value="<?php echo esc_attr($venue_url); ?>" style="width:100%;"></p>

		<hr>

		<p><strong>Online</strong></p>

		<p><label for="tmv_online_platform_admin">Videoconference platform</label><br>
			<input type="text" id="tmv_online_platform_admin" name="tmv_online_platform_admin" value="<?php echo esc_attr($online_platform); ?>" style="width:100%;"></p>

		<p><label for="tmv_online_url_admin">Videoconference URL</label><br>
			<input type="url" id="tmv_online_url_admin" name="tmv_online_url_admin" value="<?php echo esc_attr($online_url); ?>" style="width:100%;"></p>

		<p><label for="tmv_online_notes_admin">Online notes</label><br>
			<textarea id="tmv_online_notes_admin" name="tmv_online_notes_admin" rows="4" style="width:100%;"><?php echo esc_textarea($online_notes); ?></textarea></p>

		<hr>
		
		<p><strong>Speakers</strong></p>
		<?php self::render_people_group_fields('Speaker', 'tmv_speakers_admin', is_array($speakers) ? $speakers : []); ?>
		
		<hr>
		
		<p><strong>Organizers</strong></p>
		<?php self::render_people_group_fields('Organizer', 'tmv_organizers_admin', is_array($organizers) ? $organizers : []); ?>
		<?php
	}

	private static function render_topic_hierarchy_meta_box(int $post_id): void {
		$all_topics = get_terms([
			'taxonomy'   => TMV_EM_Event_Types::TAX_TOPIC,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		]);
	
		if (is_wp_error($all_topics) || empty($all_topics)) {
			return;
		}
	
		$current_terms = wp_get_post_terms($post_id, TMV_EM_Event_Types::TAX_TOPIC, ['fields' => 'ids']);
		$current_terms = is_wp_error($current_terms) ? [] : array_map('intval', $current_terms);
	
		$parent_topics = [];
		$child_topics_by_parent = [];
	
		foreach ($all_topics as $topic) {
			if ((int) $topic->parent === 0) {
				$parent_topics[$topic->term_id] = $topic;
			} else {
				$child_topics_by_parent[$topic->parent][] = $topic;
			}
		}
	
		echo '<p><strong>Topics</strong></p>';
	
		foreach ($parent_topics as $parent_topic) {
			$parent_checked = in_array((int) $parent_topic->term_id, $current_terms, true);
			$child_topics = $child_topics_by_parent[$parent_topic->term_id] ?? [];
	
			echo '<div class="tmv-admin-topic-row" style="margin-bottom:12px;">';
	
			echo '<label style="display:block; margin-bottom:6px;">';
			echo '<input type="checkbox" class="tmv-admin-parent-topic" name="tmv_tax_parent_topics[]" value="' . esc_attr($parent_topic->term_id) . '" data-child-target="tmv-admin-child-topics-' . esc_attr($parent_topic->term_id) . '" ' . checked($parent_checked, true, false) . '>';
			echo ' ' . esc_html($parent_topic->name);
			echo '</label>';
	
			echo '<div id="tmv-admin-child-topics-' . esc_attr($parent_topic->term_id) . '" class="tmv-admin-child-topics" style="margin-left:20px;">';
	
			foreach ($child_topics as $child_topic) {
				$child_checked = in_array((int) $child_topic->term_id, $current_terms, true);
	
				echo '<label style="display:block; margin-bottom:4px;">';
				echo '<input type="checkbox" class="tmv-admin-child-topic" name="tmv_tax_child_topics[]" value="' . esc_attr($child_topic->term_id) . '" ' . checked($child_checked, true, false) . '>';
				echo ' ' . esc_html($child_topic->name);
				echo '</label>';
			}
	
			echo '</div>';
			echo '</div>';
		}
	}

	private static function render_topic_hierarchy_script(): void {
		?>
		<script>
		document.addEventListener('DOMContentLoaded', function () {
			const parentCheckboxes = document.querySelectorAll('.tmv-admin-parent-topic');
	
			parentCheckboxes.forEach(function (checkbox) {
				function toggleChildren() {
					const targetId = checkbox.getAttribute('data-child-target');
					const childContainer = document.getElementById(targetId);
	
					if (!childContainer) {
						return;
					}
	
					const childInputs = childContainer.querySelectorAll('.tmv-admin-child-topic');
	
					if (checkbox.checked) {
						childContainer.style.opacity = '1';
						childInputs.forEach(function (input) {
							input.disabled = false;
						});
					} else {
						childContainer.style.opacity = '0.6';
						childInputs.forEach(function (input) {
							input.checked = false;
							input.disabled = true;
						});
					}
				}
	
				checkbox.addEventListener('change', toggleChildren);
				toggleChildren();
			});
		});
		</script>
		<?php
	}

	private static function normalize_people_group($people): array {
		if (!is_array($people)) {
			return [];
		}
	
		return array_values(array_filter($people, function ($person) {
			return is_array($person);
		}));
	}

	private static function render_people_group_fields(string $label, string $field_name, array $people, int $max_items = 5): void {
		$people = self::normalize_people_group($people);
	
		for ($i = 0; $i < $max_items; $i++) {
			$person = $people[$i] ?? [
				'first_name'  => '',
				'last_name'   => '',
				'affiliation' => '',
				'email'       => '',
			];
	
			echo '<div style="border:1px solid #ccd0d4; padding:12px; margin-bottom:12px; border-radius:6px;">';
			echo '<p><strong>' . esc_html($label . ' ' . ($i + 1)) . '</strong></p>';
	
			echo '<p><label>First name<br>';
			echo '<input type="text" name="' . esc_attr($field_name . '[' . $i . '][first_name]') . '" value="' . esc_attr($person['first_name'] ?? '') . '" style="width:100%;"></label></p>';
	
			echo '<p><label>Last name<br>';
			echo '<input type="text" name="' . esc_attr($field_name . '[' . $i . '][last_name]') . '" value="' . esc_attr($person['last_name'] ?? '') . '" style="width:100%;"></label></p>';
	
			echo '<p><label>Affiliation<br>';
			echo '<input type="text" name="' . esc_attr($field_name . '[' . $i . '][affiliation]') . '" value="' . esc_attr($person['affiliation'] ?? '') . '" style="width:100%;"></label></p>';
	
			echo '<p><label>E-mail address<br>';
			echo '<input type="email" name="' . esc_attr($field_name . '[' . $i . '][email]') . '" value="' . esc_attr($person['email'] ?? '') . '" style="width:100%;"></label></p>';
	
			echo '</div>';
		}
	}

	public static function save_admin_meta_boxes(int $post_id): void {
		if (
			!isset($_POST['tmv_admin_event_meta_nonce']) ||
			!wp_verify_nonce(
				sanitize_text_field(wp_unslash($_POST['tmv_admin_event_meta_nonce'])),
				'tmv_save_admin_event_meta'
			)
		) {
			return;
		}
	
		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}
	
		if (!current_user_can('edit_post', $post_id)) {
			return;
		}
	
		if (get_post_type($post_id) !== TMV_EM_Event_Types::CPT) {
			return;
		}
	
		$taxonomy_configs = [
			TMV_EM_Event_Types::TAX_FORMAT => [
				'multiple' => false,
				'field'    => 'tmv_tax_format',
			],
			TMV_EM_Event_Types::TAX_INSTITUTION => [
				'multiple' => true,
				'field'    => 'tmv_tax_institutions',
			],
			TMV_EM_Event_Types::TAX_LANGUAGE => [
				'multiple' => false,
				'field'    => 'tmv_tax_language',
			],
			TMV_EM_Event_Types::TAX_MODALITY => [
				'multiple' => false,
				'field'    => 'tmv_tax_modality',
			],
		];
	
		foreach ($taxonomy_configs as $taxonomy => $config) {
			$field_name = $config['field'];
	
			if ($config['multiple']) {
				$term_ids = [];
	
				if (isset($_POST[$field_name]) && is_array($_POST[$field_name])) {
					$term_ids = array_map('absint', wp_unslash($_POST[$field_name]));
					$term_ids = array_values(array_filter($term_ids, function ($term_id) use ($taxonomy) {
						$term = get_term($term_id, $taxonomy);
						return $term instanceof WP_Term && !is_wp_error($term);
					}));
					$term_ids = array_values(array_unique($term_ids));
				}
	
				wp_set_post_terms($post_id, $term_ids, $taxonomy, false);
			} else {
				if (!isset($_POST[$field_name])) {
					continue;
				}
	
				$term_id = absint(wp_unslash($_POST[$field_name]));
	
				if ($term_id > 0) {
					$term = get_term($term_id, $taxonomy);
	
					if ($term instanceof WP_Term && !is_wp_error($term)) {
						wp_set_post_terms($post_id, [$term_id], $taxonomy, false);
					}
				} else {
					wp_set_post_terms($post_id, [], $taxonomy, false);
				}
			}
		}

		$parent_topic_ids = [];
		if (isset($_POST['tmv_tax_parent_topics']) && is_array($_POST['tmv_tax_parent_topics'])) {
			$parent_topic_ids = array_map('absint', wp_unslash($_POST['tmv_tax_parent_topics']));
			$parent_topic_ids = array_values(array_filter($parent_topic_ids, function ($term_id) {
				$term = get_term($term_id, TMV_EM_Event_Types::TAX_TOPIC);
				return $term instanceof WP_Term && !is_wp_error($term);
			}));
			$parent_topic_ids = array_values(array_unique($parent_topic_ids));
		}
		
		$child_topic_ids = [];
		if (isset($_POST['tmv_tax_child_topics']) && is_array($_POST['tmv_tax_child_topics'])) {
			$child_topic_ids = array_map('absint', wp_unslash($_POST['tmv_tax_child_topics']));
			$child_topic_ids = array_values(array_filter($child_topic_ids, function ($term_id) {
				$term = get_term($term_id, TMV_EM_Event_Types::TAX_TOPIC);
				return $term instanceof WP_Term && !is_wp_error($term);
			}));
			$child_topic_ids = array_values(array_unique($child_topic_ids));
		}
		
		$topic_ids = array_values(array_unique(array_merge($parent_topic_ids, $child_topic_ids)));
		
		wp_set_post_terms($post_id, $topic_ids, TMV_EM_Event_Types::TAX_TOPIC, false);
	
		$meta_map = [
			'tmv_description_admin'      => [TMV_EM_Event_Types::META_DESCRIPTION, 'sanitize_textarea_field'],
			'tmv_contact_email_admin'    => [TMV_EM_Event_Types::META_CONTACT_EMAIL, 'sanitize_email'],
			'tmv_venue_name_admin'       => [TMV_EM_Event_Types::META_VENUE_NAME, 'sanitize_text_field'],
			'tmv_venue_building_admin'   => [TMV_EM_Event_Types::META_VENUE_BUILDING, 'sanitize_text_field'],
			'tmv_venue_room_admin'       => [TMV_EM_Event_Types::META_VENUE_ROOM, 'sanitize_text_field'],
			'tmv_venue_address_admin'    => [TMV_EM_Event_Types::META_VENUE_ADDRESS, 'sanitize_text_field'],
			'tmv_venue_url_admin'        => [TMV_EM_Event_Types::META_VENUE_URL, 'esc_url_raw'],
			'tmv_online_platform_admin'  => [TMV_EM_Event_Types::META_ONLINE_PLATFORM, 'sanitize_text_field'],
			'tmv_online_url_admin'       => [TMV_EM_Event_Types::META_ONLINE_URL, 'esc_url_raw'],
			'tmv_online_notes_admin'     => [TMV_EM_Event_Types::META_ONLINE_NOTES, 'sanitize_textarea_field'],
		];
	
		foreach ($meta_map as $field_name => [$meta_key, $sanitize_callback]) {
			if (!isset($_POST[$field_name])) {
				continue;
			}
		
			$raw_value = wp_unslash($_POST[$field_name]);
			$value = call_user_func($sanitize_callback, $raw_value);
			update_post_meta($post_id, $meta_key, $value);
		}
	
		$speakers = isset($_POST['tmv_speakers_admin']) && is_array($_POST['tmv_speakers_admin'])
			? TMV_EM_Event_Types::sanitize_people_group(wp_unslash($_POST['tmv_speakers_admin']))
			: [];
	
		$organizers = isset($_POST['tmv_organizers_admin']) && is_array($_POST['tmv_organizers_admin'])
			? TMV_EM_Event_Types::sanitize_people_group(wp_unslash($_POST['tmv_organizers_admin']))
			: [];
	
		if (empty($speakers)) {
			delete_post_meta($post_id, TMV_EM_Event_Types::META_SPEAKERS);
		} else {
			update_post_meta($post_id, TMV_EM_Event_Types::META_SPEAKERS, $speakers);
		}
	
		if (empty($organizers)) {
			delete_post_meta($post_id, TMV_EM_Event_Types::META_ORGANIZERS);
		} else {
			update_post_meta($post_id, TMV_EM_Event_Types::META_ORGANIZERS, $organizers);
		}
	
		$post = get_post($post_id);
		if (!$post) {
			return;
		}
	
		if (
			$post->post_status === 'publish' &&
			current_user_can('edit_post', $post_id) &&
			!current_user_can('publish_posts')
		) {
			wp_update_post([
				'ID'          => $post_id,
				'post_status' => 'pending',
			]);
		}
	}
}
