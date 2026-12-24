<?php
/**
 * Automatic redirects when published slugs or term paths change.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

use SeoMila\Core\Loader;

defined( 'ABSPATH' ) || exit;

/**
 * Creates and maintains origin=slug rules for published posts and public terms.
 *
 * Existing manual or imported rules are never overwritten. Auto rules for the
 * same object are flattened to the newest URL to avoid redirect chains, and an
 * auto rule that would redirect a URL which has become live again is removed.
 */
final class SlugWatcher {

	/**
	 * Rule repository.
	 *
	 * @var RedirectRepository
	 */
	private $repository;

	/**
	 * Old term links captured before wp_update_term() runs.
	 *
	 * @var array<string, string>
	 */
	private $term_links = array();

	/**
	 * Constructor.
	 *
	 * @param RedirectRepository|null $repository Optional repository injection.
	 */
	public function __construct( ?RedirectRepository $repository = null ) {
		$this->repository = null !== $repository ? $repository : new RedirectRepository();
	}

	/**
	 * Queue hooks.
	 *
	 * @param Loader $loader Hook registry.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->addAction( 'post_updated', array( $this, 'onPostUpdated' ), 20, 3 );
		$loader->addAction( 'edit_terms', array( $this, 'captureTermLink' ), 10, 2 );
		$loader->addAction( 'edited_term', array( $this, 'onTermEdited' ), 20, 3 );
	}

	/**
	 * Create or update an automatic redirect after a published post changes URL.
	 *
	 * @param int      $post_id    Post ID.
	 * @param \WP_Post $post_after Post after update.
	 * @param \WP_Post $post_before Post before update.
	 * @return void
	 */
	public function onPostUpdated( $post_id, $post_after, $post_before ): void {
		if ( ! $this->isActive() || ! $post_after instanceof \WP_Post || ! $post_before instanceof \WP_Post ) {
			return;
		}

		$post_id = absint( $post_id );

		if ( $post_id <= 0 || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( 'publish' !== $post_after->post_status || 'publish' !== $post_before->post_status ) {
			return;
		}

		if ( 'attachment' === $post_after->post_type ) {
			return;
		}

		$post_type = get_post_type_object( $post_after->post_type );

		if ( null === $post_type || empty( $post_type->public ) ) {
			return;
		}

		$old_url = get_permalink( $post_before );
		$new_url = get_permalink( $post_after );

		if ( ! is_string( $old_url ) || '' === $old_url || ! is_string( $new_url ) || '' === $new_url ) {
			return;
		}

		$this->syncAutoRule( 'post', $post_id, $old_url, $new_url );
	}

	/**
	 * Capture a term link before wp_update_term() changes the term.
	 *
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Taxonomy slug.
	 * @return void
	 */
	public function captureTermLink( $term_id, $taxonomy ): void {
		if ( ! $this->isActive() ) {
			return;
		}

		$term_id  = absint( $term_id );
		$taxonomy = \SeoMila\Core\Value::string( $taxonomy );
		$term     = get_term( $term_id, $taxonomy );

		if ( $term_id <= 0 || ! $term instanceof \WP_Term ) {
			return;
		}

		$link = get_term_link( $term );

		if ( is_wp_error( $link ) || ! is_string( $link ) || '' === $link ) {
			return;
		}

		$this->term_links[ $term_id . ':' . $taxonomy ] = $link;
	}

	/**
	 * Create or update an automatic redirect after a term changes URL.
	 *
	 * @param int    $term_id  Term ID.
	 * @param int    $tt_id    Term taxonomy ID.
	 * @param string $taxonomy Taxonomy slug.
	 * @return void
	 */
	public function onTermEdited( $term_id, $tt_id, $taxonomy ): void {
		unset( $tt_id );

		if ( ! $this->isActive() ) {
			return;
		}

		$term_id  = absint( $term_id );
		$taxonomy = \SeoMila\Core\Value::string( $taxonomy );
		$key      = $term_id . ':' . $taxonomy;

		if ( ! isset( $this->term_links[ $key ] ) ) {
			return;
		}

		$old_url = $this->term_links[ $key ];
		unset( $this->term_links[ $key ] );

		$taxonomy_object = get_taxonomy( $taxonomy );

		if ( null === $taxonomy_object || empty( $taxonomy_object->public ) ) {
			return;
		}

		$term = get_term( $term_id, $taxonomy );

		if ( ! $term instanceof \WP_Term ) {
			return;
		}

		$new_url = get_term_link( $term );

		if ( is_wp_error( $new_url ) || ! is_string( $new_url ) || '' === $new_url ) {
			return;
		}

		$this->syncAutoRule( 'term', $term_id, $old_url, $new_url );
	}

	/**
	 * Reconcile auto-managed rules for one object between old and new permalinks.
	 *
	 * @param string $object_type Object type (post or term).
	 * @param int    $object_id   Object ID.
	 * @param string $old_url     Previous permalink URL.
	 * @param string $new_url     New permalink URL.
	 * @return void
	 */
	private function syncAutoRule( string $object_type, int $object_id, string $old_url, string $new_url ): void {
		$home_url = home_url( '/' );
		$old_path = UrlValidator::normalizeSource( $old_url, $home_url );

		if ( is_wp_error( $old_path ) ) {
			return;
		}

		$new_target = UrlValidator::normalizeTarget( $new_url, false, $home_url );

		if ( is_wp_error( $new_target ) || ! empty( $new_target['is_external'] ) ) {
			return;
		}

		$target_url = \SeoMila\Core\Value::string( $new_target['target_url'] );
		$new_path   = $this->pathFromLocalTarget( $target_url, $home_url );

		if ( null === $new_path || $new_path === $old_path ) {
			return;
		}

		$new_hash = PathNormalizer::hash( $new_path );

		// A URL that is live again must not be redirected by an auto rule (including a reverted slug).
		$rule_at_new = $this->repository->findBySource( 'exact', $new_hash );

		if ( null !== $rule_at_new && 'slug' === $rule_at_new['origin'] ) {
			$this->repository->delete( \SeoMila\Core\Value::int( $rule_at_new['id'] ) );
		}

		// Flatten older auto rules for this object to the newest URL.
		foreach ( $this->repository->findByObject( $object_type, $object_id ) as $rule ) {
			$rule_id     = \SeoMila\Core\Value::int( $rule['id'] );
			$source_path = \SeoMila\Core\Value::string( $rule['source_path'] );

			if ( $source_path === $new_path ) {
				$this->repository->delete( $rule_id );
				continue;
			}

			if ( $source_path === $old_path ) {
				continue;
			}

			$update                = $rule;
			$update['target_url']  = $target_url;
			$update['is_external'] = 0;
			$update['status_code'] = 301;

			if ( ! $this->wouldLoop( $update ) ) {
				$this->repository->update( $rule_id, $update );
			}
		}

		$old_hash = PathNormalizer::hash( $old_path );
		$existing = $this->repository->findBySource( 'exact', $old_hash );

		if ( null !== $existing ) {
			// Only update an auto rule for the same object; manual, imported or foreign auto rules win.
			if ( 'slug' === $existing['origin'] && \SeoMila\Core\Value::string( $existing['object_type'] ) === $object_type && \SeoMila\Core\Value::int( $existing['object_id'] ) === $object_id ) {
				$update                = $existing;
				$update['target_url']  = $target_url;
				$update['is_external'] = 0;
				$update['status_code'] = 301;
				$update['is_active']   = 1;

				if ( ! $this->wouldLoop( $update ) ) {
					$this->repository->update( \SeoMila\Core\Value::int( $existing['id'] ), $update );
				}
			}

			return;
		}

		$candidate = array(
			'source_path' => $old_path,
			'source_hash' => $old_hash,
			'match_type'  => 'exact',
			'target_url'  => $target_url,
			'status_code' => 301,
			'query_mode'  => 'preserve',
			'append_path' => 0,
			'is_external' => 0,
			'is_active'   => 1,
			'origin'      => 'slug',
			'object_type' => $object_type,
			'object_id'   => $object_id,
			'note'        => '',
		);

		if ( $this->wouldLoop( $candidate ) ) {
			return;
		}

		$this->repository->insert( $candidate, 0 );
	}

	/**
	 * Extract a normalized site-relative path from a stored local target.
	 *
	 * @param string $target_url Local target path (optionally with query/fragment).
	 * @param string $home_url   Home URL.
	 * @return string|null
	 */
	private function pathFromLocalTarget( string $target_url, string $home_url ): ?string {
		$parts = wp_parse_url( PathNormalizer::PLACEHOLDER_ORIGIN . $target_url );
		$path  = is_array( $parts ) && isset( $parts['path'] ) ? \SeoMila\Core\Value::string( $parts['path'] ) : '';

		if ( '' === $path || '/' !== $path[0] ) {
			return null;
		}

		return PathNormalizer::relativeRequestPath( $path, PathNormalizer::homePathFromUrl( $home_url ) );
	}

	/**
	 * Whether a rule would create a redirect loop against active rules.
	 *
	 * @param array<string, mixed> $rule Candidate rule.
	 * @return bool
	 */
	private function wouldLoop( array $rule ): bool {
		$id   = \SeoMila\Core\Value::int( ( $rule['id'] ?? 0 ) );
		$diag = RuleDiagnostics::analyze( $rule, $this->repository->allActive(), $id, true, false );

		return (bool) $diag['loop'];
	}

	/**
	 * Whether the module and automatic slug redirects are enabled and the schema is ready.
	 *
	 * @return bool
	 */
	private function isActive(): bool {
		return RedirectSettings::isAutoSlugEnabled() && Installer::isInstalled();
	}
}
