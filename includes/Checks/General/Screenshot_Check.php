<?php
/**
 * Checks for a theme screenshot asset.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\General;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Screenshot_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'screenshot';
	}

	public function get_label(): string {
		return __( 'Screenshot Asset', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_GENERAL );
	}

	public function run( Check_Context $context ): array {
		$candidates = array(
			'screenshot.png',
			'screenshot.jpg',
			'screenshot.jpeg',
		);

		foreach ( $candidates as $candidate ) {
			if ( '' !== $this->get_file_path( $context, $candidate ) ) {
				return array();
			}
		}

		return array(
			$this->create_result(
				array(
					'severity' => Check_Severity::INFO,
					'category' => Check_Categories::CATEGORY_GENERAL,
					'message'  => __( 'The theme does not include a root-level screenshot asset (screenshot.png, .jpg, or .jpeg).', 'theme-check2' ),
					'file'     => 'screenshot.png',
				)
			),
		);
	}
}
