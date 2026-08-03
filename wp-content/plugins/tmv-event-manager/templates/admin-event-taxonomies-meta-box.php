<?php

if (!defined('ABSPATH')) {
	exit;
}
?>

<!-- ========================================================
     TEMPLATE: EVENT TAXONOMIES BOX IN ADMIN EVENT EDITOR
========================================================= -->

<!------ TAXONOMIES ------>
<?php foreach ($taxonomies as $taxonomy_data) : ?>
	<?php

	/* Determine whether the taxonomy is mandatory */
	$is_required_taxonomy = in_array($taxonomy_data['taxonomy'],
		[
			TMV_EM_Event_Types::TAX_EVENT_TYPE,
			TMV_EM_Event_Types::TAX_INSTITUTION,
			TMV_EM_Event_Types::TAX_FORMAT,
		],
		true
	);
	?>

	<!---- TAXONOMY BLOCK ---->
	<div>

		<!-- Label -->
		<p class="tmv-admin-label">

			<!-- Taxonomy name -->
			<?php echo esc_html($taxonomy_data['label']);?>

			<!-- * for required taxonomies -->
			<?php if ($is_required_taxonomy) :?>
				<span>*</span>
			<?php endif;?>
	
		</p>

		<!-- Taxonomy options -->
		<?php if (!empty($taxonomy_data['terms'])) :?>
			<div class="tmv-admin-options">
				<?php foreach ($taxonomy_data['terms'] as $term) :?>
					<?php $checked = in_array((int) $term->term_id, $taxonomy_data['current_terms'], true);
					$has_data_slug = in_array($taxonomy_data['taxonomy'],
						[
							TMV_EM_Event_Types::TAX_EVENT_TYPE,
							TMV_EM_Event_Types::TAX_FORMAT,
							TMV_EM_Event_Types::TAX_INSTITUTION,
						],
						true
					);
					?>

					<!-- Single option -->
					<label class="tmv-admin-option">
						<input
							type="<?php echo esc_attr($taxonomy_data['input']);?>"
							name="<?php echo esc_attr($taxonomy_data['name']);?>"
							value="<?php echo esc_attr($term->term_id);?>"
							<?php checked($checked, true);?>
							<?php if ($has_data_slug) :?>
								data-slug="<?php echo esc_attr($term->slug);?>"
							<?php endif;?>
							<?php if ($taxonomy_data['taxonomy'] === TMV_EM_Event_Types::TAX_EVENT_TYPE) :?>
								data-event-role="<?php echo esc_attr(
									TMV_EM_Event_Relationships::is_single_event_type($term->slug)
										? 'single' : (TMV_EM_Event_Relationships::is_container_event_type($term->slug) ? 'container' : '')
								);?>"
							<?php endif;?>
						>
						<span><?php echo esc_html($term->name);?></span>
					</label>
		
				<?php endforeach;?>
			</div>
		<?php endif;?>
	
	</div>
<?php endforeach;?>
