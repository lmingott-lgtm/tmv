<?php

if (!defined('ABSPATH')) {
	exit;
}

final class TMV_PEF_Admin {
	public static function init(): void {
		add_filter(
			'manage_' . TMV_PEF_Post_Types::CPT . '_posts_columns',
			[__CLASS__, 'add_admin_columns']
		);

		add_action(
			'manage_' . TMV_PEF_Post_Types::CPT . '_posts_custom_column',
			[__CLASS__, 'render_admin_columns'],
			10,
			2
		);

		add_filter(
			'manage_edit-' . TMV_PEF_Post_Types::CPT . '_sortable_columns',
			[__CLASS__, 'register_sortable_columns']
		);

		add_action('pre_get_posts', [__CLASS__, 'handle_admin_sorting']);

		add_action('add_meta_boxes', [__CLASS__, 'add_meta_boxes']);
		add_action(
			'save_post_' . TMV_PEF_Post_Types::CPT,
			[__CLASS__, 'save_admin_meta_boxes'],
			10,
			2
		);

		add_action(
			'save_post_' . TMV_PEF_Post_Types::CPT,
			[__CLASS__, 'enforce_single_taxonomy_term'],
			20,
			3
		);
	}

	public static function add_admin_columns(array $columns): array {
		$new_columns = [];

		foreach ($columns as $key => $label) {
			$new_columns[$key] = $label;

			if ($key === 'title') {
				$new_columns['tmv_event_date_start'] = 'Start Date';
				$new_columns['tmv_event_date_end'] = 'End Date';
				$new_columns['tmv_event_url']  = 'URL';
			}
		}

		return $new_columns;
	}

	public static function render_admin_columns(string $column, int $post_id): void {
		if ($column === 'tmv_event_date_start') {
			$date = get_post_meta($post_id, TMV_PEF_Post_Types::META_DATE_START, true);
			echo $date ? esc_html($date) : '—';
			return;
		}
		
		if ($column === 'tmv_event_date_end') {
			$date = get_post_meta($post_id, TMV_PEF_Post_Types::META_DATE_END, true);
			echo $date ? esc_html($date) : '—';
			return;
		}

		if ($column === 'tmv_event_url') {
			$url = get_post_meta($post_id, TMV_PEF_Post_Types::META_URL, true);

			if ($url) {
				echo '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">'
					. esc_html($url) .
				'</a>';
			} else {
				echo '—';
			}
		}
	}

	public static function register_sortable_columns(array $columns): array {
		$columns['tmv_event_date_start'] = 'tmv_event_date_start';
		$columns['tmv_event_date_end'] = 'tmv_event_date_end';
		return $columns;
	}

	public static function handle_admin_sorting(\WP_Query $query): void {
		if (!is_admin() || !$query->is_main_query()) {
			return;
		}

		if (($query->get('post_type') ?? '') !== TMV_PEF_Post_Types::CPT) {
			return;
		}

		if ($query->get('orderby') === 'tmv_event_date_start') {
			$query->set('meta_key', TMV_PEF_Post_Types::META_DATE_START);
			$query->set('orderby', 'meta_value');
		}
		
		if ($query->get('orderby') === 'tmv_event_date_end') {
			$query->set('meta_key', TMV_PEF_Post_Types::META_DATE_END);
			$query->set('orderby', 'meta_value');
		}
	}

	public static function add_meta_boxes(): void {
		add_meta_box(
			'tmv_format_box',
			'Format',
			[__CLASS__, 'render_single_term_meta_box'],
			TMV_PEF_Post_Types::CPT,
			'side',
			'default',
			[
		    'taxonomy'   => TMV_PEF_Post_Types::TAX_FORMAT,
		    'field_name' => 'tmv_format_single',
	    ]
		);
		
		add_meta_box(
			'tmv_institution_box',
			'Institution',
			[__CLASS__, 'render_single_term_meta_box'],
			TMV_PEF_Post_Types::CPT,
			'side',
			'default',
			[
		    'taxonomy'   => TMV_PEF_Post_Types::TAX_INSTITUTION,
		    'field_name' => 'tmv_institution_single',
	    ]
		);
		
		add_meta_box(
			'tmv_modality_box',
			'Modality',
			[__CLASS__, 'render_single_term_meta_box'],
			TMV_PEF_Post_Types::CPT,
			'side',
			'default',
			[
		    'taxonomy'   => TMV_PEF_Post_Types::TAX_MODALITY,
		    'field_name' => 'tmv_modality_single',
	    ]
		);

		add_meta_box(
			'tmv_event_details_box',
			'Event Details',
			[__CLASS__, 'render_event_details_meta_box'],
			TMV_PEF_Post_Types::CPT,
			'normal',
			'default'
		);
	}

