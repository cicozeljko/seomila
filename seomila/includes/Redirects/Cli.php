<?php
/**
 * WP-CLI commands for the redirect module.
 *
 * @package SeoMila
 */

namespace SeoMila\Redirects;

defined( 'ABSPATH' ) || exit;

/**
 * Manage SeoMila redirect rules from WP-CLI.
 *
 * ## EXAMPLES
 *
 *     wp seomila redirect list
 *     wp seomila redirect add /old-page/ /new-page/ --status=301
 *     wp seomila redirect stats
 *     wp seomila redirect cleanup-404
 */
final class Cli {

	/**
	 * List redirect rules.
	 *
	 * ## OPTIONS
	 *
	 * [--status=<status>]
	 * : Filter by status: all, active, inactive, scheduled or expired.
	 *
	 * [--match=<type>]
	 * : Filter by match type: exact, prefix or regex.
	 *
	 * [--code=<code>]
	 * : Filter by HTTP status code.
	 *
	 * [--search=<term>]
	 * : Search source, destination or note.
	 *
	 * [--orderby=<field>]
	 * : Order by id, source_path, status_code, is_active, hits, last_hit_at or updated_at.
	 *
	 * [--order=<order>]
	 * : Sort direction: asc or desc.
	 *
	 * [--format=<format>]
	 * : Output format: table, json or csv.
	 *
	 * @subcommand list
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 * @return void
	 */
	public function listItems( array $args, array $assoc_args ): void {
		unset( $args );

		$repository = new RedirectRepository();
		$page       = 1;
		$rules      = array();
		$total      = 0;
		$item_count = 0;
		$fetched    = 0;

		do {
			$result = $repository->query(
				array(
					'active'      => \SeoMila\Core\Value::string( ( $assoc_args['status'] ?? 'all' ) ),
					'match_type'  => \SeoMila\Core\Value::string( ( $assoc_args['match'] ?? 'all' ) ),
					'status_code' => \SeoMila\Core\Value::int( ( $assoc_args['code'] ?? 0 ) ),
					'search'      => \SeoMila\Core\Value::string( ( $assoc_args['search'] ?? '' ) ),
					'orderby'     => \SeoMila\Core\Value::string( ( $assoc_args['orderby'] ?? 'id' ) ),
					'order'       => \SeoMila\Core\Value::string( ( $assoc_args['order'] ?? 'asc' ) ),
					'per_page'    => 200,
					'page'        => $page,
				)
			);

			$rules      = array_merge( $rules, $result['items'] );
			$total      = \SeoMila\Core\Value::int( $result['total'] );
			$item_count = count( $result['items'] );
			$fetched    = count( $rules );
			++$page;
		} while ( $item_count > 0 && $fetched < $total && $page <= 50 );

		$rows = array();

		foreach ( $rules as $rule ) {
			$rows[] = array(
				'id'           => \SeoMila\Core\Value::int( $rule['id'] ),
				'source_path'  => \SeoMila\Core\Value::string( $rule['source_path'] ),
				'match_type'   => \SeoMila\Core\Value::string( $rule['match_type'] ),
				'query_match'  => \SeoMila\Core\Value::string( ( $rule['query_match'] ?? 'any' ) ),
				'source_query' => \SeoMila\Core\Value::string( ( $rule['source_query'] ?? '' ) ),
				'target_url'   => \SeoMila\Core\Value::string( $rule['target_url'] ),
				'status_code'  => \SeoMila\Core\Value::int( $rule['status_code'] ),
				'state'        => RuleValidator::scheduleState( $rule ),
				'starts_at'    => \SeoMila\Core\Value::string( ( $rule['starts_at'] ?? '' ) ),
				'ends_at'      => \SeoMila\Core\Value::string( ( $rule['ends_at'] ?? '' ) ),
				'hits'         => \SeoMila\Core\Value::int( ( $rule['hits'] ?? 0 ) ),
				'last_hit_at'  => \SeoMila\Core\Value::string( ( $rule['last_hit_at'] ?? '' ) ),
				'note'         => \SeoMila\Core\Value::string( $rule['note'] ),
			);
		}

		$this->output(
			array( 'id', 'source_path', 'match_type', 'query_match', 'source_query', 'target_url', 'status_code', 'state', 'starts_at', 'ends_at', 'hits', 'last_hit_at', 'note' ),
			$rows,
			\SeoMila\Core\Value::string( ( $assoc_args['format'] ?? 'table' ) )
		);
	}

