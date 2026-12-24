<?php
/**
 * AI Search dashboard view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data Prepared by AiAdmin::buildData().
 */

defined( 'ABSPATH' ) || exit;

$seomila_ai_recommendations = \SeoMila\Core\Value::stringRows( $data['recommendations'] ?? array() );
$seomila_ai_open            = 0;

foreach ( $seomila_ai_recommendations as $seomila_ai_recommendation ) {
	if ( 'open' === ( $seomila_ai_recommendation['workflow'] ?? '' ) ) {
		++$seomila_ai_open;
	}
}

$seomila_ai_notice       = \SeoMila\Core\Value::string( $data['notice'] ?? '' );
$seomila_ai_analysis_url = \SeoMila\Core\Value::string( $data['analysis_url'] ?? '' );
$seomila_ai_rec_url      = \SeoMila\Core\Value::string( $data['rec_url'] ?? '' );
$seomila_ai_last_run     = \SeoMila\Core\Value::int( $data['last_run'] ?? 0 );
$seomila_ai_scoring_raw  = is_array( $data['scoring'] ?? null ) ? $data['scoring'] : array();
$seomila_ai_state        = \SeoMila\Core\Value::string( $seomila_ai_scoring_raw['state'] ?? '' );
$seomila_ai_overall_raw  = $seomila_ai_scoring_raw['overall'] ?? null;
$seomila_ai_overall      = null === $seomila_ai_overall_raw ? null : \SeoMila\Core\Value::int( $seomila_ai_overall_raw );
$seomila_ai_partial      = ! empty( $seomila_ai_scoring_raw['partial'] );
$seomila_ai_checked      = \SeoMila\Core\Value::int( $seomila_ai_scoring_raw['checked_weight'] ?? 0 );
$seomila_ai_total_weight = \SeoMila\Core\Value::int( $seomila_ai_scoring_raw['total_weight'] ?? 0 );
$seomila_ai_totals_raw   = is_array( $seomila_ai_scoring_raw['totals'] ?? null ) ? $seomila_ai_scoring_raw['totals'] : array();
$seomila_ai_totals       = array(
	'passed'      => \SeoMila\Core\Value::int( $seomila_ai_totals_raw['passed'] ?? 0 ),
	'warnings'    => \SeoMila\Core\Value::int( $seomila_ai_totals_raw['warnings'] ?? 0 ),
	'failed'      => \SeoMila\Core\Value::int( $seomila_ai_totals_raw['failed'] ?? 0 ),
	'unavailable' => \SeoMila\Core\Value::int( $seomila_ai_totals_raw['unavailable'] ?? 0 ),
);
$seomila_ai_categories   = array();

foreach ( \SeoMila\Core\Value::rows( $seomila_ai_scoring_raw['categories'] ?? array() ) as $seomila_ai_category_row ) {
	$seomila_ai_category_score = $seomila_ai_category_row['score'] ?? null;
	$seomila_ai_categories[]   = array(
		'label'   => \SeoMila\Core\Value::string( $seomila_ai_category_row['label'] ?? '' ),
		'state'   => \SeoMila\Core\Value::string( $seomila_ai_category_row['state'] ?? '' ),
		'score'   => null === $seomila_ai_category_score ? null : \SeoMila\Core\Value::int( $seomila_ai_category_score ),
		'checked' => \SeoMila\Core\Value::int( $seomila_ai_category_row['checked'] ?? 0 ),
		'total'   => \SeoMila\Core\Value::int( $seomila_ai_category_row['total'] ?? 0 ),
		'weight'  => \SeoMila\Core\Value::int( $seomila_ai_category_row['weight'] ?? 0 ),
	);
}

$seomila_ai_run_raw      = is_array( $data['run'] ?? null ) ? $data['run'] : array();
$seomila_ai_timestamp    = \SeoMila\Core\Value::int( $seomila_ai_run_raw['timestamp'] ?? 0 );
$seomila_ai_document_raw = is_array( $seomila_ai_run_raw['document'] ?? null ) ? $seomila_ai_run_raw['document'] : array();
$seomila_ai_document     = array(
	'title' => \SeoMila\Core\Value::string( $seomila_ai_document_raw['title'] ?? '' ),
	'url'   => \SeoMila\Core\Value::string( $seomila_ai_document_raw['url'] ?? '' ),
);

