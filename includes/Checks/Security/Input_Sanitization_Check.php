<?php
/**
 * Heuristic check for unsanitized superglobal usage.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Security;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;
use Theme_Check2\Security\Php_Token_Analyzer;

class Input_Sanitization_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'input_sanitization';
	}

	public function get_label(): string {
		return __( 'Input Sanitization Heuristics', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_SECURITY );
	}

	public function run( Check_Context $context ): array {
		$results   = array();
		$php_files = $this->get_files_by_group( $context, 'php' );
		$limit     = 25;
		$analyzer  = new Php_Token_Analyzer();

		foreach ( $php_files as $relative_path => $absolute_path ) {
			$content  = $this->read_file( $context, $relative_path );
			$findings = $analyzer->find_unsanitized_input( $content );

			foreach ( $findings as $finding ) {
				if ( count( $results ) >= $limit ) {
					return $results;
				}

				$results[] = $this->create_result(
					array(
						'severity'   => Check_Severity::WARNING,
						'category'   => Check_Categories::CATEGORY_SECURITY,
						'message'    => __( 'Potential unsanitized superglobal usage detected. Review this line and sanitize or validate the input as appropriate.', 'theme-check2' ),
						'file'       => $relative_path,
						'line'       => (int) ( $finding['line'] ?? 0 ),
						'confidence' => 'medium',
					)
				);
			}
		}

		return $results;
	}
}
