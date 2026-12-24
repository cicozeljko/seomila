<?php
/**
 * Answer optimization view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data Module view data.
 */

defined( 'ABSPATH' ) || exit;

$seomila_ai_ids = array(
	'structure_questions',
	'structure_direct_answers',
	'structure_definitions',
	'structure_steps',
	'structure_lists_tables',
);

$seomila_ai_run       = is_array( $data['run'] ?? null ) ? $data['run'] : array();
$seomila_ai_questions = \SeoMila\Core\Value::int( $seomila_ai_run['questions'] ?? 0 );

$seomila_ai_page = array(
	'title'       => __( 'Answer Optimization', 'seomila' ),
	'description' => __( 'Signals that make content easier to answer: clear questions, short direct answers, definitions and structured steps. Nothing is generated or inserted automatically.', 'seomila' ),
	'active_tab'  => 'seomila-ai-answers',
);
include SEOMILA_DIR . 'admin/views/partials/ai-page-start.php';
?>

	<?php include SEOMILA_DIR . 'admin/views/ai/partials/document-selector.php'; ?>

	<?php if ( $seomila_ai_questions > 0 ) : ?>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %d: question headings. */
					_n( '%d question heading found in the content.', '%d question headings found in the content.', $seomila_ai_questions, 'seomila' ),
					$seomila_ai_questions
				)
			);
			?>
		</p>
	<?php endif; ?>

	<?php include SEOMILA_DIR . 'admin/views/ai/partials/check-table.php'; ?>

	<p class="seomila-muted">
		<?php echo esc_html__( 'Question detection is a local heuristic based on heading text. SeoMila does not generate answers and cannot verify the facts in them.', 'seomila' ); ?>
	</p>
<?php include SEOMILA_DIR . 'admin/views/partials/ai-page-end.php'; ?>
