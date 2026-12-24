<?php
/**
 * Llms.txt view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data Module view data.
 */

defined( 'ABSPATH' ) || exit;

$seomila_ai_llms         = \SeoMila\Core\Value::map( $data['llms'] ?? array() );
$seomila_ai_enabled      = ! empty( $seomila_ai_llms['enabled'] );
$seomila_ai_url          = \SeoMila\Core\Value::string( $seomila_ai_llms['url'] ?? '' );
$seomila_ai_preview      = \SeoMila\Core\Value::string( $seomila_ai_llms['preview'] ?? '' );
$seomila_ai_stored_raw   = is_array( $seomila_ai_llms['stored'] ?? null ) ? $seomila_ai_llms['stored'] : array();
$seomila_ai_stored_time  = \SeoMila\Core\Value::int( $seomila_ai_stored_raw['time'] ?? 0 );
$seomila_ai_stored_size  = \SeoMila\Core\Value::int( $seomila_ai_stored_raw['size'] ?? 0 );
$seomila_ai_probe        = is_array( $seomila_ai_llms['probe'] ?? null ) ? \SeoMila\Core\Value::stringMap( $seomila_ai_llms['probe'] ) : null;
$seomila_ai_probe_status = null !== $seomila_ai_probe ? \SeoMila\Core\Value::int( $seomila_ai_probe['status'] ?? 0 ) : 0;
$seomila_ai_probe_type   = null !== $seomila_ai_probe ? $seomila_ai_probe['content_type'] ?? '' : '';
$seomila_ai_probe_bytes  = null !== $seomila_ai_probe ? \SeoMila\Core\Value::int( $seomila_ai_probe['bytes'] ?? 0 ) : 0;

$seomila_ai_pages_option   = SeoMila\AiSearch\AiSettings::get( 'llms_pages', array() );
$seomila_ai_selected_pages = array_map(
	array( \SeoMila\Core\Value::class, 'absint' ),
	is_array( $seomila_ai_pages_option ) ? $seomila_ai_pages_option : array()
);
$seomila_ai_notice         = \SeoMila\Core\Value::string( $data['notice'] ?? '' );
$seomila_ai_analysis_url   = \SeoMila\Core\Value::string( $data['analysis_url'] ?? '' );
$seomila_ai_pages          = array();

if ( is_array( $data['pages'] ?? null ) ) {
	foreach ( $data['pages'] as $seomila_ai_page_item ) {
		if ( $seomila_ai_page_item instanceof \WP_Post ) {
			$seomila_ai_pages[] = $seomila_ai_page_item;
		}
	}
}

$seomila_ai_notices = array(
	'saved'     => __( 'llms.txt settings saved.', 'seomila' ),
	'generated' => __( 'llms.txt regenerated.', 'seomila' ),
	'probed'    => __( 'Availability check completed.', 'seomila' ),
	'invalid'   => __( 'The request could not be completed.', 'seomila' ),
);

