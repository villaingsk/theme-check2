<?php
/**
 * Reports runtime enqueue totals.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Performance;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Enqueued_Resources_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'enqueued_resources';
	}

	public function get_label(): string {
		return __( 'Enqueued Resources', 'theme-check2' );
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
		$styles  = isset( $runtime['styles'] ) && is_array( $runtime['styles'] ) ? $runtime['styles'] : array();

		return array(
			$this->create_result(
				array(
					'severity' => Check_Severity::INFO,
					'category' => Check_Categories::CATEGORY_PERFORMANCE,
					'message'  => sprintf(
						/* translators: 1: Script count, 2: Style count. */
						__( 'Runtime probe captured %1$d enqueued scripts and %2$d enqueued styles.', 'theme-check2' ),
						count( $scripts ),
						count( $styles )
					),
					'confidence' => 'high',
				)
			),
		);
	}
}
