<?php
/**
 * Saved settings notice.
 *
 * WordPress redirects back to the referring settings page with
 * settings-updated=true after a successful options.php save. The notice uses
 * the SeoMila alert component (not a core `.notice` element) so WordPress
 * admin JavaScript does not relocate it after page load and it stays in one
 * fixed place inside the settings card.
 *
 * @package SeoMila
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only display of the settings-updated flag; value is normalized before sanitization.
$seomila_updated = isset( $_GET['settings-updated'] ) ? sanitize_text_field( \SeoMila\Core\Value::string( wp_unslash( $_GET['settings-updated'] ) ) ) : '';

if ( 'true' === $seomila_updated ) {
	echo \SeoMila\Admin\Components::notice( __( 'Settings saved.', 'seomila' ), 'success' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup.
}
