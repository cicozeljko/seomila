<?php
/**
 * 404 log view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data View data prepared by RedirectsAdmin::logData().
 */

use SeoMila\Admin\Components;
use SeoMila\Redirects\Admin\RedirectsAdmin;

defined( 'ABSPATH' ) || exit;

$seomila_entries     = array_map( array( \SeoMila\Redirects\LogRepository::class, 'hydrate' ), \SeoMila\Core\Value::rows( $data['entries'] ?? array() ) );
$seomila_filters     = is_array( $data['filters'] ?? null ) ? $data['filters'] : array();
$seomila_links       = is_array( $data['links'] ?? null ) ? $data['links'] : array();
$seomila_notices     = \SeoMila\Core\Value::rows( $data['notices'] ?? array() );
$seomila_total       = \SeoMila\Core\Value::int( ( $data['total'] ?? 0 ) );
$seomila_total_hits  = \SeoMila\Core\Value::int( ( $data['total_hits'] ?? 0 ) );
$seomila_total_pages = \SeoMila\Core\Value::int( ( $data['total_pages'] ?? 1 ) );
$seomila_paged       = max( 1, \SeoMila\Core\Value::int( ( $data['paged'] ?? 1 ) ) );
$seomila_enabled     = ! empty( $data['enabled'] );
$seomila_log_enabled = ! empty( $data['log_enabled'] );
$seomila_table_ok    = ! empty( $data['table_ok'] );
$seomila_has_filters = '' !== \SeoMila\Core\Value::string( ( $seomila_filters['search'] ?? '' ) ) || 'hits_desc' !== \SeoMila\Core\Value::string( ( $seomila_filters['sort'] ?? 'hits_desc' ) );

