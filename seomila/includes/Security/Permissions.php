<?php
/**
 * Capability checks.
 *
 * @package SeoMila
 */

namespace SeoMila\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Central capability definitions.
 *
 * Every protected operation asks this class instead of hardcoding a capability,
 * so the policy lives in one place.
 */
final class Permissions {

	/**
	 * Capability required to read and change plugin settings.
	 */
	public const MANAGE_SETTINGS = 'manage_options';

	/**
	 * Capability required to edit a specific post.
	 */
	public const EDIT_POST = 'edit_post';

	/**
	 * Whether the current user may manage plugin settings.
	 *
	 * @return bool
	 */
	public static function canManageSettings(): bool {
		return current_user_can( self::MANAGE_SETTINGS );
	}

	/**
	 * Whether the current user may edit the given post.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function canEditPost( int $post_id ): bool {
		return $post_id > 0 && current_user_can( self::EDIT_POST, $post_id );
	}

	/**
	 * Whether the current user may edit the given term.
	 *
	 * @param int $term_id Term ID.
	 * @return bool
	 */
	public static function canEditTerm( int $term_id ): bool {
		return $term_id > 0 && current_user_can( 'edit_term', $term_id );
	}
}
