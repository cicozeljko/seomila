<?php
/**
 * Redirect settings view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data View data prepared by RedirectsAdmin::settingsData().
 */

use SeoMila\Admin\Components;
use SeoMila\Redirects\Admin\RedirectsAdmin;

defined( 'ABSPATH' ) || exit;

$seomila_enabled            = ! empty( $data['enabled'] );
$seomila_rule_count         = \SeoMila\Core\Value::int( ( $data['rule_count'] ?? 0 ) );
$seomila_active_count       = \SeoMila\Core\Value::int( ( $data['active_count'] ?? 0 ) );
$seomila_table_ok           = ! empty( $data['table_ok'] );
$seomila_auto_slugs         = ! empty( $data['auto_redirect_slugs'] );
$seomila_log_enabled        = ! empty( $data['log_404_enabled'] );
$seomila_log_retention_days = \SeoMila\Core\Value::int( ( $data['log_retention_days'] ?? 90 ) );
$seomila_log_max_rows       = \SeoMila\Core\Value::int( ( $data['log_max_rows'] ?? 5000 ) );
$seomila_log_table_ok       = ! empty( $data['log_table_ok'] );
$seomila_log_count          = \SeoMila\Core\Value::int( ( $data['log_count'] ?? 0 ) );
$seomila_log_total_hits     = \SeoMila\Core\Value::int( ( $data['log_total_hits'] ?? 0 ) );
$seomila_providers          = \SeoMila\Core\Value::strings( $data['providers'] ?? array() );
$seomila_notices            = \SeoMila\Core\Value::rows( $data['notices'] ?? array() );
$seomila_links              = is_array( $data['links'] ?? null ) ? $data['links'] : array();

$seomila_redirect_page = array(
	'title'       => __( 'Redirect settings', 'seomila' ),
	'description' => __( 'Control whether saved redirect rules are applied on the frontend. Redirects work independently of the metadata output mode.', 'seomila' ),
	'active_tab'  => RedirectsAdmin::SETTINGS,
	'badges'      => array(
		array(
			'label' => $seomila_enabled ? __( 'Module enabled', 'seomila' ) : __( 'Module disabled', 'seomila' ),
			'state' => $seomila_enabled ? 'good' : 'off',
		),
	),
);

