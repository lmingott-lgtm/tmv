<?php

if (!defined('ABSPATH')) {
	exit;
}

?>

<!-- ============================
   TEMPLATE: "MY EVENTS" PAGE
============================= -->

<!------ ACTIVE EVENTS ------>
<h2><?php esc_html_e('Active Events', 'tmv-event-manager');?></h2>

<?php if (empty($active_events)) : ?>

	<p><?php esc_html_e('You have no active events.', 'tmv-event-manager');?></p>

<?php else : ?>

	<!---- ACTIVE EVENTS TABLE ---->
	<div class="tmv-me-table-wrapper">
		<table class="tmv-me-table">

			<!-- Header row -->
			<thead>
				<tr>
					<th class="tmv-me-col-title"><?php esc_html_e('Event title', 'tmv-event-manager');?></th>
					<th class="tmv-me-col-date"><?php esc_html_e('Event date', 'tmv-event-manager');?></th>
					<th class="tmv-me-col-status"><?php esc_html_e('Status', 'tmv-event-manager');?></th>
				</tr>
			</thead>

			<!-- Body -->
			<tbody>
				<?php foreach ($active_events as $event_group) : ?>
					<?php $rows = array_merge([$event_group['parent']], $event_group['children']);?>
					<?php foreach ($rows as $event) : ?>
						<?php if (empty($event)) {
							continue;
						}
				
						$event_id = (int) $event['id'];
						$status = (string) $event['status'];
						$is_contained = !empty($event['is_contained']);
						?>

						<!-- Row -->
						<tr class="<?php echo $is_contained ? 'tmv-me-contained' : '';?>">
							
							<!-- 1st column: Event title -->
							<td class="tmv-me-col-title">
								<div class="tmv-me-event-title-cell">

									<!-- Event title (+ link) -->
									<a
										class="tmv-me-event-title"
										href="<?php
										echo esc_url($event['view_url']);?>"
										<?php if ($status !== 'publish') : ?>
											target="_blank"
											rel="noopener"
										<?php endif; ?>
									>
										<?php echo esc_html($event['title']);?>
									</a>

									<!-- Actions -->
									<?php if (!empty($event['is_owned'])) : ?>
										<span class="tmv-me-actions">
											<?php if ($status !== 'trash') : ?>

												<!-- Edit action -->
												<a
													href="<?php
													echo esc_url($event['edit_url']);?>"
													class="tmv-me-action tmv-me-action--edit"
													aria-label="<?php echo esc_attr__('Edit event', 'tmv-event-manager');?>"
													data-tooltip="<?php echo esc_attr__('Edit', 'tmv-event-manager');?>"
												>
													<svg
														aria-hidden="true"
														viewBox="0 0 24 24"
														width="18"
														height="18"
													>
														<path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25z"></path>
														<path d="M20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"></path>
													</svg>
												</a>

												<!-- Delete action -->
												<a
													href="<?php
													echo esc_url($event['trash_url']);?>"
													class="tmv-me-action tmv-me-action--delete"
													aria-label="<?php echo esc_attr__('Delete event', 'tmv-event-manager');?>"
													data-tooltip="<?php echo esc_attr__('Delete', 'tmv-event-manager');?>
													onclick="return confirm('<?php echo esc_js(__('Are you sure you want to delete this event?', 'tmv-event-manager'));?>');"
												>
													<svg
														aria-hidden="true"
														viewBox="0 0 24 24"
														width="18"
														height="18"
													>
														<path d="M6 19a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V7H6v12z"></path>
														<path d="M8 4l1-1h6l1 1h4v2H4V4h4z"></path>
													</svg>
												</a>
											
											<?php else : ?>

												<!-- Restore action -->
												<a
													href="<?php
													echo esc_url($event['restore_url']);?>"
													class="tmv-me-action tmv-me-action--restore"
													aria-label="<?php echo esc_attr__('Restore event', 'tmv-event-manager');?>"
													data-tooltip="<?php echo esc_attr__('Restore', 'tmv-event-manager');?>
												>
													<svg
														aria-hidden="true"
														viewBox="0 0 24 24"
														width="18"
														height="18"
													>
														<path d="M12 5a7 7 0 1 1-6.32 4H3l4-4 4 4H8.1A5 5 0 1 0 12 7V5z"></path>
													</svg>
												</a>
											
											<?php endif; ?>
										</span>
									<?php endif; ?>
				
								</div>
							</td>

							<!-- 2nd column: Event date -->
							<td class="tmv-me-col-date">
								<?php echo wp_kses_post($event['date']);?>
							</td>

							<!-- 3rd column: Event status -->
							<td class="tmv-me-col-status">
								<div class="tmv-badges-stack">

									<!-- Status (Pending, Publish, Draft, Trash) -->
									<span class="tmv-badge tmv-badge--small tmv-status-badge tmv-status-badge--<?php echo esc_attr($status);?>">
										<?php echo esc_html(TMV_EM_My_Events::get_status_label($status));?>
									</span>

									<!-- Flag (Needs Corrections) -->
									<?php if ($event['flag_label'] !== '') : ?>
										<span class="tmv-badge tmv-badge--small tmv-badge--flag">
											<?php echo esc_html($event['flag_label']);?>
										</span>
									<?php endif; ?>
	
								</div>
							</td>
							
						</tr>
				
					<?php endforeach; ?>
				<?php endforeach; ?>
			</tbody>
	
		</table>
	</div>