$seomila_ai_page = array(
	'title'       => __( 'llms.txt', 'seomila' ),
	'description' => __( 'Optional plain-text summary for AI tooling. llms.txt is an emerging proposal and not an established ranking factor. Only public content is listed, nothing is written to disk, and the file is served by a virtual route.', 'seomila' ),
	'active_tab'  => 'seomila-ai-llms',
);
include SEOMILA_DIR . 'admin/views/partials/ai-page-start.php';
?>

	<?php if ( isset( $seomila_ai_notices[ $seomila_ai_notice ] ) ) : ?>
		<?php echo \SeoMila\Admin\Components::notice( $seomila_ai_notices[ $seomila_ai_notice ], 'success' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
	<?php endif; ?>

	<div class="seomila-ai-columns">
		<section class="seomila-card">
			<h2><?php echo esc_html__( 'Status', 'seomila' ); ?></h2>
			<p>
				<span class="seomila-pill seomila-pill--<?php echo esc_attr( $seomila_ai_enabled ? 'good' : 'off' ); ?>">
					<?php echo esc_html( $seomila_ai_enabled ? __( 'Enabled', 'seomila' ) : __( 'Disabled', 'seomila' ) ); ?>
				</span>
			</p>
			<p><code><?php echo esc_html( $seomila_ai_url ); ?></code></p>
			<p class="seomila-muted">
				<?php
				echo esc_html(
					$seomila_ai_stored_time > 0
						? sprintf(
							/* translators: 1: date, 2: size in bytes. */
							__( 'Generated: %1$s, %2$d bytes.', 'seomila' ),
							wp_date( 'Y-m-d H:i', $seomila_ai_stored_time ),
							$seomila_ai_stored_size
						)
						: __( 'Not generated yet.', 'seomila' )
				);
				?>
			</p>
			<?php if ( null !== $seomila_ai_probe ) : ?>
				<p class="seomila-muted">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: HTTP status, 2: content type, 3: bytes. */
							__( 'Last probe: HTTP %1$d, %2$s, %3$d bytes.', 'seomila' ),
							$seomila_ai_probe_status,
							'' !== $seomila_ai_probe_type ? $seomila_ai_probe_type : __( 'unknown content type', 'seomila' ),
							$seomila_ai_probe_bytes
						)
					);
					?>
				</p>
			<?php endif; ?>
		</section>

		<section class="seomila-card">
			<h2><?php echo esc_html__( 'Settings', 'seomila' ); ?></h2>
			<form action="<?php echo esc_url( $seomila_ai_analysis_url ); ?>" method="post">
				<?php wp_nonce_field( 'seomila_ai_llms_save' ); ?>
				<input type="hidden" name="action" value="seomila_ai_llms_save" />
				<input type="hidden" name="llms_enabled" value="0" />
				<p>
					<label>
						<input type="checkbox" name="llms_enabled" value="1"<?php checked( $seomila_ai_enabled ); ?> />
						<?php echo esc_html__( 'Serve /llms.txt', 'seomila' ); ?>
					</label>
				</p>
				<fieldset class="seomila-ai-pages">
					<legend><?php echo esc_html__( 'Extra documentation pages', 'seomila' ); ?></legend>
					<?php foreach ( $seomila_ai_pages as $seomila_ai_page ) : ?>
						<label class="seomila-ai-page">
							<input
								type="checkbox"
								name="llms_pages[]"
								value="<?php echo esc_attr( (string) $seomila_ai_page->ID ); ?>"
								<?php checked( in_array( (int) $seomila_ai_page->ID, $seomila_ai_selected_pages, true ) ); ?>
							/>
							<?php echo esc_html( $seomila_ai_page->post_title ); ?>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<p class="description">
					<?php echo esc_html__( 'Pages with documentation-like slugs are included automatically. Saving flushes the rewrite rule once so the route works immediately.', 'seomila' ); ?>
				</p>
				<button type="submit" class="button button-primary"><?php echo esc_html__( 'Save settings', 'seomila' ); ?></button>
			</form>
		</section>
	</div>

	<div class="seomila-ai-actions">
		<form action="<?php echo esc_url( $seomila_ai_analysis_url ); ?>" method="post">
			<?php wp_nonce_field( 'seomila_ai_llms_generate' ); ?>
			<input type="hidden" name="action" value="seomila_ai_llms_generate" />
			<button type="submit" class="button"><?php echo esc_html__( 'Regenerate now', 'seomila' ); ?></button>
		</form>
		<form action="<?php echo esc_url( $seomila_ai_analysis_url ); ?>" method="post">
			<?php wp_nonce_field( 'seomila_ai_llms_probe' ); ?>
			<input type="hidden" name="action" value="seomila_ai_llms_probe" />
			<button type="submit" class="button"><?php echo esc_html__( 'Check availability', 'seomila' ); ?></button>
		</form>
	</div>

	<section class="seomila-card">
		<h2><?php echo esc_html__( 'Preview', 'seomila' ); ?></h2>
		<textarea class="large-text code" rows="18" readonly><?php echo esc_textarea( $seomila_ai_preview ); ?></textarea>
		<p class="description">
			<?php echo esc_html__( 'The preview is generated from the current public content. Password-protected, private, draft and noindex entries are excluded.', 'seomila' ); ?>
		</p>
	</section>
<?php include SEOMILA_DIR . 'admin/views/partials/ai-page-end.php'; ?>
