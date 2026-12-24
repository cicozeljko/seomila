<?php
/**
 * Editor meta box.
 *
 * @package SeoMila
 */

namespace SeoMila\Editor;

use SeoMila\Core\Loader;
use SeoMila\Core\Settings;
use SeoMila\Core\Value;
use SeoMila\Metadata\Description;
use SeoMila\Metadata\Fields;
use SeoMila\Metadata\Title;
use SeoMila\Security\Permissions;
use SeoMila\Security\Sanitization;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the SeoMila field box to the editor, saves it and loads its assets.
 *
 * One meta box serves both editors: the Classic Editor renders it normally and
 * Gutenberg renders it in the meta box area, so no block editor build step and
 * no second implementation are needed.
 */
final class MetaBox {

	/**
	 * Nonce field name.
	 */
	public const NONCE = 'seomila_meta_nonce';

	/**
	 * Form field group name.
	 */
	public const GROUP = 'seomila_meta';

	/**
	 * Queue the hooks.
	 *
	 * @param Loader $loader Hook registry.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->addAction( 'add_meta_boxes', array( $this, 'add' ) );
		$loader->addAction( 'save_post', array( $this, 'save' ), 10, 2 );
		$loader->addAction( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Register the meta box for every enabled post type.
	 *
	 * @return void
	 */
	public function add(): void {
		foreach ( $this->supportedTypes() as $post_type ) {
			add_meta_box(
				'seomila-meta-box',
				__( 'SeoMila SEO', 'seomila' ),
				array( $this, 'render' ),
				$post_type,
				'normal',
				'high'
			);
		}
	}

	/**
	 * Render the meta box.
	 *
	 * @param \WP_Post $post Post being edited.
	 * @return void
	 */
	public function render( \WP_Post $post ): void {
		if ( ! Permissions::canEditPost( $post->ID ) ) {
			return;
		}

		$settings = Settings::all();
		$values   = Fields::all( $post->ID );
		$preview  = array(
			'url'         => (string) get_permalink( $post ),
			'title'       => Title::resolve( $post, $settings ),
			'description' => Description::resolve( $post, $settings ),
		);

		if ( '' === $preview['title'] ) {
			$preview['title'] = trim( get_the_title( $post ) );
		}

		include SEOMILA_DIR . 'admin/views/meta-box.php';
	}

	/**
	 * Persist the submitted values.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return void
	 */
	public function save( int $post_id, \WP_Post $post ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST[ self::NONCE ] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request value is normalized before nonce sanitization.
		$nonce = sanitize_text_field( Value::string( wp_unslash( $_POST[ self::NONCE ] ) ) );

		if ( ! wp_verify_nonce( $nonce, 'seomila_save_meta_' . $post_id ) ) {
			return;
		}

		if ( ! Permissions::canEditPost( $post_id ) ) {
			return;
		}

		if ( ! in_array( $post->post_type, $this->supportedTypes(), true ) ) {
			return;
		}

		$raw = array();

		if ( isset( $_POST[ self::GROUP ] ) && is_array( $_POST[ self::GROUP ] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is sanitized with Fields::sanitize() before saving.
			$raw = wp_unslash( $_POST[ self::GROUP ] );
		}

		foreach ( Fields::types() as $key => $definition ) {
			$field = substr( $key, strlen( '_seomila_' ) );

			if ( ! array_key_exists( $field, $raw ) || ! is_scalar( $raw[ $field ] ) ) {
				continue;
			}

			$this->store( $post_id, $key, Fields::sanitize( $key, $raw[ $field ] ) );
		}
	}

	/**
	 * Load the editor assets on supported screens only.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( 'post.php' !== $hook_suffix && 'post-new.php' !== $hook_suffix ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( null === $screen || 'post' !== $screen->base ) {
			return;
		}

		if ( ! in_array( (string) $screen->post_type, $this->supportedTypes(), true ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only post ID for asset loading; value is normalized and cast to a positive integer.
		$post_id = isset( $_GET['post'] ) ? Value::absint( wp_unslash( $_GET['post'] ) ) : 0;

		if ( $post_id > 0 && ! Permissions::canEditPost( $post_id ) ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'seomila-editor',
			SEOMILA_URL . 'admin/css/editor.css',
			array(),
			$this->assetVersion()
		);

		wp_enqueue_script(
			'seomila-editor',
			SEOMILA_URL . 'admin/js/editor.js',
			array(),
			$this->assetVersion(),
			true
		);

		wp_localize_script(
			'seomila-editor',
			'seomilaEditor',
			array(
				'mediaTitle'  => __( 'Select social image', 'seomila' ),
				'mediaButton' => __( 'Use this image', 'seomila' ),
				'noImage'     => __( 'No image selected', 'seomila' ),
				'analysis'    => array(
					'restUrl' => esc_url_raw( rest_url( ContentAnalysis::REST_NAMESPACE . ContentAnalysis::ROUTE ) ),
					'nonce'   => wp_create_nonce( 'wp_rest' ),
					'postId'  => $post_id,
					'error'   => __( 'The analysis could not be loaded.', 'seomila' ),
					'running' => __( 'Running local checks…', 'seomila' ),
				),
				'import'      => array(
					'tooLarge' => __( 'The file is too large (maximum 512 KB).', 'seomila' ),
					'invalid'  => __( 'The file is not valid JSON or is not a supported SEO file.', 'seomila' ),
					'empty'    => __( 'No supported fields were found in the file.', 'seomila' ),
					'loaded'   => __( 'File loaded. Click Apply to fill the fields.', 'seomila' ),
					'applied'  => __( 'Fields updated. Review the content and save the post.', 'seomila' ),
				),
			)
		);
	}

	/**
	 * Cache-busting version for the editor assets.
	 *
	 * @return string
	 */
	private function assetVersion(): string {
		$mtime = 0;

		foreach ( array( 'admin/js/editor.js', 'admin/css/editor.css' ) as $relative ) {
			$file = SEOMILA_DIR . $relative;

			if ( is_readable( $file ) ) {
				$mtime = max( $mtime, (int) filemtime( $file ) );
			}
		}

		return SEOMILA_VERSION . ( $mtime > 0 ? '.' . $mtime : '' );
	}

	/**
	 * Post types with SEO fields enabled.
	 *
	 * @return string[]
	 */
	private function supportedTypes(): array {
		return Sanitization::postTypeList( Settings::get( 'enabled_post_types', array() ) );
	}

	/**
	 * Store one value, removing it when it equals the default.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Metadata key.
	 * @param mixed  $value   Sanitized value.
	 * @return void
	 */
	private function store( int $post_id, string $key, $value ): void {
		if ( $post_id <= 0 ) {
			return;
		}

		$default = Fields::types()[ $key ]['default'];

		if ( $value === $default || '' === $value || 0 === $value ) {
			delete_post_meta( $post_id, $key );

			return;
		}

		update_post_meta( $post_id, $key, $value );
	}
}
