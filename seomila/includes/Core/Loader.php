<?php
/**
 * Hook registry.
 *
 * @package SeoMila
 */

namespace SeoMila\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Collects hooks and registers them in one pass.
 *
 * Services never call add_action() directly, so boot order is explicit and the
 * full hook map can be inspected before anything runs.
 */
final class Loader {

	/**
	 * Collected actions.
	 *
	 * @var array<int, array{hook: string, callback: callable, priority: int, args: int}>
	 */
	private $actions = array();

	/**
	 * Collected filters.
	 *
	 * @var array<int, array{hook: string, callback: callable, priority: int, args: int}>
	 */
	private $filters = array();

	/**
	 * Queue an action.
	 *
	 * @param string   $hook     Hook name.
	 * @param callable $callback Callback.
	 * @param int      $priority Priority.
	 * @param int      $args     Accepted arguments.
	 * @return void
	 */
	public function addAction( string $hook, callable $callback, int $priority = 10, int $args = 1 ): void {
		$this->actions[] = array(
			'hook'     => $hook,
			'callback' => $callback,
			'priority' => $priority,
			'args'     => $args,
		);
	}

	/**
	 * Queue a filter.
	 *
	 * @param string   $hook     Hook name.
	 * @param callable $callback Callback.
	 * @param int      $priority Priority.
	 * @param int      $args     Accepted arguments.
	 * @return void
	 */
	public function addFilter( string $hook, callable $callback, int $priority = 10, int $args = 1 ): void {
		$this->filters[] = array(
			'hook'     => $hook,
			'callback' => $callback,
			'priority' => $priority,
			'args'     => $args,
		);
	}

	/**
	 * Register every queued hook and empty the queue.
	 *
	 * @return void
	 */
	public function run(): void {
		foreach ( $this->actions as $action ) {
			add_action( $action['hook'], $action['callback'], $action['priority'], $action['args'] );
		}

		foreach ( $this->filters as $filter ) {
			add_filter( $filter['hook'], $filter['callback'], $filter['priority'], $filter['args'] );
		}

		$this->actions = array();
		$this->filters = array();
	}
}