<?php endif; ?>


<!------ DELETED EVENTS ------>
<h2><?php esc_html_e('Deleted Events', 'tmv-event-manager');?></h2>

<?php if (empty($trashed_events)) : ?>

	<p><?php esc_html_e('You have no deleted events.', 'tmv-event-manager');?></p>

<?php else : ?>

	<!---- DELETED EVENTS TABLE ---->
	<div class="tmv-me-table-wrapper">
		<table class="tmv-me-table">

			<!-- Header row -->
			<thead>
				<tr>
					<th class="tmv-me-col-title"><?php esc_html_e('Event title', 'tmv-event-manager');?></th>
					<th class="tmv-me-col-date"><?php esc_html_e('Event date', 'tmv-event-manager');?></th>
					<th class="tmv-me-col-status"><?php esc_html_e('Status', 'tmv-event-manager');?></th>
				</tr>
			</thead>

			<!-- Body -->
			<tbody>
				<?php foreach ($trashed_events as $event_group) : ?>
					<?php $rows = array_merge([$event_group['parent']], $event_group['children']);?>
					<?php foreach ($rows as $event) : ?>
						<?php if (empty($event)) {
							continue;
						}
				
						$event_id = (int) $event['id'];
						$status = (string) $event['status'];
						$is_contained = !empty($event['is_contained']);
						?>

						<!-- Row -->
						<tr class="<?php echo $is_contained ? 'tmv-me-contained' : '';?>">
							
							<!-- 1st column: Event title -->
							<td class="tmv-me-col-title">
								<div class="tmv-me-event-title-cell">

									<!-- Event title (+ link) -->
									<a
										class="tmv-me-event-title"
										href="<?php
										echo esc_url($event['view_url']);?>"
										<?php if ($status !== 'publish') : ?>
											target="_blank"
											rel="noopener"
										<?php endif; ?>
									>
										<?php echo esc_html($event['title']);?>
									</a>

									<!-- Actions -->
									<?php if (!empty($event['is_owned'])) : ?>
										<span class="tmv-me-actions">
											<?php if ($status !== 'trash') : ?>

												<!-- Edit action -->
												<a
													href="<?php
													echo esc_url($event['edit_url']);?>"
													class="tmv-me-action tmv-me-action--edit"
													aria-label="<?php echo esc_attr__('Edit event', 'tmv-event-manager');?>"
													data-tooltip="<?php echo esc_attr__('Edit', 'tmv-event-manager');?>
												>
													<svg
														aria-hidden="true"
														viewBox="0 0 24 24"
														width="18"
														height="18"
													>
														<path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25z"></path>
														<path d="M20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"></path>
													</svg>
												</a>

												<!-- Delete action -->
												<a
													href="<?php
													echo esc_url($event['trash_url']);?>"
													class="tmv-me-action tmv-me-action--delete"
													aria-label="<?php echo esc_attr__('Delete event', 'tmv-event-manager');?>"
													data-tooltip="<?php echo esc_attr__('Delete', 'tmv-event-manager');?>
													onclick="return confirm('<?php echo esc_js(__('Are you sure you want to delete this event?', 'tmv-event-manager'));?>');"
												>
													<svg
														aria-hidden="true"
														viewBox="0 0 24 24"
														width="18"
														height="18"
													>
														<path d="M6 19a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V7H6v12z"></path>
														<path d="M8 4l1-1h6l1 1h4v2H4V4h4z"></path>
													</svg>
												</a>
											
											<?php else : ?>

												<!-- Restore action -->
												<a
													href="<?php
													echo esc_url($event['restore_url']);?>"
													class="tmv-me-action tmv-me-action--restore"
													aria-label="<?php echo esc_attr__('Restore event', 'tmv-event-manager');?>"
													data-tooltip="<?php echo esc_attr__('Restore', 'tmv-event-manager');?>
												>
													<svg
														aria-hidden="true"
														viewBox="0 0 24 24"
														width="18"
														height="18"
													>
														<path d="M12 5a7 7 0 1 1-6.32 4H3l4-4 4 4H8.1A5 5 0 1 0 12 7V5z"></path>
													</svg>
												</a>
											
											<?php endif; ?>
										</span>
									<?php endif; ?>
				
								</div>
							</td>

							<!-- 2nd column: Event date -->
							<td class="tmv-me-col-date">
								<?php echo wp_kses_post($event['date']);?>
							</td>

							<!-- 3rd column: Event status -->
							<td class="tmv-me-col-status">
								<div class="tmv-badges-stack">

									<!-- Status (Pending, Publish, Draft, Trash) -->
									<span class="tmv-badge tmv-badge--small tmv-status-badge tmv-status-badge--<?php echo esc_attr($status);?>">
										<?php echo esc_html(TMV_EM_My_Events::get_status_label($status));?>
									</span>

									<!-- Flag (Needs Corrections) -->
									<?php if ($event['flag_label'] !== '') : ?>
										<span class="tmv-badge tmv-badge--small tmv-badge--flag">
											<?php echo esc_html($event['flag_label']);?>
										</span>
									<?php endif; ?>
	
								</div>
							</td>
							
						</tr>
				
					<?php endforeach; ?>
				<?php endforeach; ?>
			</tbody>
			
		</table>
	</div>

<?php endif; ?>
