<?php
/**
 * WP-CLI command for Theme Check2.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\CLI;

use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;
use Theme_Check2\Checker\Report\Json_Exporter;
use Theme_Check2\Checker\Runner;

class Command {
	/**
	 * Check runner.
	 *
	 * @var Runner
	 */
	private $runner;

	/**
	 * Constructor.
	 *
	 * @param Runner $runner Check runner.
	 */
	public function __construct( Runner $runner ) {
		$this->runner = $runner;
	}

	/**
	 * Registers the command with WP-CLI.
	 *
	 * @param Runner $runner Check runner.
	 * @return void
	 */
	public static function register( Runner $runner ): void {
		\WP_CLI::add_command( 'theme-check2', new self( $runner ) );
	}

	/**
	 * Runs a theme scan.
	 *
	 * ## OPTIONS
	 *
	 * <theme>
	 * : Theme stylesheet slug.
	 *
	 * [--severity=<severity>]
	 * : Optional severity filter. One of error, warning, info.
	 *
	 * [--category=<category>]
	 * : Optional category filter.
	 *
	 * [--format=<format>]
	 * : Output format. One of table, json, count. Default table.
	 *
	 * ## EXAMPLES
	 *
	 *     wp theme-check2 run twentytwentyfive
	 *     wp theme-check2 run twentytwentyfive --format=json
	 *
	 * @subcommand run
	 *
	 * @param array<int, string>    $args Positional arguments.
	 * @param array<string, string> $assoc_args Assoc arguments.
	 * @return void
	 */
	public function run( array $args, array $assoc_args ): void {
		$theme    = $args[0] ?? '';
		$severity = $this->sanitize_severity( $assoc_args['severity'] ?? '' );
		$category = $this->sanitize_category( $assoc_args['category'] ?? '' );
		$format   = isset( $assoc_args['format'] ) ? (string) $assoc_args['format'] : 'table';

		if ( '' === $theme ) {
			\WP_CLI::error( 'Theme slug is required.' );
		}

		$report   = $this->runner->run( new Check_Context( array( 'theme_slug' => $theme ) ) );
		$results  = $report->get_filtered_results( $severity, $category );
		$summary  = $report->summarize_results( $results );
		$exporter = new Json_Exporter();

		switch ( $format ) {
			case 'json':
				\WP_CLI::line( $exporter->encode( $exporter->export( $report, $severity, $category ) ) );
				return;

			case 'count':
				\WP_CLI::line( (string) $summary['total_results'] );
				return;

			case 'table':
				if ( empty( $results ) ) {
					\WP_CLI::success( 'No findings matched the supplied filters.' );
					return;
				}

				$rows = array_map(
					static function ( $result ): array {
						return array(
							'severity'   => (string) $result->get( 'severity' ),
							'category'   => (string) $result->get( 'category' ),
							'check'      => (string) $result->get( 'label' ),
							'message'    => (string) $result->get( 'message' ),
							'file'       => (string) $result->get( 'file' ),
							'line'       => (string) $result->get( 'line' ),
							'confidence' => (string) $result->get( 'confidence' ),
						);
					},
					$results
				);

				\WP_CLI\Utils\format_items( 'table', $rows, array( 'severity', 'category', 'check', 'message', 'file', 'line', 'confidence' ) );
				\WP_CLI::log(
					sprintf(
						'Findings: %1$d | Errors: %2$d | Warnings: %3$d | Info: %4$d',
						$summary['total_results'],
						$summary['error'],
						$summary['warning'],
						$summary['info']
					)
				);
				return;
		}

		\WP_CLI::error( 'Invalid format. Use table, json, or count.' );
	}

	/**
	 * Sanitizes severity filter.
	 *
	 * @param string $severity Severity filter.
	 * @return string|string[]
	 */
	private function sanitize_severity( string $severity ) {
		if ( strpos( $severity, ',' ) !== false ) {
			$severities = array_filter( array_map( 'trim', explode( ',', $severity ) ) );
			return array_values( array_intersect( $severities, Check_Severity::all() ) );
		}

		return in_array( $severity, Check_Severity::all(), true ) ? $severity : '';
	}

	/**
	 * Sanitizes category filter.
	 *
	 * @param string $category Category filter.
	 * @return string|string[]
	 */
	private function sanitize_category( string $category ) {
		if ( strpos( $category, ',' ) !== false ) {
			$categories = array_filter( array_map( 'trim', explode( ',', $category ) ) );
			return array_values( array_intersect( $categories, Check_Categories::get_category_slugs() ) );
		}

		return in_array( $category, Check_Categories::get_category_slugs(), true ) ? $category : '';
	}
}
