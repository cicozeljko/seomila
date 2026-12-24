<?php
/**
 * Redirect import/export view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data View data prepared by RedirectsAdmin::importExportData().
 */

use SeoMila\Admin\Components;
use SeoMila\Redirects\Admin\RedirectsAdmin;

defined( 'ABSPATH' ) || exit;

$seomila_notices       = \SeoMila\Core\Value::rows( $data['notices'] ?? array() );
$seomila_preview       = is_array( $data['preview'] ?? null ) ? $data['preview'] : null;
$seomila_preview_token = \SeoMila\Core\Value::string( ( $data['preview_token'] ?? '' ) );
$seomila_rule_count    = \SeoMila\Core\Value::int( ( $data['rule_count'] ?? 0 ) );
$seomila_links         = is_array( $data['links'] ?? null ) ? $data['links'] : array();
$seomila_sources       = is_array( $data['competitor_sources'] ?? null ) ? $data['competitor_sources'] : array();

$seomila_redirect_page = array(
	'title'       => __( 'Import / Export', 'seomila' ),
	'description' => __( 'Back up redirect rules, move them between sites, or prepare bulk changes in a spreadsheet. Imports are validated and previewed before any rule is saved.', 'seomila' ),
	'active_tab'  => RedirectsAdmin::IMPORT_EXPORT,
);

