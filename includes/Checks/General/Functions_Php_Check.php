<?php
/**
 * Checks for functions.php presence.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\General;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Functions_Php_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'functions_php';
	}

	public function get_label(): string {
		return __( 'Functions.php Presence', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_GENERAL );
	}

	public function run( Check_Context $context ): array {
		if ( '' !== $this->get_file_path( $context, 'functions.php' ) ) {
			return array();
		}

		return array(
			$this->create_result(
				array(
					'severity' => Check_Severity::INFO,
					'category' => Check_Categories::CATEGORY_GENERAL,
					'message'  => __( 'The theme does not include a functions.php file. This is allowed, but uncommon for distributable themes.', 'theme-check2' ),
					'file'     => 'functions.php',
				)
			),
		);
	}
}