include SEOMILA_DIR . 'admin/views/redirects/partials/page-start.php';
?>

	<?php foreach ( $seomila_notices as $seomila_notice ) : ?>
		<?php echo Components::notice( \SeoMila\Core\Value::string( ( $seomila_notice['message'] ?? '' ) ), \SeoMila\Core\Value::string( ( $seomila_notice['type'] ?? 'info' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
	<?php endforeach; ?>

	<?php if ( ! $seomila_table_ok ) : ?>
		<?php echo Components::notice( __( 'The redirect table does not exist yet. Enable the module and save settings to create it.', 'seomila' ), 'error' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
	<?php endif; ?>

	<div class="seomila-redirects-columns">
		<section class="seomila-card">
			<h2><?php echo esc_html__( 'Module status', 'seomila' ); ?></h2>
			<p>
				<span class="seomila-badge seomila-badge--<?php echo esc_attr( $seomila_enabled ? 'good' : 'off' ); ?>">
					<?php echo esc_html( $seomila_enabled ? __( 'Frontend redirects enabled', 'seomila' ) : __( 'Frontend redirects disabled', 'seomila' ) ); ?>
				</span>
				<span class="seomila-badge seomila-badge--<?php echo esc_attr( $seomila_table_ok ? 'good' : 'critical' ); ?>">
					<?php echo esc_html( $seomila_table_ok ? __( 'Database table ready', 'seomila' ) : __( 'Database table missing', 'seomila' ) ); ?>
				</span>
			</p>
			<p class="seomila-muted">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: total rules, 2: active rules. */
						__( 'Stored rules: %1$d total, %2$d active.', 'seomila' ),
						$seomila_rule_count,
						$seomila_active_count
					)
				);
				?>
			</p>
			<?php if ( $seomila_enabled && 0 === $seomila_active_count ) : ?>
				<p class="seomila-muted"><?php echo esc_html__( 'The module is enabled, but there are no active rules yet.', 'seomila' ); ?></p>
			<?php endif; ?>
			<?php if ( $seomila_log_table_ok ) : ?>
				<p class="seomila-muted">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: unique logged paths, 2: total 404 hits. */
							__( '404 log: %1$d grouped paths, %2$d total hits.', 'seomila' ),
							$seomila_log_count,
							$seomila_log_total_hits
						)
					);
					?>
				</p>
			<?php endif; ?>
			<div class="seomila-redirect-actions">
				<a class="seomila-btn seomila-btn--ghost" href="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['list'] ?? '' ) ) ); ?>">
					<?php echo Components::icon( 'link', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
					<span><?php echo esc_html__( 'Open redirect rules', 'seomila' ); ?></span>
				</a>
				<a class="seomila-btn seomila-btn--ghost" href="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['log'] ?? '' ) ) ); ?>">
					<?php echo Components::icon( 'search', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
					<span><?php echo esc_html__( 'Open 404 log', 'seomila' ); ?></span>
				</a>
			</div>
		</section>

		<section class="seomila-card">
			<h2><?php echo esc_html__( 'Frontend', 'seomila' ); ?></h2>
			<form method="post" action="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['form_post'] ?? '' ) ) ); ?>" class="seomila-form">
				<?php wp_nonce_field( 'seomila_redirect_settings' ); ?>
				<input type="hidden" name="action" value="seomila_redirect_settings" />
				<?php
				$seomila_enabled_toggle = Components::toggle(
					'seomila-redirect-enabled',
					'enabled',
					$seomila_enabled,
					__( 'Enable redirect rules on the frontend', 'seomila' )
				);
				echo $seomila_enabled_toggle; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup.
				?>
				<p class="description">
					<?php echo esc_html__( 'When disabled, rules remain stored and editable but no redirects or 410 responses are sent. Redirects are independent of the metadata output mode and of third-party SEO plugins.', 'seomila' ); ?>
				</p>
				<div class="seomila-redirect-form-actions">
					<button type="submit" class="seomila-btn seomila-btn--primary">
						<?php echo Components::icon( 'check', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
						<span><?php echo esc_html__( 'Save settings', 'seomila' ); ?></span>
					</button>
				</div>
			</form>
		</section>
	</div>

	<section class="seomila-card">
		<h2><?php echo esc_html__( '404 log and automation', 'seomila' ); ?></h2>
		<?php if ( ! $seomila_log_table_ok ) : ?>
			<?php echo Components::notice( __( 'The 404 log table does not exist yet. Enable the module and save settings to create it.', 'seomila' ), 'error' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['form_post'] ?? '' ) ) ); ?>" class="seomila-form">
			<?php wp_nonce_field( 'seomila_redirect_settings' ); ?>
			<input type="hidden" name="action" value="seomila_redirect_settings" />
			<div class="seomila-fields">
				<div class="seomila-field-row">
					<div class="seomila-field-row__label">
						<span class="seomila-field__label"><?php echo esc_html__( '404 logging', 'seomila' ); ?></span>
					</div>
					<div class="seomila-field-row__control">
						<?php
						$seomila_log_toggle = Components::toggle(
							'seomila-redirect-log-enabled',
							'log_404_enabled',
							$seomila_log_enabled,
							__( 'Log frontend 404 requests', 'seomila' )
						);
						echo $seomila_log_toggle; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup.
						?>
						<p class="description">
							<?php echo esc_html__( 'Stores grouped normalized paths with hit counts and first/last seen timestamps only. No IP address, user agent, referrer or query string is saved. Logging runs on template_redirect priority 20, after WordPress core redirects; WordPress core 404 URL guessing is disabled while logging is active.', 'seomila' ); ?>
						</p>
					</div>
				</div>
				<div class="seomila-field-row">
					<div class="seomila-field-row__label">
						<span class="seomila-field__label"><?php echo esc_html__( 'Slug changes', 'seomila' ); ?></span>
					</div>
					<div class="seomila-field-row__control">
						<?php
						$seomila_auto_toggle = Components::toggle(
							'seomila-redirect-auto-slugs',
							'auto_redirect_slugs',
							$seomila_auto_slugs,
							__( 'Create redirects automatically when slugs change', 'seomila' )
						);
						echo $seomila_auto_toggle; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup.
						?>
						<p class="description">
							<?php echo esc_html__( 'Adds 301 exact rules for published public posts, pages, products and public taxonomy terms when their URL changes. Older automatic rules for the same content are flattened to the newest URL, and a rule is removed when a URL becomes live again. Existing manual and imported rules are never overwritten.', 'seomila' ); ?>
						</p>
					</div>
				</div>
				<div class="seomila-field-row">
					<div class="seomila-field-row__label">
						<label for="seomila-redirect-log-days"><?php echo esc_html__( 'Log retention (days)', 'seomila' ); ?></label>
					</div>
					<div class="seomila-field-row__control">
						<input type="number" id="seomila-redirect-log-days" name="log_retention_days" class="seomila-input" min="1" max="365" step="1" value="<?php echo esc_attr( \SeoMila\Core\Value::string( $seomila_log_retention_days ) ); ?>" />
						<p class="description"><?php echo esc_html__( 'Entries not seen within this many days are removed by a daily WP-Cron cleanup (1-365).', 'seomila' ); ?></p>
					</div>
				</div>
				<div class="seomila-field-row">
					<div class="seomila-field-row__label">
						<label for="seomila-redirect-log-max"><?php echo esc_html__( 'Maximum log rows', 'seomila' ); ?></label>
					</div>
					<div class="seomila-field-row__control">
						<input type="number" id="seomila-redirect-log-max" name="log_max_rows" class="seomila-input" min="100" max="50000" step="100" value="<?php echo esc_attr( \SeoMila\Core\Value::string( $seomila_log_max_rows ) ); ?>" />
						<p class="description"><?php echo esc_html__( 'When the log exceeds this many grouped paths, the oldest entries are removed first (100-50000).', 'seomila' ); ?></p>
					</div>
				</div>
			</div>
			<div class="seomila-redirect-form-actions">
				<button type="submit" class="seomila-btn seomila-btn--primary">
					<?php echo Components::icon( 'check', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
					<span><?php echo esc_html__( 'Save log and automation settings', 'seomila' ); ?></span>
				</button>
			</div>
		</form>
	</section>
		</br>
	<section class="seomila-card">
		<h2><?php echo esc_html__( 'How redirects work', 'seomila' ); ?></h2>
		<ul class="seomila-redirects-list">
			<li><?php echo esc_html__( 'Rules run on template_redirect at priority 5, before WordPress core old-slug and canonical redirects. Only GET and HEAD requests on the frontend are handled; admin, REST, AJAX, cron, previews and system routes are skipped.', 'seomila' ); ?></li>
			<li><?php echo esc_html__( 'Sources match paths using exact paths, prefixes or regular expressions. Exact rules win, then the longest prefix, then the first matching regex in rule order. Optional query string conditions (exact or contains) refine a match after the path; for the same path, a rule with a matching condition wins over one without.', 'seomila' ); ?></li>
			<li><?php echo esc_html__( 'Destination loops and cycles are blocked on save and activation. Chains, overlapping rules, home page destinations and sources matching published content are reported as warnings.', 'seomila' ); ?></li>
			<li><?php echo esc_html__( 'Rules can be scheduled with an optional start and end date in the site timezone; outside that window they are inactive on the frontend. 410 Gone and 451 Unavailable For Legal Reasons respond without a destination.', 'seomila' ); ?></li>
			<li><?php echo esc_html__( 'Each matched rule increments a privacy-friendly hit counter and stores only the last hit UTC timestamp. No visitor IP address, user agent, referrer or query string is stored in hit statistics.', 'seomila' ); ?></li>
			<li><?php echo esc_html__( '404 logging runs on template_redirect priority 20 after SeoMila and WordPress redirects. Only frontend GET/HEAD 404 responses are recorded; static assets, feeds, previews and reserved system paths are skipped.', 'seomila' ); ?></li>
			<li><?php echo esc_html__( 'Automatic slug redirects use origin Auto and are updated when the same content changes URL again. Editing an automatic rule manually detaches it from future updates.', 'seomila' ); ?></li>
			<li><?php echo esc_html__( 'Rules are served by WordPress, so existing static files handled by the web server are not affected. Purge any page cache after changing rules.', 'seomila' ); ?></li>
		</ul>
	</section>
</br>
	<section class="seomila-card">
		<h2><?php echo esc_html__( 'Compatibility', 'seomila' ); ?></h2>
		<?php if ( array() !== $seomila_providers ) : ?>
			<?php
			$seomila_provider_notice = Components::notice(
				sprintf(
					/* translators: %s: comma-separated list of detected redirect providers. */
					__( 'Another redirect manager is active: %s. Rules from multiple managers can compete for the same URL; prefer a single manager for each redirect.', 'seomila' ),
					implode( ', ', $seomila_providers )
				),
				'warn'
			);
			echo $seomila_provider_notice; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup.
			?>
		<?php else : ?>
			<?php echo Components::notice( __( 'No competing redirect provider was detected.', 'seomila' ), 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
		<?php endif; ?>
		<p class="seomila-muted">
			<?php echo esc_html__( 'SeoMila never disables or deletes another plugin’s rules. If two managers handle the same URL, the winner depends on hook priority and server configuration; keep one active manager for the same redirects.', 'seomila' ); ?>
		</p>
	</section>

<?php include SEOMILA_DIR . 'admin/views/redirects/partials/page-end.php'; ?>
