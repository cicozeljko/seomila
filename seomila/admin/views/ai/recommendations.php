<?php
/**
 * AI Search recommendations view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data Prepared by AiAdmin::renderRecommendations().
 */

defined( 'ABSPATH' ) || exit;

$seomila_ai_notice       = \SeoMila\Core\Value::string( $data['notice'] ?? '' );
$seomila_ai_filter       = \SeoMila\Core\Value::string( $data['filter'] ?? 'open' );
$seomila_ai_rec_url      = \SeoMila\Core\Value::string( $data['rec_url'] ?? '' );
$seomila_ai_base_url     = \SeoMila\Core\Value::string( $data['base_url'] ?? '' );
$seomila_ai_analysis_url = \SeoMila\Core\Value::string( $data['analysis_url'] ?? '' );
$seomila_ai_run          = is_array( $data['run'] ?? null ) ? $data['run'] : array();
$seomila_ai_document     = is_array( $seomila_ai_run['document'] ?? null ) ? $seomila_ai_run['document'] : array();
$seomila_ai_document_url = \SeoMila\Core\Value::string( $seomila_ai_document['url'] ?? '' );
$seomila_ai_counts       = array();

foreach ( \SeoMila\Core\Value::map( $data['counts'] ?? array() ) as $seomila_ai_count_key => $seomila_ai_count_value ) {
	$seomila_ai_counts[ $seomila_ai_count_key ] = \SeoMila\Core\Value::int( $seomila_ai_count_value );
}

$seomila_ai_groups = array();

foreach ( \SeoMila\Core\Value::map( $data['groups'] ?? array() ) as $seomila_ai_group_key => $seomila_ai_group_items ) {
	$seomila_ai_groups[ $seomila_ai_group_key ] = \SeoMila\Core\Value::stringRows( $seomila_ai_group_items );
}

$seomila_ai_notices = array(
	'saved'   => __( 'Recommendation updated.', 'seomila' ),
	'invalid' => __( 'The recommendation could not be updated.', 'seomila' ),
);

$seomila_ai_filters = array(
	'open'      => __( 'Open', 'seomila' ),
	'completed' => __( 'Completed', 'seomila' ),
	'ignored'   => __( 'Ignored', 'seomila' ),
	'all'       => __( 'All', 'seomila' ),
);

$seomila_ai_workflow_classes = array(
	'open'      => 'warn',
	'completed' => 'good',
	'ignored'   => 'off',
);

