<?php
/**
 * AI visibility monitor view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data Module view data.
 */

defined( 'ABSPATH' ) || exit;

$seomila_ai_list_raw  = is_array( $data['visibility'] ?? null ) ? $data['visibility'] : array();
$seomila_ai_list      = array(
	'items' => \SeoMila\Core\Value::stringRows( $seomila_ai_list_raw['items'] ?? array() ),
	'page'  => max( 1, \SeoMila\Core\Value::int( $seomila_ai_list_raw['page'] ?? 1 ) ),
	'pages' => max( 1, \SeoMila\Core\Value::int( $seomila_ai_list_raw['pages'] ?? 1 ) ),
);
$seomila_ai_platforms = \SeoMila\Core\Value::stringMap( $data['platforms'] ?? array() );
$seomila_ai_citations = \SeoMila\Core\Value::stringMap( $data['citations'] ?? array() );
$seomila_ai_notice    = \SeoMila\Core\Value::string( $data['notice'] ?? '' );
$seomila_ai_action    = \SeoMila\Core\Value::string( $data['analysis_url'] ?? '' );
$seomila_ai_base      = add_query_arg( 'page', 'seomila-ai-visibility', admin_url( 'admin.php' ) );
$seomila_ai_today     = wp_date( 'Y-m-d' );

if ( false === $seomila_ai_today ) {
	$seomila_ai_today = gmdate( 'Y-m-d' );
}

$seomila_ai_notices = array(
	'added'   => __( 'Record added.', 'seomila' ),
	'deleted' => __( 'Record deleted.', 'seomila' ),
	'invalid' => __( 'The record could not be saved.', 'seomila' ),
);

