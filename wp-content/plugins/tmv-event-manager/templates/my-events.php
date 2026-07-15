<?php

if (!defined('ABSPATH')) {
	exit;
}

?>

<div class="tmv-my-events">

	<h2>Active Events</h2>

	<?php if (!$active_events->have_posts()) : ?>

		<p>You have no active events.</p>

	<?php else : ?>

		<div class="tmv-my-events-table-wrapper">
			<table class="tmv-my-events-table">
				<thead>
					<tr>
						<th class="tmv-col-title">Event title</th>
						<th class="tmv-col-date">Event date</th>
						<th class="tmv-col-status">Status</th>
					</tr>
				</thead>

				<tbody>
					<?php while ($active_events->have_posts()) : ?>
						<?php
						$active_events->the_post();

						$event_id = get_the_ID();
						$status = get_post_status($event_id);
						$view_url = TMV_EM_My_Events::get_event_view_url($event_id);
						?>

						<tr class="tmv-my-events-row tmv-my-events-row--<?php echo esc_attr($status); ?>">
							<td class="tmv-col-title">
								<div class="tmv-event-title-cell">
									<?php if ($view_url !== '') : ?>
										<a
											class="tmv-event-title"
											href="<?php echo esc_url($view_url); ?>"
											<?php if ($status !== 'publish') : ?>
												target="_blank"
												rel="noopener"
											<?php endif; ?>
										>
											<?php echo esc_html(get_the_title($event_id)); ?>
										</a>
									<?php else : ?>
										<span class="tmv-event-title">
											<?php echo esc_html(get_the_title($event_id)); ?>
										</span>
									<?php endif; ?>
							
									<span class="tmv-my-events-actions">
										<a
											href="<?php echo esc_url(TMV_EM_My_Events::get_edit_url($event_id)); ?>"
											class="tmv-my-events-action tmv-my-events-action--edit"
											aria-label="Edit event"
											data-tooltip="Edit"
										>
											<svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18">
												<path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25z"></path>
												<path d="M20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"></path>
											</svg>
										</a>
							
										<a
											href="<?php echo esc_url(TMV_EM_My_Events::get_trash_url($event_id)); ?>"
											class="tmv-my-events-action tmv-my-events-action--delete"
											aria-label="Delete event"
											data-tooltip="Delete"
											onclick="return confirm('Are you sure you want to delete this event?');"
										>
											<svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18">
												<path d="M6 19a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V7H6v12z"></path>
												<path d="M8 4l1-1h6l1 1h4v2H4V4h4z"></path>
											</svg>
										</a>
									</span>
								</div>
							</td>

							<td class="tmv-col-date">
								<?php echo wp_kses_post(TMV_EM_My_Events::get_event_date($event_id)); ?>
							</td>

							<td class="tmv-col-status">
								<?php
								$flag_label = TMV_EM_My_Events::get_frontend_editorial_flag_label($event_id);
								?>
							
								<div class="tmv-status-stack">
									<span class="tmv-status-badge tmv-status-badge--<?php echo esc_attr($status); ?>">
										<?php echo esc_html(TMV_EM_My_Events::get_status_label((string) $status)); ?>
									</span>
							
									<?php if ($flag_label !== '') : ?>
										<span class="tmv-event-flag tmv-event-flag-needs-correction">
											<?php echo esc_html($flag_label); ?>
										</span>
									<?php endif; ?>
								</div>
							</td>
						</tr>

					<?php endwhile; ?>
				</tbody>
			</table>
		</div>

	<?php endif; ?>


	<h2>Deleted Events</h2>

	<?php if (!$trashed_events->have_posts()) : ?>

		<p>You have no deleted events.</p>

	<?php else : ?>

		<div class="tmv-my-events-table-wrapper">
			<table class="tmv-my-events-table tmv-my-events-table--deleted">
				<thead>
					<tr>
						<th class="tmv-col-title">Event title</th>
						<th class="tmv-col-date">Event date</th>
						<th class="tmv-col-status">Status</th>
					</tr>
				</thead>

				<tbody>
					<?php while ($trashed_events->have_posts()) : ?>
						<?php
						$trashed_events->the_post();

						$event_id = get_the_ID();
						$status = get_post_status($event_id);
						$view_url = TMV_EM_My_Events::get_event_view_url($event_id);
						?>

						<tr class="tmv-my-events-row tmv-my-events-row--trash">
							<td class="tmv-col-title">
								<div class="tmv-event-title-cell">
									<?php if ($view_url !== '') : ?>
										<a
											class="tmv-event-title"
											href="<?php echo esc_url($view_url); ?>"
											target="_blank"
											rel="noopener"
										>
											<?php echo esc_html(get_the_title($event_id)); ?>
										</a>
									<?php else : ?>
										<span class="tmv-event-title">
											<?php echo esc_html(get_the_title($event_id)); ?>
										</span>
									<?php endif; ?>
							
									<span class="tmv-my-events-actions">
										<a
											href="<?php echo esc_url(TMV_EM_My_Events::get_restore_url($event_id)); ?>"
											class="tmv-my-events-action tmv-my-events-action--restore"
											aria-label="Restore event"
											data-tooltip="Restore"
										>
											<svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18">
												<path d="M12 5a7 7 0 1 1-6.32 4H3l4-4 4 4H8.1A5 5 0 1 0 12 7V5z"></path>
											</svg>
										</a>
									</span>
								</div>
							</td>

							<td class="tmv-col-date">
								<?php echo wp_kses_post(TMV_EM_My_Events::get_event_date($event_id)); ?>
							</td>

							<td class="tmv-col-status">
								<span class="tmv-status-badge tmv-status-badge--<?php echo esc_attr($status); ?>">
									<?php echo esc_html(TMV_EM_My_Events::get_status_label($status)); ?>
								</span>
							</td>
						</tr>

					<?php endwhile; ?>
				</tbody>
			</table>
		</div>

	<?php endif; ?>

</div>
