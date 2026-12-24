<?php
/**
 * Entity analysis view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data Module view data.
 */

defined( 'ABSPATH' ) || exit;

$seomila_ai_run    = is_array( $data['run'] ?? null ) ? $data['run'] : array();
$seomila_ai_entity = \SeoMila\Core\Value::stringMap( $seomila_ai_run['entity'] ?? array() );

$seomila_ai_page = array(
	'title'       => __( 'Entity Analysis', 'seomila' ),
	'description' => __( 'Rule-based entity signals: the configured identity, how its name is used in the content, and whether the structured data describes it. This is not AI entity recognition.', 'seomila' ),
	'active_tab'  => 'seomila-ai-entities',
);
include SEOMILA_DIR . 'admin/views/partials/ai-page-start.php';
?>

	<?php include SEOMILA_DIR . 'admin/views/ai/partials/document-selector.php'; ?>

	<div class="seomila-card">
		<h2><?php echo esc_html__( 'Detected entity', 'seomila' ); ?></h2>
		<?php if ( '' !== ( $seomila_ai_entity['name'] ?? '' ) ) : ?>
			<p><strong><?php echo esc_html( $seomila_ai_entity['name'] ?? '' ); ?></strong></p>
			<p class="seomila-muted">
				<?php
				echo esc_html(
					'settings' === ( $seomila_ai_entity['source'] ?? '' )
						? __( 'Source: the identity configured in the Schema settings.', 'seomila' )
						: __( 'Source: the WordPress site title, because no identity is configured.', 'seomila' )
				);
				?>
			</p>
		<?php else : ?>
			<p class="seomila-muted"><?php echo esc_html__( 'No entity name available.', 'seomila' ); ?></p>
		<?php endif; ?>
	</div>

	<?php $seomila_ai_categories = array( 'entity' ); ?>
	<?php include SEOMILA_DIR . 'admin/views/ai/partials/check-table.php'; ?>

	<p class="seomila-muted">
		<?php echo esc_html__( 'Entity relationships are read from the JSON-LD graph (publisher, author) and from internal links. Absence of a relationship is reported as a recommendation, not as an error.', 'seomila' ); ?>
	</p>
<?php include SEOMILA_DIR . 'admin/views/partials/ai-page-end.php'; ?>
