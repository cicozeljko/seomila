<?php
/**
 * Check result table.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data Module view data.
 * @var string[]|null        $seomila_ai_ids        Optional explicit check ids.
 * @var string[]|null        $seomila_ai_categories Optional category filter.
 */

defined( 'ABSPATH' ) || exit;

$seomila_ai_run        = is_array( $data['run'] ?? null ) ? $data['run'] : array();
$seomila_ai_results    = \SeoMila\Core\Value::stringMap( $seomila_ai_run['results'] ?? array() );
$seomila_ai_details    = \SeoMila\Core\Value::stringMap( $seomila_ai_run['details'] ?? array() );
$seomila_ai_ids        = isset( $seomila_ai_ids ) && is_array( $seomila_ai_ids ) ? \SeoMila\Core\Value::strings( $seomila_ai_ids ) : null;
$seomila_ai_categories = isset( $seomila_ai_categories ) && is_array( $seomila_ai_categories ) ? \SeoMila\Core\Value::strings( $seomila_ai_categories ) : null;

$seomila_ai_status_labels = array(
	'pass'        => __( 'Pass', 'seomila' ),
	'warn'        => __( 'Warning', 'seomila' ),
	'fail'        => __( 'Issue', 'seomila' ),
	'unavailable' => __( 'Not checked', 'seomila' ),
);

$seomila_ai_status_classes = array(
	'pass'        => 'good',
	'warn'        => 'warn',
	'fail'        => 'critical',
	'unavailable' => 'off',
);
?>
<div class="seomila-table-wrap responsive">
<table class="seomila-ai-table widefat striped">
	<caption class="screen-reader-text"><?php echo esc_html__( 'Check results', 'seomila' ); ?></caption>
	<thead>
		<tr>
			<th scope="col"><?php echo esc_html__( 'Check', 'seomila' ); ?></th>
			<th scope="col"><?php echo esc_html__( 'Type', 'seomila' ); ?></th>
			<th scope="col"><?php echo esc_html__( 'Status', 'seomila' ); ?></th>
			<th scope="col"><?php echo esc_html__( 'Measurement', 'seomila' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( SeoMila\AiSearch\Checks::all() as $seomila_ai_id => $seomila_ai_check ) : ?>
			<?php
			if ( null !== $seomila_ai_ids && ! in_array( $seomila_ai_id, $seomila_ai_ids, true ) ) {
				continue;
			}

			if ( null === $seomila_ai_ids && null !== $seomila_ai_categories && ! in_array( $seomila_ai_check['category'], $seomila_ai_categories, true ) ) {
				continue;
			}

			$seomila_ai_status = (string) ( $seomila_ai_results[ $seomila_ai_id ] ?? 'unavailable' );
			?>
			<tr>
				<th scope="row"><?php echo esc_html( $seomila_ai_check['label'] ); ?></th>
				<td data-label="<?php echo esc_attr__( 'Type', 'seomila' ); ?>" class="seomila-muted">
					<?php
					echo esc_html(
						'technical' === $seomila_ai_check['kind']
							? __( 'Technical', 'seomila' )
							: ( 'manual' === $seomila_ai_check['kind'] ? __( 'Manual', 'seomila' ) : __( 'Heuristic', 'seomila' ) )
					);
					?>
				</td>
				<td data-label="<?php echo esc_attr__( 'Status', 'seomila' ); ?>">
					<span class="seomila-pill seomila-pill--<?php echo esc_attr( $seomila_ai_status_classes[ $seomila_ai_status ] ?? 'off' ); ?>">
						<?php echo esc_html( $seomila_ai_status_labels[ $seomila_ai_status ] ?? __( 'Not checked', 'seomila' ) ); ?>
					</span>
				</td>
				<td data-label="<?php echo esc_attr__( 'Measurement', 'seomila' ); ?>" class="seomila-muted">
					<?php echo esc_html( (string) ( $seomila_ai_details[ $seomila_ai_id ] ?? '-' ) ); ?>
				</td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
</div>
<p class="description">
	<?php echo esc_html__( 'Heuristic checks are deterministic rules, not truth verification. Unavailable checks mean "not applicable or not measurable" and are excluded from the score.', 'seomila' ); ?>
</p>
