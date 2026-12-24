<?php
/**
 * Shared progress dialog and toast container for the admin app.
 *
 * @package SeoMila
 */

defined( 'ABSPATH' ) || exit;
?>
<dialog class="seomila-dialog seomila-dialog--progress" id="seomila-progress-dialog" aria-live="polite" aria-labelledby="seomila-progress-text">
	<div class="seomila-dialog__card">
		<div class="seomila-loader">
			<span class="seomila-spinner seomila-spinner--lg" aria-hidden="true"></span>
			<p class="seomila-loader__text" id="seomila-progress-text"></p>
		</div>
	</div>
</dialog>

<div class="seomila-toasts" id="seomila-toasts" aria-live="polite" aria-atomic="false"></div>
