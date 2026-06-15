<?php
/**
 * Flags theme-owned scripts that are not marked for footer loading.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Performance;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Theme_Scripts_In_Footer_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'theme_scripts_in_footer';
	}

	public function get_label(): string {
		return __( 'Theme Scripts In Footer', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_PERFORMANCE );
	}

	public function run( Check_Context $context ): array {
		$runtime = $this->get_runtime( $context );
		$status  = isset( $runtime['status'] ) ? (string) $runtime['status'] : '';

		if ( 'completed' !== $status ) {
			return array();
		}

		$scripts = isset( $runtime['scripts'] ) && is_array( $runtime['scripts'] ) ? $runtime['scripts'] : array();
		$results = array();

		foreach ( $scripts as $script ) {
			if ( ! is_array( $script ) || empty( $script['is_theme_asset'] ) || ! empty( $script['in_footer'] ) ) {
				continue;
			}

			$results[] = $this->create_result(
				array(
					'severity'   => Check_Severity::WARNING,
					'category'   => Check_Categories::CATEGORY_PERFORMANCE,
					'message'    => sprintf(
						/* translators: %s: Script handle. */
						__( 'Theme script "%s" is enqueued outside the footer.', 'theme-check2' ),
						(string) $script['handle']
					),
					'file'       => (string) $script['src'],
					'confidence' => 'medium',
				)
			);
		}

		return $results;
	}
}