	/**
	 * Add a redirect rule.
	 *
	 * ## OPTIONS
	 *
	 * <source>
	 * : Source path or regular expression pattern.
	 *
	 * <target>
	 * : Destination URL or path. Leave empty for 410/451 with --status=410.
	 *
	 * [--status=<code>]
	 * : HTTP status code (default 301).
	 *
	 * [--match=<type>]
	 * : Match type: exact, prefix or regex (default exact).
	 *
	 * [--query=<mode>]
	 * : Outgoing query handling: preserve or ignore (default preserve).
	 *
	 * [--query-match=<mode>]
	 * : Incoming query matching: any, exact or contains (default any).
	 *
	 * [--source-query=<query>]
	 * : Query string condition for exact/contains matching, such as utm_source=news.
	 *
	 * [--append]
	 * : Carry the remaining path on prefix rules.
	 *
	 * [--external]
	 * : Confirm an external destination host.
	 *
	 * [--inactive]
	 * : Save the rule as inactive.
	 *
	 * [--starts=<datetime>]
	 * : Optional start date and time in site timezone (YYYY-MM-DD HH:MM).
	 *
	 * [--ends=<datetime>]
	 * : Optional end date and time in site timezone (YYYY-MM-DD HH:MM).
	 *
	 * [--note=<text>]
	 * : Internal note.
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 * @return void
	 */
	public function add( array $args, array $assoc_args ): void {
		$input = array(
			'source_path'  => \SeoMila\Core\Value::string( ( $args[0] ?? '' ) ),
			'target_url'   => \SeoMila\Core\Value::string( ( $args[1] ?? '' ) ),
			'status_code'  => \SeoMila\Core\Value::string( ( $assoc_args['status'] ?? '301' ) ),
			'match_type'   => \SeoMila\Core\Value::string( ( $assoc_args['match'] ?? 'exact' ) ),
			'query_mode'   => \SeoMila\Core\Value::string( ( $assoc_args['query'] ?? 'preserve' ) ),
			'query_match'  => \SeoMila\Core\Value::string( ( $assoc_args['query-match'] ?? 'any' ) ),
			'source_query' => \SeoMila\Core\Value::string( ( $assoc_args['source-query'] ?? '' ) ),
			'append_path'  => ! empty( $assoc_args['append'] ) ? '1' : '0',
			'is_external'  => ! empty( $assoc_args['external'] ) ? '1' : '0',
			'is_active'    => empty( $assoc_args['inactive'] ) ? '1' : '0',
			'starts_at'    => \SeoMila\Core\Value::string( ( $assoc_args['starts'] ?? '' ) ),
			'ends_at'      => \SeoMila\Core\Value::string( ( $assoc_args['ends'] ?? '' ) ),
			'note'         => \SeoMila\Core\Value::string( ( $assoc_args['note'] ?? '' ) ),
		);

		$validated = RuleValidator::validate( $input );

		if ( ! $validated['valid'] ) {
			$this->fail( implode( ' ', array_values( $validated['errors'] ) ) );
		}

		$rule                = $validated['rule'];
		$rule['origin']      = 'manual';
		$rule['object_type'] = '';
		$rule['object_id']   = 0;

		$repository  = new RedirectRepository();
		$diagnostics = RuleDiagnostics::analyze( $rule, $repository->allActive(), 0, ! empty( $rule['is_active'] ), false );

		if ( $diagnostics['loop'] ) {
			$this->fail( __( 'The rule would create a redirect loop.', 'seomila' ) );
		}

		$saved = $repository->insert( $rule, 0 );

		if ( is_wp_error( $saved ) ) {
			$this->fail( $saved->get_error_message() );
			return;
		}

		$this->success( sprintf( /* translators: %d: rule ID. */ __( 'Created redirect rule #%d.', 'seomila' ), $saved ) );
	}

