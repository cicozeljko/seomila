<?php
/**
 * Content SEO settings view.
 *
 * @package SeoMila
 */

use SeoMila\Admin\Components;

defined( 'ABSPATH' ) || exit;

$seomila_enabled_types = (array) SeoMila\Core\Settings::get( 'enabled_post_types', array() );
$seomila_public_types  = SeoMila\Security\Sanitization::publicPostTypes();
$seomila_sitemap_types = (array) SeoMila\Core\Settings::get( 'sitemap_post_types', array() );

$seomila_settings_header = array(
	'title'       => __( 'Content SEO', 'seomila' ),
	'description' => __( 'Titles, descriptions, content types, taxonomy terms and the sitemap. Edit SEO fields on each post, page, product or term screen.', 'seomila' ),
	'badges'      => array(
		array(
			'label' => sprintf(
				/* translators: %1$d: enabled types, %2$d: public types. */
				__( '%1$d of %2$d post types', 'seomila' ),
				count( $seomila_enabled_types ),
				count( $seomila_public_types )
			),
			'state' => array() === $seomila_enabled_types ? 'warn' : 'good',
		),
		array(
			'label' => sprintf(
				/* translators: %d: sitemap post types. */
				__( '%d sitemap types', 'seomila' ),
				count( $seomila_sitemap_types )
			),
			'state' => array() === $seomila_sitemap_types ? 'warn' : 'info',
		),
	),
);

include SEOMILA_DIR . 'admin/views/partials/settings-header.php';
?>
<div class="seomila-layout">
	<main class="seomila-main">
		<?php include SEOMILA_DIR . 'admin/views/partials/primary-nav.php'; ?>

		<div class="seomila-hint">
			<span class="seomila-hint__icon"><?php echo Components::icon( 'info', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?></span>
			<p><?php echo esc_html__( 'Values are validated and sanitized on save.', 'seomila' ); ?></p>
		</div>

		<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post" class="seomila-form seomila-settings-form" data-seomila-settings-form>
			<?php include SEOMILA_DIR . 'admin/views/partials/saved-notice.php'; ?>
			<?php settings_fields( \SeoMila\Core\Settings::GROUP ); ?>
			<?php \SeoMila\Admin\SettingsPages::renderSections( \SeoMila\Admin\SettingsPages::PAGE_CONTENT_SEO ); ?>
			<div class="seomila-actions-bar">
				<?php submit_button( __( 'Save changes', 'seomila' ), 'primary', 'submit', false ); ?>
			</div>
		</form>

		<p class="seomila-footer">
			<?php
			printf(
				/* translators: %s: Help page link. */
				esc_html__( 'Need a walkthrough? Open the %s.', 'seomila' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=seomila-help' ) ) . '">' . esc_html__( 'Help page', 'seomila' ) . '</a>'
			);
			?>
		</p>
	</main>
	<aside class="seomila-sidebar">
		<?php include SEOMILA_DIR . 'admin/views/partials/sidebar.php'; ?>
	</aside>
</div>