$seomila_ai_page = array(
	'title'       => __( 'AI Visibility Monitor', 'seomila' ),
	'description' => __( 'Manual tracking of AI citations. SeoMila has no access to private AI indexes and does not scrape any AI platform; every record is entered by an administrator.', 'seomila' ),
	'active_tab'  => 'seomila-ai-visibility',
);
include SEOMILA_DIR . 'admin/views/partials/ai-page-start.php';
?>

	<?php if ( isset( $seomila_ai_notices[ $seomila_ai_notice ] ) ) : ?>
		<?php echo \SeoMila\Admin\Components::notice( $seomila_ai_notices[ $seomila_ai_notice ], 'success' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
	<?php endif; ?>

	<section class="seomila-card seomila-ai-visibility-form">
		<h2><?php echo esc_html__( 'Add observation', 'seomila' ); ?></h2>
		<form action="<?php echo esc_url( $seomila_ai_action ); ?>" method="post" class="seomila-ai-record">
			<?php wp_nonce_field( 'seomila_ai_visibility_add' ); ?>
			<input type="hidden" name="action" value="seomila_ai_visibility_add" />

			<div class="seomila-ai-record__field seomila-ai-record__field--date">
				<label for="seomila-ai-date"><?php echo esc_html__( 'Date', 'seomila' ); ?></label>
				<input type="date" id="seomila-ai-date" name="date" class="seomila-input" value="<?php echo esc_attr( $seomila_ai_today ); ?>" required />
			</div>
			<div class="seomila-ai-record__field seomila-ai-record__field--platform">
				<label for="seomila-ai-platform"><?php echo esc_html__( 'Platform', 'seomila' ); ?></label>
				<select id="seomila-ai-platform" name="platform" class="seomila-select">
					<?php foreach ( $seomila_ai_platforms as $seomila_ai_key => $seomila_ai_label ) : ?>
						<option value="<?php echo esc_attr( $seomila_ai_key ); ?>"><?php echo esc_html( $seomila_ai_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="seomila-ai-record__field seomila-ai-record__field--citation">
				<label for="seomila-ai-citation"><?php echo esc_html__( 'Citation', 'seomila' ); ?></label>
				<select id="seomila-ai-citation" name="citation" class="seomila-select">
					<?php foreach ( $seomila_ai_citations as $seomila_ai_key => $seomila_ai_label ) : ?>
						<option value="<?php echo esc_attr( $seomila_ai_key ); ?>"><?php echo esc_html( $seomila_ai_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="seomila-ai-record__field seomila-ai-record__field--query">
				<label for="seomila-ai-query"><?php echo esc_html__( 'Search query', 'seomila' ); ?></label>
				<input type="text" id="seomila-ai-query" name="query" class="seomila-input" maxlength="200" required />
			</div>
			<div class="seomila-ai-record__field seomila-ai-record__field--url">
				<label for="seomila-ai-url"><?php echo esc_html__( 'URL observed', 'seomila' ); ?></label>
				<input type="url" id="seomila-ai-url" name="url" class="seomila-input" />
			</div>
			<div class="seomila-ai-record__field seomila-ai-record__field--source">
				<label for="seomila-ai-source"><?php echo esc_html__( 'Source URL', 'seomila' ); ?></label>
				<input type="url" id="seomila-ai-source" name="source_url" class="seomila-input" />
			</div>
			<div class="seomila-ai-record__field seomila-ai-record__field--notes">
				<label for="seomila-ai-notes"><?php echo esc_html__( 'Notes', 'seomila' ); ?></label>
				<textarea id="seomila-ai-notes" name="notes" rows="3" class="seomila-textarea" maxlength="1000"></textarea>
			</div>
			<div class="seomila-ai-record__actions">
				<button type="submit" class="button button-primary"><?php echo esc_html__( 'Add record', 'seomila' ); ?></button>
			</div>
		</form>
	</section>

	<section class="seomila-card">
		<h2><?php echo esc_html__( 'Observations', 'seomila' ); ?></h2>
		<?php if ( array() === $seomila_ai_list['items'] ) : ?>
			<p class="seomila-muted"><?php echo esc_html__( 'No observations recorded yet.', 'seomila' ); ?></p>
		<?php else : ?>
			<div class="seomila-table-wrap responsive">
<table class="seomila-ai-table widefat striped">
				<caption class="screen-reader-text"><?php echo esc_html__( 'Recorded AI citations', 'seomila' ); ?></caption>
				<thead>
					<tr>
						<th scope="col"><?php echo esc_html__( 'Date', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Platform', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Query', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Citation', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'URL', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Notes', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Action', 'seomila' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $seomila_ai_list['items'] as $seomila_ai_record ) : ?>
						<?php
						$seomila_ai_platform_key = $seomila_ai_record['platform'] ?? '';
						$seomila_ai_citation_key = $seomila_ai_record['citation'] ?? '';
						$seomila_ai_record_url   = $seomila_ai_record['url'] ?? '';
						?>
						<tr>
							<th scope="row"><?php echo esc_html( $seomila_ai_record['date'] ?? '' ); ?></th>
							<td data-label="<?php echo esc_attr__( 'Platform', 'seomila' ); ?>"><?php echo esc_html( $seomila_ai_platforms[ $seomila_ai_platform_key ] ?? $seomila_ai_platform_key ); ?></td>
							<td data-label="<?php echo esc_attr__( 'Query', 'seomila' ); ?>"><?php echo esc_html( $seomila_ai_record['query'] ?? '' ); ?></td>
							<td data-label="<?php echo esc_attr__( 'Citation', 'seomila' ); ?>"><?php echo esc_html( $seomila_ai_citations[ $seomila_ai_citation_key ] ?? $seomila_ai_citation_key ); ?></td>
							<td data-label="<?php echo esc_attr__( 'URL', 'seomila' ); ?>">
								<?php if ( '' !== $seomila_ai_record_url ) : ?>
									<a href="<?php echo esc_url( $seomila_ai_record_url ); ?>"><?php echo esc_html__( 'Open', 'seomila' ); ?></a>
								<?php else : ?>
									<span class="seomila-muted">-</span>
								<?php endif; ?>
							</td>
							<td data-label="<?php echo esc_attr__( 'Notes', 'seomila' ); ?>"><?php echo esc_html( $seomila_ai_record['notes'] ?? '' ); ?></td>
							<td data-label="<?php echo esc_attr__( 'Action', 'seomila' ); ?>">
								<form action="<?php echo esc_url( $seomila_ai_action ); ?>" method="post">
									<?php wp_nonce_field( 'seomila_ai_visibility_delete' ); ?>
									<input type="hidden" name="action" value="seomila_ai_visibility_delete" />
									<input type="hidden" name="record" value="<?php echo esc_attr( $seomila_ai_record['id'] ?? '' ); ?>" />
									<button type="submit" class="button-link seomila-image__remove"><?php echo esc_html__( 'Delete', 'seomila' ); ?></button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
</div>

			<?php if ( $seomila_ai_list['pages'] > 1 ) : ?>
				<p class="seomila-ai-pagination">
					<?php if ( $seomila_ai_list['page'] > 1 ) : ?>
						<a class="button button-secondary" href="<?php echo esc_url( add_query_arg( 'paged', $seomila_ai_list['page'] - 1, $seomila_ai_base ) ); ?>">&laquo; <?php echo esc_html__( 'Previous', 'seomila' ); ?></a>
					<?php endif; ?>
					<span class="seomila-muted">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: current page, 2: total pages. */
								__( 'Page %1$d of %2$d', 'seomila' ),
								$seomila_ai_list['page'],
								$seomila_ai_list['pages']
							)
						);
						?>
					</span>
					<?php if ( $seomila_ai_list['page'] < $seomila_ai_list['pages'] ) : ?>
						<a class="button button-secondary" href="<?php echo esc_url( add_query_arg( 'paged', $seomila_ai_list['page'] + 1, $seomila_ai_base ) ); ?>"><?php echo esc_html__( 'Next', 'seomila' ); ?> &raquo;</a>
					<?php endif; ?>
				</p>
			<?php endif; ?>
		<?php endif; ?>
	</section>
<?php include SEOMILA_DIR . 'admin/views/partials/ai-page-end.php'; ?>