$seomila_ai_notices = array(
	'recomputed' => __( 'Analysis updated.', 'seomila' ),
	'saved'      => __( 'Recommendation updated.', 'seomila' ),
	'invalid'    => __( 'The recommendation could not be updated.', 'seomila' ),
);

$seomila_ai_page = array(
	'title'       => __( 'AI Search Optimization', 'seomila' ),
	'description' => __( 'Technical and content signals that make a page easier for search and answer engines to access, understand and quote. The score is an internal diagnostic, not a ranking or citation promise.', 'seomila' ),
	'active_tab'  => 'seomila-ai',
);
include SEOMILA_DIR . 'admin/views/partials/ai-page-start.php';
?>

	<?php if ( isset( $seomila_ai_notices[ $seomila_ai_notice ] ) ) : ?>
		<?php echo \SeoMila\Admin\Components::notice( $seomila_ai_notices[ $seomila_ai_notice ], 'success' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
	<?php endif; ?>

	<div class="seomila-ai-overall">
		<div class="seomila-ai-score seomila-ai-score--<?php echo esc_attr( $seomila_ai_state ); ?>">
			<span class="seomila-ai-score__value">
				<?php echo null === $seomila_ai_overall ? '-' : esc_html( (string) $seomila_ai_overall ); ?>
			</span>
			<span class="seomila-ai-score__max">/ 100</span>
		</div>
		<div class="seomila-ai-overall__body">
			<p>
				<span class="seomila-pill seomila-pill--<?php echo esc_attr( $seomila_ai_state ); ?>">
					<?php echo esc_html( SeoMila\AiSearch\Scoring::stateLabel( $seomila_ai_state ) ); ?>
				</span>
				<?php if ( $seomila_ai_partial ) : ?>
					<span class="seomila-pill seomila-pill--warn">
						<?php echo esc_html__( 'Partial measurement', 'seomila' ); ?>
					</span>
				<?php endif; ?>
			</p>
			<p class="seomila-muted">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: measured weight, 2: total weight. */
						__( 'Measured weight: %1$d%% of %2$d%%. Unchecked categories are excluded from the score instead of being counted as pass.', 'seomila' ),
						$seomila_ai_checked,
						$seomila_ai_total_weight
					)
				);
				?>
			</p>
			<p class="seomila-muted">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: passed, 2: warnings, 3: failed, 4: unavailable. */
						__( 'Checks: %1$d passed, %2$d warnings, %3$d failed, %4$d not checked.', 'seomila' ),
						$seomila_ai_totals['passed'],
						$seomila_ai_totals['warnings'],
						$seomila_ai_totals['failed'],
						$seomila_ai_totals['unavailable']
					)
				);
				?>
			</p>
			<p class="seomila-muted">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: date and time. */
						__( 'Analysis generated: %s', 'seomila' ),
						wp_date( 'Y-m-d H:i', $seomila_ai_timestamp )
					)
				);
				?>
				<?php if ( $seomila_ai_last_run > 0 ) : ?>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: date and time. */
							__( 'Last manual run: %s', 'seomila' ),
							wp_date( 'Y-m-d H:i', $seomila_ai_last_run )
						)
					);
					?>
				<?php endif; ?>
			</p>
			<form action="<?php echo esc_url( $seomila_ai_analysis_url ); ?>" method="post" class="seomila-ai-actions">
				<?php wp_nonce_field( 'seomila_ai_recompute' ); ?>
				<input type="hidden" name="action" value="seomila_ai_recompute" />
				<button type="submit" class="button button-primary">
					<?php echo esc_html__( 'Run analysis again', 'seomila' ); ?>
				</button>
			</form>
		</div>
	</div>

	<p class="seomila-muted">
		<?php
		echo esc_html(
			sprintf(
				/* translators: %s: document title. */
				__( 'Content checks are measured on: %s', 'seomila' ),
				'' !== $seomila_ai_document['title'] ? $seomila_ai_document['title'] : __( 'no published document found', 'seomila' )
			)
		);
		?>
		<?php if ( '' !== $seomila_ai_document['url'] ) : ?>
			<a href="<?php echo esc_url( $seomila_ai_document['url'] ); ?>"><?php echo esc_html__( 'Open document', 'seomila' ); ?></a>
		<?php endif; ?>
	</p>

	<div class="seomila-grid seomila-ai-categories">
		<?php foreach ( $seomila_ai_categories as $seomila_ai_category ) : ?>
			<section class="seomila-card seomila-ai-category">
				<h2><?php echo esc_html( $seomila_ai_category['label'] ); ?></h2>
				<p class="seomila-ai-category__score">
					<strong><?php echo null === $seomila_ai_category['score'] ? '-' : esc_html( (string) $seomila_ai_category['score'] ); ?></strong>
					<span class="seomila-pill seomila-pill--<?php echo esc_attr( $seomila_ai_category['state'] ); ?>">
						<?php echo esc_html( SeoMila\AiSearch\Scoring::stateLabel( $seomila_ai_category['state'] ) ); ?>
					</span>
				</p>
				<div class="seomila-ai-bar" role="presentation">
					<span
						class="seomila-ai-bar__fill seomila-ai-bar__fill--<?php echo esc_attr( $seomila_ai_category['state'] ); ?>"
						style="width: <?php echo esc_attr( (string) ( null === $seomila_ai_category['score'] ? 0 : $seomila_ai_category['score'] ) ); ?>%"
					></span>
				</div>
				<p class="seomila-muted">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: checked checks, 2: total checks, 3: weight. */
							__( '%1$d of %2$d checks measured, weight %3$d%%.', 'seomila' ),
							$seomila_ai_category['checked'],
							$seomila_ai_category['total'],
							$seomila_ai_category['weight']
						)
					);
					?>
				</p>
			</section>
		<?php endforeach; ?>
	</div>

	<div class="seomila-ai-columns">
		<section class="seomila-card">
			<h2><?php echo esc_html__( 'Recommendations', 'seomila' ); ?></h2>
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: open recommendations. */
						_n( '%d open recommendation.', '%d open recommendations.', $seomila_ai_open, 'seomila' ),
						$seomila_ai_open
					)
				);
				?>
			</p>
			<p class="seomila-muted">
				<?php echo esc_html__( 'Every recommendation comes from a measured check and explains what to change; nothing is applied automatically.', 'seomila' ); ?>
			</p>
			<a class="button button-secondary" href="<?php echo esc_url( $seomila_ai_rec_url ); ?>">
				<?php echo esc_html__( 'Review recommendations', 'seomila' ); ?>
			</a>
		</section>

		<section class="seomila-card">
			<h2><?php echo esc_html__( 'How the score works', 'seomila' ); ?></h2>
			<table class="seomila-ai-weights">
				<caption class="screen-reader-text"><?php echo esc_html__( 'Category weights', 'seomila' ); ?></caption>
				<thead>
					<tr>
						<th scope="col"><?php echo esc_html__( 'Category', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Weight', 'seomila' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $seomila_ai_categories as $seomila_ai_category ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $seomila_ai_category['label'] ); ?></th>
							<td><?php echo esc_html( (string) $seomila_ai_category['weight'] ); ?>%</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<ul class="seomila-list seomila-ai-legend">
				<li><?php echo esc_html__( 'Technical: measured from robots.txt, HTTP responses, headers, meta tags and JSON-LD.', 'seomila' ); ?></li>
				<li><?php echo esc_html__( 'Heuristic: a deterministic content rule, labelled as a heuristic and never presented as truth verification.', 'seomila' ); ?></li>
				<li><?php echo esc_html__( 'Unavailable checks are excluded; the category becomes "Not checked" instead of passing.', 'seomila' ); ?></li>
				<li><?php echo esc_html__( 'A pass is worth 1, a warning 0.5, a failure 0; within a category every measured check has equal weight.', 'seomila' ); ?></li>
			</ul>
		</section>
	</div>
<?php include SEOMILA_DIR . 'admin/views/partials/ai-page-end.php'; ?>