	/**
	 * Update a redirect rule.
	 *
	 * ## OPTIONS
	 *
	 * <id>
	 * : Redirect rule ID.
	 *
	 * [--source=<value>]
	 * : Source path or regular expression pattern.
	 *
	 * [--target=<value>]
	 * : Destination URL or path. Use an empty value for 410/451.
	 *
	 * [--status=<code>]
	 * : HTTP status code.
	 *
	 * [--match=<type>]
	 * : Match type: exact, prefix or regex.
	 *
	 * [--query=<mode>]
	 * : Outgoing query handling: preserve or ignore.
	 *
	 * [--query-match=<mode>]
	 * : Incoming query matching: any, exact or contains.
	 *
	 * [--source-query=<query>]
	 * : Query string condition for exact/contains matching; empty clears it.
	 *
	 * [--append=<0|1>]
	 * : Carry the remaining path on prefix rules.
	 *
	 * [--external=<0|1>]
	 * : Confirm an external destination host.
	 *
	 * [--active=<0|1>]
	 * : Rule active flag.
	 *
	 * [--starts=<datetime>]
	 * : Start date and time in site timezone; empty clears the start.
	 *
	 * [--ends=<datetime>]
	 * : End date and time in site timezone; empty clears the end.
	 *
	 * [--note=<text>]
	 * : Internal note.
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 * @return void
	 */
	public function update( array $args, array $assoc_args ): void {
		$id         = \SeoMila\Core\Value::int( ( $args[0] ?? 0 ) );
		$repository = new RedirectRepository();
		$existing   = $repository->find( $id );

		if ( null === $existing ) {
			$this->fail( __( 'The redirect rule could not be found.', 'seomila' ) );
			return;
		}

		$input = array(
			'source_path'  => \SeoMila\Core\Value::string( $existing['source_path'] ),
			'target_url'   => \SeoMila\Core\Value::string( $existing['target_url'] ),
			'status_code'  => \SeoMila\Core\Value::string( $existing['status_code'] ),
			'match_type'   => \SeoMila\Core\Value::string( $existing['match_type'] ),
			'query_mode'   => \SeoMila\Core\Value::string( $existing['query_mode'] ),
			'query_match'  => \SeoMila\Core\Value::string( ( $existing['query_match'] ?? 'any' ) ),
			'source_query' => \SeoMila\Core\Value::string( ( $existing['source_query'] ?? '' ) ),
			'append_path'  => \SeoMila\Core\Value::string( $existing['append_path'] ),
			'is_external'  => \SeoMila\Core\Value::string( $existing['is_external'] ),
			'is_active'    => \SeoMila\Core\Value::string( $existing['is_active'] ),
			'starts_at'    => RuleValidator::scheduleForInput( \SeoMila\Core\Value::string( ( $existing['starts_at'] ?? '' ) ) ),
			'ends_at'      => RuleValidator::scheduleForInput( \SeoMila\Core\Value::string( ( $existing['ends_at'] ?? '' ) ) ),
			'note'         => \SeoMila\Core\Value::string( $existing['note'] ),
		);

		$map = array(
			'source'       => 'source_path',
			'target'       => 'target_url',
			'status'       => 'status_code',
			'match'        => 'match_type',
			'query'        => 'query_mode',
			'query-match'  => 'query_match',
			'source-query' => 'source_query',
			'append'       => 'append_path',
			'external'     => 'is_external',
			'active'       => 'is_active',
			'starts'       => 'starts_at',
			'ends'         => 'ends_at',
			'note'         => 'note',
		);

		foreach ( $map as $flag => $field ) {
			if ( array_key_exists( $flag, $assoc_args ) ) {
				$input[ $field ] = is_bool( $assoc_args[ $flag ] ) ? ( $assoc_args[ $flag ] ? '1' : '0' ) : \SeoMila\Core\Value::string( $assoc_args[ $flag ] );
			}
		}

		$validated = RuleValidator::validate( $input );

		if ( ! $validated['valid'] ) {
			$this->fail( implode( ' ', array_values( $validated['errors'] ) ) );
		}

		$rule = $validated['rule'];

		// Manual CLI edits detach automatic slug rules from future maintenance.
		$rule['origin']      = 'slug' === \SeoMila\Core\Value::string( $existing['origin'] ) ? 'manual' : \SeoMila\Core\Value::string( $existing['origin'] );
		$rule['object_type'] = 'slug' === \SeoMila\Core\Value::string( $existing['origin'] ) ? '' : \SeoMila\Core\Value::string( $existing['object_type'] );
		$rule['object_id']   = 'slug' === \SeoMila\Core\Value::string( $existing['origin'] ) ? 0 : \SeoMila\Core\Value::int( $existing['object_id'] );

		$diagnostics = RuleDiagnostics::analyze( $rule, $repository->allActive(), $id, ! empty( $rule['is_active'] ), false );

		if ( $diagnostics['loop'] ) {
			$this->fail( __( 'The rule would create a redirect loop.', 'seomila' ) );
		}

		$saved = $repository->update( $id, $rule );

		if ( is_wp_error( $saved ) ) {
			$this->fail( $saved->get_error_message() );
		}

		$this->success( sprintf( /* translators: %d: rule ID. */ __( 'Updated redirect rule #%d.', 'seomila' ), $id ) );
	}

