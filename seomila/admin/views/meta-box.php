<?php
/**
 * Meta box view.
 *
 * @package SeoMila
 *
 * @var \WP_Post             $post    Post being edited.
 * @var array<string, mixed> $values  Sanitized metadata.
 * @var array<string, string> $preview Preview values: url, title, description.
 * @var array<string, mixed> $settings Plugin settings.
 */

defined( 'ABSPATH' ) || exit;

$seomila_index  = \SeoMila\Core\Value::string( $values['_seomila_robots_index'] ?? '' );
$seomila_follow = \SeoMila\Core\Value::string( $values['_seomila_robots_follow'] ?? '' );
$seomila_image  = \SeoMila\Core\Value::int( $values['_seomila_social_image'] ?? 0 );
$seomila_image  = $seomila_image > 0 ? wp_get_attachment_image_url( $seomila_image, 'medium' ) : '';

$seomila_preview_site_name = trim( \SeoMila\Core\Value::string( $settings['site_name'] ?? '' ) );

if ( '' === $seomila_preview_site_name ) {
	$seomila_preview_site_name = trim( (string) get_bloginfo( 'name' ) );
}

$seomila_preview_favicon = (string) get_site_icon_url( 64 );

if ( '' === $seomila_preview_favicon ) {
	$seomila_preview_logo_id = \SeoMila\Core\Value::int( $settings['organization_logo'] ?? 0 );
	$seomila_preview_logo    = $seomila_preview_logo_id > 0 ? wp_get_attachment_image_url( $seomila_preview_logo_id, 'thumbnail' ) : '';
	$seomila_preview_favicon = is_string( $seomila_preview_logo ) ? $seomila_preview_logo : '';
}

$seomila_preview_image_id = \SeoMila\Core\Value::int( $values['_seomila_social_image'] ?? 0 );

if ( $seomila_preview_image_id <= 0 ) {
	$seomila_preview_image_id = (int) get_post_thumbnail_id( $post );
}

if ( $seomila_preview_image_id <= 0 ) {
	$seomila_preview_image_id = \SeoMila\Core\Value::int( $settings['default_social_image'] ?? 0 );
}

$seomila_preview_image     = '';
$seomila_preview_image_url = $seomila_preview_image_id > 0 ? wp_get_attachment_image_url( $seomila_preview_image_id, 'medium' ) : '';

if ( is_string( $seomila_preview_image_url ) ) {
	$seomila_preview_image = $seomila_preview_image_url;
}
?>
<div
	class="seomila-meta-box"
	data-seomila-box
	data-seomila-title-fallback="<?php echo esc_attr( $preview['title'] ); ?>"
	data-seomila-description-fallback="<?php echo esc_attr( $preview['description'] ); ?>"
