<?php
/**
 * Detects direct $wpdb queries lacking prepared statements.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Security;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Database_Prepare_Check extends Abstract_Check {
	/**
	 * Database query methods to inspect.
	 *
	 * @var string[]
	 */
	private $query_methods = array(
		'query',
		'get_results',
		'get_var',
		'get_row',
		'get_col',
	);

	public function get_slug(): string {
		return 'database_prepare';
	}

	public function get_label(): string {
		return __( 'Database Query Preparation ($wpdb->prepare)', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_SECURITY );
	}

	public function run( Check_Context $context ): array {
		$results   = array();
		$php_files = $this->get_files_by_group( $context, 'php' );

		foreach ( $php_files as $relative_path => $absolute_path ) {
			$content = $this->read_file( $context, $relative_path );
			if ( '' === $content || strpos( $content, '$wpdb' ) === false ) {
				continue;
			}

			$tokens = token_get_all( $content );
			$count  = count( $tokens );

			for ( $i = 0; $i < $count; $i++ ) {
				$token = $tokens[ $i ];

				// Match $wpdb
				if ( is_array( $token ) && T_VARIABLE === $token[0] && '$wpdb' === $token[1] ) {
					// Next non-whitespace should be ->
					$arrow_idx = $i + 1;
					while ( $arrow_idx < $count && is_array( $tokens[ $arrow_idx ] ) && T_WHITESPACE === $tokens[ $arrow_idx ][0] ) {
						$arrow_idx++;
					}

					if ( $arrow_idx >= $count || ! is_array( $tokens[ $arrow_idx ] ) || T_OBJECT_OPERATOR !== $tokens[ $arrow_idx ][0] ) {
						continue;
					}

					// Next non-whitespace should be method name
					$method_idx = $arrow_idx + 1;
					while ( $method_idx < $count && is_array( $tokens[ $method_idx ] ) && T_WHITESPACE === $tokens[ $method_idx ][0] ) {
						$method_idx++;
					}

					if ( $method_idx >= $count || ! is_array( $tokens[ $method_idx ] ) || T_STRING !== $tokens[ $method_idx ][0] ) {
						continue;
					}

					$method_name = strtolower( $tokens[ $method_idx ][1] );
					if ( ! in_array( $method_name, $this->query_methods, true ) ) {
						continue;
					}

					// Next non-whitespace should be '('
					$open_paren = $method_idx + 1;
					while ( $open_paren < $count && is_array( $tokens[ $open_paren ] ) && T_WHITESPACE === $tokens[ $open_paren ][0] ) {
						$open_paren++;
					}

					if ( $open_paren >= $count || '(' !== $tokens[ $open_paren ] ) {
						continue;
					}

					// Collect tokens up to matching ')' or ';'
					$arg_tokens = array();
					$depth      = 1;
					$scan_idx   = $open_paren + 1;

					while ( $scan_idx < $count && $depth > 0 ) {
						$curr = $tokens[ $scan_idx ];
						if ( '(' === $curr ) {
							$depth++;
						} elseif ( ')' === $curr ) {
							$depth--;
							if ( 0 === $depth ) {
								break;
							}
						} elseif ( ';' === $curr ) {
							break;
						}
						$arg_tokens[] = $curr;
						$scan_idx++;
					}

					// Check if arguments contain variables or concatenation and lack 'prepare'
					$has_variable      = false;
					$has_concatenation = false;
					$has_prepare       = false;

					foreach ( $arg_tokens as $arg_token ) {
						if ( is_array( $arg_token ) ) {
							if ( T_VARIABLE === $arg_token[0] ) {
								$has_variable = true;
							}
							if ( T_STRING === $arg_token[0] && 'prepare' === strtolower( $arg_token[1] ) ) {
								$has_prepare = true;
							}
						} elseif ( '.' === $arg_token ) {
							$has_concatenation = true;
						}
					}

					if ( ( $has_variable || $has_concatenation ) && ! $has_prepare ) {
						$results[] = $this->create_result(
							array(
								'severity'   => Check_Severity::WARNING,
								'category'   => Check_Categories::CATEGORY_SECURITY,
								'message'    => sprintf(
									/* translators: %s: Method name. */
									__( 'Direct database call $wpdb->%s() contains dynamic variables or concatenation without $wpdb->prepare(). Ensure SQL queries are prepared.', 'theme-check2' ),
									$method_name
								),
								'file'       => $relative_path,
								'line'       => (int) $token[2],
								'confidence' => 'medium',
							)
						);
					}
				}
			}
		}

		return $results;
	}
}