	public static function render_single_term_meta_box(\WP_Post $post, array $metabox): void {
		wp_nonce_field('tmv_save_admin_event_meta', 'tmv_admin_event_meta_nonce');
		
		$taxonomy   = isset($metabox['args']['taxonomy']) ? (string) $metabox['args']['taxonomy'] : '';
	  $field_name = isset($metabox['args']['field_name']) ? (string) $metabox['args']['field_name'] : '';
	
	  if ($taxonomy === '' || $field_name === '') {
		  echo '<p>Meta box configuration error.</p>';
		  return;
	  }

		$full_terms = get_terms([
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
		]);

		$current_terms = wp_get_post_terms(
			$post->ID,
			$taxonomy,
			['fields' => 'ids']
		);

		$current_term_id = !empty($current_terms) ? (int) $current_terms[0] : 0;

		if (is_wp_error($full_terms) || empty($full_terms)) {
			echo '<p>No ' . esc_html($taxonomy) . ' found.</p>';
			return;
		}

		foreach ($full_terms as $term) {
			?>
			<label style="display:block; margin-bottom:0.5em;">
				<input
					type="radio"
					name="<?php echo esc_attr($field_name); ?>"
					value="<?php echo esc_attr($term->term_id); ?>"
					<?php checked($current_term_id, (int) $term->term_id); ?>
				>
				<?php echo esc_html($term->name); ?>
			</label>
			<?php
		}
	}

	public static function render_event_details_meta_box(\WP_Post $post): void {
		wp_nonce_field('tmv_save_admin_event_meta', 'tmv_admin_event_meta_nonce');

		$date_start = (string) get_post_meta($post->ID, TMV_PEF_Post_Types::META_DATE_START, true);
		$date_end = (string) get_post_meta($post->ID, TMV_PEF_Post_Types::META_DATE_END, true);
		$url  = (string) get_post_meta($post->ID, TMV_PEF_Post_Types::META_URL, true);

		$date_start_for_input = '';
		$date_end_for_input = '';
		
		if ($date_start !== '') {
			try {
				$dt = new DateTime($date_start, new DateTimeZone('UTC'));
				$date_start_for_input = $dt->format('Y-m-d\TH:i');
			} catch (Exception $e) {
				$date_start_for_input = '';
			}
		}
		
		if ($date_end !== '') {
			try {
				$dt = new DateTime($date_end, new DateTimeZone('UTC'));
				$date_end_for_input = $dt->format('Y-m-d\TH:i');
			} catch (Exception $e) {
				$date_end_for_input = '';
			}
		}
		?>
		  
		<p>
			<label for="tmv_event_date_start_admin"><strong>StartDate (UTC)</strong></label><br>
			<input
				type="datetime-local"
				id="tmv_event_date_start_admin"
				name="tmv_event_date_start_admin"
				value="<?php echo esc_attr($date_start_for_input); ?>"
				style="width:100%;"
			>
		</p>
		  
		<p>
			<label for="tmv_event_dat_end_admin"><strong>EndDate (UTC)</strong></label><br>
			<input
				type="datetime-local"
				id="tmv_event_date_end_admin"
				name="tmv_event_date_end_admin"
				value="<?php echo esc_attr($date_end_for_input); ?>"
				style="width:100%;"
			>
		</p>

		<p>
			<label for="tmv_event_url_admin"><strong>URL</strong></label><br>
			<input
				type="url"
				id="tmv_event_url_admin"
				name="tmv_event_url_admin"
				value="<?php echo esc_attr($url); ?>"
				style="width:100%;"
				placeholder="https://example.org/event"
			>
		</p>
		<?php
	}