	/**
	 * Delete one or more redirect rules.
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : Rule IDs.
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 * @return void
	 */
	public function delete( array $args, array $assoc_args ): void {
		unset( $assoc_args );

		$this->setActiveMany( $args, false, 'delete' );
	}

	/**
	 * Activate one or more redirect rules.
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : Rule IDs.
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 * @return void
	 */
	public function activate( array $args, array $assoc_args ): void {
		unset( $assoc_args );

		$this->setActiveMany( $args, true, 'activate' );
	}

	/**
	 * Deactivate one or more redirect rules.
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : Rule IDs.
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 * @return void
	 */
	public function deactivate( array $args, array $assoc_args ): void {
		unset( $assoc_args );

		$this->setActiveMany( $args, false, 'deactivate' );
	}

	/**
	 * Import rules from a CSV or JSON file.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : Path to a CSV or JSON file.
	 *
	 * [--format=<format>]
	 * : File format: auto, csv or json (default auto).
	 *
	 * [--update-existing]
	 * : Update rules with the same source and match type.
	 *
	 * [--dry-run]
	 * : Validate and preview without saving.
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 * @return void
	 */
	public function import( array $args, array $assoc_args ): void {
		$file = \SeoMila\Core\Value::string( ( $args[0] ?? '' ) );

		if ( '' === $file || ! is_readable( $file ) ) {
			$this->fail( __( 'The import file could not be read.', 'seomila' ) );
			return;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a local file supplied to WP-CLI.
		$content = file_get_contents( $file );

		if ( false === $content ) {
			$this->fail( __( 'The import file could not be read.', 'seomila' ) );
			return;
		}

		$format = \SeoMila\Core\Value::string( ( $assoc_args['format'] ?? 'auto' ) );

		if ( 'auto' === $format ) {
			$trimmed = ltrim( $content );
			$format  = str_ends_with( strtolower( $file ), '.json' ) || str_starts_with( $trimmed, '{' ) || str_starts_with( $trimmed, '[' ) ? 'json' : 'csv';
		}

		$parsed = Importer::parse( $content, $format );

		if ( is_wp_error( $parsed ) ) {
			$this->fail( $parsed->get_error_message() );
			return;
		}

		$repository = new RedirectRepository();
		$preview    = Importer::preview( $parsed, $repository, ! empty( $assoc_args['update-existing'] ) );
		$counts     = $preview['counts'];

		if ( ! empty( $assoc_args['dry-run'] ) ) {
			$this->success(
				sprintf(
					/* translators: 1: rows that would be created, 2: rows that would be updated, 3: skipped rows, 4: error rows. */
					__( 'Dry run: %1$d create, %2$d update, %3$d skip, %4$d error.', 'seomila' ),
					\SeoMila\Core\Value::int( $counts['create'] ),
					\SeoMila\Core\Value::int( $counts['update'] ),
					\SeoMila\Core\Value::int( $counts['skip'] ),
					\SeoMila\Core\Value::int( $counts['error'] )
				)
			);

			return;
		}

		$applied = Importer::apply( $preview['items'], $repository, 0 );

		$this->success(
			sprintf(
				/* translators: 1: created count, 2: updated count, 3: skipped count, 4: blocked count. */
				__( 'Import finished: %1$d created, %2$d updated, %3$d skipped, %4$d blocked.', 'seomila' ),
				\SeoMila\Core\Value::int( $applied['created'] ),
				\SeoMila\Core\Value::int( $applied['updated'] ),
				\SeoMila\Core\Value::int( $applied['skipped'] ),
				\SeoMila\Core\Value::int( $applied['blocked'] )
			)
		);
	}

	/**
	 * Export redirect rules.
	 *
	 * ## OPTIONS
	 *
	 * [<file>]
	 * : Destination file. Prints to stdout when omitted.
	 *
	 * [--format=<format>]
	 * : Export format: csv or json (default csv).
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 * @return void
	 */
	public function export( array $args, array $assoc_args ): void {
		$format = 'json' === \SeoMila\Core\Value::string( ( $assoc_args['format'] ?? 'csv' ) ) ? 'json' : 'csv';
		$rules  = ( new RedirectRepository() )->all();
		$data   = 'json' === $format ? Exporter::toJson( $rules ) : Exporter::toCsv( $rules );
		$file   = \SeoMila\Core\Value::string( ( $args[0] ?? '' ) );

		if ( '' !== $file ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Writing an export file supplied to WP-CLI.
			if ( false === file_put_contents( $file, $data ) ) {
				$this->fail( __( 'The export file could not be written.', 'seomila' ) );
			}

			$this->success( sprintf( /* translators: %d: exported rule count. */ __( 'Exported %d redirect rules.', 'seomila' ), count( $rules ) ) );

			return;
		}

		$this->line( $data );
	}

	/**
	 * Show redirect statistics.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Output format: table, json or csv.
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 * @return void
	 */
	public function stats( array $args, array $assoc_args ): void {
		unset( $args );

		$repository = new RedirectRepository();
		$all        = $repository->all();
		$states     = array(
			'active'    => 0,
			'inactive'  => 0,
			'scheduled' => 0,
			'expired'   => 0,
		);
		$total_hits = 0;

		foreach ( $all as $rule ) {
			$state = RuleValidator::scheduleState( $rule );

			if ( isset( $states[ $state ] ) ) {
				++$states[ $state ];
			}

			$total_hits += \SeoMila\Core\Value::int( ( $rule['hits'] ?? 0 ) );
		}

		$rows = array(
			array(
				'total_rules' => count( $all ),
				'active'      => $states['active'],
				'inactive'    => $states['inactive'],
				'scheduled'   => $states['scheduled'],
				'expired'     => $states['expired'],
				'total_hits'  => $total_hits,
				'log_entries' => ( new LogRepository() )->count(),
			),
		);

		$this->output( array( 'total_rules', 'active', 'inactive', 'scheduled', 'expired', 'total_hits', 'log_entries' ), $rows, \SeoMila\Core\Value::string( ( $assoc_args['format'] ?? 'table' ) ) );
	}

	/**
	 * Run 404 log retention cleanup immediately.
	 *
	 * @subcommand cleanup-404
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 * @return void
	 */
	public function cleanup404( array $args, array $assoc_args ): void {
		unset( $args, $assoc_args );

		$days    = max( 1, \SeoMila\Core\Value::int( RedirectSettings::get( 'log_retention_days', RedirectSettings::DEFAULT_RETENTION_DAYS ) ) );
		$rows    = max( 1, \SeoMila\Core\Value::int( RedirectSettings::get( 'log_max_rows', RedirectSettings::DEFAULT_MAX_ROWS ) ) );
		$removed = ( new LogRepository() )->cleanup( $days, $rows );

		$this->success( sprintf( /* translators: %d: removed 404 log rows. */ __( '404 log cleanup removed %d entries.', 'seomila' ), $removed ) );
	}

	/**
	 * Test which redirect rule matches a path without sending a redirect.
	 *
	 * ## OPTIONS
	 *
	 * <path>
	 * : Site-relative path or URL to test.
	 *
	 * [--method=<method>]
	 * : HTTP method (default GET).
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 * @return void
	 */
	public function test( array $args, array $assoc_args ): void {
		$path   = \SeoMila\Core\Value::string( ( $args[0] ?? '' ) );
		$result = ( new Handler() )->buildRedirect( $path, \SeoMila\Core\Value::string( ( $assoc_args['method'] ?? 'GET' ) ), home_url( '/' ), false );

		if ( null === $result ) {
			$this->line( __( 'No matching redirect rule.', 'seomila' ) );

			return;
		}

		$this->line( sprintf( 'Status: %d', \SeoMila\Core\Value::int( $result['status'] ) ) );

		if ( '' !== \SeoMila\Core\Value::string( $result['location'] ) ) {
			$this->line( 'Location: ' . \SeoMila\Core\Value::string( $result['location'] ) );
		}
	}

	/**
	 * Export static server configuration for rules.
	 *
	 * ## OPTIONS
	 *
	 * [<file>]
	 * : Destination file. Prints to stdout when omitted.
	 *
	 * [--format=<format>]
	 * : Format: htaccess or nginx (default htaccess).
	 *
	 * @subcommand server-config
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 * @return void
	 */
	public function serverConfig( array $args, array $assoc_args ): void {
		$format = \SeoMila\Core\Value::string( ( $assoc_args['format'] ?? 'htaccess' ) );
		$config = ServerConfig::generate( ( new RedirectRepository() )->all(), $format, home_url( '/' ) );
		$file   = \SeoMila\Core\Value::string( ( $args[0] ?? '' ) );

		if ( '' !== $file ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Writing a config export file supplied to WP-CLI.
			if ( false === file_put_contents( $file, $config ) ) {
				$this->fail( __( 'The export file could not be written.', 'seomila' ) );
			}

			$this->success( __( 'Server configuration exported.', 'seomila' ) );

			return;
		}

		$this->line( $config );
	}

	/**
	 * Apply activate, deactivate or delete to a list of IDs.
	 *
	 * @param array<int, string> $args     Positional IDs.
	 * @param bool               $activate Activation flag.
	 * @param string             $action   delete, activate or deactivate.
	 * @return void
	 */
	private function setActiveMany( array $args, bool $activate, string $action ): void {
		$repository = new RedirectRepository();
		$ids        = array_values( array_filter( array_map( 'absint', $args ) ) );

		if ( array() === $ids ) {
			$this->fail( __( 'Enter at least one redirect rule ID.', 'seomila' ) );
		}

		$changed = 0;
		$blocked = 0;

		foreach ( $ids as $id ) {
			$rule = $repository->find( $id );

			if ( null === $rule ) {
				continue;
			}

			if ( 'delete' === $action ) {
				if ( $repository->delete( $id ) ) {
					++$changed;
				}

				continue;
			}

			if ( $activate ) {
				$diagnostics = RuleDiagnostics::analyze( $rule, $repository->allActive(), $id, true, false );

				if ( $diagnostics['loop'] ) {
					++$blocked;
					continue;
				}
			}

			if ( $repository->setActive( $id, $activate ) ) {
				++$changed;
			}
		}

		if ( 0 === $changed ) {
			$this->fail( 'delete' === $action ? __( 'No redirect rules were deleted.', 'seomila' ) : __( 'No redirect rules were updated.', 'seomila' ) );
		}

		$message = sprintf(
			/* translators: 1: affected rules, 2: blocked rules. */
			__( 'Redirect rules updated: %1$d. Blocked: %2$d.', 'seomila' ),
			$changed,
			$blocked
		);

		$this->success( $message );
	}

	/**
	 * Print rows in table, JSON or CSV format.
	 *
	 * @param string[]                         $headers Column headers.
	 * @param array<int, array<string, mixed>> $rows    Rows keyed by header.
	 * @param string                           $format  table, json or csv.
	 * @return void
	 */
	private function output( array $headers, array $rows, string $format ): void {
		if ( 'json' === $format ) {
			$encoded = wp_json_encode( $rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			$this->line( is_string( $encoded ) ? $encoded : '[]' );

			return;
		}

		if ( 'csv' === $format ) {
			$this->line( implode( ',', $headers ) );

			foreach ( $rows as $row ) {
				$cells = array();

				foreach ( $headers as $header ) {
					$value   = \SeoMila\Core\Value::string( ( $row[ $header ] ?? '' ) );
					$cells[] = 1 === preg_match( '/[",\r\n]/', $value ) ? '"' . str_replace( '"', '""', $value ) . '"' : $value;
				}

				$this->line( implode( ',', $cells ) );
			}

			return;
		}

		$widths = array();

		foreach ( $headers as $header ) {
			$widths[ $header ] = strlen( $header );
		}

		foreach ( $rows as $row ) {
			foreach ( $headers as $header ) {
				$widths[ $header ] = max( $widths[ $header ], strlen( \SeoMila\Core\Value::string( ( $row[ $header ] ?? '' ) ) ) );
			}
		}

		$line = array();

		foreach ( $headers as $header ) {
			$line[] = str_pad( $header, $widths[ $header ] );
		}

		$this->line( implode( '  ', $line ) );

		foreach ( $rows as $row ) {
			$line = array();

			foreach ( $headers as $header ) {
				$line[] = str_pad( \SeoMila\Core\Value::string( ( $row[ $header ] ?? '' ) ), $widths[ $header ] );
			}

			$this->line( implode( '  ', $line ) );
		}
	}

	/**
	 * Print a line.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	private function line( string $message ): void {
		if ( class_exists( '\WP_CLI' ) && is_callable( array( 'WP_CLI', 'line' ) ) ) {
			call_user_func( array( 'WP_CLI', 'line' ), $message );

			return;
		}

		echo $message . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI output.
	}

	/**
	 * Print a success message.
	 *
	 * @param string $message Message.
	 * @return void
	 */
	private function success( string $message ): void {
		if ( class_exists( '\WP_CLI' ) && is_callable( array( 'WP_CLI', 'success' ) ) ) {
			call_user_func( array( 'WP_CLI', 'success' ), $message );

			return;
		}

		echo $message . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI output.
	}

	/**
	 * Abort with an error.
	 *
	 * @param string $message Message.
	 * @return void
	 * @throws \RuntimeException When WP-CLI is not available (unit tests).
	 */
	private function fail( string $message ): void {
		if ( class_exists( '\WP_CLI' ) && is_callable( array( 'WP_CLI', 'error' ) ) ) {
			call_user_func( array( 'WP_CLI', 'error' ), $message );

			return;
		}

		throw new \RuntimeException( $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception message used only for tests when WP-CLI is unavailable.
	}
}
