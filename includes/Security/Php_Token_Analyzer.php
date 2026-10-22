<?php
/**
 * Lightweight token-based PHP analyzer for security heuristics.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Security;

class Php_Token_Analyzer {
	/**
	 * Functions considered output escaping.
	 *
	 * @var string[]
	 */
	private $escape_functions = array(
		'esc_html',
		'esc_html__',
		'esc_html_e',
		'esc_html_x',
		'esc_attr',
		'esc_attr__',
		'esc_attr_e',
		'esc_attr_x',
		'esc_url',
		'esc_js',
		'esc_textarea',
		'esc_xml',
		'wp_kses',
		'wp_kses_post',
		'wp_kses_data',
		'wp_json_encode',
		'json_encode',
		'tag_escape',
	);

	/**
	 * Functions considered sanitizers/validators.
	 *
	 * @var string[]
	 */
	private $sanitize_functions = array(
		'sanitize_text_field',
		'sanitize_key',
		'sanitize_textarea_field',
		'sanitize_email',
		'sanitize_file_name',
		'sanitize_html_class',
		'sanitize_mime_type',
		'sanitize_title',
		'sanitize_user',
		'sanitize_hex_color',
		'sanitize_hex_color_no_hash',
		'wp_strip_all_tags',
		'strip_tags',
		'absint',
		'intval',
		'floatval',
		'esc_url_raw',
		'wp_unslash',
		'filter_input',
		'check_admin_referer',
		'wp_verify_nonce',
		'boolval',
		'is_email',
		'rest_sanitize_boolean',
		'wp_validate_boolean',
	);

	/**
	 * Superglobals tracked by sanitization analysis.
	 *
	 * @var string[]
	 */
	private $superglobals = array(
		'$_GET',
		'$_POST',
		'$_REQUEST',
		'$_COOKIE',
		'$_SERVER',
	);

	/**
	 * Finds potential unescaped output.
	 *
	 * @param string $code PHP source code.
	 * @return array<int, array<string, mixed>>
	 */
	public function find_unescaped_output( string $code ): array {
		$tokens   = token_get_all( $code );
		$findings = array();
		$count    = count( $tokens );

		for ( $index = 0; $index < $count; $index++ ) {
			$token = $tokens[ $index ];

			if ( is_array( $token ) && T_OPEN_TAG_WITH_ECHO === $token[0] ) {
				$end        = $this->find_expression_end( $tokens, $index + 1 );
				$expression = $this->tokens_to_string( array_slice( $tokens, $index + 1, $end - $index - 1 ) );

				if ( $this->expression_needs_escaping( $expression ) ) {
					$findings[] = array(
						'line'       => $token[2],
						'expression' => trim( $expression ),
					);
				}

				$index = $end;
				continue;
			}

			if ( ! is_array( $token ) ) {
				continue;
			}

			if ( T_ECHO === $token[0] || T_PRINT === $token[0] ) {
				$end        = $this->find_expression_end( $tokens, $index + 1 );
				$expression = $this->tokens_to_string( array_slice( $tokens, $index + 1, $end - $index - 1 ) );

				if ( $this->expression_needs_escaping( $expression ) ) {
					$findings[] = array(
						'line'       => $token[2],
						'expression' => trim( $expression ),
					);
				}

				$index = $end;
				continue;
			}

			if ( T_STRING === $token[0] && in_array( strtolower( $token[1] ), array( 'printf', 'sprintf', 'vprintf', 'vsprintf' ), true ) ) {
				$end        = $this->find_expression_end( $tokens, $index + 1 );
				$expression = $this->tokens_to_string( array_slice( $tokens, $index, $end - $index ) );

				if ( $this->printf_expression_needs_escaping( $expression ) ) {
					$findings[] = array(
						'line'       => $token[2],
						'expression' => trim( $expression ),
					);
				}

				$index = $end;
			}
		}

		return $findings;
	}

	/**
	 * Finds potential unsanitized superglobal usage.
	 *
	 * @param string $code PHP source code.
	 * @return array<int, array<string, mixed>>
	 */
	public function find_unsanitized_input( string $code ): array {
		$tokens   = token_get_all( $code );
		$findings = array();
		$count    = count( $tokens );

		for ( $index = 0; $index < $count; $index++ ) {
			$token = $tokens[ $index ];

			if ( ! is_array( $token ) || T_VARIABLE !== $token[0] || ! in_array( $token[1], $this->superglobals, true ) ) {
				continue;
			}

			$line_tokens = $this->get_statement_tokens( $tokens, $index );
			$statement   = $this->tokens_to_string( $line_tokens );

			if ( $this->statement_looks_sanitized( $statement ) ) {
				continue;
			}

			$findings[] = array(
				'line'       => $token[2],
				'expression' => trim( $statement ),
			);
		}

		return $this->deduplicate_findings( $findings );
	}

	/**
	 * Determines whether an output expression likely needs escaping.
	 *
	 * @param string $expression Output expression.
	 * @return bool
	 */
	private function expression_needs_escaping( string $expression ): bool {
		if ( '' === trim( $expression ) || ! preg_match( '/\$/', $expression ) ) {
			return false;
		}

		if ( $this->contains_known_function( $expression, $this->escape_functions ) ) {
			return false;
		}

		if ( preg_match( '/\b(?:absint|intval|floatval|boolval)\s*\(/i', $expression ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Determines whether a printf-style expression likely needs escaping.
	 *
	 * @param string $expression Call expression.
	 * @return bool
	 */
	private function printf_expression_needs_escaping( string $expression ): bool {
		if ( ! preg_match( '/\$/', $expression ) ) {
			return false;
		}

		return ! $this->contains_known_function( $expression, $this->escape_functions );
	}

	/**
	 * Determines whether a statement likely sanitizes superglobal input.
	 *
	 * @param string $statement Statement source.
	 * @return bool
	 */
	private function statement_looks_sanitized( string $statement ): bool {
		return $this->contains_known_function( $statement, $this->sanitize_functions );
	}

	/**
	 * Determines whether a source snippet contains one of the known functions.
	 *
	 * @param string   $source Source code.
	 * @param string[] $functions Function names.
	 * @return bool
	 */
	private function contains_known_function( string $source, array $functions ): bool {
		foreach ( $functions as $function ) {
			if ( preg_match( '/\b' . preg_quote( $function, '/' ) . '\s*\(/i', $source ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Finds the end of a simple expression.
	 *
	 * @param array<int, mixed> $tokens Tokens.
	 * @param int               $start Start index.
	 * @return int
	 */
	private function find_expression_end( array $tokens, int $start ): int {
		$depth = 0;
		$count = count( $tokens );

		for ( $index = $start; $index < $count; $index++ ) {
			$token = $tokens[ $index ];
			$text  = is_array( $token ) ? $token[1] : $token;

			if ( '(' === $text ) {
				$depth++;
			} elseif ( ')' === $text ) {
				$depth = max( 0, $depth - 1 );
			}

			if ( 0 === $depth && ( ';' === $text || ( is_array( $token ) && T_CLOSE_TAG === $token[0] ) ) ) {
				return $index;
			}
		}

		return $count;
	}

	/**
	 * Gets the enclosing statement tokens for a token index.
	 *
	 * @param array<int, mixed> $tokens Tokens.
	 * @param int               $index Token index.
	 * @return array<int, mixed>
	 */
	private function get_statement_tokens( array $tokens, int $index ): array {
		$start = $index;
		$end   = $index;
		$count = count( $tokens );

		while ( $start > 0 ) {
			$token = $tokens[ $start - 1 ];
			$text  = is_array( $token ) ? $token[1] : $token;

			if ( ';' === $text || ( is_array( $token ) && T_OPEN_TAG === $token[0] ) || ( is_array( $token ) && T_OPEN_TAG_WITH_ECHO === $token[0] ) ) {
				break;
			}

			$start--;
		}

		while ( $end < $count ) {
			$token = $tokens[ $end ];
			$text  = is_array( $token ) ? $token[1] : $token;

			if ( ';' === $text || ( is_array( $token ) && T_CLOSE_TAG === $token[0] ) ) {
				break;
			}

			$end++;
		}

		return array_slice( $tokens, $start, max( 0, $end - $start ) );
	}

	/**
	 * Converts tokens to source code string.
	 *
	 * @param array<int, mixed> $tokens Tokens.
	 * @return string
	 */
	private function tokens_to_string( array $tokens ): string {
		$buffer = '';

		foreach ( $tokens as $token ) {
			$buffer .= is_array( $token ) ? $token[1] : $token;
		}

		return $buffer;
	}

	/**
	 * Removes duplicate findings by line number.
	 *
	 * @param array<int, array<string, mixed>> $findings Findings.
	 * @return array<int, array<string, mixed>>
	 */
	private function deduplicate_findings( array $findings ): array {
		$seen   = array();
		$unique = array();

		foreach ( $findings as $finding ) {
			$key = (string) ( $finding['line'] ?? '' ) . '|' . (string) ( $finding['expression'] ?? '' );

			if ( isset( $seen[ $key ] ) ) {
				continue;
			}

			$seen[ $key ] = true;
			$unique[]     = $finding;
		}

		return $unique;
	}
}
