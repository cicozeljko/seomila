<?php
/**
 * Dashboard view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data Dashboard status, prepared by Dashboard::data().
 */

use SeoMila\Admin\Components;

defined( 'ABSPATH' ) || exit;

$seomila_warnings              = \SeoMila\Core\Value::strings( $data['warnings'] ?? array() );
$seomila_warning_count         = count( $seomila_warnings );
$seomila_wordpress             = \SeoMila\Core\Value::string( $data['wordpress'] ?? '' );
$seomila_php                   = \SeoMila\Core\Value::string( $data['php'] ?? '' );
$seomila_output_mode_label     = \SeoMila\Core\Value::string( $data['output_mode_label'] ?? '' );
$seomila_output_mode           = \SeoMila\Core\Value::string( $data['output_mode'] ?? '' );
$seomila_output_state          = \SeoMila\Core\Value::string( $data['output_state'] ?? '' );
$seomila_output_enabled        = ! empty( $data['output_enabled'] );
$seomila_site_visible          = ! empty( $data['site_visible'] );
$seomila_theme_meta            = ! empty( $data['theme_meta'] );
$seomila_active_providers      = \SeoMila\Core\Value::strings( $data['active_providers'] ?? array() );
$seomila_providers             = \SeoMila\Core\Value::map( $data['providers'] ?? array() );
$seomila_configuration         = \SeoMila\Core\Value::stringRows( $data['configuration'] ?? array() );
$seomila_configuration_percent = \SeoMila\Core\Value::int( $data['configuration_percent'] ?? 0 );
$seomila_configuration_state   = \SeoMila\Core\Value::string( $data['configuration_state'] ?? '' );
$seomila_sitemap_enabled       = ! empty( $data['sitemap_enabled'] );
$seomila_sitemap_url           = \SeoMila\Core\Value::string( $data['sitemap_url'] ?? '' );
$seomila_enabled_post_types    = \SeoMila\Core\Value::strings( $data['enabled_post_types'] ?? array() );
$seomila_post_type_labels      = \SeoMila\Core\Value::strings( $data['enabled_post_type_labels'] ?? array() );
$seomila_links                 = array();

foreach ( \SeoMila\Core\Value::map( $data['links'] ?? array() ) as $seomila_link_key => $seomila_link_data ) {
	$seomila_links[ $seomila_link_key ] = is_array( $seomila_link_data )
		? \SeoMila\Core\Value::string( $seomila_link_data['url'] ?? '' )
		: '';
}

$seomila_ai_raw      = is_array( $data['ai'] ?? null ) ? $data['ai'] : array();
$seomila_ai_last_run = \SeoMila\Core\Value::int( $seomila_ai_raw['last_analysis'] ?? 0 );
$seomila_ai_visible  = \SeoMila\Core\Value::int( $seomila_ai_raw['visibility_count'] ?? 0 );
$seomila_ai_llms     = ! empty( $seomila_ai_raw['llms_enabled'] );

$seomila_states = array(
	'good'              => 'good',
	'warn'              => 'warn',
	'needs_improvement' => 'warn',
	'critical'          => 'critical',
	'off'               => 'off',
	'not_checked'       => 'off',
);

