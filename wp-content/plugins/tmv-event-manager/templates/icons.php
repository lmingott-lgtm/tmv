<?php

if (!defined('ABSPATH')) {
	exit;
}
?>


<!-- ===============================================
     TEMPLATE: "EDIT", "DELETE", "RESTORE" ICONS
================================================ -->

<?php

/* RENDERS THE "EDIT" ICON */
function tmv_em_render_icon_edit(int $size = 18): void {
	printf(
		'<svg aria-hidden="true" viewBox="0 0 24 24" width="%1$d" height="%1$d">'
		. '<path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25z"></path>'
		. '<path d="M20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"></path>'
		. '</svg>',
		absint($size)
	);
}


/* RENDERS THE "DELETE" ICON */
function tmv_em_render_icon_delete(int $size = 18): void {
	printf(
		'<svg aria-hidden="true" viewBox="0 0 24 24" width="%1$d" height="%1$d">'
		. '<path d="M6 19a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V7H6v12z"></path>'
		. '<path d="M8 4l1-1h6l1 1h4v2H4V4h4z"></path>'
		. '</svg>',
		absint($size)
	);
}


/* RENDERS THE "RESTORE" ICON */
function tmv_em_render_icon_restore(int $size = 18): void {
	printf(
		'<svg aria-hidden="true" viewBox="0 0 24 24" width="%1$d" height="%1$d">'
		. '<path d="M12 5a7 7 0 1 1-6.32 4H3l4-4 4 4H8.1A5 5 0 1 0 12 7V5z"></path>'
		. '</svg>',
		absint($size)
	);
}
