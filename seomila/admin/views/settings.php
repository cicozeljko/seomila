<?php
/**
 * Global settings view.
 *
 * @package SeoMila
 */

use SeoMila\Admin\Components;

defined( 'ABSPATH' ) || exit;

$seomila_preserve = (bool) SeoMila\Core\Settings::get( 'preserve_data_on_uninstall', true );
$seomila_mode     = \SeoMila\Core\Value::string( SeoMila\Core\Settings::get( 'output_mode', 'compatibility' ) );

$seomila_settings_header = array(
	'title'       => __( 'Settings', 'seomila' ),
	'description' => __( 'Output compatibility, data retention, performance information and links to the About and Help pages.', 'seomila' ),
	'badges'      => array(
		array(
			'label' => 'active' === $seomila_mode ? __( 'Output: Active', 'seomila' ) : ( 'disabled' === $seomila_mode ? __( 'Output: Disabled', 'seomila' ) : __( 'Output: Compatibility', 'seomila' ) ),
			'state' => 'active' === $seomila_mode ? 'good' : ( 'disabled' === $seomila_mode ? 'off' : 'warn' ),
		),
		array(
			'label' => $seomila_preserve ? __( 'Data kept on deactivate or uninstall', 'seomila' ) : __( 'Data removed on deactivate or uninstall', 'seomila' ),
			'state' => $seomila_preserve ? 'good' : 'warn',
		),
	),
);

include SEOMILA_DIR . 'admin/views/partials/settings-header.php';
?>
<div class="seomila-layout">
	<main class="seomila-main">
		<?php include SEOMILA_DIR . 'admin/views/partials/primary-nav.php'; ?>

		<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post" class="seomila-form seomila-settings-form" data-seomila-settings-form>
			<?php include SEOMILA_DIR . 'admin/views/partials/saved-notice.php'; ?>
			<?php settings_fields( \SeoMila\Core\Settings::GROUP ); ?>
			<?php \SeoMila\Admin\SettingsPages::renderSections( \SeoMila\Admin\SettingsPages::PAGE_SETTINGS ); ?>
			<div class="seomila-actions-bar">
				<?php submit_button( __( 'Save changes', 'seomila' ), 'primary', 'submit', false ); ?>
				<span class="seomila-muted"><?php echo esc_html__( 'Deactivation or uninstall removes only SeoMila data when removal is enabled.', 'seomila' ); ?></span>
			</div>
		</form>

		<div class="seomila-card seomila-card--wide seomila-settings-links">
			<div class="seomila-card__header">
				<h2><span class="seomila-card__icon"><?php echo Components::icon( 'help', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?></span><?php echo esc_html__( 'Help and information', 'seomila' ); ?></h2>
			</div>
			<ul class="seomila-list seomila-link-list">
				<li>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=seomila-setup' ) ); ?>">
						<?php echo Components::icon( 'settings', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
						<span><?php echo esc_html__( 'Setup wizard', 'seomila' ); ?></span>
					</a>
				</li>
				<li>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=seomila-help' ) ); ?>">
						<?php echo Components::icon( 'book', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
						<span><?php echo esc_html__( 'Help - beginner guide, JSON import and troubleshooting', 'seomila' ); ?></span>
					</a>
				</li>
				<li>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=seomila-about' ) ); ?>">
						<?php echo Components::icon( 'info', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
						<span><?php echo esc_html__( 'About SeoMila', 'seomila' ); ?></span>
					</a>
				</li>
			</ul>
		</div>
	</main>
	<aside class="seomila-sidebar">
		<?php include SEOMILA_DIR . 'admin/views/partials/sidebar.php'; ?>
	</aside>
</div>