$seomila_app_header = array(
	'title'       => __( 'SeoMila', 'seomila' ),
	'description' => __( 'Essential SEO for this site: metadata, social tags, structured data, sitemap and local content analysis.', 'seomila' ),
	'stats'       => array(
		array(
			'label' => 'WordPress',
			'value' => $seomila_wordpress,
		),
		array(
			'label' => 'PHP',
			'value' => $seomila_php,
		),
		array(
			'label' => __( 'Meta output', 'seomila' ),
			'value' => $seomila_output_mode_label,
		),
		array(
			'label' => __( 'Configuration readiness', 'seomila' ),
			'value' => sprintf(
				/* translators: %d: percentage. */
				__( '%d%% ready', 'seomila' ),
				$seomila_configuration_percent
			),
		),
	),
);
?>
<div class="seomila-app">
	<?php include SEOMILA_DIR . 'admin/views/partials/app-header.php'; ?>

	<div class="seomila-layout">
		<main class="seomila-main">
			<?php include SEOMILA_DIR . 'admin/views/partials/primary-nav.php'; ?>

			<div class="seomila-page-actions seomila-page-actions--top">
				<a class="seomila-btn seomila-btn--primary" href="<?php echo esc_url( $seomila_links['general'] ?? '' ); ?>">
					<?php echo Components::icon( 'settings', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
					<span><?php echo esc_html__( 'Open settings', 'seomila' ); ?></span>
				</a>
				<a class="seomila-btn seomila-btn--dark" href="<?php echo esc_url( admin_url( 'admin.php?page=seomila-ai' ) ); ?>">
					<?php echo Components::icon( 'ai', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
					<span><?php echo esc_html__( 'AI Search Optimization', 'seomila' ); ?></span>
				</a>
			</div>

			<div class="seomila-badges">
				<span class="seomila-badge seomila-badge--<?php echo esc_attr( $seomila_states[ $seomila_output_state ] ?? 'off' ); ?>">
					<?php echo esc_html( sprintf( /* translators: %s: output mode. */ __( 'Output: %s', 'seomila' ), $seomila_output_mode_label ) ); ?>
				</span>
				<span class="seomila-badge seomila-badge--<?php echo esc_attr( $seomila_site_visible ? 'good' : 'critical' ); ?>">
					<?php echo esc_html( $seomila_site_visible ? __( 'Indexing allowed', 'seomila' ) : __( 'Indexing discouraged', 'seomila' ) ); ?>
				</span>
				<?php if ( $seomila_theme_meta ) : ?>
					<span class="seomila-badge seomila-badge--warn"><?php echo esc_html__( 'Theme also prints metadata', 'seomila' ); ?></span>
				<?php endif; ?>
				<?php if ( array() !== $seomila_active_providers ) : ?>
					<span class="seomila-badge seomila-badge--warn">
						<?php echo esc_html( sprintf( /* translators: %s: plugin names. */ __( 'Detected: %s', 'seomila' ), implode( ', ', $seomila_active_providers ) ) ); ?>
					</span>
				<?php endif; ?>
				<span class="seomila-badge seomila-badge--off">
					<?php echo esc_html( sprintf( 'WordPress %s', $seomila_wordpress ) ); ?>
				</span>
				<span class="seomila-badge seomila-badge--off">
					<?php echo esc_html( sprintf( 'PHP %s', $seomila_php ) ); ?>
				</span>
			</div>

			<?php if ( $seomila_warning_count > 0 ) : ?>
				<div class="seomila-alert seomila-alert--warn">
					<p class="seomila-alert__head">
						<span class="seomila-badge seomila-badge--warn"><?php echo esc_html( (string) $seomila_warning_count ); ?></span>
						<?php echo esc_html__( 'Configuration needs attention', 'seomila' ); ?>
					</p>
					<ul>
						<?php foreach ( $seomila_warnings as $seomila_warning ) : ?>
							<li><?php echo esc_html( $seomila_warning ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<div class="seomila-grid seomila-grid--stats">
				<section class="seomila-card seomila-card--wide">
					<div class="seomila-card__header">
						<h2>
							<span class="seomila-card__icon"><?php echo Components::icon( 'chart', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?></span>
							<?php echo esc_html__( 'Configuration readiness', 'seomila' ); ?>
						</h2>
						<span class="seomila-badge seomila-badge--<?php echo esc_attr( $seomila_configuration_state ); ?>">
							<?php
							echo esc_html(
								/* translators: %d: percentage. */
								sprintf( __( '%d%% ready', 'seomila' ), $seomila_configuration_percent )
							);
							?>
						</span>
					</div>

					<div class="seomila-progress-row">
						<span><?php echo esc_html__( 'Configured checks', 'seomila' ); ?></span>
						<strong><?php echo esc_html( (string) $seomila_configuration_percent ); ?>%</strong>
					</div>
					<div
						class="seomila-progress"
						role="progressbar"
						aria-valuemin="0"
						aria-valuemax="100"
						aria-valuenow="<?php echo esc_attr( (string) $seomila_configuration_percent ); ?>"
						aria-label="<?php echo esc_attr__( 'Configuration readiness', 'seomila' ); ?>"
					>
						<span
							class="seomila-progress__fill seomila-progress__fill--<?php echo esc_attr( $seomila_configuration_state ); ?>"
							style="width: <?php echo esc_attr( (string) $seomila_configuration_percent ); ?>%"
						></span>
					</div>

					<ul class="seomila-checklist">
						<?php foreach ( $seomila_configuration as $seomila_item ) : ?>
							<?php $seomila_item_status = $seomila_item['status'] ?? ''; ?>
							<li class="seomila-checklist__item">
								<span class="seomila-checklist__mark seomila-checklist__mark--<?php echo esc_attr( $seomila_item_status ); ?>" aria-hidden="true"></span>
								<span class="seomila-checklist__text">
									<strong><?php echo esc_html( $seomila_item['label'] ?? '' ); ?></strong>
									<span><?php echo esc_html( $seomila_item['detail'] ?? '' ); ?></span>
								</span>
								<span class="seomila-badge seomila-badge--<?php echo esc_attr( $seomila_states[ $seomila_item_status ] ?? 'off' ); ?>">
									<?php
									echo esc_html(
										'good' === $seomila_item_status
											? __( 'Done', 'seomila' )
											: ( 'off' === $seomila_item_status ? __( 'Off', 'seomila' ) : __( 'Review', 'seomila' ) )
									);
									?>
								</span>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>

				<section class="seomila-card">
					<div class="seomila-card__header">
						<h2>
							<span class="seomila-card__icon"><?php echo Components::icon( 'eye', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?></span>
							<?php echo esc_html__( 'Meta output', 'seomila' ); ?>
						</h2>
						<span class="seomila-badge seomila-badge--<?php echo esc_attr( $seomila_states[ $seomila_output_state ] ?? 'off' ); ?>">
							<?php echo esc_html( $seomila_output_mode_label ); ?>
						</span>
					</div>
					<p class="seomila-muted">
						<?php if ( $seomila_output_enabled ) : ?>
							<?php echo esc_html__( 'SeoMila is the source of the SEO tags on the frontend.', 'seomila' ); ?>
						<?php elseif ( 'disabled' === $seomila_output_mode ) : ?>
							<?php echo esc_html__( 'SeoMila prints nothing on the frontend.', 'seomila' ); ?>
						<?php else : ?>
							<?php echo esc_html__( 'Metadata is stored and editable, but another source prints the tags on the frontend.', 'seomila' ); ?>
						<?php endif; ?>
					</p>
					<a class="seomila-btn seomila-btn--ghost seomila-btn--sm" href="<?php echo esc_url( $seomila_links['general'] ?? '' ); ?>">
						<?php echo esc_html__( 'Change output mode', 'seomila' ); ?>
					</a>
				</section>

				<section class="seomila-card">
					<div class="seomila-card__header">
						<h2>
							<span class="seomila-card__icon"><?php echo Components::icon( 'shield', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?></span>
							<?php echo esc_html__( 'Competing output', 'seomila' ); ?>
						</h2>
						<span class="seomila-badge seomila-badge--<?php echo array() === $seomila_active_providers && ! $seomila_theme_meta ? 'good' : 'warn'; ?>">
							<?php
							echo esc_html(
								array() === $seomila_active_providers && ! $seomila_theme_meta
									? __( 'Clean', 'seomila' )
									: __( 'Detected', 'seomila' )
							);
							?>
						</span>
					</div>
					<?php if ( array() === $seomila_active_providers && ! $seomila_theme_meta ) : ?>
						<p class="seomila-muted">
							<?php echo esc_html__( 'No other SEO plugin and no theme metadata output was detected.', 'seomila' ); ?>
						</p>
					<?php else : ?>
						<ul class="seomila-list">
							<?php foreach ( $seomila_providers as $seomila_provider => $seomila_active ) : ?>
								<?php if ( ! empty( $seomila_active ) ) : ?>
									<li><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_provider ) ); ?></li>
								<?php endif; ?>
							<?php endforeach; ?>
							<?php if ( $seomila_theme_meta ) : ?>
								<li><?php echo esc_html__( 'Active theme metadata output', 'seomila' ); ?></li>
							<?php endif; ?>
						</ul>
					<?php endif; ?>
					<a class="seomila-btn seomila-btn--ghost seomila-btn--sm" href="<?php echo esc_url( $seomila_links['advanced'] ?? '' ); ?>">
						<?php echo esc_html__( 'Inspect detection', 'seomila' ); ?>
					</a>
				</section>

				<section class="seomila-card">
					<div class="seomila-card__header">
						<h2>
							<span class="seomila-card__icon"><?php echo Components::icon( 'sitemap', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?></span>
							<?php echo esc_html__( 'Sitemap', 'seomila' ); ?>
						</h2>
						<span class="seomila-badge seomila-badge--<?php echo esc_attr( $seomila_sitemap_enabled ? 'good' : 'warn' ); ?>">
							<?php echo esc_html( $seomila_sitemap_enabled ? __( 'Enabled', 'seomila' ) : __( 'Disabled', 'seomila' ) ); ?>
						</span>
					</div>
					<?php if ( $seomila_sitemap_enabled ) : ?>
						<p class="seomila-sitemap">
							<code class="seomila-url" id="seomila-sitemap-url"><?php echo esc_html( $seomila_sitemap_url ); ?></code>
						</p>
						<p>
							<button
								type="button"
								class="seomila-btn seomila-btn--ghost seomila-btn--sm seomila-copy"
								data-seomila-copy="seomila-sitemap-url"
							><?php echo Components::icon( 'copy', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?><span><?php echo esc_html__( 'Copy URL', 'seomila' ); ?></span></button>
						</p>
					<?php endif; ?>
					<a class="seomila-btn seomila-btn--ghost seomila-btn--sm" href="<?php echo esc_url( $seomila_links['sitemap'] ?? '' ); ?>">
						<?php echo esc_html__( 'Sitemap settings', 'seomila' ); ?>
					</a>
				</section>

				<section class="seomila-card">
					<div class="seomila-card__header">
						<h2>
							<span class="seomila-card__icon"><?php echo Components::icon( 'layers', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?></span>
							<?php echo esc_html__( 'Content types', 'seomila' ); ?>
						</h2>
						<span class="seomila-badge seomila-badge--info"><?php echo esc_html( (string) count( $seomila_enabled_post_types ) ); ?></span>
					</div>
					<?php if ( array() === $seomila_enabled_post_types ) : ?>
						<p class="seomila-muted"><?php echo esc_html__( 'No post type selected yet.', 'seomila' ); ?></p>
					<?php else : ?>
						<p class="seomila-muted"><?php echo esc_html( implode( ', ', $seomila_post_type_labels ) ); ?></p>
					<?php endif; ?>
					<a class="seomila-btn seomila-btn--ghost seomila-btn--sm" href="<?php echo esc_url( $seomila_links['content-types'] ?? '' ); ?>">
						<?php echo esc_html__( 'Content type settings', 'seomila' ); ?>
					</a>
				</section>

				<section class="seomila-card">
					<div class="seomila-card__header">
						<h2>
							<span class="seomila-card__icon"><?php echo Components::icon( 'ai', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?></span>
							<?php echo esc_html__( 'AI Search', 'seomila' ); ?>
						</h2>
						<span class="seomila-badge seomila-badge--<?php echo esc_attr( $seomila_ai_llms ? 'good' : 'off' ); ?>">
							<?php echo esc_html( $seomila_ai_llms ? __( 'llms.txt enabled', 'seomila' ) : __( 'llms.txt disabled', 'seomila' ) ); ?>
						</span>
					</div>
					<ul class="seomila-list">
						<li>
							<?php
							echo esc_html(
								0 < $seomila_ai_last_run
									/* translators: %s: date and time. */
									? sprintf( __( 'Last manual analysis: %s', 'seomila' ), wp_date( 'Y-m-d H:i', $seomila_ai_last_run ) )
									: __( 'Manual analysis has not run yet.', 'seomila' )
							);
							?>
						</li>
						<li>
							<?php
							echo esc_html(
								sprintf(
									/* translators: %d: number of visibility records. */
									__( 'Manual visibility records: %d', 'seomila' ),
									$seomila_ai_visible
								)
							);
							?>
						</li>
					</ul>
					<a class="seomila-btn seomila-btn--ghost seomila-btn--sm" href="<?php echo esc_url( admin_url( 'admin.php?page=seomila-ai' ) ); ?>">
						<?php echo esc_html__( 'Open AI Search', 'seomila' ); ?>
					</a>
				</section>
			</div>

			<p class="seomila-footer">
				<?php echo esc_html__( 'Status values are read from this installation. No external requests are made by this page.', 'seomila' ); ?>
			</p>
		</main>
		<aside class="seomila-sidebar">
			<?php include SEOMILA_DIR . 'admin/views/partials/sidebar.php'; ?>
		</aside>
	</div>
</div>