include SEOMILA_DIR . 'admin/views/redirects/partials/page-start.php';
?>

	<?php foreach ( $seomila_notices as $seomila_notice ) : ?>
		<?php echo Components::notice( \SeoMila\Core\Value::string( ( $seomila_notice['message'] ?? '' ) ), \SeoMila\Core\Value::string( ( $seomila_notice['type'] ?? 'info' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
	<?php endforeach; ?>

	<div class="seomila-redirects-columns">
		<section class="seomila-card">
			<h2><?php echo esc_html__( 'Import rules', 'seomila' ); ?></h2>
			<form method="post" action="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['form_post'] ?? '' ) ) ); ?>" enctype="multipart/form-data" class="seomila-form">
				<?php wp_nonce_field( 'seomila_redirect_import' ); ?>
				<input type="hidden" name="action" value="seomila_redirect_import_preview" />
				<div class="seomila-fields">
					<div class="seomila-field-row">
						<div class="seomila-field-row__label">
							<label for="seomila-redirects-import-file"><?php echo esc_html__( 'CSV or JSON file', 'seomila' ); ?></label>
						</div>
						<div class="seomila-field-row__control">
							<input type="file" id="seomila-redirects-import-file" name="redirects_file" accept=".csv,.json,text/csv,application/json" required />
							<p class="description"><?php echo esc_html__( 'Maximum file size: 1 MB. Maximum rows: 1000. CSV files may use comma or semicolon delimiters.', 'seomila' ); ?></p>
						</div>
					</div>
					<div class="seomila-field-row">
						<div class="seomila-field-row__label">
							<label for="seomila-redirects-import-format"><?php echo esc_html__( 'File format', 'seomila' ); ?></label>
						</div>
						<div class="seomila-field-row__control">
							<select id="seomila-redirects-import-format" name="format" class="seomila-select">
								<option value="auto"><?php echo esc_html__( 'Detect automatically', 'seomila' ); ?></option>
								<option value="csv"><?php echo esc_html__( 'CSV', 'seomila' ); ?></option>
								<option value="json"><?php echo esc_html__( 'JSON', 'seomila' ); ?></option>
							</select>
						</div>
					</div>
					<div class="seomila-field-row">
						<div class="seomila-field-row__label">
							<span class="seomila-field__label"><?php echo esc_html__( 'Existing rules', 'seomila' ); ?></span>
						</div>
						<div class="seomila-field-row__control">
							<label class="seomila-check-row" for="seomila-redirects-import-update">
								<input type="checkbox" class="seomila-check" id="seomila-redirects-import-update" name="update_existing" value="1" />
								<span>
									<strong><?php echo esc_html__( 'Update existing rules', 'seomila' ); ?></strong>
									<small><?php echo esc_html__( 'When a rule with the same source path and match type exists, update it instead of skipping it.', 'seomila' ); ?></small>
								</span>
							</label>
						</div>
					</div>
				</div></br>
				<p class="description seomila-redirects-import-help">
					<?php
					echo esc_html__(
						'CSV columns: source_path, match_type, target_url, status_code, query_mode, append_path, is_external, is_active, note, starts_at, ends_at, query_match, source_query. Required columns: source_path, target_url, status_code. Match type can be exact, prefix or regex. query_match can be any, exact or contains; source_query holds the query condition such as utm_source=news. For 410 Gone and 451 Unavailable For Legal Reasons rules leave target_url empty. Schedule columns use UTC (YYYY-MM-DD HH:MM:SS) and are optional. JSON exports from SeoMila are accepted as-is.',
						'seomila'
					);
					?>
				</p>
				<div class="seomila-redirect-form-actions">
					<button type="submit" class="seomila-btn seomila-btn--primary">
						<?php echo Components::icon( 'file', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
						<span><?php echo esc_html__( 'Preview import', 'seomila' ); ?></span>
					</button>
				</div>
			</form>
		</section>

		<section class="seomila-card">
			<h2><?php echo esc_html__( 'Export rules', 'seomila' ); ?></h2>
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: total number of rules. */
						__( 'Rules available for export: %d. Inactive rules are included.', 'seomila' ),
						$seomila_rule_count
					)
				);
				?>
			</p>
			<form method="post" action="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['form_post'] ?? '' ) ) ); ?>" class="seomila-form">
				<?php wp_nonce_field( 'seomila_redirect_export' ); ?>
				<input type="hidden" name="action" value="seomila_redirect_export" />
				<div class="seomila-field-row">
					<div class="seomila-field-row__label">
						<label for="seomila-redirects-export-format"><?php echo esc_html__( 'Export format', 'seomila' ); ?></label>
					</div>
					<div class="seomila-field-row__control">
						<select id="seomila-redirects-export-format" name="format" class="seomila-select">
							<option value="csv"><?php echo esc_html__( 'CSV (spreadsheet)', 'seomila' ); ?></option>
							<option value="json"><?php echo esc_html__( 'JSON (backup and restore)', 'seomila' ); ?></option>
						</select>
						<p class="description"><?php echo esc_html__( 'CSV is convenient for editing in a spreadsheet. JSON preserves the full rule set for backup or transfer to another SeoMila installation.', 'seomila' ); ?></p>
					</div>
				</div>
				<div class="seomila-redirect-form-actions">
					<button type="submit" class="seomila-btn seomila-btn--dark">
						<?php echo Components::icon( 'file', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
						<span><?php echo esc_html__( 'Export rules', 'seomila' ); ?></span>
					</button>
				</div>
			</form>
		</section>
	</div>

	<div class="seomila-redirects-columns">
		<section class="seomila-card">
			<h2><?php echo esc_html__( 'Import from other plugins', 'seomila' ); ?></h2>
			<p class="description">
				<?php echo esc_html__( 'SeoMila can read rules from supported redirect plugins without changing or deleting their data. Imported rules are previewed first and saved with origin Import. Unsupported rule types such as query-string conditions are skipped and reported.', 'seomila' ); ?>
			</p>
			<?php if ( array() === $seomila_sources ) : ?>
				<?php echo Components::notice( __( 'No supported third-party redirect sources with rules were found. Supported sources are Redirection, Rank Math, Yoast SEO Premium, SEOPress PRO, All in One SEO, Simple 301 Redirects, Safe Redirect Manager, EPS 301 Redirects, Quick Page/Post Redirect, Pretty Links, Slim SEO and 404 to 301.', 'seomila' ), 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
			<?php else : ?>
				<?php foreach ( $seomila_sources as $seomila_provider => $seomila_source ) : ?>
						<?php $seomila_source = is_array( $seomila_source ) ? $seomila_source : array(); ?>
					<form method="post" action="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['form_post'] ?? '' ) ) ); ?>" class="seomila-form seomila-redirects-import-external">
						<?php wp_nonce_field( 'seomila_redirect_import_competitor' ); ?>
						<input type="hidden" name="action" value="seomila_redirect_import_competitor" />
						<input type="hidden" name="provider" value="<?php echo esc_attr( \SeoMila\Core\Value::string( $seomila_provider ) ); ?>" />
						<p>
							<strong><?php echo esc_html( \SeoMila\Core\Value::string( ( $seomila_source['label'] ?? $seomila_provider ) ) ); ?></strong>
							<span class="seomila-muted">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %d: number of rules available in the third-party plugin. */
										__( 'Rules found: %d', 'seomila' ),
										\SeoMila\Core\Value::int( ( $seomila_source['count'] ?? 0 ) )
									)
								);
								?>
							</span>
						</p>
						<label class="seomila-check-row" for="seomila-redirects-external-update-<?php echo esc_attr( \SeoMila\Core\Value::string( $seomila_provider ) ); ?>">
							<input type="checkbox" class="seomila-check" id="seomila-redirects-external-update-<?php echo esc_attr( \SeoMila\Core\Value::string( $seomila_provider ) ); ?>" name="update_existing" value="1" />
							<span>
								<strong><?php echo esc_html__( 'Update existing rules', 'seomila' ); ?></strong>
							</span>
						</label>
						<div class="seomila-redirect-form-actions">
							<button type="submit" class="seomila-btn seomila-btn--ghost">
								<?php echo Components::icon( 'file', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
								<span>
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: third-party plugin name. */
											__( 'Preview import from %s', 'seomila' ),
											\SeoMila\Core\Value::string( ( $seomila_source['label'] ?? $seomila_provider ) )
										)
									);
									?>
								</span>
							</button>
						</div>
					</form>
				<?php endforeach; ?>
			<?php endif; ?>
		</section>

		<section class="seomila-card">
			<h2><?php echo esc_html__( 'Server configuration', 'seomila' ); ?></h2>
			<p class="description">
				<?php echo esc_html__( 'Download .htaccess or Nginx snippets for active, unscheduled exact and prefix rules without query conditions, including 410 and 451 responses. Regex rules, scheduled rules, query-conditioned rules and Nginx rules with 307/308 suffix capture are left to WordPress and listed as excluded in the file header. SeoMila never writes server files automatically; paste the snippet manually and keep a backup.', 'seomila' ); ?>
			</p>
			<div class="seomila-redirect-actions">
				<form method="post" action="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['form_post'] ?? '' ) ) ); ?>" class="seomila-redirect-inline-form">
					<?php wp_nonce_field( 'seomila_redirect_server_config' ); ?>
					<input type="hidden" name="action" value="seomila_redirect_server_config" />
					<input type="hidden" name="format" value="htaccess" />
					<button type="submit" class="seomila-btn seomila-btn--ghost">
						<?php echo Components::icon( 'file', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
						<span><?php echo esc_html__( 'Download .htaccess snippet', 'seomila' ); ?></span>
					</button>
				</form>
				<form method="post" action="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['form_post'] ?? '' ) ) ); ?>" class="seomila-redirect-inline-form">
					<?php wp_nonce_field( 'seomila_redirect_server_config' ); ?>
					<input type="hidden" name="action" value="seomila_redirect_server_config" />
					<input type="hidden" name="format" value="nginx" />
					<button type="submit" class="seomila-btn seomila-btn--ghost">
						<?php echo Components::icon( 'file', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
						<span><?php echo esc_html__( 'Download Nginx snippet', 'seomila' ); ?></span>
					</button>
				</form>
			</div>
		</section>
	</div>

	<?php if ( null !== $seomila_preview ) : ?>
		<?php
		$seomila_counts = is_array( $seomila_preview['counts'] ?? null ) ? $seomila_preview['counts'] : array();
		$seomila_issues = is_array( $seomila_preview['issues'] ?? null ) ? $seomila_preview['issues'] : array();
		$seomila_apply  = \SeoMila\Core\Value::int( ( $seomila_counts['create'] ?? 0 ) ) + \SeoMila\Core\Value::int( ( $seomila_counts['update'] ?? 0 ) );
		?>
		<section class="seomila-card seomila-redirects-preview">
			<h2><?php echo esc_html__( 'Import preview', 'seomila' ); ?></h2>
			<div class="seomila-redirects-preview__counts">
				<span class="seomila-badge seomila-badge--info"><?php echo esc_html( sprintf( /* translators: %d: total rows in the import file. */ __( 'Total rows: %d', 'seomila' ), \SeoMila\Core\Value::int( ( $seomila_counts['total'] ?? 0 ) ) ) ); ?></span>
				<span class="seomila-badge seomila-badge--good"><?php echo esc_html( sprintf( /* translators: %d: number of new rules. */ __( 'Create: %d', 'seomila' ), \SeoMila\Core\Value::int( ( $seomila_counts['create'] ?? 0 ) ) ) ); ?></span>
				<span class="seomila-badge seomila-badge--good"><?php echo esc_html( sprintf( /* translators: %d: number of rules to update. */ __( 'Update: %d', 'seomila' ), \SeoMila\Core\Value::int( ( $seomila_counts['update'] ?? 0 ) ) ) ); ?></span>
				<span class="seomila-badge seomila-badge--off"><?php echo esc_html( sprintf( /* translators: %d: number of skipped rules. */ __( 'Skip: %d', 'seomila' ), \SeoMila\Core\Value::int( ( $seomila_counts['skip'] ?? 0 ) ) ) ); ?></span>
				<span class="seomila-badge seomila-badge--critical"><?php echo esc_html( sprintf( /* translators: %d: number of invalid rows. */ __( 'Errors: %d', 'seomila' ), \SeoMila\Core\Value::int( ( $seomila_counts['error'] ?? 0 ) ) ) ); ?></span>
				<span class="seomila-badge seomila-badge--warn"><?php echo esc_html( sprintf( /* translators: %d: number of warnings. */ __( 'Warnings: %d', 'seomila' ), \SeoMila\Core\Value::int( ( $seomila_counts['warning'] ?? 0 ) ) ) ); ?></span>
			</div>

			<?php if ( array() !== $seomila_issues ) : ?>
				<div class="seomila-table-wrap">
					<table class="seomila-table seomila-redirects-preview-table">
						<thead>
							<tr>
								<th scope="col"><?php echo esc_html__( 'Row', 'seomila' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Source', 'seomila' ); ?></th>
								<th scope="col"><?php echo esc_html__( 'Problem or warning', 'seomila' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( array_slice( $seomila_issues, 0, 25 ) as $seomila_issue ) : ?>
								<?php $seomila_issue = is_array( $seomila_issue ) ? $seomila_issue : array(); ?>
								<tr>
									<td><?php echo esc_html( \SeoMila\Core\Value::string( ( $seomila_issue['row'] ?? '' ) ) ); ?></td>
									<td><code class="seomila-redirect-path"><?php echo esc_html( \SeoMila\Core\Value::string( ( $seomila_issue['source'] ?? '' ) ) ); ?></code></td>
									<td><?php echo esc_html( \SeoMila\Core\Value::string( ( $seomila_issue['message'] ?? '' ) ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php if ( count( $seomila_issues ) > 25 ) : ?>
					<p class="seomila-muted">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: shown issues, 2: total issues in the import. */
								__( 'Showing the first %1$d of %2$d issues.', 'seomila' ),
								25,
								count( $seomila_issues )
							)
						);
						?>
					</p>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( \SeoMila\Core\Value::int( ( $seomila_counts['warning'] ?? 0 ) ) > 0 ) : ?>
				<?php echo Components::notice( __( 'Rows with warnings are listed above. Warnings are non-blocking; review them before applying the import.', 'seomila' ), 'warn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
			<?php endif; ?>

			<?php if ( $seomila_apply > 0 && '' !== $seomila_preview_token ) : ?>
				<form method="post" action="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['form_post'] ?? '' ) ) ); ?>" class="seomila-form seomila-redirect-form-actions">
					<?php wp_nonce_field( 'seomila_redirect_import_apply' ); ?>
					<input type="hidden" name="action" value="seomila_redirect_import_apply" />
					<input type="hidden" name="token" value="<?php echo esc_attr( $seomila_preview_token ); ?>" />
					<button type="submit" class="seomila-btn seomila-btn--primary">
						<?php echo Components::icon( 'check', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
						<span><?php echo esc_html__( 'Apply import', 'seomila' ); ?></span>
					</button>
					<a class="seomila-btn seomila-btn--ghost" href="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['import'] ?? '' ) ) ); ?>"><?php echo esc_html__( 'Discard preview', 'seomila' ); ?></a>
				</form>
				<p class="description"><?php echo esc_html__( 'Nothing has been saved yet. Applying the import checks loops again; rules that would create a loop are blocked.', 'seomila' ); ?></p>
			<?php else : ?>
				<?php echo Components::notice( __( 'There are no valid new or updated rules to apply. Fix the reported errors and upload the file again.', 'seomila' ), 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<section class="seomila-card">
		<h2><?php echo esc_html__( 'How redirects are served', 'seomila' ); ?></h2>
		<p class="seomila-muted">
			<?php echo esc_html__( 'SeoMila serves redirects through WordPress on template_redirect, before WordPress core canonical and old-slug redirects. Existing static files handled directly by the web server and pages cached before this point are not affected. Purge your page cache after changing rules.', 'seomila' ); ?>
		</p>
	</section>

<?php include SEOMILA_DIR . 'admin/views/redirects/partials/page-end.php'; ?>
