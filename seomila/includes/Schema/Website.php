<?php
/**
 * WebSite node.
 *
 * @package SeoMila
 */

namespace SeoMila\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the WebSite node for the site home.
 */
final class Website {

	/**
	 * Build the node.
	 *
	 * @param array<string, mixed> $settings     Plugin settings.
	 * @param string|null          $publisher_id @id of the identity node.
	 * @return array<string, mixed>
	 */
	public static function build( array $settings, ?string $publisher_id ): array {
		$home      = home_url( '/' );
		$site_name = trim( \SeoMila\Core\Value::string( $settings['site_name'] ?? '' ) );

		if ( '' === $site_name ) {
			$site_name = (string) get_bloginfo( 'name' );
		}

		$node = array(
			'@type' => 'WebSite',
			'@id'   => $home . '#website',
			'url'   => $home,
			'name'  => $site_name,
		);

		$description = (string) get_bloginfo( 'description' );

		if ( '' !== $description ) {
			$node['description'] = $description;
		}

		$language = (string) get_bloginfo( 'language' );

		if ( '' !== $language ) {
			$node['inLanguage'] = $language;
		}

		if ( null !== $publisher_id ) {
			$node['publisher'] = array( '@id' => $publisher_id );
		}

		return $node;
	}
}
