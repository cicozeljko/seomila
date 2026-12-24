<?php
/**
 * Social and Schema settings view.
 *
 * @package SeoMila
 */

use SeoMila\Admin\Components;

defined( 'ABSPATH' ) || exit;

$seomila_identity = \SeoMila\Core\Value::string( SeoMila\Core\Settings::get( 'identity_type', 'organization' ) );
$seomila_nodes    = array(
	'organization' => (bool) SeoMila\Core\Settings::get( 'schema_organization', true ),
	'website'      => (bool) SeoMila\Core\Settings::get( 'schema_website', true ),
	'article'      => (bool) SeoMila\Core\Settings::get( 'schema_article', true ),
	'breadcrumb'   => (bool) SeoMila\Core\Settings::get( 'schema_breadcrumb', true ),
);

$seomila_settings_header = array(
	'title'       => __( 'Social & Schema', 'seomila' ),
	'description' => __( 'Default social image and the structured data identity and nodes included in the JSON-LD graph. Only real site data is emitted.', 'seomila' ),
	'badges'      => array(
		array(
			'label' => 'person' === $seomila_identity ? __( 'Identity: Person', 'seomila' ) : __( 'Identity: Organization', 'seomila' ),
			'state' => 'info',
		),
		array(
			'label' => sprintf(
				/* translators: %d: enabled schema nodes. */
				__( '%d nodes enabled', 'seomila' ),
				count( array_filter( $seomila_nodes ) )
			),
			'state' => array() === array_filter( $seomila_nodes ) ? 'warn' : 'good',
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
			<p><?php echo esc_html__( 'Empty fields are omitted from the graph, never invented.', 'seomila' ); ?></p>
		</div>

		<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post" class="seomila-form seomila-settings-form" data-seomila-settings-form>
			<?php include SEOMILA_DIR . 'admin/views/partials/saved-notice.php'; ?>
			<?php settings_fields( \SeoMila\Core\Settings::GROUP ); ?>
			<?php \SeoMila\Admin\SettingsPages::renderSections( \SeoMila\Admin\SettingsPages::PAGE_SOCIAL_SCHEMA ); ?>
			<div class="seomila-actions-bar">
				<?php submit_button( __( 'Save changes', 'seomila' ), 'primary', 'submit', false ); ?>
			</div>
		</form>
	</main>
	<aside class="seomila-sidebar">
		<?php include SEOMILA_DIR . 'admin/views/partials/sidebar.php'; ?>
	</aside>
</div>
