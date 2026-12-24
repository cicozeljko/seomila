<?php
/**
 * SEO context value object.
 *
 * @package SeoMila
 */

namespace SeoMila\Metadata;

use SeoMila\Core\Value;
use SeoMila\Social\Image;

defined( 'ABSPATH' ) || exit;

/**
 * Represents the document whose metadata is resolved for the current request.
 *
 * Wraps a post or a taxonomy term and exposes one API for values, titles,
 * descriptions, canonical overrides, social images and URLs so the frontend
 * output code no longer branches on post versus term in every callback.
 */
final class Context {

	/**
	 * Post object, when the context is a post.
	 *
	 * @var \WP_Post|null
	 */
	private $post;

	/**
	 * Term object, when the context is a term.
	 *
	 * @var \WP_Term|null
	 */
	private $term;

	/**
	 * Lazily loaded sanitized metadata values.
	 *
	 * @var array<string, mixed>|null
	 */
	private $values = null;

	/**
	 * Constructor.
	 *
	 * @param \WP_Post|null $post Post object.
	 * @param \WP_Term|null $term Term object.
	 */
	private function __construct( ?\WP_Post $post, ?\WP_Term $term ) {
		$this->post = $post;
		$this->term = $term;
	}

	/**
	 * Context for a post.
	 *
	 * @param \WP_Post $post Post object.
	 * @return self
	 */
	public static function forPost( \WP_Post $post ): self {
		return new self( $post, null );
	}

	/**
	 * Context for a taxonomy term.
	 *
	 * @param \WP_Term $term Term object.
	 * @return self
	 */
	public static function forTerm( \WP_Term $term ): self {
		return new self( null, $term );
	}

	/**
	 * Underlying post object, if any.
	 *
	 * @return \WP_Post|null
	 */
	public function post(): ?\WP_Post {
		return $this->post;
	}

	/**
	 * Sanitized metadata values for the current object.
	 *
	 * @return array<string, mixed>
	 */
	public function values(): array {
		if ( null === $this->values ) {
			$this->values = null !== $this->post
				? Fields::all( $this->post->ID )
				: ( null !== $this->term ? TermFields::all( $this->term->term_id ) : array() );
		}

		return $this->values;
	}

	/**
	 * Resolve the effective SEO title.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string
	 */
	public function title( array $settings ): string {
		if ( null !== $this->post ) {
			return Title::resolve( $this->post, $settings );
		}

		if ( null !== $this->term ) {
			return Title::resolveTerm( $this->term, $settings );
		}

		return '';
	}

	/**
	 * Resolve the effective meta description.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string
	 */
	public function description( array $settings ): string {
		if ( null !== $this->post ) {
			return Description::resolve( $this->post, $settings );
		}

		if ( null !== $this->term ) {
			return Description::resolveTerm( $this->term, $settings );
		}

		return '';
	}

	/**
	 * Resolve the effective social title.
	 *
	 * Uses the social title override when set, otherwise falls back to the SEO
	 * title and finally to the raw post or term name.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string
	 */
	public function socialTitle( array $settings ): string {
		$values = $this->values();
		$custom = isset( $values[ Fields::SOCIAL_TITLE ] ) ? trim( Value::string( $values[ Fields::SOCIAL_TITLE ] ) ) : '';

		if ( '' !== $custom ) {
			return $custom;
		}

		$title = $this->title( $settings );

		if ( '' !== $title ) {
			return $title;
		}

		if ( null !== $this->term ) {
			return trim( (string) $this->term->name );
		}

		if ( null !== $this->post ) {
			return trim( (string) get_the_title( $this->post->ID ) );
		}

		return '';
	}

	/**
	 * Resolve the effective social description.
	 *
	 * Uses the social description override when set, otherwise falls back to
	 * the SEO meta description.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string
	 */
	public function socialDescription( array $settings ): string {
		$values = $this->values();
		$custom = isset( $values[ Fields::SOCIAL_DESCRIPTION ] ) ? trim( Value::string( $values[ Fields::SOCIAL_DESCRIPTION ] ) ) : '';

		if ( '' !== $custom ) {
			return $custom;
		}

		return $this->description( $settings );
	}

	/**
	 * Valid canonical override, or an empty string.
	 *
	 * @return string
	 */
	public function canonicalOverride(): string {
		if ( null !== $this->post ) {
			return Canonical::override( $this->post->ID );
		}

		if ( null !== $this->term ) {
			return Canonical::overrideTerm( $this->term );
		}

		return '';
	}

	/**
	 * Resolve the social image URL.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return string
	 */
	public function socialImage( array $settings ): string {
		if ( null !== $this->post ) {
			return Image::resolve( $this->post->ID, $settings );
		}

		if ( null !== $this->term ) {
			return Image::resolveTerm( $this->term, $settings );
		}

		return '';
	}

	/**
	 * Canonical URL for this context (override or default public URL).
	 *
	 * @return string
	 */
	public function url(): string {
		$override = $this->canonicalOverride();

		if ( '' !== $override ) {
			return $override;
		}

		if ( null !== $this->post ) {
			$permalink = get_permalink( $this->post );
			return is_string( $permalink ) ? $permalink : '';
		}

		if ( null !== $this->term ) {
			$link = get_term_link( $this->term );
			return is_string( $link ) ? $link : '';
		}

		return '';
	}
}
