<?php
/**
 * Verifies index.php exists.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\General;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Index_File_Check extends Abstract_Check {
	/**
	 * {@inheritDoc}
	 */
	public function get_slug(): string {
		return 'index_file';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return __( 'Index File', 'theme-check2' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_GENERAL );
	}

	/**
	 * {@inheritDoc}
	 */
	public function run( Check_Context $context ): array {
		if ( '' !== $this->get_file_path( $context, 'index.php' ) ) {
			return array();
		}

		return array(
			$this->create_result(
				array(
					'severity' => Check_Severity::ERROR,
					'category' => Check_Categories::CATEGORY_GENERAL,
					'message'  => __( 'Missing required fallback template file index.php.', 'theme-check2' ),
					'file'     => 'index.php',
				)
			),
		);
	}
}
