<?php
/**
 * Person node.
 *
 * @package SeoMila
 */

namespace SeoMila\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the Person node used when the site identity is a person.
 */
final class Person {

	/**
	 * Build the node.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return array<string, mixed>|null Null when no name is set.
	 */
	public static function build( array $settings ): ?array {
		$name = trim( \SeoMila\Core\Value::string( $settings['person_name'] ?? '' ) );

		if ( '' === $name ) {
			return null;
		}

		$home = home_url( '/' );

		$node = array(
			'@type' => 'Person',
			'@id'   => $home . '#person',
			'name'  => $name,
		);

		$url = trim( \SeoMila\Core\Value::string( $settings['person_url'] ?? '' ) );

		if ( '' !== $url ) {
			$node['url'] = $url;
		}

		$job_title = trim( \SeoMila\Core\Value::string( $settings['person_job_title'] ?? '' ) );

		if ( '' !== $job_title ) {
			$node['jobTitle'] = $job_title;
		}

		return $node;
	}
}
