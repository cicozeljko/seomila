<?php
/**
 * Schema validator view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data Module view data.
 */

defined( 'ABSPATH' ) || exit;

$seomila_ai_run   = is_array( $data['run'] ?? null ) ? $data['run'] : array();
$seomila_ai_nodes = \SeoMila\Core\Value::stringRows( $seomila_ai_run['graph_nodes'] ?? array() );

$seomila_ai_page = array(
	'title'       => __( 'Schema Validator', 'seomila' ),
	'description' => __( 'Validation of the JSON-LD graph SeoMila generates: syntax, required and recommended Schema.org properties, URLs and consistency with the page. A valid node does not imply a search rich result.', 'seomila' ),
	'active_tab'  => 'seomila-ai-schema',
);
include SEOMILA_DIR . 'admin/views/partials/ai-page-start.php';
?>

	<?php include SEOMILA_DIR . 'admin/views/ai/partials/document-selector.php'; ?>

	<div class="seomila-card">
		<h2><?php echo esc_html__( 'Detected nodes', 'seomila' ); ?></h2>
		<?php if ( array() === $seomila_ai_nodes ) : ?>
			<p class="seomila-muted"><?php echo esc_html__( 'The graph has no nodes.', 'seomila' ); ?></p>
		<?php else : ?>
			<div class="seomila-table-wrap responsive">
<table class="seomila-ai-table widefat striped">
				<caption class="screen-reader-text"><?php echo esc_html__( 'Structured data nodes', 'seomila' ); ?></caption>
				<thead>
					<tr>
						<th scope="col"><?php echo esc_html__( 'Type', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Identifier', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Name', 'seomila' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $seomila_ai_nodes as $seomila_ai_node ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $seomila_ai_node['type'] ?? '' ); ?></th>
							<td data-label="<?php echo esc_attr__( 'Identifier', 'seomila' ); ?>"><code><?php echo esc_html( '' === ( $seomila_ai_node['id'] ?? '' ) ? '-' : ( $seomila_ai_node['id'] ?? '' ) ); ?></code></td>
							<td data-label="<?php echo esc_attr__( 'Name', 'seomila' ); ?>"><?php echo esc_html( '' === ( $seomila_ai_node['name'] ?? '' ) ? '-' : ( $seomila_ai_node['name'] ?? '' ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
</div>
		<?php endif; ?>
	</div>

	<?php $seomila_ai_categories = array( 'structured_data' ); ?>
	<?php include SEOMILA_DIR . 'admin/views/ai/partials/check-table.php'; ?>

	<p class="seomila-muted">
		<?php echo esc_html__( 'Product, LocalBusiness, FAQPage and HowTo are validated when present in the graph; SeoMila does not generate them, and WooCommerce product schema is not modified.', 'seomila' ); ?>
	</p>
<?php include SEOMILA_DIR . 'admin/views/partials/ai-page-end.php'; ?>
