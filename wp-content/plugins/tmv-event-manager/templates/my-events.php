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
						<th>Event title</th>
						<th>Event date</th>
						<th>Status</th>
						<th>Format</th>
						<th>Actions</th>
					</tr>
				</thead>

				<tbody>
					<?php while ($active_events->have_posts()) : ?>
						<?php
						$active_events->the_post();

						$event_id = get_the_ID();
						$status = get_post_status($event_id);
						?>

						<tr class="tmv-my-events-row tmv-my-events-row--<?php echo esc_attr($status); ?>">
							<td>
								<strong><?php echo esc_html(get_the_title($event_id)); ?></strong>
							</td>

							<td>
								<?php echo wp_kses_post(TMV_EM_My_Events::get_event_datetime($event_id)); ?>
							</td>

							<td>
								<span class="tmv-status-badge tmv-status-badge--<?php echo esc_attr($status); ?>">
									<?php echo esc_html(TMV_EM_My_Events::get_status_label($status)); ?>
								</span>
							</td>

							<td>
								<?php echo esc_html(TMV_EM_My_Events::get_event_format($event_id)); ?>
							</td>

							<td>
								<a
									href="<?php echo esc_url(TMV_EM_My_Events::get_edit_url($event_id)); ?>"
									class="tmv-my-events-action tmv-my-events-action--edit"
								>
									Edit
								</a>

								<span class="tmv-my-events-actions-separator">|</span>

								<a
									href="<?php echo esc_url(TMV_EM_My_Events::get_trash_url($event_id)); ?>"
									class="tmv-my-events-action tmv-my-events-action--delete"
									onclick="return confirm('Are you sure you want to delete this event?');"
								>
									Delete
								</a>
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
						<th>Event title</th>
						<th>Event date</th>
						<th>Format</th>
						<th>Actions</th>
					</tr>
				</thead>

				<tbody>
					<?php while ($trashed_events->have_posts()) : ?>
						<?php
						$trashed_events->the_post();

						$event_id = get_the_ID();
						?>

						<tr class="tmv-my-events-row tmv-my-events-row--trash">
							<td>
								<strong><?php echo esc_html(get_the_title($event_id)); ?></strong>
							</td>

							<td>
								<?php echo wp_kses_post(TMV_EM_My_Events::get_event_datetime($event_id)); ?>
							</td>

							<td>
								<?php echo esc_html(TMV_EM_My_Events::get_event_format($event_id)); ?>
							</td>

							<td>
								<a
									href="<?php echo esc_url(TMV_EM_My_Events::get_restore_url($event_id)); ?>"
									class="tmv-my-events-action tmv-my-events-action--restore"
								>
									Restore
								</a>
							</td>
						</tr>

					<?php endwhile; ?>
				</tbody>
			</table>
		</div>

	<?php endif; ?>

</div>