>
	<?php wp_nonce_field( 'seomila_save_meta_' . $post->ID, \SeoMila\Editor\MetaBox::NONCE ); ?>

	<div class="seomila-mb-tabs">
		<div class="seomila-mb-tablist" role="tablist" aria-label="<?php echo esc_attr__( 'SeoMila SEO', 'seomila' ); ?>" data-seomila-tablist>
			<button type="button" class="seomila-mb-tab" id="seomila-tab-seo" role="tab" aria-selected="true" aria-controls="seomila-panel-seo" tabindex="0" data-seomila-tab="seo">
				<?php echo esc_html__( 'SEO', 'seomila' ); ?>
			</button>
			<button type="button" class="seomila-mb-tab" id="seomila-tab-social" role="tab" aria-selected="false" aria-controls="seomila-panel-social" tabindex="-1" data-seomila-tab="social">
				<?php echo esc_html__( 'Social', 'seomila' ); ?>
			</button>
			<button type="button" class="seomila-mb-tab" id="seomila-tab-preview" role="tab" aria-selected="false" aria-controls="seomila-panel-preview" tabindex="-1" data-seomila-tab="preview">
				<?php echo esc_html__( 'Preview', 'seomila' ); ?>
			</button>
			<button type="button" class="seomila-mb-tab" id="seomila-tab-analysis" role="tab" aria-selected="false" aria-controls="seomila-panel-analysis" tabindex="-1" data-seomila-tab="analysis">
				<?php echo esc_html__( 'Content analysis', 'seomila' ); ?>
			</button>
		</div>

		<div class="seomila-mb-panel" id="seomila-panel-seo" role="tabpanel" aria-labelledby="seomila-tab-seo" data-seomila-panel="seo">
			<div class="seomila-field">
				<label class="seomila-field__label" for="seomila-title">
					<?php echo esc_html__( 'SEO title', 'seomila' ); ?>
					<span class="seomila-counter" data-seomila-counter="title">0</span>
				</label>
				<input
					type="text"
					id="seomila-title"
					class="widefat"
					name="seomila_meta[title]"
					value="<?php echo esc_attr( \SeoMila\Core\Value::string( $values['_seomila_title'] ?? '' ) ); ?>"
					maxlength="200"
					data-seomila-field="title"
					data-seomila-soft-limit="60"
					autocomplete="off"
				/>
				<p class="description">
					<?php echo esc_html__( 'Leave empty to use the generated title. Supported placeholders come from the title template in the settings.', 'seomila' ); ?>
				</p>
			</div>

			<div class="seomila-field">
				<label class="seomila-field__label" for="seomila-description">
					<?php echo esc_html__( 'Meta description', 'seomila' ); ?>
					<span class="seomila-counter" data-seomila-counter="description">0</span>
				</label>
				<textarea
					id="seomila-description"
					class="widefat"
					name="seomila_meta[description]"
					rows="3"
					maxlength="300"
					data-seomila-field="description"
					data-seomila-soft-limit="160"
				><?php echo esc_textarea( \SeoMila\Core\Value::string( $values['_seomila_description'] ?? '' ) ); ?></textarea>
				<p class="description">
					<?php echo esc_html__( 'Leave empty to use the excerpt or the generated content summary.', 'seomila' ); ?>
				</p>
			</div>

			<div class="seomila-field">
				<label class="seomila-field__label" for="seomila-canonical">
					<?php echo esc_html__( 'Canonical URL', 'seomila' ); ?>
				</label>
				<input
					type="url"
					id="seomila-canonical"
					class="widefat"
					name="seomila_meta[canonical]"
					value="<?php echo esc_attr( \SeoMila\Core\Value::string( $values['_seomila_canonical'] ?? '' ) ); ?>"
					placeholder="<?php echo esc_attr( (string) get_permalink( $post ) ); ?>"
					autocomplete="off"
				/>
				<p class="description">
					<?php echo esc_html__( 'Leave empty to keep the post permalink as the canonical URL.', 'seomila' ); ?>
				</p>
			</div>

			<div class="seomila-grid-2">
				<div class="seomila-field">
					<label class="seomila-field__label" for="seomila-robots-index">
						<?php echo esc_html__( 'Robots: index', 'seomila' ); ?>
					</label>
					<select id="seomila-robots-index" class="widefat" name="seomila_meta[robots_index]">
						<option value="default"<?php selected( $seomila_index, 'default' ); ?>>
							<?php echo esc_html__( 'Default (inherit)', 'seomila' ); ?>
						</option>
						<option value="index"<?php selected( $seomila_index, 'index' ); ?>>
							<?php echo esc_html__( 'index', 'seomila' ); ?>
						</option>
						<option value="noindex"<?php selected( $seomila_index, 'noindex' ); ?>>
							<?php echo esc_html__( 'noindex', 'seomila' ); ?>
						</option>
					</select>
				</div>

				<div class="seomila-field">
					<label class="seomila-field__label" for="seomila-robots-follow">
						<?php echo esc_html__( 'Robots: follow', 'seomila' ); ?>
					</label>
					<select id="seomila-robots-follow" class="widefat" name="seomila_meta[robots_follow]">
						<option value="default"<?php selected( $seomila_follow, 'default' ); ?>>
							<?php echo esc_html__( 'Default (inherit)', 'seomila' ); ?>
						</option>
						<option value="follow"<?php selected( $seomila_follow, 'follow' ); ?>>
							<?php echo esc_html__( 'follow', 'seomila' ); ?>
						</option>
						<option value="nofollow"<?php selected( $seomila_follow, 'nofollow' ); ?>>
							<?php echo esc_html__( 'nofollow', 'seomila' ); ?>
						</option>
					</select>
				</div>
			</div>

			<div class="seomila-import" data-seomila-import>
				<span class="seomila-field__label"><?php echo esc_html__( 'Import SEO JSON', 'seomila' ); ?></span>
				<div class="seomila-import__row">
					<input
						type="file"
						id="seomila-import-file"
						accept="application/json,.json"
						data-seomila-import-file
					/>
					<button type="button" class="button" data-seomila-import-apply disabled>
						<?php echo esc_html__( 'Apply to fields', 'seomila' ); ?>
					</button>
				</div>
				<p class="seomila-import__status" data-seomila-import-status role="status" aria-live="polite"></p>
				<p class="description">
					<?php echo esc_html__( 'Choose a .json file with title, description and primary_keyword. Slug, related keywords and images are not changed. Review the fields and save the post.', 'seomila' ); ?>
				</p>
			</div>
		</div>

		<div class="seomila-mb-panel" id="seomila-panel-social" role="tabpanel" aria-labelledby="seomila-tab-social" data-seomila-panel="social">
			<div class="seomila-field">
				<label class="seomila-field__label" for="seomila-social-title">
					<?php echo esc_html__( 'Social title', 'seomila' ); ?>
				</label>
				<input
					type="text"
					id="seomila-social-title"
					class="widefat"
					name="seomila_meta[social_title]"
					value="<?php echo esc_attr( \SeoMila\Core\Value::string( $values['_seomila_social_title'] ?? '' ) ); ?>"
					maxlength="200"
					autocomplete="off"
				/>
				<p class="description">
					<?php echo esc_html__( 'Leave empty to use the default SEO title.', 'seomila' ); ?>
				</p>
			</div>

			<div class="seomila-field">
				<label class="seomila-field__label" for="seomila-social-description">
					<?php echo esc_html__( 'Social description', 'seomila' ); ?>
				</label>
				<textarea
					id="seomila-social-description"
					class="widefat"
					name="seomila_meta[social_description]"
					rows="3"
					maxlength="300"
				><?php echo esc_textarea( \SeoMila\Core\Value::string( $values['_seomila_social_description'] ?? '' ) ); ?></textarea>
				<p class="description">
					<?php echo esc_html__( 'Leave empty to use the default meta description.', 'seomila' ); ?>
				</p>
			</div>

			<div class="seomila-field">
				<span class="seomila-field__label"><?php echo esc_html__( 'Social image', 'seomila' ); ?></span>
				<input
					type="hidden"
					name="seomila_meta[social_image]"
					value="<?php echo esc_attr( \SeoMila\Core\Value::string( $values['_seomila_social_image'] ?? '' ) ); ?>"
					data-seomila-image-input
				/>
				<div class="seomila-image">
					<img
						class="seomila-image__preview<?php echo '' === $seomila_image ? ' is-empty' : ''; ?>"
						src="<?php echo esc_url( (string) $seomila_image ); ?>"
						alt=""
						data-seomila-image-preview
					/>
					<span class="seomila-image__state" data-seomila-image-state>
						<?php echo esc_html( '' === $seomila_image ? __( 'No image selected', 'seomila' ) : __( 'Image selected', 'seomila' ) ); ?>
					</span>
					<button type="button" class="button" data-seomila-image-select>
						<?php echo esc_html__( 'Select image', 'seomila' ); ?>
					</button>
					<button type="button" class="button-link seomila-image__remove" data-seomila-image-remove>
						<?php echo esc_html__( 'Remove', 'seomila' ); ?>
					</button>
				</div>
				<p class="description">
					<?php echo esc_html__( 'Falls back to the featured image, then to the default social image from the settings.', 'seomila' ); ?>
				</p>
			</div>
		</div>

		<div class="seomila-mb-panel" id="seomila-panel-preview" role="tabpanel" aria-labelledby="seomila-tab-preview" data-seomila-panel="preview">
			<div class="seomila-preview-head">
				<span class="seomila-preview__label"><?php echo esc_html__( 'Search result preview', 'seomila' ); ?></span>
				<div class="seomila-preview-toggle" role="group" aria-label="<?php echo esc_attr__( 'Search result preview', 'seomila' ); ?>">
					<button type="button" class="seomila-preview-toggle__button is-active" data-seomila-preview-mode="web" aria-pressed="true">
						<?php echo esc_html__( 'Web', 'seomila' ); ?>
					</button>
					<button type="button" class="seomila-preview-toggle__button" data-seomila-preview-mode="mobile" aria-pressed="false">
						<?php echo esc_html__( 'Mobile', 'seomila' ); ?>
					</button>
				</div>
			</div>
			<div class="seomila-preview" data-seomila-preview>
				<div class="seomila-preview__attribution">
					<?php if ( '' !== $seomila_preview_favicon ) : ?>
						<img class="seomila-preview__favicon" src="<?php echo esc_url( $seomila_preview_favicon ); ?>" alt="" width="24" height="24" />
					<?php else : ?>
						<span class="seomila-preview__favicon seomila-preview__favicon--fallback" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a15 15 0 0 1 0 18a15 15 0 0 1 0-18Z"/></svg>
						</span>
					<?php endif; ?>
					<div class="seomila-preview__meta">
						<span class="seomila-preview__site"><?php echo esc_html( $seomila_preview_site_name ); ?></span>
						<span class="seomila-preview__url" data-seomila-preview-url><?php echo esc_html( $preview['url'] ); ?></span>
					</div>
				</div>
				<div class="seomila-preview__content">
					<div class="seomila-preview__text">
						<div class="seomila-preview__title" data-seomila-preview-title>
							<?php echo esc_html( '' === $preview['title'] ? trim( get_the_title( $post ) ) : $preview['title'] ); ?>
						</div>
						<div class="seomila-preview__description" data-seomila-preview-description>
							<?php echo esc_html( $preview['description'] ); ?>
						</div>
					</div>
					<div class="seomila-preview__thumb<?php echo '' === $seomila_preview_image ? ' is-empty' : ''; ?>" data-seomila-preview-thumb aria-hidden="true">
						<?php if ( '' !== $seomila_preview_image ) : ?>
							<img src="<?php echo esc_url( $seomila_preview_image ); ?>" alt="" loading="lazy" />
						<?php else : ?>
							<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.6"/><path d="m21 15-5-5L5 20"/></svg>
						<?php endif; ?>
					</div>
				</div>
			</div>
			<p class="description seomila-preview__note">
				<?php echo esc_html__( 'The preview is illustrative and does not guarantee the exact appearance of search results.', 'seomila' ); ?>
			</p>
		</div>

		<div class="seomila-mb-panel" id="seomila-panel-analysis" role="tabpanel" aria-labelledby="seomila-tab-analysis" data-seomila-panel="analysis">
			<div class="seomila-analysis-intro">
				<span class="seomila-analysis-intro__icon" aria-hidden="true">
					<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/></svg>
				</span>
				<div class="seomila-analysis-intro__body">
					<p class="seomila-analysis-intro__title"><?php echo esc_html__( 'How content analysis works', 'seomila' ); ?></p>
					<p><?php echo esc_html__( 'SeoMila checks the current SEO title, meta description and content: title and description length, focus keyword placement, H1 and heading hierarchy, image ALT text, internal and external links, and content length.', 'seomila' ); ?></p>
					<p><?php echo esc_html__( 'Results refresh automatically shortly after you edit the title, description, keyword or content. The checks run locally in this installation through the plugin\'s own REST endpoint; nothing is sent to external services and the content is never modified. Treat the results as editorial guidance, not a search engine ranking score.', 'seomila' ); ?></p>
				</div>
			</div>

			<div class="seomila-field">
				<label class="seomila-field__label" for="seomila-focus-keyword">
					<?php echo esc_html__( 'Focus keyword', 'seomila' ); ?>
				</label>
				<input
					type="text"
					id="seomila-focus-keyword"
					class="widefat"
					name="seomila_meta[focus_keyword]"
					value="<?php echo esc_attr( \SeoMila\Core\Value::string( $values['_seomila_focus_keyword'] ?? '' ) ); ?>"
					maxlength="100"
					data-seomila-field="focus_keyword"
					autocomplete="off"
				/>
				<p class="description">
					<?php echo esc_html__( 'Used only for the local content analysis, not a ranking factor.', 'seomila' ); ?>
				</p>
			</div>

			<div class="seomila-analysis" data-seomila-analysis>
				<p class="seomila-analysis__summary" data-seomila-analysis-summary aria-live="polite">
					<?php echo esc_html__( 'Loading local checks…', 'seomila' ); ?>
				</p>
				<ul class="seomila-analysis__list" data-seomila-analysis-list></ul>
				<p class="description">
					<?php echo esc_html__( 'Checks run locally in this installation. The result is not a search engine ranking score and the content is never modified.', 'seomila' ); ?>
				</p>
			</div>

			<?php
			$seomila_author_name = trim( (string) get_the_author_meta( 'display_name', (int) $post->post_author ) );
			$seomila_updated     = (string) get_the_modified_date( '', $post );
			?>
			<details class="seomila-analysis-checklist">
				<summary class="seomila-analysis-checklist__title"><?php echo esc_html__( 'Editorial checklist', 'seomila' ); ?></summary>
				<div class="seomila-analysis-checklist__body">
					<p class="description"><?php echo esc_html__( 'A non-scoring reminder based on Google\'s people-first content questions.', 'seomila' ); ?></p>
					<ul class="seomila-analysis-checklist__list">
						<li><?php echo esc_html__( 'Original insight or first-hand experience', 'seomila' ); ?></li>
						<li><?php echo esc_html__( 'Clear author or byline information', 'seomila' ); ?></li>
						<li><?php echo esc_html__( 'Facts backed by trustworthy sources when needed', 'seomila' ); ?></li>
						<li><?php echo esc_html__( 'Accurate, up-to-date and written for the intended audience', 'seomila' ); ?></li>
					</ul>
					<p class="description seomila-analysis-checklist__meta">
						<?php
						if ( '' !== $seomila_author_name ) {
							echo esc_html( sprintf( /* translators: %s: author display name. */ __( 'Author: %s', 'seomila' ), $seomila_author_name ) );
							echo ' &middot; ';
						}

						echo esc_html( sprintf( /* translators: %s: last modified date. */ __( 'Last updated: %s', 'seomila' ), $seomila_updated ) );
						?>
					</p>
				</div>
			</details>
		</div>
	</div>
</div>
