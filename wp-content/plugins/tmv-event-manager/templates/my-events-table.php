<?php

if (!defined('ABSPATH')) {
	exit;
}
?>


<!-- ====================================
     TEMPLATE: "MY EVENTS" PAGE TABLE
===================================== -->

<?php

/* EXPECTED VARIABLES */
$groups			= isset($groups) && is_array($groups) ? $groups : [];	/* Group of events (Active / Past / Trashed) */
$empty_message	= isset($empty_message) ? (string) $empty_message : '';	/* Message shown when the group has no events */
?>

<!-- If the group is empty, show the corresponding message -->
<?php if (empty($groups)) :?>
	<p><?php echo esc_html($empty_message);?></p>
<?php else :?>


	<!------ EVENTS TABLE ------>
	<div class="tmv-me-table-wrapper">
		<table class="tmv-me-table">

			<!---- HEADER ROW ---->
			<thead>
				<tr>

					<!-- Event title header cell -->
					<th class="tmv-me-col-title">
						<?php esc_html_e('Event title', 'tmv-event-manager');?>
					</th>

					<!-- Event date header cell -->
					<th class="tmv-me-col-date">
						<?php esc_html_e('Event date', 'tmv-event-manager');?>
					</th>

					<!-- Status header cell -->
					<th class="tmv-me-col-status">
						<?php esc_html_e('Status', 'tmv-event-manager');?>
					</th>

				</tr>
			</thead>

			<!---- BODY ---->
			<tbody>
				<?php foreach ($groups as $event_group) :?>

					<?php
					/* NOTE: A container and its contained events are rendered as consecutive rows,
					   so the group is flattened into a single list before looping */
					$parent		= isset($event_group['parent']) && is_array($event_group['parent']) ? $event_group['parent'] : [];
					$children	= isset($event_group['children']) && is_array($event_group['children']) ? $event_group['children'] : [];

					$rows = array_merge([$parent], $children);
					?>

					<?php foreach ($rows as $event) :?>

						<?php
						/* Skip empty rows (a group may have no parent) */
						if (empty($event) || !is_array($event)) {
							continue;
						}

						/* Publication status and row flags */
						$status			= isset($event['status']) ? (string) $event['status'] : '';

						$is_contained	= !empty($event['is_contained']);
						$is_owned		= !empty($event['is_owned']);
						$is_preview		= !empty($event['is_preview']);

						/* Displayed information and action links */
						$title			= isset($event['title']) ? (string) $event['title'] : '';
						$view_url		= isset($event['view_url']) ? (string) $event['view_url'] : '';
						$edit_url		= isset($event['edit_url']) ? (string) $event['edit_url'] : '';
						$trash_url		= isset($event['trash_url']) ? (string) $event['trash_url'] : '';
						$restore_url	= isset($event['restore_url']) ? (string) $event['restore_url'] : '';
						$dates			= isset($event['dates']) && is_array($event['dates']) ? $event['dates'] : [];
						$flag_label		= isset($event['flag_label']) ? (string) $event['flag_label'] : '';
						?>

						<tr class="<?php echo $is_contained ? 'tmv-me-contained' : '';?>">

							<!-- Event title cell -->
							<td class="tmv-me-col-title">
								<div class="tmv-me-event-title-cell">

									<!-- Event title -->
									<?php if ($view_url !== '' && $status !== 'trash') :?>
										<a
											class="tmv-me-event-title"
											href="<?php echo esc_url($view_url);?>"
											<?php if ($is_preview) :?>
												target="_blank"
												rel="noopener"
											<?php endif;?>
										>
											<?php echo esc_html($title);?>
										</a>
									<?php else :?>
										<span class="tmv-me-event-title">
											<?php echo esc_html($title);?>
										</span>
									<?php endif;?>

									<!-- Actions -->
									<?php if ($is_owned) :?>
										<span class="tmv-me-actions">
											<?php if ($status !== 'trash') :?>

												<!-- Edit -->
												<a
													href="<?php echo esc_url($edit_url);?>"
													class="tmv-me-action tmv-me-action--edit"
													aria-label="<?php esc_attr_e('Edit event', 'tmv-event-manager');?>"
													data-tooltip="<?php esc_attr_e('Edit', 'tmv-event-manager');?>"
												>
													<?php tmv_em_render_icon_edit(18);?>
												</a>

												<!-- Delete -->
												<a
													href="<?php echo esc_url($trash_url);?>"
													class="tmv-me-action tmv-me-action--delete"
													aria-label="<?php esc_attr_e('Delete event', 'tmv-event-manager');?>"
													data-tooltip="<?php esc_attr_e('Delete', 'tmv-event-manager');?>"
												>
													<?php tmv_em_render_icon_delete(18);?>
												</a>

											<?php else :?>

												<!-- Restore -->
												<a
													href="<?php echo esc_url($restore_url);?>"
													class="tmv-me-action tmv-me-action--restore"
													aria-label="<?php esc_attr_e('Restore event', 'tmv-event-manager');?>"
													data-tooltip="<?php esc_attr_e('Restore', 'tmv-event-manager');?>"
												>
													<?php tmv_em_render_icon_restore(18);?>
												</a>

											<?php endif;?>
										</span>
									<?php endif;?>

								</div>
							</td>

							<!-- Event date cell -->
							<td class="tmv-me-col-date">
								<?php echo $dates === [] ? '—' : implode(',<br>', array_map('esc_html', $dates));?>
							</td>

							<!-- Event status cell -->
							<td class="tmv-me-col-status">
								<div class="tmv-badges-stack">

									<!-- Status -->
									<span class="tmv-badge tmv-badge--small tmv-status-badge tmv-status-badge--<?php echo esc_attr($status);?>">
										<?php echo esc_html(TMV_EM_Event_Types::get_status_label($status));?>
									</span>

									<!-- Flag -->
									<?php if ($flag_label !== '') :?>
										<span class="tmv-badge tmv-badge--small tmv-badge--flag">
											<?php echo esc_html($flag_label);?>
										</span>
									<?php endif;?>

								</div>
							</td>

						</tr>

					<?php endforeach;?>

				<?php endforeach;?>
			</tbody>

		</table>
	</div>

<?php endif;?>
