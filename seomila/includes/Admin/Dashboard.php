<?php
/**
 * Dashboard data and rendering.
 *
 * @package SeoMila
 */

namespace SeoMila\Admin;

use SeoMila\AiSearch\AiSettings;
use SeoMila\AiSearch\Llms\LlmsTxt;
use SeoMila\AiSearch\Visibility\VisibilityStore;
use SeoMila\Core\Settings;
use SeoMila\Core\Value;
use SeoMila\Integrations\PluginCompatibility;
use SeoMila\Security\Permissions;
use SeoMila\Security\Sanitization;
use SeoMila\Sitemap\Sitemap;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the status data shown on the dashboard.
 *
 * Every value comes from the current installation: nothing is hardcoded and no
 * module is reported as working unless it can be checked.
 */
final class Dashboard {

	/**
	 * Render the dashboard view.
	 *
	 * @return void
	 */
	public static function render(): void {
		if ( ! Permissions::canManageSettings() ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'seomila' ) );
		}

		$data = self::data();

		include SEOMILA_DIR . 'admin/views/dashboard.php';
	}

	/**
	 * Collect the dashboard status.
	 *
	 * @return array<string, mixed>
	 */
	public static function data(): array {
		$settings        = Settings::all();
		$post_types      = Sanitization::publicPostTypes();
		$enabled_types   = Sanitization::postTypeList( $settings['enabled_post_types'], $post_types );
		$sitemap_types   = Sanitization::postTypeList( $settings['sitemap_post_types'], $post_types );
		$output_mode     = Value::string( $settings['output_mode'] ?? '' );
		$active_plugins  = PluginCompatibility::activeProviders();
		$theme_meta      = PluginCompatibility::themeOwnsMetaOutput();
		$sitemap_url     = Sitemap::url();
		$sitemap_enabled = Sitemap::isEnabled();
		$configuration   = self::configuration( $settings, $enabled_types, $sitemap_types, $sitemap_enabled, $output_mode );

		return array(
			'version'                  => SEOMILA_VERSION,
			'wordpress'                => get_bloginfo( 'version' ),
			'php'                      => PHP_VERSION,
			'output_mode'              => $output_mode,
			'output_mode_label'        => self::outputModeLabel( $output_mode ),
			'output_state'             => self::outputState( $output_mode, $theme_meta ),
			'output_enabled'           => PluginCompatibility::isOutputEnabled(),
			'theme_meta'               => $theme_meta,
			'providers'                => PluginCompatibility::providers(),
			'active_providers'         => $active_plugins,
			'enabled_post_types'       => $enabled_types,
			'enabled_post_type_labels' => self::postTypeLabels( $enabled_types ),
			'sitemap_available'        => function_exists( 'wp_sitemaps_get_server' ),
			'sitemap_enabled'          => $sitemap_enabled,
			'sitemap_url'              => $sitemap_url,
			'sitemap_types'            => $sitemap_types,
			'site_visible'             => (bool) get_option( 'blog_public' ),
			'warnings'                 => self::warnings( $settings, $enabled_types, $theme_meta, $active_plugins, $sitemap_enabled ),
			'links'                    => self::links(),
			'configuration'            => $configuration['items'],
			'configuration_percent'    => $configuration['percent'],
			'configuration_state'      => $configuration['state'],
			'ai'                       => array(
				'last_analysis'    => Value::int( AiSettings::get( 'last_analysis', 0 ) ),
				'analysis_post_id' => Value::int( AiSettings::get( 'analysis_post_id', 0 ) ),
				'llms_enabled'     => LlmsTxt::isEnabled(),
				'visibility_count' => count( VisibilityStore::all() ),
			),
		);
	}

	/**
	 * Readiness of the plugin configuration.
	 *
	 * Only actionable items count towards the percentage; items that are off by
	 * an explicit choice are excluded and shown as "Off".
	 *
	 * @param array<string, mixed> $settings        Plugin settings.
	 * @param string[]             $enabled_types   Post types with SEO fields.
	 * @param string[]             $sitemap_types   Post types in the sitemap.
	 * @param bool                 $sitemap_enabled Whether core sitemaps are on.
	 * @param string               $output_mode     Output mode.
	 * @return array{items: array<int, array{label: string, status: string, detail: string}>, percent: int, state: string}
	 */
	private static function configuration( array $settings, array $enabled_types, array $sitemap_types, bool $sitemap_enabled, string $output_mode ): array {
		$items = array();

		$items[] = array(
			'label'  => __( 'SEO fields for at least one post type', 'seomila' ),
			'status' => array() !== $enabled_types ? 'good' : 'warn',
			'detail' => array() !== $enabled_types
				/* translators: %d: number of post types. */
				? sprintf( __( '%d post types enabled.', 'seomila' ), count( $enabled_types ) )
				: __( 'No post type selected.', 'seomila' ),
		);

		$has_title_placeholder = false !== strpos( Value::string( $settings['title_template'] ?? '' ), '{title}' );

		$items[] = array(
			'label'  => __( 'Title template contains {title}', 'seomila' ),
			'status' => $has_title_placeholder ? 'good' : 'warn',
			'detail' => $has_title_placeholder
				? __( 'Generated titles keep the post title.', 'seomila' )
				: __( 'The template hides the post title.', 'seomila' ),
		);

		$identity_name = 'person' === Value::string( $settings['identity_type'] ?? '' )
			? trim( Value::string( $settings['person_name'] ?? '' ) )
			: trim( Value::string( $settings['organization_name'] ?? '' ) );

		if ( empty( $settings['schema_organization'] ) ) {
			$items[] = array(
				'label'  => __( 'Site identity for structured data', 'seomila' ),
				'status' => 'off',
				'detail' => __( 'The identity node is disabled in the Schema settings.', 'seomila' ),
			);
		} else {
			$items[] = array(
				'label'  => __( 'Site identity for structured data', 'seomila' ),
				'status' => '' !== $identity_name ? 'good' : 'warn',
				'detail' => '' !== $identity_name
					/* translators: %s: identity name. */
					? sprintf( __( 'Identity: %s.', 'seomila' ), $identity_name )
					: __( 'Set an organization or person name.', 'seomila' ),
			);
		}

		$social_image = Value::int( $settings['default_social_image'] ?? 0 );

		$items[] = array(
			'label'  => __( 'Default social image', 'seomila' ),
			'status' => $social_image > 0 ? 'good' : 'warn',
			'detail' => $social_image > 0
				? __( 'Pages and products without an image get this image.', 'seomila' )
				: __( 'Share cards fall back to the featured image only.', 'seomila' ),
		);

		$sitemap_ready = $sitemap_enabled && array() !== $sitemap_types;

		$items[] = array(
			'label'  => __( 'Sitemap content selection', 'seomila' ),
			'status' => $sitemap_ready ? 'good' : 'warn',
			'detail' => $sitemap_ready
				/* translators: %d: number of post types. */
				? sprintf( __( 'Core sitemap enabled with %d post types.', 'seomila' ), count( $sitemap_types ) )
				: __( 'The core sitemap is disabled or empty.', 'seomila' ),
		);

		$items[] = array(
			'label'  => __( 'Metadata output decision', 'seomila' ),
			'status' => 'disabled' !== $output_mode ? 'good' : 'warn',
			'detail' => 'disabled' !== $output_mode
				? __( 'SeoMila stores metadata and follows the selected output mode.', 'seomila' )
				: __( 'Output is disabled, so stored metadata is not used on the frontend.', 'seomila' ),
		);

		$schema_active = ! empty( $settings['schema_organization'] )
			|| ! empty( $settings['schema_website'] )
			|| ! empty( $settings['schema_article'] )
			|| ! empty( $settings['schema_breadcrumb'] );

		$items[] = array(
			'label'  => __( 'Structured data nodes', 'seomila' ),
			'status' => $schema_active ? 'good' : 'warn',
			'detail' => $schema_active
				? __( 'At least one JSON-LD node is enabled.', 'seomila' )
				: __( 'All schema nodes are disabled.', 'seomila' ),
		);

		$good       = 0;
		$actionable = 0;

		foreach ( $items as $item ) {
			if ( 'off' === $item['status'] ) {
				continue;
			}

			++$actionable;

			if ( 'good' === $item['status'] ) {
				++$good;
			}
		}

		$percent = (int) round( 100 * $good / max( 1, $actionable ) );

		return array(
			'items'   => $items,
			'percent' => $percent,
			'state'   => $percent >= 100 ? 'good' : ( $percent >= 50 ? 'warn' : 'critical' ),
		);
	}

	/**
	 * Translated label of an output mode.
	 *
	 * @param string $mode Output mode.
	 * @return string
	 */
	private static function outputModeLabel( string $mode ): string {
		switch ( $mode ) {
			case 'active':
				return __( 'Active', 'seomila' );
			case 'disabled':
				return __( 'Disabled', 'seomila' );
			default:
				return __( 'Compatibility', 'seomila' );
		}
	}

	/**
	 * Visual state for the output mode card.
	 *
	 * @param string $mode       Output mode.
	 * @param bool   $theme_meta Whether the theme prints its own metadata.
	 * @return string good|warn|off
	 */
	private static function outputState( string $mode, bool $theme_meta ): string {
		if ( 'active' === $mode ) {
			return $theme_meta ? 'warn' : 'good';
		}

		if ( 'disabled' === $mode ) {
			return 'off';
		}

		return 'warn';
	}

	/**
	 * Human readable post type names.
	 *
	 * @param string[] $types Post type names.
	 * @return array<int, string>
	 */
	private static function postTypeLabels( array $types ): array {
		$labels = array();

		foreach ( $types as $type_name ) {
			$type = get_post_type_object( $type_name );

			if ( null !== $type ) {
				$labels[] = Value::string( $type->labels->singular_name );
			}
		}

		return $labels;
	}

	/**
	 * Configuration warnings for the current installation.
	 *
	 * @param array<string, mixed> $settings       Settings.
	 * @param string[]             $enabled_types  Post types with SEO fields.
	 * @param bool                 $theme_meta     Whether the theme prints metadata.
	 * @param string[]             $active_plugins Detected SEO plugins.
	 * @param bool                 $sitemap_enabled Whether core sitemaps are on.
	 * @return string[]
	 */
	private static function warnings( array $settings, array $enabled_types, bool $theme_meta, array $active_plugins, bool $sitemap_enabled ): array {
		$warnings = array();

		if ( 'active' === $settings['output_mode'] && $theme_meta ) {
			$warnings[] = __( 'Meta output is active while the theme also prints description, social tags and structured data. Turn on compatibility mode or update the theme, otherwise the page will contain duplicate tags.', 'seomila' );
		}

		if ( array() !== $active_plugins ) {
			$warnings[] = sprintf(
				/* translators: %s: comma separated plugin names. */
				__( 'Another SEO plugin is active: %s. SeoMila does not print metadata while it is detected.', 'seomila' ),
				implode( ', ', $active_plugins )
			);
		}

		if ( array() === $enabled_types ) {
			$warnings[] = __( 'No post type has SEO fields enabled. SEO metadata cannot be edited until one is selected.', 'seomila' );
		}

		if ( false === strpos( Value::string( $settings['title_template'] ?? '' ), '{title}' ) ) {
			$warnings[] = __( 'The title template has no {title} placeholder, so the post title will not appear in generated titles.', 'seomila' );
		}

		if ( 'organization' === Value::string( $settings['identity_type'] ?? '' ) && '' === trim( Value::string( $settings['organization_name'] ?? '' ) ) ) {
			$warnings[] = __( 'The site identity is Organization, but no organization name is set. The Organization node will be omitted from the structured data.', 'seomila' );
		}

		if ( ! $sitemap_enabled ) {
			$warnings[] = __( 'The WordPress core sitemap is disabled on this site.', 'seomila' );
		}

		if ( array() === $settings['sitemap_post_types'] ) {
			$warnings[] = __( 'No post type is selected for the sitemap, so every entry will be filtered out.', 'seomila' );
		}

		return $warnings;
	}

	/**
	 * Settings page links.
	 *
	 * @return array<string, array{label: string, url: string}>
	 */
	private static function links(): array {
		$pages = array(
			'general'       => array( __( 'Settings', 'seomila' ), SettingsPages::PAGE_SETTINGS ),
			'content-types' => array( __( 'Content SEO', 'seomila' ), SettingsPages::PAGE_CONTENT_SEO ),
			'social'        => array( __( 'Social & Schema', 'seomila' ), SettingsPages::PAGE_SOCIAL_SCHEMA ),
			'sitemap'       => array( __( 'Sitemap settings', 'seomila' ), SettingsPages::PAGE_CONTENT_SEO ),
			'advanced'      => array( __( 'Compatibility', 'seomila' ), SettingsPages::PAGE_SETTINGS ),
			'help'          => array( __( 'Help', 'seomila' ), 'seomila-help' ),
			'about'         => array( __( 'About', 'seomila' ), 'seomila-about' ),
		);

		$links = array();

		foreach ( $pages as $slug => $page ) {
			$links[ $slug ] = array(
				'label' => $page[0],
				'url'   => admin_url( 'admin.php?page=' . $page[1] ),
			);
		}

		return $links;
	}
}
