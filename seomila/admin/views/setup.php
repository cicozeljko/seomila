<?php
/**
 * First-run setup wizard view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data Setup data prepared by Setup::render().
 */

use SeoMila\Admin\Components;
use SeoMila\Admin\SettingsPages;
use SeoMila\Admin\Setup;
use SeoMila\Core\Settings;
use SeoMila\Core\Value;
use SeoMila\Security\Sanitization;
use SeoMila\Security\Validation;

defined( 'ABSPATH' ) || exit;

$seomila_setup_step     = Value::int( $data['step'] ?? 0 );
$seomila_setup_settings = Value::map( $data['settings'] ?? array() );
$seomila_setup_ai       = Value::map( $data['ai_settings'] ?? array() );
$seomila_setup_ai_pages = array();

if ( is_array( $data['ai_pages'] ?? null ) ) {
	foreach ( $data['ai_pages'] as $seomila_ai_page_item ) {
		if ( $seomila_ai_page_item instanceof \WP_Post ) {
			$seomila_setup_ai_pages[] = $seomila_ai_page_item;
		}
	}
}

$seomila_setup_selected = array_map(
	array( Value::class, 'absint' ),
	is_array( $seomila_setup_ai['llms_pages'] ?? null ) ? $seomila_setup_ai['llms_pages'] : array()
);

$seomila_setup_steps    = array(
	1 => __( 'Basics', 'seomila' ),
	2 => __( 'Social & Schema', 'seomila' ),
	3 => __( 'AI Search', 'seomila' ),
);
$seomila_setup_progress = array();

foreach ( $seomila_setup_steps as $seomila_step_number => $seomila_step_label ) {
	if ( $seomila_step_number < $seomila_setup_step ) {
		$seomila_step_state = 'complete';
	} elseif ( $seomila_step_number === $seomila_setup_step ) {
		$seomila_step_state = 'active';
	} else {
		$seomila_step_state = 'pending';
	}

	$seomila_setup_progress[] = array(
		'number' => $seomila_step_number,
		'label'  => $seomila_step_label,
		'state'  => $seomila_step_state,
	);
}

$seomila_app_header = array(
	'title'       => __( 'Setup wizard', 'seomila' ),
	'description' => __( 'Essential SEO for this site: metadata, social tags, structured data, sitemap and local content analysis.', 'seomila' ),
	'steps'       => $seomila_setup_progress,
	'progress'    => sprintf(
		/* translators: 1: current step, 2: total steps. */
		__( 'Step %1$d of %2$d', 'seomila' ),
		$seomila_setup_step,
		Setup::STEP_COUNT
	),
);

$seomila_setup_field = static function ( string $label, string $control, string $description = '', string $label_for = '' ): void {
	?>
	<div class="seomila-setup-field">
		<?php if ( '' !== $label_for ) : ?>
			<label for="<?php echo esc_attr( $label_for ); ?>"><?php echo esc_html( $label ); ?></label>
		<?php else : ?>
			<span class="seomila-field__label"><?php echo esc_html( $label ); ?></span>
		<?php endif; ?>
		<?php echo $control; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Component helpers return escaped HTML. ?>
		<?php if ( '' !== $description ) : ?>
			<p class="description"><?php echo esc_html( $description ); ?></p>
		<?php endif; ?>
	</div>
	<?php
};

