<?php
/**
 * Scan report object.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checker\Report;

use Theme_Check2\Checker\Check_Collection;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Result;
use Theme_Check2\Checker\Check_Severity;

class Report {
	/**
	 * Execution context.
	 *
	 * @var Check_Context
	 */
	private $context;

	/**
	 * Registered checks.
	 *
	 * @var Check_Collection
	 */
	private $checks;

	/**
	 * Check results.
	 *
	 * @var Check_Result[]
	 */
	private $results;

	/**
	 * Constructor.
	 *
	 * @param Check_Context    $context Check context.
	 * @param Check_Collection $checks Registered checks.
	 * @param Check_Result[]   $results Results.
	 */
	public function __construct( Check_Context $context, Check_Collection $checks, array $results ) {
		$this->context = $context;
		$this->checks  = $checks;
		$this->results = $results;
	}

	/**
	 * Returns the execution context.
	 *
	 * @return Check_Context
	 */
	public function get_context(): Check_Context {
		return $this->context;
	}

	/**
	 * Returns the registered checks.
	 *
	 * @return Check_Collection
	 */
	public function get_checks(): Check_Collection {
		return $this->checks;
	}

	/**
	 * Returns the results.
	 *
	 * @return Check_Result[]
	 */
	public function get_results(): array {
		return $this->results;
	}

	/**
	 * Builds a simple summary.
	 *
	 * @return array<string, int>
	 */
	public function get_summary(): array {
		return $this->summarize_results( $this->results );
	}

	/**
	 * Returns filtered results by severity and category.
	 *
	 * @param string|array<string> $severity Severity filter.
	 * @param string|array<string> $category Category filter.
	 * @return Check_Result[]
	 */
	public function get_filtered_results( $severity = '', $category = '' ): array {
		$severities = is_array( $severity ) ? array_values( array_filter( $severity ) ) : ( '' !== $severity ? array( $severity ) : array() );
		$categories = is_array( $category ) ? array_values( array_filter( $category ) ) : ( '' !== $category ? array( $category ) : array() );

		return array_values(
			array_filter(
				$this->results,
				static function ( Check_Result $result ) use ( $severities, $categories ): bool {
					if ( ! empty( $severities ) && ! in_array( $result->get( 'severity' ), $severities, true ) ) {
						return false;
					}

					if ( ! empty( $categories ) && ! in_array( $result->get( 'category' ), $categories, true ) ) {
						return false;
					}

					return true;
				}
			)
		);
	}

	/**
	 * Builds a summary for an arbitrary result set.
	 *
	 * @param Check_Result[] $results Results.
	 * @return array<string, int>
	 */
	public function summarize_results( array $results ): array {
		$summary = array(
			'registered_checks' => count( $this->checks ),
			'total_results'     => count( $results ),
			'error'             => 0,
			'warning'           => 0,
			'info'              => 0,
		);

		foreach ( $results as $result ) {
			$severity = $result->get( 'severity' );

			if ( in_array( $severity, Check_Severity::all(), true ) ) {
				$summary[ $severity ]++;
			}
		}

		return $summary;
	}
}
