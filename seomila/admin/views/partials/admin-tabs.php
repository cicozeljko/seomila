<?php
/**
 * Tab navigation for grouped SeoMila pages.
 *
 * @package SeoMila
 */

use SeoMila\Admin\Components;

defined( 'ABSPATH' ) || exit;

$seomila_tabs   = isset( $seomila_admin_tabs ) && is_array( $seomila_admin_tabs ) ? \SeoMila\Core\Value::stringMap( $seomila_admin_tabs ) : array();
$seomila_active = isset( $seomila_admin_active ) ? \SeoMila\Core\Value::string( $seomila_admin_active ) : '';

if ( array() === $seomila_tabs ) {
	return;
}

$seomila_tab_icons = array(
	'seomila-ai'                      => 'gauge',
	'seomila-ai-crawlers'             => 'robot',
	'seomila-ai-content'              => 'content',
	'seomila-ai-answers'              => 'help',
	'seomila-ai-entities'             => 'layers',
	'seomila-ai-sources'              => 'link',
	'seomila-ai-schema'               => 'schema',
	'seomila-ai-llms'                 => 'file',
	'seomila-ai-visibility'           => 'eye',
	'seomila-ai-recommendations'      => 'check',
	'seomila-redirects'               => 'redirects',
	'seomila-redirects-404-log'       => 'search',
	'seomila-redirects-import-export' => 'file',
	'seomila-redirects-settings'      => 'settings',
);
?>
<nav class="seomila-tabs seomila-tabs--secondary" aria-label="<?php echo esc_attr__( 'SeoMila', 'seomila' ); ?>">
	<?php foreach ( $seomila_tabs as $seomila_slug => $seomila_label ) : ?>
		<a
			class="seomila-tab<?php echo $seomila_slug === $seomila_active ? ' is-active' : ''; ?>"
			href="<?php echo esc_url( admin_url( 'admin.php?page=' . $seomila_slug ) ); ?>"
			<?php echo $seomila_slug === $seomila_active ? ' aria-current="page"' : ''; ?>
		>
			<?php echo Components::icon( $seomila_tab_icons[ $seomila_slug ] ?? 'ai', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
			<span><?php echo esc_html( $seomila_label ); ?></span>
		</a>
	<?php endforeach; ?>
</nav>
<?php
$seomila_dropdown_items = array();

foreach ( $seomila_tabs as $seomila_slug => $seomila_label ) {
	$seomila_dropdown_items[ $seomila_slug ] = array(
		'label' => (string) $seomila_label,
		'icon'  => $seomila_tab_icons[ $seomila_slug ] ?? 'ai',
	);
}

$seomila_dropdown_active = $seomila_active;
include SEOMILA_DIR . 'admin/views/partials/tab-dropdown.php';
?>
