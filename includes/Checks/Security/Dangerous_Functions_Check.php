<?php
/**
 * Detects dangerous and prohibited PHP functions.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Security;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Dangerous_Functions_Check extends Abstract_Check {
	/**
	 * Dangerous functions to flag.
	 *
	 * @var array<string, string>
	 */
	private $dangerous_functions = array(
		'eval'          => 'Code evaluation with eval() is forbidden.',
		'exec'          => 'Direct system execution with exec() is forbidden in themes.',
		'passthru'      => 'Direct system execution with passthru() is forbidden in themes.',
		'system'        => 'Direct system execution with system() is forbidden in themes.',
		'shell_exec'    => 'Direct shell execution with shell_exec() is forbidden in themes.',
		'popen'         => 'Process execution with popen() is forbidden in themes.',
		'proc_open'     => 'Process execution with proc_open() is forbidden in themes.',
		'base64_decode' => 'base64_decode() is often used to obfuscate code and is restricted in theme submissions.',
	);

	public function get_slug(): string {
		return 'dangerous_functions';
	}

	public function get_label(): string {
		return __( 'Dangerous & Restricted Functions', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_SECURITY );
	}

	public function run( Check_Context $context ): array {
		$results   = array();
		$php_files = $this->get_files_by_group( $context, 'php' );

		foreach ( $php_files as $relative_path => $absolute_path ) {
			$content = $this->read_file( $context, $relative_path );
			if ( '' === $content ) {
				continue;
			}

			$tokens = token_get_all( $content );
			$count  = count( $tokens );

			for ( $i = 0; $i < $count; $i++ ) {
				$token = $tokens[ $i ];

				// Check for eval (T_EVAL)
				if ( is_array( $token ) && defined( 'T_EVAL' ) && T_EVAL === $token[0] ) {
					$results[] = $this->create_result(
						array(
							'severity'   => Check_Severity::ERROR,
							'category'   => Check_Categories::CATEGORY_SECURITY,
							'message'    => __( 'Direct execution of eval() detected. Code execution constructs are strictly forbidden.', 'theme-check2' ),
							'file'       => $relative_path,
							'line'       => (int) $token[2],
							'confidence' => 'high',
						)
					);
					continue;
				}

				// Check for function calls (T_STRING followed by '(')
				if ( is_array( $token ) && T_STRING === $token[0] ) {
					$fn_name = strtolower( $token[1] );

					if ( isset( $this->dangerous_functions[ $fn_name ] ) ) {
						// Look ahead for '(' ignoring whitespace
						$next_idx = $i + 1;
						while ( $next_idx < $count && is_array( $tokens[ $next_idx ] ) && T_WHITESPACE === $tokens[ $next_idx ][0] ) {
							$next_idx++;
						}

						if ( $next_idx < $count && '(' === $tokens[ $next_idx ] ) {
							// Ensure it's not a function definition (preceded by 'function')
							$prev_idx = $i - 1;
							while ( $prev_idx >= 0 && is_array( $tokens[ $prev_idx ] ) && T_WHITESPACE === $tokens[ $prev_idx ][0] ) {
								$prev_idx--;
							}

							$is_def = ( $prev_idx >= 0 && is_array( $tokens[ $prev_idx ] ) && T_FUNCTION === $tokens[ $prev_idx ][0] );
							if ( ! $is_def ) {
								$severity = ( 'base64_decode' === $fn_name ) ? Check_Severity::WARNING : Check_Severity::ERROR;
								$results[] = $this->create_result(
									array(
										'severity'   => $severity,
										'category'   => Check_Categories::CATEGORY_SECURITY,
										'message'    => $this->dangerous_functions[ $fn_name ],
										'file'       => $relative_path,
										'line'       => (int) $token[2],
										'confidence' => 'high',
									)
								);
							}
						}
					}
				}
			}
		}

		return $results;
	}
}
