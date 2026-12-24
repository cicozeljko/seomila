<?php
/**
 * Frontend metadata output.
 *
 * @package SeoMila
 */

namespace SeoMila\Metadata;

use SeoMila\Core\Loader;
use SeoMila\Core\Settings;
use SeoMila\Integrations\PluginCompatibility;
use SeoMila\Security\Sanitization;
use SeoMila\Schema\Schema;
use SeoMila\Social\OpenGraph;
use SeoMila\Social\TwitterCards;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and produces the frontend metadata output.
 *
 * Every callback returns early unless the output mode is `active` and no
 * foreign SEO plugin is detected, so the plugin stays silent in compatibility
 * mode without losing the stored data.
 */
final class Metadata {

	/**
	 * Settings injected for tests, or null to read the option.
	 *
	 * @var array<string, mixed>|null
	 */
	private $settings;

	/**
	 * Resolved content context for the current request.
	 *
	 * @var Context|null
	 */
	private $context = null;

	/**
	 * Whether the content context was already resolved.
	 *
	 * @var bool
	 */
	private $context_resolved = false;

	/**
	 * Resolved social context for the current request.
	 *
	 * @var Context|null
	 */
	private $social_context = null;

	/**
	 * Whether the social context was already resolved.
	 *
	 * @var bool
	 */
	private $social_resolved = false;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed>|null $settings Optional settings override.
	 */
	public function __construct( ?array $settings = null ) {
		$this->settings = $settings;
	}

	/**
	 * Queue the frontend hooks.
	 *
	 * @param Loader $loader Hook registry.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->addFilter( 'document_title_parts', array( $this, 'filterTitleParts' ), 20 );
		$loader->addAction( 'template_redirect', array( $this, 'prepareCanonical' ) );
		$loader->addAction( 'wp_head', array( $this, 'renderDescription' ), 1 );
		$loader->addAction( 'wp_head', array( $this, 'renderCanonical' ), 2 );
		$loader->addAction( 'wp_head', array( $this, 'renderSiteVerification' ), 3 );
		$loader->addAction( 'wp_head', array( $this, 'renderSocial' ), 5 );
		$loader->addAction( 'wp_head', array( $this, 'renderSchema' ), 20 );
		$loader->addFilter( 'wp_robots', array( $this, 'filterRobots' ), 20 );
	}

	/**
	 * Whether SeoMila owns the metadata output for this request.
	 *
	 * @return bool
	 */
	public function isEnabled(): bool {
		return 'active' === \SeoMila\Core\Value::string( $this->settings()['output_mode'] ?? '' )
			&& ! PluginCompatibility::hasForeignProvider();
	}

	/**
	 * Replace the title part of the document title.
	 *
	 * @param array<string, string> $parts Title parts.
	 * @return array<string, string>
	 */
	public function filterTitleParts( array $parts ): array {
		if ( ! $this->isEnabled() ) {
			return $parts;
		}

		$context = $this->contentContext();

		if ( null === $context ) {
			return $parts;
		}

		$title = $context->title( $this->settings() );

		if ( '' === $title ) {
			return $parts;
		}

		// The resolved title already contains every configured part (title, separator,
		// site name, category). Returning only the title prevents WordPress from appending
		// the default site name or tagline parts on top of the template output.
		return array( 'title' => $title );
	}

	/**
	 * Drop the core canonical link when a valid override exists.
	 *
	 * @return void
	 */
	public function prepareCanonical(): void {
		if ( ! $this->isEnabled() ) {
			return;
		}

		$context = $this->contentContext();

		if ( null === $context || '' === $context->canonicalOverride() ) {
			return;
		}

		remove_action( 'wp_head', 'rel_canonical' );
	}

