<?php
/**
 * Mobile dropdown navigation for SeoMila tab groups.
 *
 * @package SeoMila
 *
 * @var string                                             $seomila_dropdown_active Active tab slug.
 * @var array<string, array{label: string, icon: string}>  $seomila_dropdown_items  Tab definitions keyed by page slug.
 */

use SeoMila\Admin\Components;

defined( 'ABSPATH' ) || exit;

$seomila_dropdown_items  = isset( $seomila_dropdown_items ) && is_array( $seomila_dropdown_items ) ? $seomila_dropdown_items : array();
$seomila_dropdown_active = isset( $seomila_dropdown_active ) ? (string) $seomila_dropdown_active : '';

if ( array() === $seomila_dropdown_items ) {
	return;
}

$seomila_dropdown_active_slug = isset( $seomila_dropdown_items[ $seomila_dropdown_active ] ) ? $seomila_dropdown_active : (string) array_key_first( $seomila_dropdown_items );
$seomila_dropdown_current     = $seomila_dropdown_items[ $seomila_dropdown_active_slug ];
$seomila_dropdown_icon        = (string) ( $seomila_dropdown_current['icon'] ?? 'info' );
$seomila_dropdown_label       = (string) ( $seomila_dropdown_current['label'] ?? '' );
?>
<details class="seomila-tab-dropdown">
	<summary class="seomila-tab-dropdown__toggle">
		<span class="seomila-tab-dropdown__current">
			<?php echo Components::icon( $seomila_dropdown_icon, 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
			<span><?php echo esc_html( $seomila_dropdown_label ); ?></span>
		</span>
		<?php echo Components::icon( 'chevron', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
	</summary>
	<nav class="seomila-tab-dropdown__menu" aria-label="<?php echo esc_attr__( 'SeoMila', 'seomila' ); ?>">
		<ul class="seomila-tab-dropdown__list">
			<?php foreach ( $seomila_dropdown_items as $seomila_item_slug => $seomila_item ) : ?>
				<li>
					<a
						class="seomila-tab-dropdown__item<?php echo $seomila_item_slug === $seomila_dropdown_active_slug ? ' is-active' : ''; ?>"
						href="<?php echo esc_url( admin_url( 'admin.php?page=' . $seomila_item_slug ) ); ?>"
						<?php echo $seomila_item_slug === $seomila_dropdown_active_slug ? ' aria-current="page"' : ''; ?>
					>
						<?php echo Components::icon( (string) ( $seomila_item['icon'] ?? 'info' ), 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
						<span><?php echo esc_html( (string) ( $seomila_item['label'] ?? '' ) ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
</details>