$seomila_setup_media = static function ( string $key, int $attachment_id ): string {
	$url   = $attachment_id > 0 ? wp_get_attachment_image_url( $attachment_id, 'medium' ) : '';
	$title = $attachment_id > 0 ? trim( (string) get_the_title( $attachment_id ) ) : '';

	if ( '' === $title && $attachment_id > 0 ) {
		$title = (string) wp_basename( (string) get_attached_file( $attachment_id ) );
	}

	return Components::mediaPicker(
		'seomila_field_' . $key,
		Settings::OPTION . '[' . $key . ']',
		$attachment_id,
		is_string( $url ) ? $url : '',
		$title
	);
};
?>
<div class="seomila-app seomila-setup">
	<?php include SEOMILA_DIR . 'admin/views/partials/app-header.php'; ?>

	<div class="seomila-setup__shell">
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="seomila-setup-form">
			<input type="hidden" name="action" value="<?php echo esc_attr( Setup::ACTION ); ?>" />
			<input type="hidden" name="seomila_setup_step" value="<?php echo esc_attr( (string) $seomila_setup_step ); ?>" />
			<?php wp_nonce_field( 'seomila_setup_step_' . $seomila_setup_step ); ?>

			<section class="seomila-card seomila-setup-card">
				<?php if ( 1 === $seomila_setup_step ) : ?>
					<h2><?php echo esc_html__( 'Basics', 'seomila' ); ?></h2>
					<div class="seomila-setup-fields">
						<?php
						$seomila_setup_field(
							__( 'Meta output', 'seomila' ),
							Components::inputRadios(
								Settings::OPTION . '[output_mode]',
								Value::string( $seomila_setup_settings['output_mode'] ?? 'compatibility' ),
								array(
									'active'        => __( 'Active - SeoMila prints title, description, canonical, robots, social tags and structured data.', 'seomila' ),
									'compatibility' => __( 'Compatibility - SeoMila edits and stores metadata but prints nothing; another plugin or the theme owns the output.', 'seomila' ),
									'disabled'      => __( 'Disabled - nothing is printed on the frontend.', 'seomila' ),
								)
							),
							__( 'Switching the mode never deletes stored metadata.', 'seomila' )
						);
						?>
						<div class="seomila-setup-field">
							<span class="seomila-field__label"><?php echo esc_html__( 'Detected output sources', 'seomila' ); ?></span>
							<ul class="seomila-setup-detected">
								<?php foreach ( (array) $data['providers'] as $seomila_provider_name => $seomila_provider_active ) : ?>
									<?php
									$seomila_provider_badge = Components::badge(
										$seomila_provider_active ? __( 'active', 'seomila' ) : __( 'not detected', 'seomila' ),
										$seomila_provider_active ? 'warn' : 'off'
									);
									?>
									<li>
										<?php echo esc_html( (string) $seomila_provider_name ); ?>
										<?php echo $seomila_provider_badge; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
									</li>
								<?php endforeach; ?>
								<?php
								$seomila_theme_badge = Components::badge(
									! empty( $data['theme_meta'] ) ? __( 'active', 'seomila' ) : __( 'not detected', 'seomila' ),
									! empty( $data['theme_meta'] ) ? 'warn' : 'off'
								);
								?>
								<li>
									<?php echo esc_html__( 'Theme metadata output', 'seomila' ); ?>
									<?php echo $seomila_theme_badge; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
								</li>
							</ul>
							<?php
							$seomila_active_providers = array_keys( array_filter( (array) $data['providers'] ) );
							if ( array() === $seomila_active_providers && empty( $data['theme_meta'] ) ) :
								?>
								<p class="description"><?php echo esc_html__( 'No other SEO plugin and no theme metadata output was detected.', 'seomila' ); ?></p>
							<?php elseif ( array() !== $seomila_active_providers ) : ?>
								<p class="description">
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: comma separated plugin names. */
											__( 'Another SEO plugin is active: %s. SeoMila does not print metadata while it is detected.', 'seomila' ),
											implode( ', ', $seomila_active_providers )
										)
									);
									?>
								</p>
							<?php endif; ?>
						</div>
						<?php
						$seomila_setup_field(
							__( 'Site name', 'seomila' ),
							Components::inputText(
								'seomila_field_site_name',
								Settings::OPTION . '[site_name]',
								Value::string( $seomila_setup_settings['site_name'] ?? '' )
							),
							sprintf(
								/* translators: %s: WordPress site title. */
								__( 'Used by the {site_name} placeholder. Empty means the WordPress site title: %s', 'seomila' ),
								(string) get_bloginfo( 'name' )
							),
							'seomila_field_site_name'
						);

						ob_start();
						SettingsPages::inputPostTypes( 'enabled_post_types', Sanitization::publicPostTypes() );
						$seomila_enabled_types_control = (string) ob_get_clean();

						$seomila_setup_field(
							__( 'Post types with SEO fields', 'seomila' ),
							$seomila_enabled_types_control,
							__( 'SEO fields are shown in the editor only for the selected post types. Public taxonomies attached to these post types receive term SEO fields automatically.', 'seomila' )
						);

						ob_start();
						SettingsPages::inputPostTypes( 'sitemap_post_types', Sanitization::publicPostTypes() );
						$seomila_sitemap_types_control = (string) ob_get_clean();

						$seomila_setup_field(
							__( 'Post types in the sitemap', 'seomila' ),
							$seomila_sitemap_types_control,
							__( 'SeoMila keeps the WordPress core sitemap and removes the post types that are not selected.', 'seomila' )
						);

						$seomila_setup_field(
							__( 'Exclude noindex content', 'seomila' ),
							Components::toggle(
								'seomila_field_sitemap_respect_noindex',
								Settings::OPTION . '[sitemap_respect_noindex]',
								(bool) ( $seomila_setup_settings['sitemap_respect_noindex'] ?? true ),
								__( 'Leave noindex posts and terms out of the sitemap', 'seomila' )
							)
						);
						?>
					</div>
				<?php elseif ( 2 === $seomila_setup_step ) : ?>
					<h2><?php echo esc_html__( 'Social & Schema', 'seomila' ); ?></h2>
					<div class="seomila-setup-fields">
						<?php
						$seomila_setup_field(
							__( 'Site identity', 'seomila' ),
							Components::inputRadios(
								Settings::OPTION . '[identity_type]',
								Value::string( $seomila_setup_settings['identity_type'] ?? 'organization' ),
								array(
									'organization' => __( 'Organization', 'seomila' ),
									'person'       => __( 'Person', 'seomila' ),
								)
							),
							__( 'The identity node of the structured data graph.', 'seomila' )
						);

						$seomila_setup_field(
							__( 'Organization name', 'seomila' ),
							Components::inputText(
								'seomila_field_organization_name',
								Settings::OPTION . '[organization_name]',
								Value::string( $seomila_setup_settings['organization_name'] ?? '' )
							),
							__( 'Leave empty to omit the Organization node.', 'seomila' ),
							'seomila_field_organization_name'
						);

						$seomila_setup_field(
							__( 'Organization type', 'seomila' ),
							Components::inputSelect(
								'seomila_field_organization_type',
								Settings::OPTION . '[organization_type]',
								Value::string( $seomila_setup_settings['organization_type'] ?? 'Organization' ),
								array_combine( Validation::ORGANIZATION_TYPES, Validation::ORGANIZATION_TYPES )
							),
							'',
							'seomila_field_organization_type'
						);

						$seomila_setup_field(
							__( 'Organization logo', 'seomila' ),
							$seomila_setup_media( 'organization_logo', Value::int( $seomila_setup_settings['organization_logo'] ?? 0 ) ),
							__( 'Attachment ID of the logo image.', 'seomila' )
						);

						$seomila_setup_field(
							__( 'Organization URL', 'seomila' ),
							Components::inputText(
								'seomila_field_organization_url',
								Settings::OPTION . '[organization_url]',
								Value::string( $seomila_setup_settings['organization_url'] ?? '' ),
								'url'
							),
							__( 'Empty means the site home URL.', 'seomila' ),
							'seomila_field_organization_url'
						);

						$seomila_setup_field(
							__( 'Person name', 'seomila' ),
							Components::inputText(
								'seomila_field_person_name',
								Settings::OPTION . '[person_name]',
								Value::string( $seomila_setup_settings['person_name'] ?? '' )
							),
							'',
							'seomila_field_person_name'
						);

						$seomila_setup_field(
							__( 'Person job title', 'seomila' ),
							Components::inputText(
								'seomila_field_person_job_title',
								Settings::OPTION . '[person_job_title]',
								Value::string( $seomila_setup_settings['person_job_title'] ?? '' )
							),
							'',
							'seomila_field_person_job_title'
						);

						$seomila_setup_field(
							__( 'Person URL', 'seomila' ),
							Components::inputText(
								'seomila_field_person_url',
								Settings::OPTION . '[person_url]',
								Value::string( $seomila_setup_settings['person_url'] ?? '' ),
								'url'
							),
							'',
							'seomila_field_person_url'
						);

						$seomila_setup_field(
							__( 'Default social image', 'seomila' ),
							$seomila_setup_media( 'default_social_image', Value::int( $seomila_setup_settings['default_social_image'] ?? 0 ) ),
							__( 'Attachment ID of the image used when neither a custom social image nor a featured or term image exists.', 'seomila' )
						);
						?>
					</div>
				<?php else : ?>
					<h2><?php echo esc_html__( 'AI Search', 'seomila' ); ?></h2>
					<div class="seomila-setup-fields">
						<div class="seomila-setup-field">
							<?php
							$seomila_llms_toggle = Components::toggle(
								'seomila_setup_llms_enabled',
								'llms_enabled',
								(bool) ( $seomila_setup_ai['llms_enabled'] ?? false ),
								__( 'Serve /llms.txt', 'seomila' )
							);
							echo $seomila_llms_toggle; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup.
							?>
							<p class="description">
								<?php echo esc_html__( 'Optional plain-text summary for AI tooling. llms.txt is an emerging proposal and not an established ranking factor. Only public content is listed, nothing is written to disk, and the file is served by a virtual route.', 'seomila' ); ?>
							</p>
						</div>
						<fieldset class="seomila-ai-pages">
							<legend><?php echo esc_html__( 'Extra documentation pages', 'seomila' ); ?></legend>
							<?php foreach ( $seomila_setup_ai_pages as $seomila_ai_page ) : ?>
								<label class="seomila-ai-page">
									<input
										type="checkbox"
										name="llms_pages[]"
										value="<?php echo esc_attr( (string) $seomila_ai_page->ID ); ?>"
										<?php checked( in_array( (int) $seomila_ai_page->ID, $seomila_setup_selected, true ) ); ?>
									/>
									<?php echo esc_html( $seomila_ai_page->post_title ); ?>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="description">
							<?php echo esc_html__( 'Pages with documentation-like slugs are included automatically. Saving flushes the rewrite rule once so the route works immediately.', 'seomila' ); ?>
						</p>
					</div>
				<?php endif; ?>

				<div class="seomila-setup-actions">
					<?php if ( $seomila_setup_step > 1 ) : ?>
						<?php
						$seomila_previous_url = add_query_arg(
							array(
								'page' => Setup::PAGE,
								'step' => $seomila_setup_step - 1,
							),
							admin_url( 'admin.php' )
						);
						?>
						<a class="button" href="<?php echo esc_url( $seomila_previous_url ); ?>">
							<?php echo esc_html__( 'Previous', 'seomila' ); ?>
						</a>
					<?php endif; ?>
					<button type="submit" class="button seomila-setup-skip" name="seomila_setup_action" value="skip" formnovalidate>
						<?php echo esc_html__( 'Skip setup', 'seomila' ); ?>
					</button>
					<div class="seomila-setup-actions__primary">
						<button type="submit" class="button button-primary" name="seomila_setup_action" value="<?php echo esc_attr( $seomila_setup_step < Setup::STEP_COUNT ? 'next' : 'finish' ); ?>">
							<?php echo esc_html( $seomila_setup_step < Setup::STEP_COUNT ? __( 'Next', 'seomila' ) : __( 'Finish setup', 'seomila' ) ); ?>
						</button>
					</div>
				</div>
			</section>
		</form>
	</div>
</div>
