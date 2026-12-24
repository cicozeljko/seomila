<?php
/**
 * Redirect rules list view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data View data prepared by RedirectsAdmin::listData().
 */

use SeoMila\Admin\Components;
use SeoMila\Redirects\Admin\RedirectsAdmin;
use SeoMila\Redirects\RuleValidator;

defined( 'ABSPATH' ) || exit;

$seomila_rules       = array_map( array( \SeoMila\Redirects\RedirectRepository::class, 'hydrate' ), \SeoMila\Core\Value::rows( $data['rules'] ?? array() ) );
$seomila_filters     = is_array( $data['filters'] ?? null ) ? $data['filters'] : array();
$seomila_links       = is_array( $data['links'] ?? null ) ? $data['links'] : array();
$seomila_notices     = \SeoMila\Core\Value::rows( $data['notices'] ?? array() );
$seomila_providers   = \SeoMila\Core\Value::strings( $data['providers'] ?? array() );
$seomila_enabled     = ! empty( $data['enabled'] );
$seomila_total       = \SeoMila\Core\Value::int( ( $data['total'] ?? 0 ) );
$seomila_total_pages = \SeoMila\Core\Value::int( ( $data['total_pages'] ?? 1 ) );
$seomila_paged       = max( 1, \SeoMila\Core\Value::int( ( $data['paged'] ?? 1 ) ) );
$seomila_table_ok    = ! empty( $data['table_ok'] );

$seomila_code_labels = array(
	301 => __( '301 Moved Permanently', 'seomila' ),
	302 => __( '302 Found (temporary)', 'seomila' ),
	307 => __( '307 Temporary Redirect', 'seomila' ),
	308 => __( '308 Permanent Redirect', 'seomila' ),
	410 => __( '410 Gone', 'seomila' ),
	451 => __( '451 Unavailable For Legal Reasons', 'seomila' ),
);
$seomila_code_states = array(
	301 => 'good',
	308 => 'good',
	302 => 'info',
	307 => 'info',
	410 => 'warn',
	451 => 'warn',
);
$seomila_match_types = array(
	'exact'  => __( 'Exact', 'seomila' ),
	'prefix' => __( 'Prefix', 'seomila' ),
	'regex'  => __( 'Regex', 'seomila' ),
);
$seomila_has_filters = '' !== \SeoMila\Core\Value::string( ( $seomila_filters['search'] ?? '' ) )
	|| 'all' !== \SeoMila\Core\Value::string( ( $seomila_filters['active'] ?? 'all' ) )
	|| 'all' !== \SeoMila\Core\Value::string( ( $seomila_filters['match_type'] ?? 'all' ) )
	|| 0 !== \SeoMila\Core\Value::int( ( $seomila_filters['status_code'] ?? 0 ) );

$seomila_redirect_page = array(
	'title'       => __( 'Redirects', 'seomila' ),
	'description' => __( 'Manage permanent and temporary redirects, 410 and 451 responses, scheduled rules and import or export rule sets. Rules are matched by path before WordPress core redirects.', 'seomila' ),
	'active_tab'  => RedirectsAdmin::PAGE,
	'badges'      => array(
		array(
			'label' => $seomila_enabled ? __( 'Module enabled', 'seomila' ) : __( 'Module disabled', 'seomila' ),
			'state' => $seomila_enabled ? 'good' : 'off',
		),
		array(
			'label' => sprintf(
				/* translators: %d: total number of rules. */
				__( 'Rules: %d', 'seomila' ),
				$seomila_total
			),
			'state' => 'info',
		),
	),
);