$seomila_ai_page = array(
	'title'       => __( 'AI Search Recommendations', 'seomila' ),
	'description' => __( 'Recommendations are generated from failed and warning checks. Mark them as completed or ignored when you decide how to handle them.', 'seomila' ),
	'active_tab'  => 'seomila-ai-recommendations',
);
include SEOMILA_DIR . 'admin/views/partials/ai-page-start.php';
?>

	<?php if ( isset( $seomila_ai_notices[ $seomila_ai_notice ] ) ) : ?>
		<?php echo \SeoMila\Admin\Components::notice( $seomila_ai_notices[ $seomila_ai_notice ], 'success' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
	<?php endif; ?>

	<nav class="seomila-ai-filters" aria-label="<?php echo esc_attr__( 'Filter recommendations by status', 'seomila' ); ?>">
		<?php foreach ( $seomila_ai_filters as $seomila_ai_key => $seomila_ai_label ) : ?>
			<a
				class="button <?php echo $seomila_ai_filter === $seomila_ai_key ? 'button-primary' : 'button-secondary'; ?>"
				href="<?php echo esc_url( add_query_arg( 'status', $seomila_ai_key, $seomila_ai_rec_url ) ); ?>"
			>
				<?php echo esc_html( $seomila_ai_label ); ?>
				<span class="seomila-ai-count">(<?php echo esc_html( (string) ( $seomila_ai_counts[ $seomila_ai_key ] ?? 0 ) ); ?>)</span>
			</a>
		<?php endforeach; ?>
	</nav>

	<?php if ( array() === $seomila_ai_groups ) : ?>
		<div class="seomila-card">
			<p><?php echo esc_html__( 'No recommendations for this filter. Recompute the analysis if the site changed.', 'seomila' ); ?></p>
			<a class="button button-secondary" href="<?php echo esc_url( $seomila_ai_base_url ); ?>"><?php echo esc_html__( 'Back to the dashboard', 'seomila' ); ?></a>
		</div>
	<?php else : ?>
		<?php foreach ( $seomila_ai_groups as $seomila_ai_category => $seomila_ai_items ) : ?>
			<?php $seomila_ai_category_data = SeoMila\AiSearch\Checks::category( $seomila_ai_category ); ?>
			<section class="seomila-card seomila-ai-group">
				<h2>
					<?php echo esc_html( null === $seomila_ai_category_data ? $seomila_ai_category : $seomila_ai_category_data['label'] ); ?>
					<span class="seomila-ai-count">(<?php echo esc_html( (string) count( $seomila_ai_items ) ); ?>)</span>
				</h2>

				<?php foreach ( $seomila_ai_items as $seomila_ai_item ) : ?>
					<details class="seomila-ai-recommendation">
						<summary>
							<span class="seomila-ai-recommendation__label"><?php echo esc_html( $seomila_ai_item['label'] ?? '' ); ?></span>
							<span class="seomila-pill seomila-pill--<?php echo esc_attr( 'fail' === ( $seomila_ai_item['status'] ?? '' ) ? 'critical' : 'warn' ); ?>">
								<?php echo esc_html( 'fail' === ( $seomila_ai_item['status'] ?? '' ) ? __( 'Issue', 'seomila' ) : __( 'Warning', 'seomila' ) ); ?>
							</span>
							<span class="seomila-pill seomila-pill--off">
								<?php echo esc_html( SeoMila\AiSearch\Recommendations::importanceLabel( $seomila_ai_item['importance'] ?? '' ) ); ?>
							</span>
							<span class="seomila-pill seomila-pill--<?php echo esc_attr( $seomila_ai_workflow_classes[ $seomila_ai_item['workflow'] ?? '' ] ?? 'off' ); ?>">
								<?php echo esc_html( SeoMila\AiSearch\Recommendations::workflowLabel( $seomila_ai_item['workflow'] ?? '' ) ); ?>
							</span>
						</summary>

						<div class="seomila-ai-recommendation__body">
							<p><strong><?php echo esc_html__( 'Issue', 'seomila' ); ?>:</strong> <?php echo esc_html( $seomila_ai_item['issue'] ?? '' ); ?></p>
							<p><strong><?php echo esc_html__( 'Suggested solution', 'seomila' ); ?>:</strong> <?php echo esc_html( $seomila_ai_item['solution'] ?? '' ); ?></p>
							<p class="seomila-muted">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: check kind. */
										__( 'Check type: %s', 'seomila' ),
										'technical' === ( $seomila_ai_item['kind'] ?? '' ) ? __( 'technical measurement', 'seomila' ) : __( 'content heuristic', 'seomila' )
									)
								);
								?>
							</p>
							<?php if ( '' !== $seomila_ai_document_url ) : ?>
								<p>
									<a href="<?php echo esc_url( $seomila_ai_document_url ); ?>"><?php echo esc_html__( 'Open the related document', 'seomila' ); ?></a>
								</p>
							<?php endif; ?>

							<div class="seomila-ai-recommendation__actions">
								<?php foreach ( array( 'completed', 'ignored', 'open' ) as $seomila_ai_status ) : ?>
									<?php if ( ( $seomila_ai_item['workflow'] ?? '' ) === $seomila_ai_status ) : ?>
										<?php continue; ?>
									<?php endif; ?>
									<form action="<?php echo esc_url( $seomila_ai_analysis_url ); ?>" method="post">
										<?php wp_nonce_field( 'seomila_ai_recommendation' ); ?>
										<input type="hidden" name="action" value="seomila_ai_recommendation" />
										<input type="hidden" name="recommendation" value="<?php echo esc_attr( $seomila_ai_item['id'] ?? '' ); ?>" />
										<input type="hidden" name="status" value="<?php echo esc_attr( $seomila_ai_status ); ?>" />
										<button type="submit" class="button button-secondary">
											<?php echo esc_html( SeoMila\AiSearch\Recommendations::workflowLabel( $seomila_ai_status ) ); ?>
										</button>
									</form>
								<?php endforeach; ?>
							</div>
						</div>
					</details>
				<?php endforeach; ?>
			</section>
		<?php endforeach; ?>
	<?php endif; ?>
<?php include SEOMILA_DIR . 'admin/views/partials/ai-page-end.php'; ?>
