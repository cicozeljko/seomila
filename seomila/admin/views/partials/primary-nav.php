<?php
/**
 * Primary SeoMila pill navigation.
 *
 * @package SeoMila
 */

use SeoMila\Admin\Components;

defined( 'ABSPATH' ) || exit;

$seomila_nav_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'seomila'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current screen detection.

if ( isset( $seomila_active_nav ) && '' !== \SeoMila\Core\Value::string( $seomila_active_nav ) ) {
	$seomila_nav_active = \SeoMila\Core\Value::string( $seomila_active_nav );
} elseif ( 0 === strpos( $seomila_nav_page, 'seomila-ai' ) ) {
	$seomila_nav_active = 'seomila-ai';
} elseif ( 0 === strpos( $seomila_nav_page, 'seomila-redirects' ) ) {
	$seomila_nav_active = 'seomila-redirects';
} else {
	$seomila_nav_active = $seomila_nav_page;
}

$seomila_nav_items = array(
	'seomila'               => array(
		'label' => __( 'Overview', 'seomila' ),
		'icon'  => 'overview',
	),
	'seomila-content-seo'   => array(
		'label' => __( 'Content SEO', 'seomila' ),
		'icon'  => 'content',
	),
	'seomila-social-schema' => array(
		'label' => __( 'Social & Schema', 'seomila' ),
		'icon'  => 'share',
	),
	'seomila-ai'            => array(
		'label' => __( 'AI Search', 'seomila' ),
		'icon'  => 'ai',
	),
	'seomila-redirects'     => array(
		'label' => __( 'Redirects', 'seomila' ),
		'icon'  => 'redirects',
	),
	'seomila-settings'      => array(
		'label' => __( 'Settings', 'seomila' ),
		'icon'  => 'settings',
	),
);
?>
<nav class="seomila-tabs seomila-tabs--primary" aria-label="<?php echo esc_attr__( 'SeoMila', 'seomila' ); ?>">
	<?php foreach ( $seomila_nav_items as $seomila_nav_slug => $seomila_nav_item ) : ?>
		<a
			class="seomila-tab<?php echo $seomila_nav_slug === $seomila_nav_active ? ' is-active' : ''; ?>"
			href="<?php echo esc_url( admin_url( 'admin.php?page=' . $seomila_nav_slug ) ); ?>"
			<?php echo $seomila_nav_slug === $seomila_nav_active ? ' aria-current="page"' : ''; ?>
		>
			<?php echo Components::icon( $seomila_nav_item['icon'], 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
			<span><?php echo esc_html( $seomila_nav_item['label'] ); ?></span>
		</a>
	<?php endforeach; ?>
</nav>
<?php
$seomila_dropdown_items  = $seomila_nav_items;
$seomila_dropdown_active = $seomila_nav_active;
include SEOMILA_DIR . 'admin/views/partials/tab-dropdown.php';
?>
