<?php
/**
 * Document selector.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data Module view data.
 */

defined( 'ABSPATH' ) || exit;

$seomila_ai_types = SeoMila\Security\Sanitization::postTypeList( SeoMila\Core\Settings::get( 'enabled_post_types', array() ) );
$seomila_ai_posts = array() === $seomila_ai_types ? array() : get_posts(
	array(
		'numberposts' => 50,
		'post_type'   => $seomila_ai_types,
		'post_status' => 'publish',
		'orderby'     => 'modified',
		'order'       => 'DESC',
	)
);

$seomila_ai_run          = is_array( $data['run'] ?? null ) ? $data['run'] : array();
$seomila_ai_document     = is_array( $seomila_ai_run['document'] ?? null ) ? $seomila_ai_run['document'] : array();
$seomila_ai_selected     = \SeoMila\Core\Value::int( $seomila_ai_document['id'] ?? 0 );
$seomila_ai_document_url = \SeoMila\Core\Value::string( $seomila_ai_document['url'] ?? '' );
$seomila_ai_analysis_url = \SeoMila\Core\Value::string( $data['analysis_url'] ?? '' );
?>
<form action="<?php echo esc_url( $seomila_ai_analysis_url ); ?>" method="post" class="seomila-ai-selector">
	<?php wp_nonce_field( 'seomila_ai_select_post' ); ?>
	<input type="hidden" name="action" value="seomila_ai_select_post" />
	<label for="seomila-ai-document"><?php echo esc_html__( 'Document analysed', 'seomila' ); ?></label>
	<select id="seomila-ai-document" name="analysis_post_id">
		<?php foreach ( $seomila_ai_posts as $seomila_ai_post ) : ?>
			<option value="<?php echo esc_attr( (string) $seomila_ai_post->ID ); ?>"<?php selected( $seomila_ai_selected, (int) $seomila_ai_post->ID ); ?>>
				<?php echo esc_html( $seomila_ai_post->post_title ); ?>
			</option>
		<?php endforeach; ?>
	</select>
	<button type="submit" class="button button-secondary"><?php echo esc_html__( 'Analyse this document', 'seomila' ); ?></button>
	<?php if ( '' !== $seomila_ai_document_url ) : ?>
		<a class="seomila-ai-selector__link" href="<?php echo esc_url( $seomila_ai_document_url ); ?>">
			<?php echo esc_html__( 'Open', 'seomila' ); ?>
		</a>
	<?php endif; ?>
</form>