	public static function save_admin_meta_boxes(int $post_id, \WP_Post $post): void {
		if (wp_is_post_revision($post_id)) {
			return;
		}

		if (
			!isset($_POST['tmv_admin_event_meta_nonce']) ||
			!wp_verify_nonce(
				sanitize_text_field(wp_unslash($_POST['tmv_admin_event_meta_nonce'])),
				'tmv_save_admin_event_meta'
			)
		) {
			return;
		}

		if (!current_user_can('edit_post', $post_id)) {
			return;
		}

    if (isset($_POST['tmv_format_single'])) {
			$format_id = absint($_POST['tmv_format_single']);
			if ($format_id > 0) {
				wp_set_post_terms(
					$post_id,
					[$format_id],
					TMV_PEF_Post_Types::TAX_FORMAT,
					false
				);
			}
		}

		if (isset($_POST['tmv_institution_single'])) {
			$institution_id = absint($_POST['tmv_institution_single']);
			if ($institution_id > 0) {
				wp_set_post_terms(
					$post_id,
					[$institution_id],
					TMV_PEF_Post_Types::TAX_INSTITUTION,
					false
				);
			}
		}

    if (isset($_POST['tmv_modality_single'])) {
			$modality_id = absint($_POST['tmv_modality_single']);
			if ($modality_id > 0) {
				wp_set_post_terms(
					$post_id,
					[$modality_id],
					TMV_PEF_Post_Types::TAX_MODALITY,
					false
				);
			}
		}

		if (isset($_POST['tmv_event_date_start_admin']) && isset($_POST['tmv_event_date_end_admin'])) {
			$date_start_input = sanitize_text_field(wp_unslash($_POST['tmv_event_date_start_admin']));
			$date_end_input = sanitize_text_field(wp_unslash($_POST['tmv_event_date_end_admin']));

			if ($date_start_input === '' || $date_end_input === '') {
				delete_post_meta($post_id, TMV_PEF_Post_Types::META_DATE_START);
				delete_post_meta($post_id, TMV_PEF_Post_Types::META_DATE_END);
			} else {
				$date_start_utc = TMV_PEF_Post_Types::convert_datetime_local_to_utc_mysql($date_start_input);
				$date_end_utc = TMV_PEF_Post_Types::convert_datetime_local_to_utc_mysql($date_end_input);
				if ($date_start_utc !== '' && $date_end_utc !== '') {
					update_post_meta($post_id, TMV_PEF_Post_Types::META_DATE_START, $date_start_utc);
					update_post_meta($post_id, TMV_PEF_Post_Types::META_DATE_END, $date_end_utc);
				}
			}
		}

		if (isset($_POST['tmv_event_url_admin'])) {
			$url = esc_url_raw(wp_unslash($_POST['tmv_event_url_admin']));

			if ($url === '') {
				delete_post_meta($post_id, TMV_PEF_Post_Types::META_URL);
			} else {
				update_post_meta($post_id, TMV_PEF_Post_Types::META_URL, $url);
			}
		}
	}

	public static function enforce_single_taxonomy_term(int $post_id, \WP_Post $post, bool $update): void {
		if (wp_is_post_revision($post_id)) {
			return;
		}
		
	  $single_term_taxonomies = [
		  TMV_PEF_Post_Types::TAX_FORMAT,
		  TMV_PEF_Post_Types::TAX_INSTITUTION,
		  TMV_PEF_Post_Types::TAX_MODALITY,
	  ];
	  
	  foreach ($single_term_taxonomies as $taxonomy) {
	    $terms = wp_get_post_terms(
			  $post_id,
			  $taxonomy,
			  ['fields' => 'ids']
		  );
		  
		  if (is_wp_error($terms) || count($terms) <= 1) {
			  continue;
		  }
		  
		  $first_term_id = (int) reset($terms);
		  
		  wp_set_post_terms(
			  $post_id,
			  [$first_term_id],
			  $taxonomy,
			  false
		  );
	  }  
	}
}