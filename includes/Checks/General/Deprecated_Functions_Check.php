<?php
/**
 * Detects deprecated WordPress functions and hooks.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\General;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Deprecated_Functions_Check extends Abstract_Check {
	/**
	 * Map of deprecated functions and their replacements/recommendations.
	 *
	 * @var array<string, string>
	 */
	private $deprecated_functions = array(
		'create_function'     => 'create_function() is deprecated in PHP 7.2+ and removed in PHP 8.0+. Use anonymous functions instead.',
		'screen_icon'         => 'screen_icon() is deprecated since WordPress 3.8. Admin screens no longer use icons next to titles.',
		'wp_title'            => 'wp_title() is deprecated since WordPress 4.4. Use add_theme_support( "title-tag" ) instead.',
		'get_currentuserinfo' => 'get_currentuserinfo() is deprecated since WordPress 4.5. Use wp_get_current_user() instead.',
		'get_theme_data'      => 'get_theme_data() is deprecated since WordPress 3.4. Use wp_get_theme() instead.',
		'get_themes'          => 'get_themes() is deprecated since WordPress 3.4. Use wp_get_themes() instead.',
		'clean_url'           => 'clean_url() is deprecated since WordPress 2.8. Use esc_url() instead.',
		'is_site_admin'       => 'is_site_admin() is deprecated since WordPress 3.0. Use is_super_admin() instead.',
		'like_escape'         => 'like_escape() is deprecated since WordPress 4.0. Use $wpdb->esc_like() instead.',
		'wp_specialchars'     => 'wp_specialchars() is deprecated since WordPress 2.8. Use esc_html() instead.',
		'add_contextual_help' => 'add_contextual_help() is deprecated since WordPress 3.3. Use get_current_screen()->add_help_tab() instead.',
	);

	public function get_slug(): string {
		return 'deprecated_functions';
	}

	public function get_label(): string {
		return __( 'Deprecated WordPress Functions', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_GENERAL );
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

				if ( is_array( $token ) && T_STRING === $token[0] ) {
					$fn_name = strtolower( $token[1] );

					if ( isset( $this->deprecated_functions[ $fn_name ] ) ) {
						// Look ahead for '(' ignoring whitespace
						$next_idx = $i + 1;
						while ( $next_idx < $count && is_array( $tokens[ $next_idx ] ) && T_WHITESPACE === $tokens[ $next_idx ][0] ) {
							$next_idx++;
						}

						if ( $next_idx < $count && '(' === $tokens[ $next_idx ] ) {
							// Check it's not a function declaration
							$prev_idx = $i - 1;
							while ( $prev_idx >= 0 && is_array( $tokens[ $prev_idx ] ) && T_WHITESPACE === $tokens[ $prev_idx ][0] ) {
								$prev_idx--;
							}

							$is_def = ( $prev_idx >= 0 && is_array( $tokens[ $prev_idx ] ) && T_FUNCTION === $tokens[ $prev_idx ][0] );
							if ( ! $is_def ) {
								$results[] = $this->create_result(
									array(
										'severity'   => Check_Severity::WARNING,
										'category'   => Check_Categories::CATEGORY_GENERAL,
										'message'    => $this->deprecated_functions[ $fn_name ],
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