include SEOMILA_DIR . 'admin/views/redirects/partials/page-start.php';
?>

	<?php foreach ( $seomila_notices as $seomila_notice ) : ?>
		<?php echo Components::notice( \SeoMila\Core\Value::string( ( $seomila_notice['message'] ?? '' ) ), \SeoMila\Core\Value::string( ( $seomila_notice['type'] ?? 'info' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
	<?php endforeach; ?>

	<?php if ( ! $seomila_table_ok ) : ?>
		<?php echo Components::notice( __( 'The redirect table is not available yet. Reload this screen or enable the module in Settings to create it.', 'seomila' ), 'error' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
	<?php endif; ?>

	<?php if ( ! $seomila_enabled ) : ?>
		<div class="seomila-alert seomila-alert--warn" role="status">
			<span class="seomila-alert__icon"><?php echo Components::icon( 'warning', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?></span>
			<p>
				<?php echo esc_html__( 'The redirect module is disabled. Rules are stored and editable, but they are not applied on the frontend until you enable the module.', 'seomila' ); ?>
				<a href="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['settings'] ?? '' ) ) ); ?>"><?php echo esc_html__( 'Open redirect settings', 'seomila' ); ?></a>
			</p>
		</div>
	<?php endif; ?>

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
	<?php endif; ?>

	<div class="seomila-page-actions seomila-page-actions--top">
		<a class="seomila-btn seomila-btn--primary" href="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['add'] ?? '' ) ) ); ?>">
			<?php echo Components::icon( 'link', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
			<span><?php echo esc_html__( 'Add new redirect', 'seomila' ); ?></span>
		</a>
		<a class="seomila-btn seomila-btn--ghost" href="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['import'] ?? '' ) ) ); ?>">
			<?php echo Components::icon( 'file', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
			<span><?php echo esc_html__( 'Import / Export', 'seomila' ); ?></span>
		</a>
	</div>

	<div class="seomila-redirect-toolbar">
		<form
			id="seomila-redirects-bulk"
			class="seomila-redirect-bulk"
			method="post"
			action="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['form_post'] ?? '' ) ) ); ?>"
			data-seomila-confirm-if="bulk_action:delete"
			data-seomila-confirm="<?php echo esc_attr__( 'Delete the selected redirect rules? This cannot be undone.', 'seomila' ); ?>"
		>
			<?php wp_nonce_field( 'seomila_redirect_bulk' ); ?>
			<input type="hidden" name="action" value="seomila_redirect_bulk" />
			<label class="screen-reader-text" for="seomila-redirects-bulk-action"><?php echo esc_html__( 'Bulk action', 'seomila' ); ?></label>
			<select id="seomila-redirects-bulk-action" name="bulk_action" class="seomila-select">
				<option value="-1"><?php echo esc_html__( 'Bulk actions', 'seomila' ); ?></option>
				<option value="activate"><?php echo esc_html__( 'Activate', 'seomila' ); ?></option>
				<option value="deactivate"><?php echo esc_html__( 'Deactivate', 'seomila' ); ?></option>
				<option value="reset_hits"><?php echo esc_html__( 'Reset hit counters', 'seomila' ); ?></option>
				<option value="delete"><?php echo esc_html__( 'Delete', 'seomila' ); ?></option>
			</select>
			<button type="submit" class="seomila-btn seomila-btn--ghost seomila-btn--sm"><?php echo esc_html__( 'Apply', 'seomila' ); ?></button>
		</form>

		<form class="seomila-redirect-filters" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
			<input type="hidden" name="page" value="<?php echo esc_attr( RedirectsAdmin::PAGE ); ?>" />
			<label class="screen-reader-text" for="seomila-redirects-search"><?php echo esc_html__( 'Search redirect rules', 'seomila' ); ?></label>
			<input
				type="search"
				id="seomila-redirects-search"
				name="s"
				class="seomila-input"
				value="<?php echo esc_attr( \SeoMila\Core\Value::string( ( $seomila_filters['search'] ?? '' ) ) ); ?>"
				placeholder="<?php echo esc_attr__( 'Search source, destination or note', 'seomila' ); ?>"
			/>
			<label class="screen-reader-text" for="seomila-redirects-status"><?php echo esc_html__( 'Filter by status', 'seomila' ); ?></label>
			<select id="seomila-redirects-status" name="status" class="seomila-select">
				<option value="all"<?php selected( \SeoMila\Core\Value::string( ( $seomila_filters['active'] ?? 'all' ) ), 'all' ); ?>><?php echo esc_html__( 'All statuses', 'seomila' ); ?></option>
				<option value="active"<?php selected( \SeoMila\Core\Value::string( ( $seomila_filters['active'] ?? 'all' ) ), 'active' ); ?>><?php echo esc_html__( 'Active', 'seomila' ); ?></option>
				<option value="inactive"<?php selected( \SeoMila\Core\Value::string( ( $seomila_filters['active'] ?? 'all' ) ), 'inactive' ); ?>><?php echo esc_html__( 'Inactive', 'seomila' ); ?></option>
				<option value="scheduled"<?php selected( \SeoMila\Core\Value::string( ( $seomila_filters['active'] ?? 'all' ) ), 'scheduled' ); ?>><?php echo esc_html__( 'Scheduled', 'seomila' ); ?></option>
				<option value="expired"<?php selected( \SeoMila\Core\Value::string( ( $seomila_filters['active'] ?? 'all' ) ), 'expired' ); ?>><?php echo esc_html__( 'Expired', 'seomila' ); ?></option>
			</select>
			<label class="screen-reader-text" for="seomila-redirects-match"><?php echo esc_html__( 'Filter by match type', 'seomila' ); ?></label>
			<select id="seomila-redirects-match" name="match_type" class="seomila-select">
				<option value="all"<?php selected( \SeoMila\Core\Value::string( ( $seomila_filters['match_type'] ?? 'all' ) ), 'all' ); ?>><?php echo esc_html__( 'All match types', 'seomila' ); ?></option>
				<option value="exact"<?php selected( \SeoMila\Core\Value::string( ( $seomila_filters['match_type'] ?? 'all' ) ), 'exact' ); ?>><?php echo esc_html__( 'Exact', 'seomila' ); ?></option>
				<option value="prefix"<?php selected( \SeoMila\Core\Value::string( ( $seomila_filters['match_type'] ?? 'all' ) ), 'prefix' ); ?>><?php echo esc_html__( 'Prefix', 'seomila' ); ?></option>
				<option value="regex"<?php selected( \SeoMila\Core\Value::string( ( $seomila_filters['match_type'] ?? 'all' ) ), 'regex' ); ?>><?php echo esc_html__( 'Regex', 'seomila' ); ?></option>
			</select>
			<label class="screen-reader-text" for="seomila-redirects-code"><?php echo esc_html__( 'Filter by HTTP status', 'seomila' ); ?></label>
			<select id="seomila-redirects-code" name="code" class="seomila-select">
				<option value="0"<?php selected( \SeoMila\Core\Value::int( ( $seomila_filters['status_code'] ?? 0 ) ), 0 ); ?>><?php echo esc_html__( 'All HTTP statuses', 'seomila' ); ?></option>
				<?php foreach ( RuleValidator::STATUS_CODES as $seomila_code ) : ?>
					<option value="<?php echo esc_attr( \SeoMila\Core\Value::string( $seomila_code ) ); ?>"<?php selected( \SeoMila\Core\Value::int( ( $seomila_filters['status_code'] ?? 0 ) ), $seomila_code ); ?>><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_code ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="seomila-btn seomila-btn--ghost seomila-btn--sm"><?php echo esc_html__( 'Filter', 'seomila' ); ?></button>
			<?php if ( $seomila_has_filters ) : ?>
				<a class="seomila-btn seomila-btn--ghost seomila-btn--sm" href="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['list'] ?? '' ) ) ); ?>"><?php echo esc_html__( 'Reset filters', 'seomila' ); ?></a>
			<?php endif; ?>
		</form>
	</div>

	<?php if ( array() === $seomila_rules ) : ?>
		<div class="seomila-card">
			<?php
			$seomila_empty_state = Components::emptyState(
				__( 'No redirect rules found', 'seomila' ),
				$seomila_has_filters
					? __( 'No rules match the current filters. Reset the filters to see all rules.', 'seomila' )
					: __( 'Create your first redirect rule or import a CSV or JSON file.', 'seomila' )
			);
			echo $seomila_empty_state; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup.
			?>
		</div>
	<?php else : ?>
		<div class="seomila-table-wrap responsive">
			<table class="seomila-table seomila-redirects-table">
				<thead>
					<tr>
						<th scope="col" class="seomila-redirects-table__check">
							<input type="checkbox" data-seomila-redirects-check-all aria-label="<?php echo esc_attr__( 'Select all redirect rules', 'seomila' ); ?>" />
						</th>
						<th scope="col"><?php echo esc_html__( 'Source', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Match', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Destination', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'HTTP status', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Active', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Hits', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Actions', 'seomila' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $seomila_rules as $seomila_rule ) : ?>
						<?php
						$seomila_id         = \SeoMila\Core\Value::int( $seomila_rule['id'] );
						$seomila_code       = \SeoMila\Core\Value::int( $seomila_rule['status_code'] );
						$seomila_type       = \SeoMila\Core\Value::string( $seomila_rule['match_type'] );
						$seomila_is_active  = ! empty( $seomila_rule['is_active'] );
						$seomila_schedule   = RuleValidator::scheduleState( $seomila_rule );
						$seomila_starts     = \SeoMila\Core\Value::string( ( $seomila_rule['starts_at'] ?? '' ) );
						$seomila_ends       = \SeoMila\Core\Value::string( ( $seomila_rule['ends_at'] ?? '' ) );
						$seomila_state_map  = array(
							'active'    => array( __( 'Active', 'seomila' ), 'good' ),
							'inactive'  => array( __( 'Inactive', 'seomila' ), 'off' ),
							'scheduled' => array( __( 'Scheduled', 'seomila' ), 'info' ),
							'expired'   => array( __( 'Expired', 'seomila' ), 'warn' ),
						);
						$seomila_state      = $seomila_state_map[ $seomila_schedule ] ?? $seomila_state_map['inactive'];
						$seomila_hits       = \SeoMila\Core\Value::int( ( $seomila_rule['hits'] ?? 0 ) );
						$seomila_last_hit   = \SeoMila\Core\Value::string( ( $seomila_rule['last_hit_at'] ?? '' ) );
						$seomila_edit_url   = add_query_arg(
							array(
								'page' => RedirectsAdmin::EDIT,
								'id'   => $seomila_id,
							),
							admin_url( 'admin.php' )
						);
						$seomila_toggle_url = \SeoMila\Core\Value::string( ( $seomila_links['form_post'] ?? '' ) );
						?>
						<tr>
							<td class="seomila-redirects-table__check">
								<input
									type="checkbox"
									name="ids[]"
									value="<?php echo esc_attr( \SeoMila\Core\Value::string( $seomila_id ) ); ?>"
									form="seomila-redirects-bulk"
									aria-label="<?php echo esc_attr( sprintf( /* translators: %s: redirect source path. */ __( 'Select %s', 'seomila' ), \SeoMila\Core\Value::string( $seomila_rule['source_path'] ) ) ); ?>"
								/>
							</td>
							<td data-label="<?php echo esc_attr__( 'Source', 'seomila' ); ?>">
								<code class="seomila-redirect-path"><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_rule['source_path'] ) ); ?></code>
								<?php
								$seomila_rule_query_match  = \SeoMila\Core\Value::string( ( $seomila_rule['query_match'] ?? 'any' ) );
								$seomila_rule_source_query = \SeoMila\Core\Value::string( ( $seomila_rule['source_query'] ?? '' ) );
								?>
								<?php if ( 'any' !== $seomila_rule_query_match && '' !== $seomila_rule_source_query ) : ?>
									<span class="seomila-redirect-meta">
										<?php
										echo esc_html(
											sprintf(
												/* translators: 1: query match mode label, 2: query string condition. */
												__( 'Query (%1$s): ?%2$s', 'seomila' ),
												'exact' === $seomila_rule_query_match ? __( 'exact', 'seomila' ) : __( 'contains', 'seomila' ),
												$seomila_rule_source_query
											)
										);
										?>
									</span>
								<?php endif; ?>
								<?php if ( '' !== \SeoMila\Core\Value::string( $seomila_rule['note'] ) ) : ?>
									<span class="seomila-redirect-meta"><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_rule['note'] ) ); ?></span>
								<?php endif; ?>
							</td>
							<td data-label="<?php echo esc_attr__( 'Match', 'seomila' ); ?>">
								<span class="seomila-pill seomila-pill--off"><?php echo esc_html( $seomila_match_types[ $seomila_type ] ?? $seomila_type ); ?></span>
								<?php if ( 'prefix' === $seomila_type && ! empty( $seomila_rule['append_path'] ) ) : ?>
									<span class="seomila-redirect-meta"><?php echo esc_html__( 'Carries suffix', 'seomila' ); ?></span>
								<?php endif; ?>
								<?php if ( 'slug' === \SeoMila\Core\Value::string( ( $seomila_rule['origin'] ?? '' ) ) ) : ?>
									<span class="seomila-badge seomila-badge--info"><?php echo esc_html__( 'Auto', 'seomila' ); ?></span>
								<?php endif; ?>
							</td>
							<td data-label="<?php echo esc_attr__( 'Destination', 'seomila' ); ?>">
								<?php if ( 451 === $seomila_code ) : ?>
									<span class="seomila-muted"><?php echo esc_html__( 'No destination (legal reasons)', 'seomila' ); ?></span>
								<?php elseif ( 410 === $seomila_code ) : ?>
									<span class="seomila-muted"><?php echo esc_html__( 'No destination (Gone)', 'seomila' ); ?></span>
								<?php else : ?>
									<code class="seomila-redirect-path"><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_rule['target_url'] ) ); ?></code>
									<?php if ( ! empty( $seomila_rule['is_external'] ) ) : ?>
										<span class="seomila-badge seomila-badge--info"><?php echo esc_html__( 'External', 'seomila' ); ?></span>
									<?php endif; ?>
								<?php endif; ?>
							</td>
							<td data-label="<?php echo esc_attr__( 'HTTP status', 'seomila' ); ?>">
								<span class="seomila-badge seomila-badge--<?php echo esc_attr( $seomila_code_states[ $seomila_code ] ?? 'off' ); ?>">
									<?php echo esc_html( $seomila_code_labels[ $seomila_code ] ?? \SeoMila\Core\Value::string( $seomila_code ) ); ?>
								</span>
							</td>
							<td data-label="<?php echo esc_attr__( 'Active', 'seomila' ); ?>">
								<span class="seomila-badge seomila-badge--<?php echo esc_attr( $seomila_state[1] ); ?>">
									<?php echo esc_html( $seomila_state[0] ); ?>
								</span>
								<?php if ( 'inactive' !== $seomila_schedule && ( '' !== $seomila_starts || '' !== $seomila_ends ) ) : ?>
									<span class="seomila-redirect-meta">
										<?php
										if ( '' !== $seomila_starts ) {
											echo esc_html( sprintf( /* translators: %s: schedule start date and time. */ __( 'From: %s', 'seomila' ), RuleValidator::scheduleForDisplay( $seomila_starts ) ) );
										}
										if ( '' !== $seomila_starts && '' !== $seomila_ends ) {
											echo ' · ';
										}
										if ( '' !== $seomila_ends ) {
											echo esc_html( sprintf( /* translators: %s: schedule end date and time. */ __( 'Until: %s', 'seomila' ), RuleValidator::scheduleForDisplay( $seomila_ends ) ) );
										}
										?>
									</span>
								<?php endif; ?>
							</td>
							<td data-label="<?php echo esc_attr__( 'Hits', 'seomila' ); ?>">
								<span class="seomila-badge seomila-badge--off"><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_hits ) ); ?></span>
								<?php if ( '' !== $seomila_last_hit ) : ?>
									<span class="seomila-redirect-meta">
										<?php echo esc_html( sprintf( /* translators: %s: date and time of the last redirect hit. */ __( 'Last hit: %s', 'seomila' ), RuleValidator::scheduleForDisplay( $seomila_last_hit ) ) ); ?>
									</span>
								<?php endif; ?>
							</td>
							<td data-label="<?php echo esc_attr__( 'Actions', 'seomila' ); ?>">
								<div class="seomila-redirect-actions">
									<a class="seomila-btn seomila-btn--ghost seomila-btn--sm" href="<?php echo esc_url( $seomila_edit_url ); ?>">
										<?php echo esc_html__( 'Edit', 'seomila' ); ?>
									</a>
									<form class="seomila-redirect-inline-form" method="post" action="<?php echo esc_url( $seomila_toggle_url ); ?>">
										<?php wp_nonce_field( 'seomila_redirect_toggle_' . $seomila_id ); ?>
										<input type="hidden" name="action" value="seomila_redirect_toggle" />
										<input type="hidden" name="id" value="<?php echo esc_attr( \SeoMila\Core\Value::string( $seomila_id ) ); ?>" />
										<input type="hidden" name="active" value="<?php echo esc_attr( $seomila_is_active ? '0' : '1' ); ?>" />
										<button type="submit" class="seomila-btn seomila-btn--ghost seomila-btn--sm">
											<?php echo esc_html( $seomila_is_active ? __( 'Deactivate', 'seomila' ) : __( 'Activate', 'seomila' ) ); ?>
										</button>
									</form>
									<form
										class="seomila-redirect-inline-form"
										method="post"
										action="<?php echo esc_url( $seomila_toggle_url ); ?>"
										data-seomila-confirm="<?php echo esc_attr__( 'Delete this redirect rule? This cannot be undone.', 'seomila' ); ?>"
									>
										<?php wp_nonce_field( 'seomila_redirect_delete_' . $seomila_id ); ?>
										<input type="hidden" name="action" value="seomila_redirect_delete" />
										<input type="hidden" name="id" value="<?php echo esc_attr( \SeoMila\Core\Value::string( $seomila_id ) ); ?>" />
										<button type="submit" class="seomila-btn seomila-btn--ghost-danger seomila-btn--sm">
											<?php echo esc_html__( 'Delete', 'seomila' ); ?>
										</button>
									</form>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<div class="seomila-redirects-footer">
			<p class="seomila-muted">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: total number of redirect rules. */
						__( 'Total rules: %d', 'seomila' ),
						$seomila_total
					)
				);
				?>
			</p>
			<?php if ( $seomila_total_pages > 1 ) : ?>
				<?php
				$seomila_query_args = array( 'page' => RedirectsAdmin::PAGE );

				if ( '' !== \SeoMila\Core\Value::string( ( $seomila_filters['search'] ?? '' ) ) ) {
					$seomila_query_args['s'] = \SeoMila\Core\Value::string( $seomila_filters['search'] );
				}

				if ( 'all' !== \SeoMila\Core\Value::string( ( $seomila_filters['active'] ?? 'all' ) ) ) {
					$seomila_query_args['status'] = \SeoMila\Core\Value::string( $seomila_filters['active'] );
				}

				if ( 'all' !== \SeoMila\Core\Value::string( ( $seomila_filters['match_type'] ?? 'all' ) ) ) {
					$seomila_query_args['match_type'] = \SeoMila\Core\Value::string( $seomila_filters['match_type'] );
				}

				if ( 0 !== \SeoMila\Core\Value::int( ( $seomila_filters['status_code'] ?? 0 ) ) ) {
					$seomila_query_args['code'] = \SeoMila\Core\Value::int( $seomila_filters['status_code'] );
				}

				$seomila_base_url   = add_query_arg( $seomila_query_args, admin_url( 'admin.php' ) );
				$seomila_links_html = paginate_links(
					array(
						'base'      => add_query_arg( 'paged', '%#%', $seomila_base_url ),
						'format'    => '',
						'current'   => $seomila_paged,
						'total'     => $seomila_total_pages,
						'prev_text' => __( 'Previous', 'seomila' ),
						'next_text' => __( 'Next', 'seomila' ),
						'type'      => 'plain',
					)
				);
				?>
				<?php if ( is_string( $seomila_links_html ) && '' !== $seomila_links_html ) : ?>
					<nav class="seomila-redirects-pagination" aria-label="<?php echo esc_attr__( 'Redirect rules pages', 'seomila' ); ?>">
						<?php echo wp_kses_post( $seomila_links_html ); ?>
					</nav>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>

<?php include SEOMILA_DIR . 'admin/views/redirects/partials/page-end.php'; ?>
