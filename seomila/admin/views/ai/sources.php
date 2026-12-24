<?php
/**
 * Source and citation view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data Module view data.
 */

defined( 'ABSPATH' ) || exit;

$seomila_ai_notices      = array(
	'links'   => __( 'Link check completed.', 'seomila' ),
	'invalid' => __( 'No document available for the link check.', 'seomila' ),
);
$seomila_ai_notice       = \SeoMila\Core\Value::string( $data['notice'] ?? '' );
$seomila_ai_analysis_url = \SeoMila\Core\Value::string( $data['analysis_url'] ?? '' );

$seomila_ai_page = array(
	'title'       => __( 'Source & Citations', 'seomila' ),
	'description' => __( 'Source transparency checks: external and internal links, author information and references. A well-known domain is only a signal, never proof of authority.', 'seomila' ),
	'active_tab'  => 'seomila-ai-sources',
);
include SEOMILA_DIR . 'admin/views/partials/ai-page-start.php';
?>

	<?php if ( isset( $seomila_ai_notices[ $seomila_ai_notice ] ) ) : ?>
		<?php echo \SeoMila\Admin\Components::notice( $seomila_ai_notices[ $seomila_ai_notice ], 'success' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
	<?php endif; ?>

	<?php include SEOMILA_DIR . 'admin/views/ai/partials/document-selector.php'; ?>

	<form action="<?php echo esc_url( $seomila_ai_analysis_url ); ?>" method="post" class="seomila-ai-actions">
		<?php wp_nonce_field( 'seomila_ai_link_check' ); ?>
		<input type="hidden" name="action" value="seomila_ai_link_check" />
		<button type="submit" class="button button-secondary">
			<?php echo esc_html__( 'Check external links', 'seomila' ); ?>
		</button>
		<span class="seomila-muted">
			<?php echo esc_html__( 'Checks up to 10 links with a short timeout. This is the only action that contacts third-party sites, and only when you click it.', 'seomila' ); ?>
		</span>
	</form>

	<?php $seomila_ai_categories = array( 'sources' ); ?>
	<?php include SEOMILA_DIR . 'admin/views/ai/partials/check-table.php'; ?>

	<p class="seomila-muted">
		<?php echo esc_html__( 'Broken-link results are cached for one day and only report 404 or 410 responses as broken; timeouts and server errors are reported as unverified.', 'seomila' ); ?>
	</p>
<?php include SEOMILA_DIR . 'admin/views/partials/ai-page-end.php'; ?>