$seomila_redirect_page = array(
	'title'       => __( '404 Log', 'seomila' ),
	'description' => __( 'Review grouped frontend 404 requests and turn them into redirects. SeoMila stores only the normalized path, hit count and first/last seen timestamps: no IP address, user agent, referrer or query string.', 'seomila' ),
	'active_tab'  => RedirectsAdmin::LOG,
	'badges'      => array(
		array(
			'label' => $seomila_enabled && $seomila_log_enabled ? __( '404 logging enabled', 'seomila' ) : __( '404 logging disabled', 'seomila' ),
			'state' => $seomila_enabled && $seomila_log_enabled ? 'good' : 'off',
		),
		array(
			'label' => sprintf(
				/* translators: %d: number of grouped 404 URLs. */
				__( 'Logged URLs: %d', 'seomila' ),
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
		<?php echo Components::notice( __( 'The 404 log table is not available yet. Reload this screen or enable the module in Settings to create it.', 'seomila' ), 'error' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
	<?php endif; ?>

	<?php if ( ! $seomila_enabled ) : ?>
		<div class="seomila-alert seomila-alert--warn" role="status">
			<span class="seomila-alert__icon"><?php echo Components::icon( 'warning', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?></span>
			<p>
				<?php echo esc_html__( 'The redirect module is disabled, so 404 requests are not being logged. Existing entries stay available below.', 'seomila' ); ?>
				<a href="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['settings'] ?? '' ) ) ); ?>"><?php echo esc_html__( 'Open redirect settings', 'seomila' ); ?></a>
			</p>
		</div>
	<?php elseif ( ! $seomila_log_enabled ) : ?>
		<div class="seomila-alert seomila-alert--warn" role="status">
			<span class="seomila-alert__icon"><?php echo Components::icon( 'warning', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?></span>
			<p>
				<?php echo esc_html__( '404 logging is disabled in Redirect settings. Existing entries stay available below.', 'seomila' ); ?>
				<a href="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['settings'] ?? '' ) ) ); ?>"><?php echo esc_html__( 'Open redirect settings', 'seomila' ); ?></a>
			</p>
		</div>
	<?php endif; ?>

	<?php if ( array() === $seomila_entries ) : ?>
		<div class="seomila-card">
			<?php
			$seomila_empty_state = Components::emptyState(
				__( 'No 404 requests found', 'seomila' ),
				$seomila_has_filters
					? __( 'No logged paths match the current filters. Reset the filters to see all entries.', 'seomila' )
					: __( 'No frontend 404 requests have been logged yet.', 'seomila' )
			);
			echo $seomila_empty_state; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup.
			?>
		</div>
	<?php else : ?>
		<div class="seomila-redirect-toolbar">
			<div class="seomila-redirect-bulk">
				<form
					id="seomila-redirects-log-bulk"
					class="seomila-redirect-inline-form"
					method="post"
					action="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['form_post'] ?? '' ) ) ); ?>"
					data-seomila-confirm="<?php echo esc_attr__( 'Delete the selected 404 log entries? This cannot be undone.', 'seomila' ); ?>"
				>
					<?php wp_nonce_field( 'seomila_redirect_log_delete' ); ?>
					<input type="hidden" name="action" value="seomila_redirect_log_delete" />
					<button type="submit" class="seomila-btn seomila-btn--ghost-danger seomila-btn--sm"><?php echo esc_html__( 'Delete selected', 'seomila' ); ?></button>
				</form>
				<form
					class="seomila-redirect-inline-form"
					method="post"
					action="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['form_post'] ?? '' ) ) ); ?>"
					data-seomila-confirm="<?php echo esc_attr__( 'Clear the entire 404 log? This cannot be undone.', 'seomila' ); ?>"
				>
					<?php wp_nonce_field( 'seomila_redirect_log_clear' ); ?>
					<input type="hidden" name="action" value="seomila_redirect_log_clear" />
					<button type="submit" class="seomila-btn seomila-btn--ghost-danger seomila-btn--sm"><?php echo esc_html__( 'Clear log', 'seomila' ); ?></button>
				</form>
			</div>

			<form class="seomila-redirect-filters" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="<?php echo esc_attr( RedirectsAdmin::LOG ); ?>" />
				<label class="screen-reader-text" for="seomila-404-log-search"><?php echo esc_html__( 'Search 404 log', 'seomila' ); ?></label>
				<input
					type="search"
					id="seomila-404-log-search"
					name="s"
					class="seomila-input"
					value="<?php echo esc_attr( \SeoMila\Core\Value::string( ( $seomila_filters['search'] ?? '' ) ) ); ?>"
					placeholder="<?php echo esc_attr__( 'Search logged paths', 'seomila' ); ?>"
				/>
				<label class="screen-reader-text" for="seomila-404-log-sort"><?php echo esc_html__( 'Sort 404 log', 'seomila' ); ?></label>
				<select id="seomila-404-log-sort" name="sort" class="seomila-select">
					<option value="hits_desc"<?php selected( \SeoMila\Core\Value::string( ( $seomila_filters['sort'] ?? 'hits_desc' ) ), 'hits_desc' ); ?>><?php echo esc_html__( 'Most hits', 'seomila' ); ?></option>
					<option value="last_seen_desc"<?php selected( \SeoMila\Core\Value::string( ( $seomila_filters['sort'] ?? 'hits_desc' ) ), 'last_seen_desc' ); ?>><?php echo esc_html__( 'Recently seen', 'seomila' ); ?></option>
					<option value="path_asc"<?php selected( \SeoMila\Core\Value::string( ( $seomila_filters['sort'] ?? 'hits_desc' ) ), 'path_asc' ); ?>><?php echo esc_html__( 'Path (A-Z)', 'seomila' ); ?></option>
				</select>
				<button type="submit" class="seomila-btn seomila-btn--ghost seomila-btn--sm"><?php echo esc_html__( 'Filter', 'seomila' ); ?></button>
				<?php if ( $seomila_has_filters ) : ?>
					<a class="seomila-btn seomila-btn--ghost seomila-btn--sm" href="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['log'] ?? '' ) ) ); ?>"><?php echo esc_html__( 'Reset filters', 'seomila' ); ?></a>
				<?php endif; ?>
			</form>
		</div>

		<div class="seomila-table-wrap responsive">
			<table class="seomila-table seomila-redirects-table">
				<thead>
					<tr>
						<th scope="col" class="seomila-redirects-table__check">
							<input type="checkbox" data-seomila-redirects-check-all aria-label="<?php echo esc_attr__( 'Select all 404 log entries', 'seomila' ); ?>" />
						</th>
						<th scope="col"><?php echo esc_html__( 'Path', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Hits', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Last seen', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Actions', 'seomila' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $seomila_entries as $seomila_entry ) : ?>
						<?php
						$seomila_entry_id   = \SeoMila\Core\Value::int( $seomila_entry['id'] );
						$seomila_entry_path = \SeoMila\Core\Value::string( $seomila_entry['path'] );
						$seomila_redirect   = add_query_arg(
							array(
								'page'   => RedirectsAdmin::EDIT,
								'source' => $seomila_entry_path,
							),
							admin_url( 'admin.php' )
						);
						$seomila_first_ts   = strtotime( \SeoMila\Core\Value::string( $seomila_entry['first_seen_at'] ) . ' UTC' );
						$seomila_last_ts    = strtotime( \SeoMila\Core\Value::string( $seomila_entry['last_seen_at'] ) . ' UTC' );
						$seomila_first_date = false !== $seomila_first_ts ? wp_date( 'Y-m-d H:i', $seomila_first_ts ) : \SeoMila\Core\Value::string( $seomila_entry['first_seen_at'] );
						$seomila_last_date  = false !== $seomila_last_ts ? wp_date( 'Y-m-d H:i', $seomila_last_ts ) : \SeoMila\Core\Value::string( $seomila_entry['last_seen_at'] );

						if ( false === $seomila_first_date ) {
							$seomila_first_date = \SeoMila\Core\Value::string( $seomila_entry['first_seen_at'] );
						}

						if ( false === $seomila_last_date ) {
							$seomila_last_date = \SeoMila\Core\Value::string( $seomila_entry['last_seen_at'] );
						}
						?>
						<tr>
							<td class="seomila-redirects-table__check">
								<input
									type="checkbox"
									name="ids[]"
									value="<?php echo esc_attr( \SeoMila\Core\Value::string( $seomila_entry_id ) ); ?>"
									form="seomila-redirects-log-bulk"
									aria-label="<?php echo esc_attr( sprintf( /* translators: %s: logged 404 path. */ __( 'Select %s', 'seomila' ), $seomila_entry_path ) ); ?>"
								/>
							</td>
							<td data-label="<?php echo esc_attr__( 'Path', 'seomila' ); ?>">
								<code class="seomila-redirect-path"><?php echo esc_html( $seomila_entry_path ); ?></code>
								<span class="seomila-redirect-meta">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: first seen date and time. */
											__( 'First seen: %s', 'seomila' ),
											$seomila_first_date
										)
									);
									?>
								</span>
							</td>
							<td data-label="<?php echo esc_attr__( 'Hits', 'seomila' ); ?>">
								<span class="seomila-badge seomila-badge--warn"><?php echo esc_html( \SeoMila\Core\Value::string( \SeoMila\Core\Value::int( $seomila_entry['hits'] ) ) ); ?></span>
							</td>
							<td data-label="<?php echo esc_attr__( 'Last seen', 'seomila' ); ?>">
								<?php echo esc_html( $seomila_last_date ); ?>
							</td>
							<td data-label="<?php echo esc_attr__( 'Actions', 'seomila' ); ?>">
								<div class="seomila-redirect-actions">
									<a class="seomila-btn seomila-btn--primary seomila-btn--sm" href="<?php echo esc_url( $seomila_redirect ); ?>">
										<?php echo esc_html__( 'Create redirect', 'seomila' ); ?>
									</a>
									<form
										class="seomila-redirect-inline-form"
										method="post"
										action="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['form_post'] ?? '' ) ) ); ?>"
										data-seomila-confirm="<?php echo esc_attr__( 'Delete this 404 log entry?', 'seomila' ); ?>"
									>
										<?php wp_nonce_field( 'seomila_redirect_log_delete' ); ?>
										<input type="hidden" name="action" value="seomila_redirect_log_delete" />
										<input type="hidden" name="ids[]" value="<?php echo esc_attr( \SeoMila\Core\Value::string( $seomila_entry_id ) ); ?>" />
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
						/* translators: 1: number of unique logged paths, 2: total hit count. */
						__( 'Logged paths: %1$d, total hits: %2$d.', 'seomila' ),
						$seomila_total,
						$seomila_total_hits
					)
				);
				?>
			</p>
			<?php if ( $seomila_total_pages > 1 ) : ?>
				<?php
				$seomila_query_args = array( 'page' => RedirectsAdmin::LOG );

				if ( '' !== \SeoMila\Core\Value::string( ( $seomila_filters['search'] ?? '' ) ) ) {
					$seomila_query_args['s'] = \SeoMila\Core\Value::string( $seomila_filters['search'] );
				}

				if ( 'hits_desc' !== \SeoMila\Core\Value::string( ( $seomila_filters['sort'] ?? 'hits_desc' ) ) ) {
					$seomila_query_args['sort'] = \SeoMila\Core\Value::string( $seomila_filters['sort'] );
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
					<nav class="seomila-redirects-pagination" aria-label="<?php echo esc_attr__( '404 log pages', 'seomila' ); ?>">
						<?php echo wp_kses_post( $seomila_links_html ); ?>
					</nav>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	<?php endif; ?>

<?php include SEOMILA_DIR . 'admin/views/redirects/partials/page-end.php'; ?>
