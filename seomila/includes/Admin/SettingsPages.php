<?php
/**
 * Settings screens.
 *
 * @package SeoMila
 */

namespace SeoMila\Admin;

use SeoMila\Core\Settings;
use SeoMila\Core\Value;
use SeoMila\Integrations\PluginCompatibility;
use SeoMila\Metadata\SiteVerification;
use SeoMila\Metadata\TermFields;
use SeoMila\Security\Permissions;
use SeoMila\Security\Sanitization;
use SeoMila\Security\Validation;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the consolidated Settings API fields and renders admin views.
 *
 * One option group (`seomila`) is shared by Content SEO, Social & Schema and
 * Settings. Each page posts its own fields, and Settings::sanitize() merges the
 * validated subset back into the stored option.
 */
final class SettingsPages {

	/**
	 * Content SEO page slug.
	 */
	public const PAGE_CONTENT_SEO = 'seomila-content-seo';

	/**
	 * Social & Schema page slug.
	 */
	public const PAGE_SOCIAL_SCHEMA = 'seomila-social-schema';

	/**
	 * Settings page slug.
	 */
	public const PAGE_SETTINGS = 'seomila-settings';

	/**
	 * Register the option, sections and every field.
	 *
	 * @return void
	 */
	public static function register(): void {
		register_setting(
			Settings::GROUP,
			Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::defaults(),
				'show_in_rest'      => false,
			)
		);

