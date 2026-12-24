<?php
/**
 * Content analyzer view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data Module view data.
 */

defined( 'ABSPATH' ) || exit;

$seomila_ai_notices = array(
	'selected' => __( 'Document selected.', 'seomila' ),
	'invalid'  => __( 'The selected document is not available for analysis.', 'seomila' ),
);
$seomila_ai_notice  = \SeoMila\Core\Value::string( $data['notice'] ?? '' );
$seomila_ai_rec_url = \SeoMila\Core\Value::string( $data['rec_url'] ?? '' );

$seomila_ai_page = array(
	'title'       => __( 'Content Analyzer', 'seomila' ),
	'description' => __( 'Deterministic structure and quality checks for the selected document. The analyzer never changes the content and runs entirely on this installation.', 'seomila' ),
	'active_tab'  => 'seomila-ai-content',
);
include SEOMILA_DIR . 'admin/views/partials/ai-page-start.php';
?>

	<?php if ( isset( $seomila_ai_notices[ $seomila_ai_notice ] ) ) : ?>
		<?php echo \SeoMila\Admin\Components::notice( $seomila_ai_notices[ $seomila_ai_notice ], 'success' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
	<?php endif; ?>

	<?php include SEOMILA_DIR . 'admin/views/ai/partials/document-selector.php'; ?>

	<?php $seomila_ai_categories = array( 'content_structure', 'content_quality' ); ?>
	<?php include SEOMILA_DIR . 'admin/views/ai/partials/check-table.php'; ?>

	<p class="seomila-muted">
		<?php echo esc_html__( 'Recommendations for the failing checks are collected on the Recommendations page.', 'seomila' ); ?>
	</p>
	<a class="seomila-btn seomila-btn--ghost" href="<?php echo esc_url( $seomila_ai_rec_url ); ?>">
		<?php echo esc_html__( 'Review recommendations', 'seomila' ); ?>
	</a>
<?php include SEOMILA_DIR . 'admin/views/partials/ai-page-end.php'; ?>
