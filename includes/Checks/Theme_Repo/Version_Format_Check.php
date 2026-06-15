<?php
/**
 * Checks formatting conventions for repo metadata version fields.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Theme_Repo;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Version_Format_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'theme_repo_version_format';
	}

	public function get_label(): string {
		return __( 'Repo Version Format', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_THEME_REPO );
	}

	public function run( Check_Context $context ): array {
		$style_path = $this->get_file_path( $context, 'style.css' );

		if ( '' === $style_path ) {
			return array();
		}

		$headers = get_file_data(
			$style_path,
			array(
				'requires_php' => 'Requires PHP',
				'tested_up_to' => 'Tested up to',
			)
		);

		$results = array();

		if ( ! empty( $headers['requires_php'] ) && substr_count( (string) $headers['requires_php'], '.' ) > 1 ) {
			$results[] = $this->create_result(
				array(
					'severity'   => Check_Severity::INFO,
					'category'   => Check_Categories::CATEGORY_THEME_REPO,
					'message'    => __( 'Requires PHP is recommended to use major.minor only, without a patch segment.', 'theme-check2' ),
					'file'       => 'style.css',
					'confidence' => 'high',
				)
			);
		}

		if ( ! empty( $headers['tested_up_to'] ) && substr_count( (string) $headers['tested_up_to'], '.' ) > 1 ) {
			$results[] = $this->create_result(
				array(
					'severity'   => Check_Severity::INFO,
					'category'   => Check_Categories::CATEGORY_THEME_REPO,
					'message'    => __( 'Tested up to is recommended to use major.minor only, without a patch segment.', 'theme-check2' ),
					'file'       => 'style.css',
					'confidence' => 'high',
				)
			);
		}

		return $results;
	}
}