		self::registerContentSeo();
		self::registerSocialSchema();
		self::registerSettingsPage();
	}

	/**
	 * Render one admin view.
	 *
	 * @param string $view View file name without extension.
	 * @return void
	 */
	public static function render( string $view ): void {
		if ( ! Permissions::canManageSettings() ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'seomila' ) );
		}

		$views = array(
			'content-seo'   => SEOMILA_DIR . 'admin/views/content-seo.php',
			'social-schema' => SEOMILA_DIR . 'admin/views/social-schema.php',
			'settings'      => SEOMILA_DIR . 'admin/views/settings.php',
			'help'          => SEOMILA_DIR . 'admin/views/help.php',
			'about'         => SEOMILA_DIR . 'admin/views/about.php',
		);

		if ( ! isset( $views[ $view ] ) || ! is_readable( $views[ $view ] ) ) {
			return;
		}

		echo '<div class="seomila-app">';
		include $views[ $view ];
		echo '</div>';
	}

	/**
	 * Render registered settings sections as accordions with styled fields.
	 *
	 * Replaces do_settings_sections() to match the Mila app design system while
	 * keeping the exact Settings API field names, callbacks and validation.
	 *
	 * @param string $page Settings page slug.
	 * @return void
	 */
	public static function renderSections( string $page ): void {
		global $wp_settings_sections, $wp_settings_fields;

		$sections = is_array( $wp_settings_sections ) && isset( $wp_settings_sections[ $page ] ) && is_array( $wp_settings_sections[ $page ] )
			? $wp_settings_sections[ $page ]
			: array();

		if ( array() === $sections ) {
			return;
		}

		$page_fields = is_array( $wp_settings_fields ) && isset( $wp_settings_fields[ $page ] ) && is_array( $wp_settings_fields[ $page ] )
			? $wp_settings_fields[ $page ]
			: array();

		$icons = array(
			'seomila_content_templates'      => 'search',
			'seomila_content_types'          => 'layers',
			'seomila_sitemap_settings'       => 'sitemap',
			'seomila_social_settings'        => 'image',
			'seomila_schema_identity'        => 'shield',
			'seomila_schema_nodes'           => 'schema',
			'seomila_site_connections'       => 'link',
			'seomila_compatibility_settings' => 'settings',
			'seomila_advanced_settings'      => 'wrench',
			'seomila_performance_settings'   => 'gauge',
		);

		foreach ( $sections as $section_id => $section ) {
			if ( ! is_array( $section ) ) {
				continue;
			}

			$title = isset( $section['title'] ) ? trim( Value::string( $section['title'] ) ) : '';

			if ( '' === $title ) {
				continue;
			}

			$icon  = $icons[ $section_id ] ?? 'settings';
			$items = isset( $page_fields[ $section_id ] ) && is_array( $page_fields[ $section_id ] ) ? $page_fields[ $section_id ] : array();

			echo '<details class="seomila-accordion" open>';
			echo '<summary class="seomila-accordion__head">';
			echo '<span class="seomila-accordion__icon">' . Components::icon( $icon, 18 ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup.
			echo '<span class="seomila-accordion__title">' . esc_html( $title ) . '</span>';
			echo '<span class="seomila-accordion__chevron">' . Components::icon( 'chevron', 17 ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup.
			echo '</summary>';
			echo '<div class="seomila-accordion__body"><div class="seomila-fields">';

			foreach ( $items as $field ) {
				if ( ! is_array( $field ) ) {
					continue;
				}

				$field_title = isset( $field['title'] ) ? Value::string( $field['title'] ) : '';
				$args        = isset( $field['args'] ) && is_array( $field['args'] ) ? $field['args'] : array();
				$label_for   = isset( $args['label_for'] ) ? Value::string( $args['label_for'] ) : '';
				$callback    = isset( $field['callback'] ) && is_callable( $field['callback'] ) ? $field['callback'] : null;

				if ( '' === $field_title ) {
					echo '<div class="seomila-field-row seomila-field-row--full">';
				} else {
					echo '<div class="seomila-field-row">';
					echo '<div class="seomila-field-row__label">';

					if ( '' !== $label_for ) {
						printf( '<label for="%1$s">%2$s</label>', esc_attr( $label_for ), esc_html( $field_title ) );
					} else {
						printf( '<span class="seomila-field__label">%s</span>', esc_html( $field_title ) );
					}

					echo '</div>';
				}

				echo '<div class="seomila-field-row__control">';

				if ( null !== $callback ) {
					call_user_func( $callback, $args );
				}

				echo '</div></div>';
			}

			echo '</div></div></details>';
		}
	}

	/**
	 * Content SEO page fields.
	 *
	 * @return void
	 */
	private static function registerContentSeo(): void {
		$page = self::PAGE_CONTENT_SEO;

		$templates = 'seomila_content_templates';
		self::section( $page, $templates, __( 'Titles and descriptions', 'seomila' ) );

		self::field(
			$page,
			$templates,
			'site_name',
			__( 'Site name', 'seomila' ),
			static function () {
				self::inputText( 'site_name' );
			},
			sprintf(
				/* translators: %s: WordPress site title. */
				__( 'Used by the {site_name} placeholder. Empty means the WordPress site title: %s', 'seomila' ),
				get_bloginfo( 'name' )
			)
		);

		self::field(
			$page,
			$templates,
			'title_template',
			__( 'Title template', 'seomila' ),
			static function () {
				self::inputText( 'title_template' );
			},
			esc_html__( 'Available placeholders: {title}, {site_name}, {separator}, {category}. The template is used when a post, page or term has no custom SEO title.', 'seomila' ) . ' ' . Components::tooltip( __( 'On taxonomy term archives {category} is left empty because {title} already is the term name.', 'seomila' ) ),
			true
		);

		self::field(
			$page,
			$templates,
			'description_template',
			__( 'Meta description template', 'seomila' ),
			static function () {
				self::inputTextarea( 'description_template', 3 );
			},
			__( 'Optional fallback for the meta description. Placeholders: {title}, {site_name}, {separator}, {category}.', 'seomila' )
		);

		self::field(
			$page,
			$templates,
			'separator',
			__( 'Title separator', 'seomila' ),
			static function () {
				self::inputSelect(
					'separator',
					array(
						'-' => '-',
						'|' => '|',
						'•' => '•',
						'~' => '~',
						'»' => '»',
					)
				);
			},
			__( 'Replaces the {separator} placeholder.', 'seomila' )
		);

		$types = 'seomila_content_types';
		self::section( $page, $types, __( 'Content types and taxonomies', 'seomila' ) );

		self::field(
			$page,
			$types,
			'enabled_post_types',
			__( 'Post types with SEO fields', 'seomila' ),
			static function () {
				self::inputPostTypes( 'enabled_post_types', Sanitization::publicPostTypes() );
			},
			__( 'SEO fields are shown in the editor only for the selected post types. Public taxonomies attached to these post types receive term SEO fields automatically.', 'seomila' )
		);

		self::infoField(
			$page,
			$types,
			'term_taxonomies',
			__( 'Taxonomy terms with SEO fields', 'seomila' ),
			static function () {
				$taxonomies = TermFields::taxonomies();

				if ( array() === $taxonomies ) {
					self::output( Components::emptyState( __( 'No taxonomies available', 'seomila' ), __( 'Select a post type above to enable SEO fields on its public taxonomies.', 'seomila' ) ) );

					return;
				}

				echo '<ul class="seomila-list seomila-list--plain">';

				foreach ( $taxonomies as $taxonomy ) {
					$object = get_taxonomy( $taxonomy );
					$label  = $object ? $object->labels->name : $taxonomy;

					printf(
						'<li>%1$s <code>%2$s</code></li>',
						esc_html( Value::string( $label ) ),
						esc_html( $taxonomy )
					);
				}

				echo '</ul>';
				echo '<p class="description">' . esc_html__( 'Term fields: SEO title, meta description, canonical URL, robots directives and social image, edited on each term screen.', 'seomila' ) . '</p>';
			}
		);

		$sitemap = 'seomila_sitemap_settings';
		self::section( $page, $sitemap, __( 'Sitemap', 'seomila' ) );

		self::field(
			$page,
			$sitemap,
			'sitemap_post_types',
			__( 'Post types in the sitemap', 'seomila' ),
			static function () {
				self::inputPostTypes( 'sitemap_post_types', Sanitization::publicPostTypes() );
			},
			__( 'SeoMila keeps the WordPress core sitemap and removes the post types that are not selected.', 'seomila' )
		);

		self::field(
			$page,
			$sitemap,
			'sitemap_respect_noindex',
			__( 'Exclude noindex content', 'seomila' ),
			static function () {
				self::inputCheckbox( 'sitemap_respect_noindex', __( 'Leave noindex posts and terms out of the sitemap', 'seomila' ) );
			}
		);
	}

	/**
	 * Social & Schema page fields.
	 *
	 * @return void
	 */
	private static function registerSocialSchema(): void {
		$page = self::PAGE_SOCIAL_SCHEMA;

		$social = 'seomila_social_settings';
		self::section( $page, $social, __( 'Social sharing', 'seomila' ) );

		self::field(
			$page,
			$social,
			'default_social_image',
			__( 'Default social image', 'seomila' ),
			static function () {
				self::inputMediaId( 'default_social_image' );
			},
			__( 'Attachment ID of the image used when neither a custom social image nor a featured or term image exists.', 'seomila' )
		);

		$identity = 'seomila_schema_identity';
		self::section( $page, $identity, __( 'Site identity', 'seomila' ) );

		self::field(
			$page,
			$identity,
			'identity_type',
			__( 'Site identity', 'seomila' ),
			static function () {
				self::inputRadios(
					'identity_type',
					array(
						'organization' => __( 'Organization', 'seomila' ),
						'person'       => __( 'Person', 'seomila' ),
					)
				);
			},
			__( 'The identity node of the structured data graph.', 'seomila' )
		);

		self::field(
			$page,
			$identity,
			'organization_name',
			__( 'Organization name', 'seomila' ),
			static function () {
				self::inputText( 'organization_name' );
			},
			__( 'Leave empty to omit the Organization node.', 'seomila' )
		);

		self::field(
			$page,
			$identity,
			'organization_type',
			__( 'Organization type', 'seomila' ),
			static function () {
				$options = array();

				foreach ( Validation::ORGANIZATION_TYPES as $type ) {
					$options[ $type ] = $type;
				}

				self::inputSelect( 'organization_type', $options );
			}
		);

		self::field(
			$page,
			$identity,
			'organization_logo',
			__( 'Organization logo', 'seomila' ),
			static function () {
				self::inputMediaId( 'organization_logo' );
			},
			__( 'Attachment ID of the logo image.', 'seomila' )
		);

		self::field(
			$page,
			$identity,
			'organization_url',
			__( 'Organization URL', 'seomila' ),
			static function () {
				self::inputText( 'organization_url', 'url' );
			},
			__( 'Empty means the site home URL.', 'seomila' )
		);

		self::field(
			$page,
			$identity,
			'person_name',
			__( 'Person name', 'seomila' ),
			static function () {
				self::inputText( 'person_name' );
			}
		);

		self::field(
			$page,
			$identity,
			'person_job_title',
			__( 'Person job title', 'seomila' ),
			static function () {
				self::inputText( 'person_job_title' );
			}
		);

		self::field(
			$page,
			$identity,
			'person_url',
			__( 'Person URL', 'seomila' ),
			static function () {
				self::inputText( 'person_url', 'url' );
			}
		);

		$nodes = 'seomila_schema_nodes';
		self::section( $page, $nodes, __( 'Structured data nodes', 'seomila' ) );

		$types = array(
			'schema_organization' => __( 'Organization / Person node', 'seomila' ),
			'schema_website'      => __( 'WebSite node', 'seomila' ),
			'schema_article'      => __( 'Article node', 'seomila' ),
			'schema_breadcrumb'   => __( 'BreadcrumbList node', 'seomila' ),
		);

		foreach ( $types as $key => $label ) {
			self::field(
				$page,
				$nodes,
				$key,
				$label,
				static function () use ( $key ) {
					self::inputCheckbox( $key, __( 'Include in the graph', 'seomila' ) );
				}
			);
		}

		$connections = 'seomila_site_connections';
		self::section( $page, $connections, __( 'Site connections', 'seomila' ) );

		self::infoField(
			$page,
			$connections,
			'site_connections_help',
			'',
			static function () {
				$mode = PluginCompatibility::outputMode();

				if ( 'active' === $mode ) {
					$mode_label = __( 'Active', 'seomila' );
				} elseif ( 'disabled' === $mode ) {
					$mode_label = __( 'Disabled', 'seomila' );
				} else {
					$mode_label = __( 'Compatibility', 'seomila' );
				}

				$hint = '<div class="seomila-hint">'
					. '<span class="seomila-hint__icon">' . Components::icon( 'info', 18 ) . '</span>'
					. '<div><p>' . esc_html__( 'Verification tags are printed on the homepage only when Meta output is Active and no other SEO plugin is detected. In Compatibility or Disabled mode the codes are stored but not printed. Enter a verification code or paste the full verification meta tag; only the content value is kept.', 'seomila' ) . '</p>'
					. '<p class="description">' . esc_html( sprintf( /* translators: %s: output mode. */ __( 'Output: %s', 'seomila' ), $mode_label ) ) . '</p></div>'
					. '</div>';

				if ( 'active' === $mode && PluginCompatibility::hasForeignProvider() ) {
					$hint .= Components::notice(
						sprintf(
							/* translators: %s: comma separated plugin names. */
							__( 'Another SEO plugin is active: %s. SeoMila does not print metadata while it is detected.', 'seomila' ),
							implode( ', ', PluginCompatibility::activeProviders() )
						),
						'warn'
					);
				}

				echo $hint; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Text is escaped and SVG markup is static.
			}
		);

		foreach ( SiteVerification::providers() as $provider ) {
			$link        = '<a href="' . esc_url( $provider['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $provider['tool'] ) . '</a>';
			$description = sprintf(
				/* translators: %s: link to the webmaster tools. */
				esc_html__( 'Verification code or full meta tag. Get your verification code in %s.', 'seomila' ),
				$link
			);

			self::field(
				$page,
				$connections,
				$provider['key'],
				$provider['label'],
				static function () use ( $provider ) {
					self::inputText( $provider['key'] );
				},
				$description,
				true
			);
		}
	}

	/**
	 * Settings page fields: compatibility, advanced, performance.
	 *
	 * @return void
	 */
	private static function registerSettingsPage(): void {
		$page = self::PAGE_SETTINGS;

		$compatibility = 'seomila_compatibility_settings';
		self::section( $page, $compatibility, __( 'Compatibility', 'seomila' ) );

		self::field(
			$page,
			$compatibility,
			'output_mode',
			__( 'Meta output', 'seomila' ),
			static function () {
				self::inputRadios(
					'output_mode',
					array(
						'active'        => __( 'Active - SeoMila prints title, description, canonical, robots, social tags and structured data.', 'seomila' ),
						'compatibility' => __( 'Compatibility - SeoMila edits and stores metadata but prints nothing; another plugin or the theme owns the output.', 'seomila' ),
						'disabled'      => __( 'Disabled - nothing is printed on the frontend.', 'seomila' ),
					)
				);
			},
			__( 'Switching the mode never deletes stored metadata.', 'seomila' )
		);

		self::infoField(
			$page,
			$compatibility,
			'detected_output',
			__( 'Detected output sources', 'seomila' ),
			static function () {
				$providers = PluginCompatibility::providers();

				echo '<ul class="seomila-list">';

				foreach ( $providers as $name => $active ) {
					self::output(
						'<li>' . esc_html( (string) $name ) . ': ' . Components::badge(
							$active ? __( 'active', 'seomila' ) : __( 'not detected', 'seomila' ),
							$active ? 'warn' : 'off'
						) . '</li>'
					);
				}

				self::output(
					'<li>' . esc_html__( 'Theme metadata output', 'seomila' ) . ': ' . Components::badge(
						PluginCompatibility::themeOwnsMetaOutput() ? __( 'active', 'seomila' ) : __( 'not detected', 'seomila' ),
						PluginCompatibility::themeOwnsMetaOutput() ? 'warn' : 'off'
					) . '</li>'
				);

				echo '</ul>';
				echo '<p class="description">' . esc_html__( 'Detected sources are reported for information only. SeoMila never disables or deletes data of another plugin.', 'seomila' ) . '</p>';
			}
		);

		$advanced = 'seomila_advanced_settings';
		self::section( $page, $advanced, __( 'Advanced', 'seomila' ) );

		self::field(
			$page,
			$advanced,
			'preserve_data_on_uninstall',
			__( 'Data on uninstall', 'seomila' ),
			static function () {
				self::inputCheckbox( 'preserve_data_on_uninstall', __( 'Keep settings and metadata when SeoMila is deactivated or uninstalled', 'seomila' ) );
			},
			__( 'When this is off, deactivating or uninstalling SeoMila deletes the SeoMila options, post metadata and term metadata. Nothing else is touched.', 'seomila' )
		);

		$performance = 'seomila_performance_settings';
		self::section( $page, $performance, __( 'Performance', 'seomila' ) );

		self::infoField(
			$page,
			$performance,
			'performance_info',
			__( 'Caching and requests', 'seomila' ),
			static function () {
				echo '<ul class="seomila-list">';
				echo '<li>' . esc_html__( 'Frontend output enqueues no plugin CSS or JavaScript.', 'seomila' ) . '</li>';
				echo '<li>' . esc_html__( 'AI analysis runs are cached for 15 minutes per document, settings, crawler and link-check result.', 'seomila' ) . '</li>';
				echo '<li>' . esc_html__( 'Crawler checks are cached for one hour, link checks for one day and the llms.txt probe for one hour.', 'seomila' ) . '</li>';
				echo '<li>' . esc_html__( 'No external HTTP requests are made on normal page loads; network checks run only when an administrator clicks the check button.', 'seomila' ) . '</li>';
				echo '</ul>';
			}
		);
	}

	/**
	 * Add a settings section.
	 *
	 * @param string $page    Settings page slug.
	 * @param string $section Section id.
	 * @param string $title   Optional visible section title.
	 * @return void
	 */
	private static function section( string $page, string $section, string $title = '' ): void {
		add_settings_section( $section, $title, '__return_null', $page );
	}

	/**
	 * Add a settings field.
	 *
	 * @param string   $page        Settings page slug.
	 * @param string   $section     Section id.
	 * @param string   $key         Setting key.
	 * @param string   $label       Field label.
	 * @param callable $input       Callable that prints the input.
	 * @param string   $description Optional description text (or pre-escaped HTML when $raw is true).
	 * @param bool     $raw         Whether $description already contains safe escaped HTML.
	 * @return void
	 */
	private static function field( string $page, string $section, string $key, string $label, callable $input, string $description = '', bool $raw = false ): void {
		add_settings_field(
			'seomila_field_' . $key,
			$label,
			static function () use ( $input, $description, $raw ) {
				$input();

				if ( '' !== $description ) {
					$text = $raw ? $description : esc_html( $description );
					printf( '<p class="description">%s</p>', $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Description is escaped unless $raw is explicitly set by the caller.
				}
			},
			$page,
			$section,
			array( 'label_for' => 'seomila_field_' . $key )
		);
	}

	/**
	 * Add a read-only informational field.
	 *
	 * @param string   $page     Settings page slug.
	 * @param string   $section  Section id.
	 * @param string   $id       Field id suffix.
	 * @param string   $label    Field label.
	 * @param callable $callback Callback printing escaped HTML.
	 * @return void
	 */
	private static function infoField( string $page, string $section, string $id, string $label, callable $callback ): void {
		add_settings_field(
			'seomila_field_' . $id,
			$label,
			$callback,
			$page,
			$section
		);
	}

	/**
	 * Text input.
	 *
	 * @param string $key  Setting key.
	 * @param string $type HTML input type.
	 * @return void
	 */
	private static function inputText( string $key, string $type = 'text' ): void {
		self::output(
			Components::inputText(
				'seomila_field_' . $key,
				Settings::OPTION . '[' . $key . ']',
				Value::string( Settings::get( $key, '' ) ),
				$type
			)
		);
	}

	/**
	 * Textarea input.
	 *
	 * @param string $key  Setting key.
	 * @param int    $rows Rows.
	 * @return void
	 */
	private static function inputTextarea( string $key, int $rows = 3 ): void {
		self::output(
			Components::inputTextarea(
				'seomila_field_' . $key,
				Settings::OPTION . '[' . $key . ']',
				Value::string( Settings::get( $key, '' ) ),
				$rows
			)
		);
	}

	/**
	 * Select input.
	 *
	 * @param string                $key     Setting key.
	 * @param array<string, string> $options Value => label.
	 * @return void
	 */
	private static function inputSelect( string $key, array $options ): void {
		self::output(
			Components::inputSelect(
				'seomila_field_' . $key,
				Settings::OPTION . '[' . $key . ']',
				Value::string( Settings::get( $key, '' ) ),
				$options
			)
		);
	}

	/**
	 * Radio group.
	 *
	 * @param string                $key     Setting key.
	 * @param array<string, string> $options Value => label.
	 * @return void
	 */
	private static function inputRadios( string $key, array $options ): void {
		self::output(
			Components::inputRadios(
				Settings::OPTION . '[' . $key . ']',
				Value::string( Settings::get( $key, '' ) ),
				$options
			)
		);
	}

	/**
	 * Checkbox rendered as a toggle switch.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Checkbox label.
	 * @return void
	 */
	private static function inputCheckbox( string $key, string $label ): void {
		self::output(
			Components::toggle(
				'seomila_field_' . $key,
				Settings::OPTION . '[' . $key . ']',
				(bool) Settings::get( $key, false ),
				$label
			)
		);
	}

	/**
	 * Checkbox list of post types.
	 *
	 * @param string   $key   Setting key.
	 * @param string[] $types Post type names.
	 * @return void
	 */
	public static function inputPostTypes( string $key, array $types ): void {
		printf(
			'<input type="hidden" name="%1$s[%2$s][]" value="" />',
			esc_attr( Settings::OPTION ),
			esc_attr( $key )
		);

		if ( array() === $types ) {
			printf( '<p class="description">%s</p>', esc_html__( 'No public post types were found.', 'seomila' ) );

			return;
		}

		$current = (array) Settings::get( $key, array() );

		echo '<div class="seomila-check-grid">';

		foreach ( $types as $type_name ) {
			$type = get_post_type_object( $type_name );

			if ( null === $type ) {
				continue;
			}

			printf(
				'<label class="seomila-check-row"><input type="checkbox" class="seomila-check" name="%1$s[%2$s][]" value="%3$s"%4$s /><span><strong>%5$s</strong><small><code>%3$s</code></small></span></label>',
				esc_attr( Settings::OPTION ),
				esc_attr( $key ),
				esc_attr( $type_name ),
				checked( in_array( $type_name, $current, true ), true, false ),
				esc_html( Value::string( $type->labels->singular_name ) )
			);
		}

		echo '</div>';
	}

	/**
	 * Media library picker for an attachment ID.
	 *
	 * @param string $key Setting key.
	 * @return void
	 */
	private static function inputMediaId( string $key ): void {
		$id    = Value::int( Settings::get( $key, 0 ) );
		$url   = $id > 0 ? wp_get_attachment_image_url( $id, 'medium' ) : '';
		$title = $id > 0 ? trim( (string) get_the_title( $id ) ) : '';

		if ( '' === $title && $id > 0 ) {
			$title = (string) wp_basename( (string) get_attached_file( $id ) );
		}

		self::output(
			Components::mediaPicker(
				'seomila_field_' . $key,
				Settings::OPTION . '[' . $key . ']',
				$id,
				(string) $url,
				$title
			)
		);
	}

	/**
	 * Output pre-escaped component markup.
	 *
	 * @param string $html Escaped HTML from Admin\Components.
	 * @return void
	 */
	private static function output( string $html ): void {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Component helpers return escaped HTML.
		echo $html;
	}
}
