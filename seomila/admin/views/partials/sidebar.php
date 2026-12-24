<?php
/**
 * SeoMila admin sidebar.
 *
 * @package SeoMila
 */

use SeoMila\Admin\Components;
use SeoMila\AiSearch\Llms\LlmsTxt;
use SeoMila\Core\Settings;

defined( 'ABSPATH' ) || exit;

$seomila_side_settings = Settings::all();
$seomila_side_mode     = \SeoMila\Core\Value::string( $seomila_side_settings['output_mode'] ?? 'compatibility' );

if ( 'active' === $seomila_side_mode ) {
	$seomila_side_mode_label = __( 'Active', 'seomila' );
	$seomila_side_mode_state = 'good';
} elseif ( 'disabled' === $seomila_side_mode ) {
	$seomila_side_mode_label = __( 'Disabled', 'seomila' );
	$seomila_side_mode_state = 'off';
} else {
	$seomila_side_mode_label = __( 'Compatibility', 'seomila' );
	$seomila_side_mode_state = 'warn';
}

$seomila_side_indexable = (bool) get_option( 'blog_public' );
$seomila_side_llms      = LlmsTxt::isEnabled();

$seomila_side_links = array(
	array(
		'label' => __( 'Overview', 'seomila' ),
		'slug'  => 'seomila',
		'icon'  => 'overview',
	),
	array(
		'label' => __( 'Content SEO', 'seomila' ),
		'slug'  => 'seomila-content-seo',
		'icon'  => 'content',
	),
	array(
		'label' => __( 'Social & Schema', 'seomila' ),
		'slug'  => 'seomila-social-schema',
		'icon'  => 'share',
	),
	array(
		'label' => __( 'AI Search', 'seomila' ),
		'slug'  => 'seomila-ai',
		'icon'  => 'ai',
	),
	array(
		'label' => __( 'Redirects', 'seomila' ),
		'slug'  => 'seomila-redirects',
		'icon'  => 'redirects',
	),
	array(
		'label' => __( 'Settings', 'seomila' ),
		'slug'  => 'seomila-settings',
		'icon'  => 'settings',
	),
	array(
		'label' => __( 'Help', 'seomila' ),
		'slug'  => 'seomila-help',
		'icon'  => 'help',
	),
	array(
		'label' => __( 'About', 'seomila' ),
		'slug'  => 'seomila-about',
		'icon'  => 'info',
	),
	array(
		'label'    => 'Artcentar.org',
		'url'      => 'https://artcentar.org',
		'icon'     => 'shield',
		'external' => true,
	),
);
?>
<details class="seomila-side-card seomila-side-card--collapsible" open>
	<summary class="seomila-side-card__title seomila-side-card__toggle">
		<?php echo Components::icon( 'wrench', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
		<span><?php echo esc_html__( 'Quick links', 'seomila' ); ?></span>
		<span class="seomila-side-card__chevron" aria-hidden="true">
			<?php echo Components::icon( 'chevron', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
		</span>
	</summary>
	<ul class="seomila-side-links">
		<?php foreach ( $seomila_side_links as $seomila_side_link ) : ?>
			<?php
			$seomila_side_link_href     = isset( $seomila_side_link['url'] )
				? (string) $seomila_side_link['url']
				: admin_url( 'admin.php?page=' . $seomila_side_link['slug'] );
			$seomila_side_link_external = ! empty( $seomila_side_link['external'] );
			?>
			<li>
				<a
					href="<?php echo esc_url( $seomila_side_link_href ); ?>"
					<?php if ( $seomila_side_link_external ) : ?>
						target="_blank" rel="noopener noreferrer"
					<?php endif; ?>
				>
					<?php echo Components::icon( $seomila_side_link['icon'], 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
					<span><?php echo esc_html( $seomila_side_link['label'] ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</details>

<div class="seomila-side-card">
	<h2 class="seomila-side-card__title">
		<?php echo Components::icon( 'help', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
		<span><?php echo esc_html__( 'Help and information', 'seomila' ); ?></span>
	</h2>
	<p class="seomila-side-text">
		<?php echo esc_html__( 'A practical guide for beginners: set up SeoMila, edit SEO fields and import an SEO JSON file.', 'seomila' ); ?>
	</p>
	<a class="seomila-btn seomila-btn--primary seomila-btn--full" href="<?php echo esc_url( admin_url( 'admin.php?page=seomila-help' ) ); ?>">
		<?php echo Components::icon( 'book', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
		<span><?php echo esc_html__( 'Help page', 'seomila' ); ?></span>
	</a>
</div>

<div class="seomila-side-card">
	<h2 class="seomila-side-card__title">
		<?php echo Components::icon( 'shield', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
		<span><?php echo esc_html__( 'Status', 'seomila' ); ?></span>
	</h2>
	<ul class="seomila-side-status">
		<li class="seomila-side-status__item seomila-side-status__item--<?php echo esc_attr( $seomila_side_mode_state ); ?>">
			<span class="seomila-side-status__dot" aria-hidden="true"></span>
			<span><?php echo esc_html( sprintf( /* translators: %s: output mode. */ __( 'Output: %s', 'seomila' ), $seomila_side_mode_label ) ); ?></span>
		</li>
		<li class="seomila-side-status__item seomila-side-status__item--<?php echo esc_attr( $seomila_side_indexable ? 'good' : 'critical' ); ?>">
			<span class="seomila-side-status__dot" aria-hidden="true"></span>
			<span><?php echo esc_html( $seomila_side_indexable ? __( 'Indexing allowed', 'seomila' ) : __( 'Indexing discouraged', 'seomila' ) ); ?></span>
		</li>
		<li class="seomila-side-status__item seomila-side-status__item--<?php echo esc_attr( $seomila_side_llms ? 'good' : 'off' ); ?>">
			<span class="seomila-side-status__dot" aria-hidden="true"></span>
			<span><?php echo esc_html( $seomila_side_llms ? __( 'llms.txt enabled', 'seomila' ) : __( 'llms.txt disabled', 'seomila' ) ); ?></span>
		</li>
	</ul>
	<a class="seomila-btn seomila-btn--dark seomila-btn--full" href="<?php echo esc_url( admin_url( 'admin.php?page=seomila-settings' ) ); ?>">
		<?php echo Components::icon( 'settings', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
		<span><?php echo esc_html__( 'Open settings', 'seomila' ); ?></span>
	</a>
</div>
