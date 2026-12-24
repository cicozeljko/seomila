<?php
/**
 * Term meta box.
 *
 * @package SeoMila
 */

namespace SeoMila\Editor;

use SeoMila\Admin\Assets;
use SeoMila\Core\Loader;
use SeoMila\Core\Value;
use SeoMila\Metadata\TermFields;
use SeoMila\Security\Permissions;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the SeoMila fields to taxonomy term screens, saves them and loads assets.
 */
final class TermMetaBox {

	/**
	 * Nonce field name.
	 */
	public const NONCE = 'seomila_term_meta_nonce';

	/**
	 * Form field group name.
	 */
	public const GROUP = 'seomila_term_meta';

	/**
	 * Queue the hooks.
	 *
	 * @param Loader $loader Hook registry.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->addAction( 'init', array( $this, 'registerTaxonomyHooks' ), 20 );
		$loader->addAction( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		$loader->addFilter( 'admin_body_class', array( $this, 'bodyClass' ) );
	}

	/**
	 * Add the SeoMila screen class on supported term screens.
	 *
	 * @param string $classes Existing body classes.
	 * @return string
	 */
	public function bodyClass( $classes ): string {
		$classes  = is_string( $classes ) ? $classes : '';
		$taxonomy = $this->requestTaxonomy();

		if ( TermFields::isSupportedTaxonomy( $taxonomy ) ) {
			$classes .= ' seomila-term-screen';
		}

		return trim( $classes );
	}

	/**
	 * Taxonomy slug of the current admin request, when present.
	 *
	 * @return string
	 */
	private function requestTaxonomy(): string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( $screen && ! empty( $screen->taxonomy ) ) {
			return sanitize_key( (string) $screen->taxonomy );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only taxonomy slug for screen scoping.
		return isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : '';
	}

	/**
	 * Add the per-taxonomy form and save hooks.
	 *
	 * @return void
	 */
	public function registerTaxonomyHooks(): void {
		if ( ! is_admin() ) {
			return;
		}

		foreach ( TermFields::taxonomies() as $taxonomy ) {
			add_action( $taxonomy . '_edit_form_fields', array( $this, 'renderEdit' ), 10, 1 );
			add_action( $taxonomy . '_add_form_fields', array( $this, 'renderAdd' ), 10, 1 );
		}

		add_action( 'edited_term', array( $this, 'save' ), 10, 3 );
		add_action( 'created_term', array( $this, 'save' ), 10, 3 );
	}

	/**
	 * Render the fields on the term edit screen.
	 *
	 * @param mixed $term Term object.
	 * @return void
	 */
	public function renderEdit( $term ): void {
		if ( ! $term instanceof \WP_Term ) {
			return;
		}

		if ( ! TermFields::isSupportedTaxonomy( $term->taxonomy ) || ! Permissions::canEditTerm( $term->term_id ) ) {
			return;
		}

		$this->render( $term, $term->taxonomy );
	}

	/**
	 * Render the fields on the add term screen.
	 *
	 * @param mixed $taxonomy Taxonomy name.
	 * @return void
	 */
	public function renderAdd( $taxonomy ): void {
		$taxonomy = Value::string( $taxonomy );

		if ( ! TermFields::isSupportedTaxonomy( $taxonomy ) ) {
			return;
		}

		$taxonomy_object = get_taxonomy( $taxonomy );

		if ( ! $taxonomy_object || ! current_user_can( $taxonomy_object->cap->manage_terms ) ) {
			return;
		}

		$this->render( null, $taxonomy );
	}

	/**
	 * Render the shared view.
	 *
	 * @param \WP_Term|null $term     Term being edited, or null on add.
	 * @param string        $taxonomy Taxonomy name.
	 * @return void
	 */
	private function render( ?\WP_Term $term, string $taxonomy ): void {
		$taxonomy = Value::string( $taxonomy );
		$values   = null !== $term ? TermFields::all( $term->term_id ) : TermFields::defaults();

		include SEOMILA_DIR . 'admin/views/term-meta-box.php';
	}

	/**
	 * Load the admin assets on supported term screens.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( 'term.php' !== $hook_suffix && 'edit-tags.php' !== $hook_suffix ) {
			return;
		}

		$taxonomy = $this->requestTaxonomy();

		if ( ! TermFields::isSupportedTaxonomy( $taxonomy ) ) {
			return;
		}

		$taxonomy_object = get_taxonomy( $taxonomy );

		if ( ! $taxonomy_object ) {
			return;
		}

		$can_manage = current_user_can( $taxonomy_object->cap->manage_terms ) || current_user_can( $taxonomy_object->cap->edit_terms );

		if ( ! $can_manage ) {
			return;
		}

		wp_enqueue_media();
		Assets::enqueueAdminBundle();
	}

	/**
	 * Persist submitted term values.
	 *
	 * @param int    $term_id  Term ID.
	 * @param int    $tt_id    Term taxonomy ID.
	 * @param string $taxonomy Taxonomy name.
	 * @return void
	 */
	public function save( int $term_id, int $tt_id, string $taxonomy ): void {
		unset( $tt_id );

		if ( $term_id <= 0 ) {
			return;
		}

		if ( ! TermFields::isSupportedTaxonomy( $taxonomy ) ) {
			return;
		}

		if ( ! isset( $_POST[ self::NONCE ] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request value is normalized before nonce sanitization.
		$nonce = sanitize_text_field( Value::string( wp_unslash( $_POST[ self::NONCE ] ) ) );
		$valid = wp_verify_nonce( $nonce, 'seomila_save_term_meta_' . $term_id )
			|| wp_verify_nonce( $nonce, 'seomila_save_term_meta_new_' . $taxonomy );

		if ( ! $valid ) {
			return;
		}

		if ( ! Permissions::canEditTerm( $term_id ) ) {
			return;
		}

		$raw = array();

		if ( isset( $_POST[ self::GROUP ] ) && is_array( $_POST[ self::GROUP ] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitized with TermFields::sanitize() before saving.
			$raw = wp_unslash( $_POST[ self::GROUP ] );
		}

		foreach ( TermFields::types() as $key => $definition ) {
			$field = substr( $key, strlen( '_seomila_' ) );

			if ( ! array_key_exists( $field, $raw ) || ! is_scalar( $raw[ $field ] ) ) {
				continue;
			}

			$value   = TermFields::sanitize( $key, $raw[ $field ] );
			$default = $definition['default'];

			if ( $value === $default || '' === $value || 0 === $value ) {
				delete_term_meta( $term_id, $key );
				continue;
			}

			update_term_meta( $term_id, $key, $value );
		}
	}
}
