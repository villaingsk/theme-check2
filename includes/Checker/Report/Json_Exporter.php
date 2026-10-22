<?php
/**
 * JSON export helper for scan reports.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checker\Report;

use Theme_Check2\Checker\Check_Result;

class Json_Exporter {
	/**
	 * Builds a normalized export payload.
	 *
	 * @param Report               $report Report instance.
	 * @param string|array<string> $severity Severity filter.
	 * @param string|array<string> $category Category filter.
	 * @return array<string, mixed>
	 */
	public function export( Report $report, $severity = '', $category = '' ): array {
		$results = $report->get_filtered_results( $severity, $category );
		$context = $report->get_context();
		$runtime = $context->get( 'runtime', array() );

		return array(
			'generated_at' => gmdate( 'c' ),
			'filters'      => array(
				'severity' => $severity,
				'category' => $category,
			),
			'theme'        => array(
				'slug' => (string) $context->get( 'theme_slug', '' ),
				'name' => (string) $context->get( 'theme_name', '' ),
				'path' => (string) $context->get( 'theme_path', '' ),
			),
			'summary'      => $report->summarize_results( $results ),
			'runtime'      => is_array( $runtime ) ? $runtime : array(),
			'results'      => array_map(
				static function ( Check_Result $result ): array {
					return $result->to_array();
				},
				$results
			),
		);
	}

	/**
	 * Encodes a payload as JSON.
	 *
	 * @param array<string, mixed> $payload Export payload.
	 * @return string
	 */
	public function encode( array $payload ): string {
		$json = wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );

		return is_string( $json ) ? $json : '{}';
	}
}