	/**
	 * Print the meta description.
	 *
	 * @return void
	 */
	public function renderDescription(): void {
		if ( ! $this->isEnabled() ) {
			return;
		}

		$context = $this->contentContext();

		if ( null === $context ) {
			return;
		}

		$description = $context->description( $this->settings() );

		if ( '' === $description ) {
			return;
		}

		printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );
	}

	/**
	 * Print the canonical override.
	 *
	 * @return void
	 */
	public function renderCanonical(): void {
		if ( ! $this->isEnabled() ) {
			return;
		}

		$context = $this->contentContext();

		if ( null === $context ) {
			return;
		}

		$override = $context->canonicalOverride();

		if ( '' === $override ) {
			return;
		}

		printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $override ) );
	}

	/**
	 * Print the configured webmaster verification meta tags on the homepage.
	 *
	 * @return void
	 */
	public function renderSiteVerification(): void {
		if ( ! $this->isEnabled() || ! is_front_page() ) {
			return;
		}

		foreach ( SiteVerification::tags( $this->settings() ) as $name => $content ) {
			printf( '<meta name="%1$s" content="%2$s" />' . "\n", esc_attr( $name ), esc_attr( $content ) );
		}
	}

	/**
	 * Print the Open Graph and Twitter Card tags.
	 *
	 * @return void
	 */
	public function renderSocial(): void {
		if ( ! $this->isEnabled() ) {
			return;
		}

		$context = $this->socialContext();

		if ( null === $context ) {
			return;
		}

		$image = $context->socialImage( $this->settings() );

		foreach ( OpenGraph::tagsForContext( $context, $this->settings(), $image ) as $property => $content ) {
			printf( '<meta property="%s" content="%s" />' . "\n", esc_attr( $property ), esc_attr( $content ) );
		}

		foreach ( TwitterCards::tagsForContext( $context, $this->settings(), $image ) as $name => $content ) {
			printf( '<meta name="%s" content="%s" />' . "\n", esc_attr( $name ), esc_attr( $content ) );
		}
	}

	/**
	 * Print the JSON-LD graph.
	 *
	 * @return void
	 */
	public function renderSchema(): void {
		if ( ! $this->isEnabled() ) {
			return;
		}

		$context = $this->contentContext();
		$post    = null !== $context ? $context->post() : null;
		$graph   = Schema::graph( $post, $this->settings() );
		$json    = Schema::encode( $graph );

		if ( '' === $json ) {
			return;
		}

		// The payload is JSON-encoded and <, > and & are hex-escaped above.
		printf( '<script type="application/ld+json">%s</script>' . "\n", $json ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Add the robots overrides.
	 *
	 * @param array<string, bool> $robots Core directives.
	 * @return array<string, bool>
	 */
	public function filterRobots( array $robots ): array {
		if ( ! $this->isEnabled() ) {
			return $robots;
		}

		$context = $this->contentContext();

		if ( null === $context ) {
			return $robots;
		}

		return Robots::apply( $robots, $context->values() );
	}

	/**
	 * Settings for this instance.
	 *
	 * @return array<string, mixed>
	 */
	private function settings(): array {
		if ( null === $this->settings ) {
			$this->settings = Settings::all();
		}

		return $this->settings;
	}

	/**
	 * Context for metadata output: enabled singular post or supported term archive.
	 *
	 * @return Context|null
	 */
	private function contentContext(): ?Context {
		if ( $this->context_resolved ) {
			return $this->context;
		}

		$this->context_resolved = true;

		if ( is_singular() ) {
			$post = get_queried_object();

			if ( $post instanceof \WP_Post ) {
				// Password-protected posts have no public SEO context: fallbacks can
				// derive a description or JSON-LD payload from protected content.
				if ( '' !== (string) $post->post_password ) {
					return null;
				}

				$enabled = Sanitization::postTypeList( $this->settings()['enabled_post_types'] ?? array() );

				if ( in_array( $post->post_type, $enabled, true ) ) {
					$this->context = Context::forPost( $post );
				}
			}

			return $this->context;
		}

		$this->context = $this->termContext();

		return $this->context;
	}

	/**
	 * Context for social tags: any public viewable singular post, or a supported term.
	 *
	 * Social metadata is deliberately broader than the editable SEO fields: any
	 * public, viewable post type (for example WooCommerce products) can use the
	 * featured or default social image even when its SEO fields are disabled.
	 *
	 * @return Context|null
	 */
	private function socialContext(): ?Context {
		if ( $this->social_resolved ) {
			return $this->social_context;
		}

		$this->social_resolved = true;

		if ( is_singular() ) {
			$post = get_queried_object();

			if ( ! $post instanceof \WP_Post || 'attachment' === $post->post_type ) {
				return null;
			}

			if ( '' !== (string) $post->post_password || ! is_post_type_viewable( $post->post_type ) ) {
				return null;
			}

			$this->social_context = Context::forPost( $post );

			return $this->social_context;
		}

		$this->social_context = $this->termContext();

		return $this->social_context;
	}

	/**
	 * Context for the queried taxonomy term when its taxonomy has SEO fields enabled.
	 *
	 * @return Context|null
	 */
	private function termContext(): ?Context {
		if ( ! is_tax() && ! is_category() && ! is_tag() ) {
			return null;
		}

		$term = get_queried_object();

		if ( ! $term instanceof \WP_Term || ! TermFields::isSupportedTaxonomy( $term->taxonomy ) ) {
			return null;
		}

		return Context::forTerm( $term );
	}
}
